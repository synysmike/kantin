<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\TopupTransaction;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\TransactionCodeGenerator;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TopupTransactionController extends Controller
{
    /** Kolom daftar — tanpa bukti_transaksi (JSON besar) agar sort/filter tidak memicu OOM MySQL. */
    private const INDEX_COLUMNS = [
        'id',
        'kode_transaksi',
        'student_uid',
        'student_name',
        'nominal',
        'tanggal_transaksi',
        'status',
        'channel_pembayaran',
        'petugas_verifikator',
        'kode_referensi',
        'catatan_keamanan',
        'created_at',
        'updated_at',
    ];

    public function index(Request $request): JsonResponse
    {
        $query = TopupTransaction::query()
            ->select(self::INDEX_COLUMNS)
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id');

        if ($request->filled('uid')) {
            $query->where('student_uid', $request->query('uid'));
        }
        if ($request->filled('nis')) {
            $uidFromNis = Student::query()
                ->where('no_induk', trim((string) $request->query('nis')))
                ->value('uid');
            if ($uidFromNis) {
                $query->where('student_uid', $uidFromNis);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->query('status') === TopupTransaction::STATUS_DIPROSES) {
            $query->where('status', TopupTransaction::STATUS_DIPROSES);
        }

        return response()->json([
            'ok' => true,
            'data' => $query->get()->map(fn (TopupTransaction $t) => $this->toApiRow($t, includeBukti: false)),
        ]);
    }

    public function show(Request $request, TopupTransaction $topupTransaction): JsonResponse
    {
        $user = $this->requireAuthenticatedUser();
        $this->assertCanReadTopup($user, $topupTransaction);

        return response()->json([
            'ok' => true,
            'data' => $this->toApiRow($topupTransaction, includeBukti: true),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->requireAuthenticatedUser();

        $validated = $this->validateTopupRequest($request, null);
        $bukti = $this->normalizeBukti($validated['buktiTransaksi'] ?? null);
        if ($bukti === null) {
            throw ValidationException::withMessages([
                'buktiTransaksi' => ['Bukti transaksi wajib diunggah untuk top up baru.'],
            ]);
        }
        $this->assertBuktiNotTooLarge($bukti);
        $bukti = $this->withStoredBuktiFilename($bukti, $validated['tanggal_transaksi']);

        $this->assertWaliOwnsUid($user, $validated['student_uid']);

        $validated['status'] = TopupTransaction::STATUS_DIPROSES;
        $validated['petugas_verifikator'] = null;

        try {
            $topup = DB::transaction(function () use ($validated, $bukti) {
                $student = Student::query()
                    ->where('uid', $validated['student_uid'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $at = Carbon::parse($validated['tanggal_transaksi'])->setTimeFrom(now());

                return TopupTransaction::query()->create([
                    'kode_transaksi' => TransactionCodeGenerator::next(
                        TransactionCodeGenerator::PREFIX_TOPUP,
                        'topup_transactions',
                        $at
                    ),
                    'student_uid' => $validated['student_uid'],
                    'student_name' => $student->nama,
                    'nominal' => $validated['nominal'],
                    'tanggal_transaksi' => $validated['tanggal_transaksi'],
                    'status' => TopupTransaction::STATUS_DIPROSES,
                    'channel_pembayaran' => $validated['channel_pembayaran'],
                    'petugas_verifikator' => null,
                    'kode_referensi' => $validated['kode_referensi'],
                    'bukti_transaksi' => $bukti,
                    'catatan_keamanan' => $validated['catatan_keamanan'],
                ]);
            });
        } catch (ModelNotFoundException) {
            return response()->json([
                'ok' => false,
                'message' => 'ID Kartu tidak ditemukan di data siswa.',
            ], 422);
        }

        $fresh = $topup->fresh();
        ActivityLogger::info(
            'topup.create',
            "Permohonan top up {$fresh->kode_transaksi} UID {$fresh->student_uid} Rp ".number_format((int) $fresh->nominal, 0, ',', '.'),
            ['topupId' => $fresh->id, 'uid' => $fresh->student_uid, 'nominal' => (int) $fresh->nominal],
            $request
        );

        return response()->json([
            'ok' => true,
            'message' => 'Permohonan top up tersimpan (menunggu verifikasi admin).',
            'data' => $this->toApiRow($fresh),
        ]);
    }

    public function update(Request $request, TopupTransaction $topupTransaction): JsonResponse
    {
        $user = $this->requireAuthenticatedUser();

        $validated = $this->validateTopupRequest($request, $topupTransaction->id);
        $incomingBukti = $this->normalizeBukti($validated['buktiTransaksi'] ?? null);
        if ($incomingBukti !== null) {
            $this->assertBuktiNotTooLarge($incomingBukti);
            $incomingBukti = $this->withStoredBuktiFilename($incomingBukti, $validated['tanggal_transaksi']);
        }

        $this->assertWaliOwnsUid($user, $validated['student_uid']);

        if (! $user->hasRole('admin')) {
            if ($topupTransaction->status !== TopupTransaction::STATUS_DIPROSES) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Hanya permohonan berstatus Diproses yang dapat diubah.',
                ], 403);
            }
            if ($validated['status'] !== TopupTransaction::STATUS_DIPROSES) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Mengubah status verifikasi hanya dapat dilakukan oleh admin melalui menu Verifikasi Top Up.',
                ], 403);
            }
            $validated['petugas_verifikator'] = null;
        } else {
            if (
                $topupTransaction->status === TopupTransaction::STATUS_DIPROSES
                && $validated['status'] !== TopupTransaction::STATUS_DIPROSES
            ) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Menyetujui atau menolak permohonan dilakukan lewat menu Verifikasi Top Up.',
                ], 422);
            }
        }

        if ($user->hasRole('wali') && $topupTransaction->student_uid !== $user->student_uid) {
            return response()->json([
                'ok' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        try {
            DB::transaction(function () use ($validated, $incomingBukti, $topupTransaction) {
                $current = TopupTransaction::query()
                    ->whereKey($topupTransaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($this->isApproved($current->status)) {
                    $oldStudent = Student::query()
                        ->where('uid', $current->student_uid)
                        ->lockForUpdate()
                        ->firstOrFail();
                    if ($oldStudent->saldo < $current->nominal) {
                        throw new \RuntimeException('Saldo siswa tidak cukup untuk membatalkan efek top up lama.');
                    }
                    $oldStudent->decrement('saldo', $current->nominal);
                }

                $newStudent = Student::query()
                    ->where('uid', $validated['student_uid'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $current->student_uid = $validated['student_uid'];
                $current->student_name = $newStudent->nama;
                $current->nominal = $validated['nominal'];
                $current->tanggal_transaksi = $validated['tanggal_transaksi'];
                $current->status = $validated['status'];
                $current->channel_pembayaran = $validated['channel_pembayaran'];
                $current->petugas_verifikator = $validated['petugas_verifikator'];
                $current->kode_referensi = $validated['kode_referensi'];
                if ($incomingBukti !== null) {
                    $current->bukti_transaksi = $incomingBukti;
                }
                $current->catatan_keamanan = $validated['catatan_keamanan'];
                $current->save();

                if ($this->isApproved($current->status)) {
                    $newStudent->increment('saldo', $current->nominal);
                }
            });
        } catch (ModelNotFoundException) {
            return response()->json([
                'ok' => false,
                'message' => 'ID Kartu tidak ditemukan di data siswa.',
            ], 422);
        } catch (\RuntimeException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $fresh = $topupTransaction->fresh();
        ActivityLogger::info(
            'topup.update',
            "Ubah top up #{$fresh->id} ({$fresh->kode_transaksi}) status {$fresh->status}",
            ['topupId' => $fresh->id, 'uid' => $fresh->student_uid],
            $request
        );

        return response()->json([
            'ok' => true,
            'message' => 'Transaksi top up diperbarui.',
            'data' => $this->toApiRow($fresh),
        ]);
    }

    public function verify(Request $request, TopupTransaction $topupTransaction): JsonResponse
    {
        $user = $this->requireAuthenticatedUser();
        if (! $user->hasRole('admin')) {
            return response()->json([
                'ok' => false,
                'message' => 'Hanya admin yang dapat memverifikasi top up.',
            ], 403);
        }

        $v = $request->validate([
            'status' => ['required', Rule::in([TopupTransaction::STATUS_SETUJUI, TopupTransaction::STATUS_DIBATALKAN])],
            'catatanKeamanan' => ['nullable', 'string'],
            'petugasVerifikator' => ['nullable', 'string', 'max:255'],
        ]);

        $newStatus = $v['status'];
        $verifier = trim((string) ($v['petugasVerifikator'] ?? '')) ?: $user->name;
        $catatan = array_key_exists('catatanKeamanan', $v)
            ? trim((string) $v['catatanKeamanan'])
            : null;

        try {
            DB::transaction(function () use ($topupTransaction, $newStatus, $verifier, $catatan) {
                $row = TopupTransaction::query()
                    ->whereKey($topupTransaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($row->status !== TopupTransaction::STATUS_DIPROSES) {
                    throw new \RuntimeException('Hanya permohonan berstatus Diproses yang dapat diverifikasi.');
                }

                $student = Student::query()
                    ->where('uid', $row->student_uid)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($newStatus === TopupTransaction::STATUS_SETUJUI) {
                    $student->increment('saldo', $row->nominal);
                }

                $row->status = $newStatus;
                $row->petugas_verifikator = $verifier;
                if ($catatan !== null && $catatan !== '') {
                    $row->catatan_keamanan = $catatan;
                }
                $row->save();
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $fresh = $topupTransaction->fresh();
        ActivityLogger::info(
            'topup.verify',
            "Verifikasi top up {$fresh->kode_transaksi}: {$newStatus}",
            ['topupId' => $fresh->id, 'status' => $newStatus, 'uid' => $fresh->student_uid],
            $request,
            $user
        );

        return response()->json([
            'ok' => true,
            'message' => $newStatus === TopupTransaction::STATUS_SETUJUI
                ? 'Top up disetujui dan saldo siswa ditambahkan.'
                : 'Permohonan top up ditolak.',
            'data' => $this->toApiRow($fresh),
        ]);
    }

    public function destroy(TopupTransaction $topupTransaction): JsonResponse
    {
        $user = $this->requireAuthenticatedUser();

        if (! $user->hasRole('admin') && $topupTransaction->status !== TopupTransaction::STATUS_DIPROSES) {
            return response()->json([
                'ok' => false,
                'message' => 'Hanya permohonan Diproses yang dapat dihapus.',
            ], 403);
        }

        if ($user->hasRole('wali') && $topupTransaction->student_uid !== $user->student_uid) {
            return response()->json([
                'ok' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        try {
            DB::transaction(function () use ($topupTransaction) {
                $row = TopupTransaction::query()->whereKey($topupTransaction->id)->lockForUpdate()->firstOrFail();
                $student = Student::query()->where('uid', $row->student_uid)->lockForUpdate()->first();

                if ($this->isApproved($row->status) && $student) {
                    if ($student->saldo < $row->nominal) {
                        throw new \RuntimeException('Saldo siswa tidak cukup untuk mengembalikan top up yang disetujui.');
                    }
                    $student->decrement('saldo', $row->nominal);
                }

                $row->delete();
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        ActivityLogger::info(
            'topup.delete',
            "Hapus top up #{$topupTransaction->id} ({$topupTransaction->kode_transaksi})",
            ['topupId' => $topupTransaction->id, 'uid' => $topupTransaction->student_uid],
            request()
        );

        return response()->json([
            'ok' => true,
            'message' => 'Transaksi top up dihapus.',
        ]);
    }

    public function dump(Request $request): JsonResponse
    {
        $user = $this->requireAuthenticatedUser();
        if (! $user->hasRole('admin')) {
            return response()->json([
                'ok' => false,
                'message' => 'Hanya admin yang dapat menjalankan dump data dummy.',
            ], 403);
        }

        $dummy = [
            ['uid' => '1099283', 'nominal' => 50000, 'status' => TopupTransaction::STATUS_SETUJUI, 'channel_pembayaran' => 'Transfer', 'petugas_verifikator' => 'Admin Demo', 'daysAgo' => 9],
            ['uid' => '1099284', 'nominal' => 30000, 'status' => TopupTransaction::STATUS_SETUJUI, 'channel_pembayaran' => 'Tunai', 'petugas_verifikator' => 'Admin Demo', 'daysAgo' => 8],
            ['uid' => '1099285', 'nominal' => 40000, 'status' => TopupTransaction::STATUS_DIPROSES, 'channel_pembayaran' => 'QRIS', 'petugas_verifikator' => null, 'daysAgo' => 7],
            ['uid' => '1099286', 'nominal' => 25000, 'status' => TopupTransaction::STATUS_SETUJUI, 'channel_pembayaran' => 'VA', 'petugas_verifikator' => 'Admin Demo', 'daysAgo' => 6],
            ['uid' => '1099287', 'nominal' => 45000, 'status' => TopupTransaction::STATUS_SETUJUI, 'channel_pembayaran' => 'Transfer', 'petugas_verifikator' => 'Admin Demo', 'daysAgo' => 5],
            ['uid' => '1099288', 'nominal' => 20000, 'status' => TopupTransaction::STATUS_DIBATALKAN, 'channel_pembayaran' => 'Tunai', 'petugas_verifikator' => 'Admin Demo', 'daysAgo' => 4],
            ['uid' => '1099289', 'nominal' => 35000, 'status' => TopupTransaction::STATUS_SETUJUI, 'channel_pembayaran' => 'QRIS', 'petugas_verifikator' => 'Admin Demo', 'daysAgo' => 3],
            ['uid' => '1099290', 'nominal' => 50000, 'status' => TopupTransaction::STATUS_SETUJUI, 'channel_pembayaran' => 'VA', 'petugas_verifikator' => 'Admin Demo', 'daysAgo' => 2],
        ];

        $inserted = 0;

        foreach ($dummy as $index => $item) {
            if (! Student::query()->where('uid', $item['uid'])->exists()) {
                continue;
            }

            $txDate = Carbon::now()->subDays($item['daysAgo'])->toDateString();
            $kodeReferensi = 'DUMMY-TU-'.($index + 1).'-'.$item['uid'];

            if (TopupTransaction::query()->where('kode_referensi', $kodeReferensi)->exists()) {
                continue;
            }

            try {
                DB::transaction(function () use ($item, $txDate, $kodeReferensi) {
                    $student = Student::query()->where('uid', $item['uid'])->lockForUpdate()->firstOrFail();
                    $at = Carbon::parse($txDate)->setTimeFrom(now()->subDays($item['daysAgo']));
                    $topup = TopupTransaction::query()->create([
                        'kode_transaksi' => TransactionCodeGenerator::next(
                            TransactionCodeGenerator::PREFIX_TOPUP,
                            'topup_transactions',
                            $at
                        ),
                        'student_uid' => $item['uid'],
                        'student_name' => $student->nama,
                        'nominal' => $item['nominal'],
                        'tanggal_transaksi' => $txDate,
                        'status' => $item['status'],
                        'channel_pembayaran' => $item['channel_pembayaran'],
                        'petugas_verifikator' => $item['petugas_verifikator'],
                        'kode_referensi' => $kodeReferensi,
                        'bukti_transaksi' => [
                            'name' => 'dummy-bukti.txt',
                            'type' => 'text/plain',
                            'size' => 12,
                            'dataUrl' => 'https://dummy-bukti.local/'.$kodeReferensi,
                        ],
                        'catatan_keamanan' => 'Data dummy untuk kebutuhan demo',
                    ]);
                    if ($this->isApproved($topup->status)) {
                        $student->increment('saldo', $topup->nominal);
                    }
                });
                $inserted++;
            } catch (\Throwable) {
                // skip row on error
            }
        }

        ActivityLogger::info(
            'topup.dump',
            "Dump dummy top up: {$inserted} entri",
            ['inserted' => $inserted],
            $request,
            $user
        );

        return response()->json([
            'ok' => true,
            'data' => [
                'inserted' => $inserted,
                'total' => count($dummy),
            ],
        ]);
    }

    private function requireAuthenticatedUser(): User
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Silakan login ulang untuk melakukan aksi ini.',
            ], 401));
        }

        return $user;
    }

    private function assertCanReadTopup(User $user, TopupTransaction $topupTransaction): void
    {
        if ($user->hasRole('wali') && $topupTransaction->student_uid !== $user->student_uid) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Akses ditolak.',
            ], 403));
        }
    }

    private function assertWaliOwnsUid(User $user, string $studentUid): void
    {
        if (! $user->hasRole('wali')) {
            return;
        }
        $linked = trim((string) ($user->student_uid ?? ''));
        if ($linked === '' || $linked !== $studentUid) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Akun wali hanya dapat mencatat top up untuk UID siswa yang tertaut.',
            ], 403));
        }
    }

    /**
     * @return array{student_uid: string, nominal: int, tanggal_transaksi: string, status: string, channel_pembayaran: string, petugas_verifikator: ?string, kode_referensi: ?string, catatan_keamanan: ?string, buktiTransaksi?: mixed}
     */
    private function validateTopupRequest(Request $request, ?int $ignoreId): array
    {
        $kodeRule = ['nullable', 'string', 'max:255'];
        $kodeRule[] = $ignoreId === null
            ? Rule::unique('topup_transactions', 'kode_referensi')
            : Rule::unique('topup_transactions', 'kode_referensi')->ignore($ignoreId);

        $v = $request->validate([
            'nis' => ['nullable', 'string', 'max:100'],
            'uid' => ['nullable', 'string', 'max:255'],
            'nominal' => ['required', 'integer', 'min:1'],
            'tanggalTransaksi' => ['required', 'date'],
            'status' => ['required', Rule::in(['Disetujui', 'Diproses', 'Dibatalkan'])],
            'channelPembayaran' => ['nullable', 'string', 'max:64'],
            'petugasVerifikator' => ['nullable', 'string', 'max:255'],
            'kodeReferensi' => $kodeRule,
            'buktiTransaksi' => ['nullable'],
            'catatanKeamanan' => ['nullable', 'string'],
        ]);

        $cardCode = trim((string) ($v['nis'] ?? $v['uid'] ?? ''));
        if ($cardCode === '') {
            throw ValidationException::withMessages([
                'nis' => ['NIS kartu wajib diisi (scan QR siswa).'],
            ]);
        }

        $student = \App\Support\StudentCardLookup::find($cardCode);
        if (! $student) {
            throw ValidationException::withMessages([
                'nis' => ['NIS / kartu tidak dikenal.'],
            ]);
        }

        return [
            'student_uid' => $student->uid,
            'nominal' => (int) $v['nominal'],
            'tanggal_transaksi' => Carbon::parse($v['tanggalTransaksi'])->toDateString(),
            'status' => $v['status'],
            'channel_pembayaran' => trim((string) ($v['channelPembayaran'] ?? 'Tunai')) ?: 'Tunai',
            'petugas_verifikator' => trim((string) ($v['petugasVerifikator'] ?? '')) ?: null,
            'kode_referensi' => trim((string) ($v['kodeReferensi'] ?? '')) ?: null,
            'catatan_keamanan' => trim((string) ($v['catatanKeamanan'] ?? '')) ?: null,
            'buktiTransaksi' => $v['buktiTransaksi'] ?? null,
        ];
    }

    private function isApproved(string $status): bool
    {
        return $status === TopupTransaction::STATUS_SETUJUI;
    }

    /**
     * Nama berkas bukti disimpan sebagai top_<tgl>_<jam>.<ext>
     * (tgl = YYYYMMDD dari tanggal transaksi, jam = HHMMSS waktu simpan di server).
     *
     * @param  array<string, mixed>  $bukti
     * @return array<string, mixed>
     */
    private function withStoredBuktiFilename(array $bukti, string $tanggalTransaksiYmd): array
    {
        $tanggal = Carbon::parse($tanggalTransaksiYmd)->format('Ymd');
        $jam = now()->format('His');
        $originalName = (string) ($bukti['name'] ?? '');
        $mime = (string) ($bukti['type'] ?? '');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === '' || ! preg_match('/^[a-z0-9]{1,8}$/', $ext)) {
            $ext = $this->extensionFromMimeType($mime);
        }

        $bukti['name'] = "top_{$tanggal}_{$jam}.{$ext}";

        return $bukti;
    }

    private function extensionFromMimeType(string $mime): string
    {
        $mime = strtolower($mime);

        return match (true) {
            str_contains($mime, 'pdf') => 'pdf',
            str_contains($mime, 'png') => 'png',
            str_contains($mime, 'jpeg') || str_contains($mime, 'jpg') => 'jpg',
            str_contains($mime, 'webp') => 'webp',
            str_contains($mime, 'gif') => 'gif',
            default => 'bin',
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    private function normalizeBukti(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return null;
            }

            return ['name' => 'bukti-transaksi', 'dataUrl' => $trimmed, 'type' => '', 'size' => 0];
        }

        if (is_array($value) && isset($value['dataUrl'])) {
            return [
                'name' => (string) ($value['name'] ?? 'bukti-transaksi'),
                'dataUrl' => (string) $value['dataUrl'],
                'type' => (string) ($value['type'] ?? ''),
                'size' => (int) ($value['size'] ?? 0),
            ];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $bukti
     */
    private function assertBuktiNotTooLarge(array $bukti): void
    {
        $url = (string) ($bukti['dataUrl'] ?? '');
        if (strlen($url) > 500_000) {
            throw ValidationException::withMessages([
                'buktiTransaksi' => ['Berkas bukti terlalu besar. Unggah file yang lebih kecil.'],
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * @return array<string, mixed>
     */
    private function toApiRow(TopupTransaction $t, bool $includeBukti = true): array
    {
        $row = [
            'id' => $t->id,
            'kodeTransaksi' => $t->kode_transaksi ?? '',
            'uid' => $t->student_uid,
            'nis' => (string) (Student::query()->where('uid', $t->student_uid)->value('no_induk') ?? ''),
            'namaSiswa' => $t->student_name ?? '',
            'nominal' => (int) $t->nominal,
            'tanggalTransaksi' => $t->tanggal_transaksi?->toDateString(),
            'status' => $t->status,
            'channelPembayaran' => $t->channel_pembayaran,
            'petugasVerifikator' => $t->petugas_verifikator,
            'kodeReferensi' => $t->kode_referensi,
            'catatanKeamanan' => $t->catatan_keamanan,
            'createdAt' => $t->created_at?->toIso8601String(),
        ];

        $row['buktiTransaksi'] = $includeBukti ? $t->bukti_transaksi : null;

        return $row;
    }
}
