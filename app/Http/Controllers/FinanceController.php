<?php

namespace App\Http\Controllers;

use App\Models\FinanceEntry;
use App\Models\Product;
use App\Models\SaleTransaction;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->requireAdminOrKasir();

        $q = FinanceEntry::query()
            ->with(['createdBy:id,name,username', 'verifiedBy:id,name,username'])
            ->withCount('products')
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id');

        if ($request->filled('year')) {
            $y = (int) $request->query('year');
            if ($y >= 2000 && $y <= 2100) {
                $q->whereYear('tanggal_transaksi', $y);
            }
        }

        $rows = $q->get()->map(fn (FinanceEntry $e) => $this->toApiRow($e));

        return response()->json([
            'ok' => true,
            'data' => $rows,
        ]);
    }

    public function show(FinanceEntry $financeEntry): JsonResponse
    {
        $this->requireAdminOrKasir();

        $financeEntry->load(['createdBy:id,name,username', 'verifiedBy:id,name,username']);
        $financeEntry->loadCount('products');

        $products = Product::query()
            ->where('finance_entry_id', $financeEntry->id)
            ->with('category:id,nama,format_kode_faktur')
            ->orderBy('created_at')
            ->orderBy('nama')
            ->get();

        $productIds = $products->pluck('id')->all();
        $qtySoldMap = $this->qtySoldMapForProducts($productIds);

        $nominal = (int) $financeEntry->nominal;
        $totalTerpakai = 0;
        $runningSisa = $nominal;
        $penggunaan = [];

        foreach ($products as $product) {
            $hargaBeli = (int) $product->harga_beli;
            $stok = (int) $product->stok;
            $qtyTerjual = (int) ($qtySoldMap[$product->id] ?? 0);
            $qtyModal = $stok + $qtyTerjual;
            $nominalPakai = $hargaBeli * $qtyModal;
            $totalTerpakai += $nominalPakai;
            $runningSisa -= $nominalPakai;

            $penggunaan[] = [
                'productId' => $product->id,
                'nama' => $product->nama,
                'noFaktur' => $product->no_faktur ?? '',
                'kategori' => $product->category?->nama ?? '',
                'tanggal' => $product->tanggal_transaksi?->toDateString()
                    ?? $product->created_at?->toDateString()
                    ?? '',
                'hargaBeli' => $hargaBeli,
                'stok' => $stok,
                'qtyTerjual' => $qtyTerjual,
                'qtyModal' => $qtyModal,
                'nominalPakai' => $nominalPakai,
                'sisaSaldo' => $runningSisa,
            ];
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'entry' => $this->toApiRow($financeEntry),
                'penggunaan' => $penggunaan,
                'totalTerpakai' => $totalTerpakai,
                'sisaSaldo' => $nominal - $totalTerpakai,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->requireAdmin();

        $v = $request->validate([
            'nominal' => ['required', 'integer', 'min:1'],
            'konfirmasiNominal' => ['required', 'integer'],
            'sumberDana' => ['required', 'string', 'max:255'],
            'tanggalTransaksi' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'metodeSetor' => ['nullable', 'string', 'max:64'],
            'namaPengirim' => ['nullable', 'string', 'max:191'],
            'noReferensiBank' => ['nullable', 'string', 'max:191'],
            'catatanKeamanan' => ['nullable', 'string', 'max:2000'],
            'bukti' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        if ((int) $v['nominal'] !== (int) $v['konfirmasiNominal']) {
            return response()->json([
                'ok' => false,
                'message' => 'Konfirmasi nominal harus sama dengan nominal dana.',
            ], 422);
        }

        $kode = $this->generateKodeReferensi();

        $path = null;
        $orig = null;
        $mime = null;
        $sha = null;
        if ($request->hasFile('bukti')) {
            $file = $request->file('bukti');
            $orig = $file->getClientOriginalName();
            $mime = $file->getClientMimeType() ?: $file->getMimeType();
            $realPath = $file->getRealPath();
            $sha = ($realPath && is_readable($realPath)) ? hash_file('sha256', $realPath) : null;
            $stored = $file->store('finance_proofs', 'local');
            $path = $stored;
        }

        /** @var User $user */
        $user = Auth::user();

        $entry = FinanceEntry::query()->create([
            'kode_referensi' => $kode,
            'nominal' => (int) $v['nominal'],
            'sumber_dana' => trim($v['sumberDana']),
            'keterangan' => trim((string) ($v['keterangan'] ?? '')) ?: null,
            'tanggal_transaksi' => $v['tanggalTransaksi'],
            'metode_setor' => trim((string) ($v['metodeSetor'] ?? '')) ?: null,
            'nama_pengirim' => trim((string) ($v['namaPengirim'] ?? '')) ?: null,
            'no_referensi_bank' => trim((string) ($v['noReferensiBank'] ?? '')) ?: null,
            'bukti_path' => $path,
            'bukti_original_name' => $orig,
            'bukti_mime' => $mime,
            'bukti_sha256' => $sha,
            'ip_pencatat' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 2000, ''),
            'catatan_keamanan' => trim((string) ($v['catatanKeamanan'] ?? '')) ?: null,
            'created_by_user_id' => $user->id,
            'verified_by_user_id' => null,
            'verified_at' => null,
        ]);

        $entry->load(['createdBy:id,name,username', 'verifiedBy:id,name,username']);
        $entry->loadCount('products');

        ActivityLogger::info('finance.create', "Pencatatan dana {$entry->kode_referensi} Rp ".number_format((int) $entry->nominal, 0, ',', '.'), [
            'financeId' => $entry->id,
        ], $request, $user);

        return response()->json([
            'ok' => true,
            'message' => 'Pencatatan dana berhasil.',
            'data' => $this->toApiRow($entry),
        ]);
    }

    public function verify(FinanceEntry $financeEntry): JsonResponse
    {
        $this->requireAdmin();

        if ($financeEntry->verified_at !== null) {
            return response()->json([
                'ok' => false,
                'message' => 'Entri ini sudah diverifikasi.',
            ], 422);
        }

        /** @var User $user */
        $user = Auth::user();

        $financeEntry->verified_by_user_id = $user->id;
        $financeEntry->verified_at = now();
        $financeEntry->save();

        $financeEntry->load(['createdBy:id,name,username', 'verifiedBy:id,name,username']);
        $financeEntry->loadCount('products');

        ActivityLogger::info('finance.verify', "Verifikasi dana {$financeEntry->kode_referensi}", [
            'financeId' => $financeEntry->id,
        ], request(), $user);

        return response()->json([
            'ok' => true,
            'message' => 'Verifikasi dicatat.',
            'data' => $this->toApiRow($financeEntry->fresh()),
        ]);
    }

    public function downloadBukti(FinanceEntry $financeEntry): StreamedResponse|JsonResponse
    {
        $this->requireAdmin();

        if (! $financeEntry->bukti_path) {
            return response()->json([
                'ok' => false,
                'message' => 'Tidak ada berkas bukti.',
            ], 404);
        }

        if (! Storage::disk('local')->exists($financeEntry->bukti_path)) {
            return response()->json([
                'ok' => false,
                'message' => 'Berkas bukti tidak ditemukan di server.',
            ], 404);
        }

        $downloadName = $financeEntry->bukti_original_name ?: 'bukti-'.$financeEntry->kode_referensi;

        return Storage::disk('local')->download($financeEntry->bukti_path, $downloadName, [
            'Content-Type' => $financeEntry->bukti_mime ?: 'application/octet-stream',
        ]);
    }

    /**
     * @param  list<string>  $productIds
     * @return array<string, int>
     */
    private function qtySoldMapForProducts(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $map = array_fill_keys($productIds, 0);

        SaleTransaction::query()
            ->select(['items'])
            ->orderBy('occurred_at')
            ->chunk(200, function ($sales) use (&$map) {
                foreach ($sales as $sale) {
                    if (! is_array($sale->items)) {
                        continue;
                    }
                    foreach ($sale->items as $item) {
                        $productId = (string) ($item['productId'] ?? '');
                        if ($productId !== '' && array_key_exists($productId, $map)) {
                            $map[$productId] += max(0, (int) ($item['qty'] ?? 0));
                        }
                    }
                }
            });

        return $map;
    }

    private function generateKodeReferensi(): string
    {
        do {
            $kode = 'FIN-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (FinanceEntry::query()->where('kode_referensi', $kode)->exists());

        return $kode;
    }

    private function requireAdminOrKasir(): User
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

    private function requireAdmin(): User
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Silakan login ulang.',
            ], 401));
        }
        if (! $user->hasRole('admin')) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Akses ditolak.',
            ], 403));
        }

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function toApiRow(FinanceEntry $e): array
    {
        return [
            'id' => $e->id,
            'kodeReferensi' => $e->kode_referensi,
            'nominal' => (int) $e->nominal,
            'sumberDana' => $e->sumber_dana,
            'keterangan' => $e->keterangan ?? '',
            'tanggalTransaksi' => $e->tanggal_transaksi->toDateString(),
            'metodeSetor' => $e->metode_setor ?? '',
            'namaPengirim' => $e->nama_pengirim ?? '',
            'noReferensiBank' => $e->no_referensi_bank ?? '',
            'hasBukti' => (bool) $e->bukti_path,
            'buktiSha256' => $e->bukti_sha256 ?? '',
            'ipPencatat' => $e->ip_pencatat ?? '',
            'catatanKeamanan' => $e->catatan_keamanan ?? '',
            'createdByNama' => $e->createdBy?->name ?? '',
            'createdByUsername' => $e->createdBy?->username ?? '',
            'verifiedAt' => $e->verified_at?->toIso8601String(),
            'verifiedByNama' => $e->verifiedBy?->name ?? '',
            'produkTerkait' => (int) ($e->products_count ?? 0),
        ];
    }
}
