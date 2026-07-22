<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SaleTransaction;
use App\Models\Student;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\StudentDailyLimit;
use App\Support\TransactionCodeGenerator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SaleTransactionController extends Controller
{
    /**
     * Checkout POS: kurangi stok produk, kurangi saldo siswa, catat sale_transactions (pembukuan).
     */
    public function store(Request $request): JsonResponse
    {
        $this->requireKasirOrAdmin();

        $validated = $request->validate([
            'nis' => ['nullable', 'string', 'max:100'],
            'uid' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.productId' => ['required', 'string', 'max:64'],
            'items.*.qty' => ['sometimes', 'integer', 'min:1'],
        ]);

        $cardCode = trim((string) ($validated['nis'] ?? $validated['uid'] ?? ''));
        if ($cardCode === '') {
            return response()->json([
                'ok' => false,
                'message' => 'NIS kartu wajib diisi (scan QR siswa).',
            ], 422);
        }

        $counts = [];
        foreach ($validated['items'] as $row) {
            $pid = trim((string) ($row['productId'] ?? ''));
            if ($pid === '') {
                continue;
            }
            $qty = isset($row['qty']) ? max(1, (int) $row['qty']) : 1;
            $counts[$pid] = ($counts[$pid] ?? 0) + $qty;
        }

        if ($counts === []) {
            return response()->json([
                'ok' => false,
                'message' => 'Item keranjang tidak valid.',
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($cardCode, $counts) {
                $student = \App\Support\StudentCardLookup::find($cardCode, true);
                if (! $student) {
                    throw new \RuntimeException('NIS / kartu tidak dikenal.');
                }

                $productIds = array_keys($counts);
                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($products->count() !== count($productIds)) {
                    throw new \RuntimeException('Ada produk yang tidak ditemukan.');
                }

                $total = 0;
                $saleItems = [];

                foreach ($counts as $productId => $qty) {
                    /** @var Product $product */
                    $product = $products->get($productId);
                    if (! $product->aktif) {
                        throw new \RuntimeException('Produk '.$product->nama.' tidak aktif.');
                    }
                    if ($product->stok < $qty) {
                        throw new \RuntimeException('Stok produk '.$product->nama.' tidak mencukupi.');
                    }
                    $lineTotal = $product->harga * $qty;
                    $total += $lineTotal;
                    $saleItems[] = [
                        'productId' => $product->id,
                        'nama' => $product->nama,
                        'harga' => (int) $product->harga,
                        'hargaBeli' => (int) $product->harga_beli,
                        'qty' => $qty,
                    ];
                }

                if ($student->saldo < $total) {
                    throw new \RuntimeException('Saldo tidak cukup.');
                }

                StudentDailyLimit::assertCheckoutWithinLimit($student, $total);

                foreach ($counts as $productId => $qty) {
                    $products->get($productId)->decrement('stok', $qty);
                }

                $student->decrement('saldo', $total);

                $occurredAt = now();
                $sale = SaleTransaction::query()->create([
                    'kode_transaksi' => TransactionCodeGenerator::next(
                        TransactionCodeGenerator::PREFIX_POS,
                        'sale_transactions',
                        $occurredAt
                    ),
                    'student_uid' => $student->uid,
                    'student_name' => $student->nama,
                    'nominal' => $total,
                    'occurred_at' => $occurredAt,
                    'items' => $saleItems,
                ]);

                return [
                    'student' => $student->fresh(),
                    'nominal' => $total,
                    'saleId' => $sale->id,
                    'kodeTransaksi' => $sale->kode_transaksi,
                ];
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $student = $result['student'];
        $nominal = (int) $result['nominal'];
        $kode = (string) ($result['kodeTransaksi'] ?? '');

        ActivityLogger::info(
            'pos.checkout',
            "Checkout POS {$kode} · NIS ".($student->no_induk ?: $student->uid)." · Rp ".number_format($nominal, 0, ',', '.'),
            [
                'saleId' => (int) ($result['saleId'] ?? 0),
                'uid' => $student->uid,
                'nis' => $student->no_induk,
                'nominal' => $nominal,
                'kodeTransaksi' => $kode,
            ],
            $request
        );

        return response()->json([
            'ok' => true,
            'message' => 'Pembayaran berhasil.',
            'data' => [
                'id' => (int) ($result['saleId'] ?? 0),
                'uid' => $student->uid,
                'nis' => $student->no_induk ?? '',
                'namaSiswa' => $student->nama,
                'saldo' => (int) $student->saldo,
                'nominal' => $nominal,
                'kodeTransaksi' => $kode,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function toSummaryRow(SaleTransaction $t): array
    {
        $itemCount = 0;
        if (is_array($t->items)) {
            foreach ($t->items as $i) {
                if (! is_array($i)) {
                    continue;
                }
                $itemCount += max(1, (int) ($i['qty'] ?? 1));
            }
        }

        return [
            'id' => $t->id,
            'kodeTransaksi' => $t->kode_transaksi ?? '',
            'tanggal' => $t->occurred_at->toIso8601String(),
            'uid' => $t->student_uid ?? '',
            'nis' => $this->nisForUid($t->student_uid),
            'namaSiswa' => $t->student_name ?? '',
            'nominal' => (int) $t->nominal,
            'itemCount' => $itemCount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toDetailRow(SaleTransaction $t): array
    {
        $items = [];
        if (is_array($t->items)) {
            foreach ($t->items as $i) {
                if (! is_array($i)) {
                    continue;
                }
                $qty = max(1, (int) ($i['qty'] ?? 1));
                $harga = (int) ($i['harga'] ?? 0);
                $items[] = [
                    'nama' => (string) ($i['nama'] ?? ''),
                    'qty' => $qty,
                    'harga' => $harga,
                    'subtotal' => $harga * $qty,
                ];
            }
        }

        return [
            'id' => $t->id,
            'kodeTransaksi' => $t->kode_transaksi ?? '',
            'tanggal' => $t->occurred_at->toIso8601String(),
            'uid' => $t->student_uid ?? '',
            'nis' => $this->nisForUid($t->student_uid),
            'namaSiswa' => $t->student_name ?? '',
            'nominal' => (int) $t->nominal,
            'items' => $items,
        ];
    }

    private function nisForUid(?string $uid): string
    {
        $uid = trim((string) $uid);
        if ($uid === '') {
            return '';
        }

        return (string) (Student::query()->where('uid', $uid)->value('no_induk') ?? '');
    }

    public function show(SaleTransaction $saleTransaction): JsonResponse
    {
        $user = $this->requireSaleReader();

        if ($user->hasRole('wali')) {
            $linkedUid = trim((string) ($user->student_uid ?? ''));
            if ($linkedUid === '' || $saleTransaction->student_uid !== $linkedUid) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Anda hanya dapat melihat belanja siswa yang tertaut pada akun ini.',
                ], 403);
            }
        } elseif (! $user->hasAnyRole(['admin', 'kasir'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        return response()->json([
            'ok' => true,
            'data' => $this->toDetailRow($saleTransaction),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $this->requireSaleReader();

        if ($request->filled('recent')) {
            $this->requireKasirOrAdmin();
            $limit = min(100, max(1, (int) $request->query('recent', 50)));

            $txs = SaleTransaction::query()
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->limit($limit)
                ->get();

            return response()->json([
                'ok' => true,
                'data' => $txs->map(fn (SaleTransaction $t) => $this->toSummaryRow($t))->all(),
            ]);
        }

        if ($request->filled('year')) {
            $year = (int) $request->query('year');
            if ($year < 2000 || $year > 2100) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Parameter tahun tidak valid.',
                ], 422);
            }

            $user = $this->requireSaleReader();

            $txQuery = SaleTransaction::query()->whereYear('occurred_at', $year);
            if ($user->hasRole('wali')) {
                $linkedUid = trim((string) ($user->student_uid ?? ''));
                if ($linkedUid === '') {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Akun wali belum ditautkan ke kartu siswa.',
                    ], 422);
                }
                $txQuery->where('student_uid', $linkedUid);
            }

            $txs = $txQuery->orderByDesc('occurred_at')->get();

            $mapped = $txs->map(fn (SaleTransaction $t) => $this->toSummaryRow($t));

            $yearsQuery = SaleTransaction::query();
            if ($user->hasRole('wali')) {
                $yearsQuery->where('student_uid', trim((string) ($user->student_uid ?? '')));
            }
            $years = $yearsQuery
                ->selectRaw('YEAR(occurred_at) as y')
                ->distinct()
                ->pluck('y')
                ->filter()
                ->push((int) now()->format('Y'))
                ->unique()
                ->sortDesc()
                ->values()
                ->map(fn ($y) => (int) $y)
                ->all();

            return response()->json([
                'ok' => true,
                'data' => [
                    'year' => $year,
                    'totalNominal' => (int) $txs->sum('nominal'),
                    'totalTransaksi' => $txs->count(),
                    'transaksi' => $mapped->all(),
                    'years' => $years,
                ],
            ]);
        }

        $user = $this->requireSaleReader();

        if ($user->hasRole('wali')) {
            $linkedUid = trim((string) ($user->student_uid ?? ''));
            $count = $linkedUid === ''
                ? 0
                : SaleTransaction::query()->where('student_uid', $linkedUid)->count();

            return response()->json([
                'ok' => true,
                'data' => [
                    'count' => $count,
                ],
            ]);
        }

        $this->requireKasirOrAdmin();

        $count = SaleTransaction::query()->count();

        return response()->json([
            'ok' => true,
            'data' => [
                'count' => $count,
            ],
        ]);
    }

    private function requireSaleReader(): User
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Silakan login ulang.',
            ], 401));
        }
        if (! $user->hasAnyRole(['admin', 'kasir', 'wali'])) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Akses ditolak.',
            ], 403));
        }

        return $user;
    }

    private function requireKasirOrAdmin(): User
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Silakan login ulang.',
            ], 401));
        }
        if (! $user->hasAnyRole(['admin', 'kasir'])) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Akses ditolak.',
            ], 403));
        }

        return $user;
    }
}
