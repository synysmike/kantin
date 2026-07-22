<?php

namespace App\Http\Controllers;

use App\Models\FinanceEntry;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\FinanceFundUsage;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $this->requireKasirOrAdmin();

        $products = Product::query()
            ->with(['category', 'financeEntry:id,kode_referensi,sumber_dana'])
            ->orderBy('nama')
            ->get()
            ->map(fn (Product $p) => $this->toApiRow($p));

        return response()->json([
            'ok' => true,
            'data' => $products,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->requireKasirOrAdmin();

        $v = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9\-_.]+$/'],
            'harga' => ['required', 'integer', 'min:1'],
            'hargaBeli' => ['required', 'integer', 'min:1'],
            'categoryId' => ['required', 'integer', 'exists:product_categories,id'],
            'tanggalTransaksi' => ['nullable', 'date'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'stokAwal' => ['required', 'integer', 'min:1'],
            'aktif' => ['sometimes', 'boolean'],
            'financeEntryId' => ['required', 'integer', 'exists:finance_entries,id'],
        ]);

        $category = ProductCategory::query()->whereKey((int) $v['categoryId'])->first();
        if (! $category || ! $category->aktif) {
            return response()->json([
                'ok' => false,
                'message' => 'Kategori tidak valid atau nonaktif.',
            ], 422);
        }

        $nama = trim($v['nama']);
        $sku = $this->normalizeSku($v['sku']);
        if ($sku === '') {
            return response()->json([
                'ok' => false,
                'message' => 'SKU / kode barcode wajib diisi.',
            ], 422);
        }
        if ($this->skuTaken($sku)) {
            return response()->json([
                'ok' => false,
                'message' => 'SKU sudah dipakai produk lain.',
            ], 422);
        }
        if (Product::query()->whereRaw('LOWER(nama) = ?', [Str::lower($nama)])->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'Nama produk sudah terdaftar.',
            ], 422);
        }

        $id = 'PRD-'.bin2hex(random_bytes(4)).'-'.time();
        $financeEntryId = (int) $v['financeEntryId'];
        $hargaBeli = (int) $v['hargaBeli'];
        $stok = (int) $v['stokAwal'];

        $financeEntry = FinanceEntry::query()->find($financeEntryId);
        if (! $financeEntry) {
            return response()->json([
                'ok' => false,
                'message' => 'Sumber modal / entri keuangan tidak ditemukan.',
            ], 422);
        }

        try {
            FinanceFundUsage::assertEnoughBalance($financeEntry, $hargaBeli, $stok);
        } catch (\RuntimeException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $product = Product::query()->create([
            'id' => $id,
            'nama' => $nama,
            'sku' => $sku,
            'harga' => (int) $v['harga'],
            'harga_beli' => $hargaBeli,
            'product_category_id' => $category->id,
            'finance_entry_id' => $financeEntryId,
            'no_faktur' => $category->generateUniqueNoFaktur(),
            'tanggal_transaksi' => isset($v['tanggalTransaksi'])
                ? Carbon::parse($v['tanggalTransaksi'])->toDateString()
                : null,
            'supplier' => trim((string) ($v['supplier'] ?? '')) ?: null,
            'stok' => $stok,
            'aktif' => (bool) ($v['aktif'] ?? true),
        ]);

        $product->load(['category', 'financeEntry:id,kode_referensi,sumber_dana']);

        $modalPakai = $hargaBeli * $stok;
        ActivityLogger::info(
            'product.create',
            "Produk baru: {$product->nama} ({$product->id}) · modal Rp ".number_format($modalPakai, 0, ',', '.')." dari {$financeEntry->kode_referensi}",
            [
                'productId' => $product->id,
                'financeEntryId' => $financeEntryId,
                'modalPakai' => $modalPakai,
                'stok' => $stok,
            ],
            $request
        );

        return response()->json([
            'ok' => true,
            'message' => 'Produk berhasil disimpan. Pembukuan mencatat pemakaian sumber dana Rp '.number_format($modalPakai, 0, ',', '.').'.',
            'data' => $this->toApiRow($product),
        ]);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $this->requireKasirOrAdmin();

        $v = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9\-_.]+$/'],
            'harga' => ['required', 'integer', 'min:1'],
            'hargaBeli' => ['required', 'integer', 'min:1'],
            'categoryId' => ['required', 'integer', 'exists:product_categories,id'],
            'tanggalTransaksi' => ['nullable', 'date'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'stokAwal' => ['required', 'integer', 'min:1'],
            'aktif' => ['sometimes', 'boolean'],
            'financeEntryId' => ['required', 'integer', 'exists:finance_entries,id'],
        ]);

        $category = ProductCategory::query()->whereKey((int) $v['categoryId'])->first();
        if (! $category || ! $category->aktif) {
            return response()->json([
                'ok' => false,
                'message' => 'Kategori tidak valid atau nonaktif.',
            ], 422);
        }

        $nama = trim($v['nama']);
        $sku = $this->normalizeSku($v['sku']);
        if ($sku === '') {
            return response()->json([
                'ok' => false,
                'message' => 'SKU / kode barcode wajib diisi.',
            ], 422);
        }
        if ($this->skuTaken($sku, $product->id)) {
            return response()->json([
                'ok' => false,
                'message' => 'SKU sudah dipakai produk lain.',
            ], 422);
        }
        $dup = Product::query()
            ->where('id', '!=', $product->id)
            ->whereRaw('LOWER(nama) = ?', [Str::lower($nama)])
            ->exists();
        if ($dup) {
            return response()->json([
                'ok' => false,
                'message' => 'Nama produk sudah dipakai.',
            ], 422);
        }

        $financeEntryId = (int) $v['financeEntryId'];
        $hargaBeli = (int) $v['hargaBeli'];
        $stok = (int) $v['stokAwal'];

        $financeEntry = FinanceEntry::query()->find($financeEntryId);
        if (! $financeEntry) {
            return response()->json([
                'ok' => false,
                'message' => 'Sumber modal / entri keuangan tidak ditemukan.',
            ], 422);
        }

        try {
            $soldMap = FinanceFundUsage::qtySoldMapForProducts([$product->id]);
            $qtyModal = $stok + (int) ($soldMap[$product->id] ?? 0);
            FinanceFundUsage::assertEnoughBalance($financeEntry, $hargaBeli, $qtyModal, $product->id);
        } catch (\RuntimeException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $product->nama = $nama;
        $product->sku = $sku;
        $product->harga = (int) $v['harga'];
        $product->harga_beli = $hargaBeli;
        $product->product_category_id = $category->id;
        $product->finance_entry_id = $financeEntryId;
        if ($product->no_faktur === null || $product->no_faktur === '') {
            $product->no_faktur = $category->generateUniqueNoFaktur();
        }
        $product->tanggal_transaksi = isset($v['tanggalTransaksi'])
            ? Carbon::parse($v['tanggalTransaksi'])->toDateString()
            : null;
        $product->supplier = trim((string) ($v['supplier'] ?? '')) ?: null;
        $product->stok = $stok;
        $product->aktif = (bool) ($v['aktif'] ?? $product->aktif);
        $product->save();

        $product->load(['category', 'financeEntry:id,kode_referensi,sumber_dana']);

        $modalPakai = $hargaBeli * $stok;
        ActivityLogger::info(
            'product.update',
            "Ubah produk: {$product->nama} ({$product->id}) · modal Rp ".number_format($modalPakai, 0, ',', '.')." dari {$financeEntry->kode_referensi}",
            [
                'productId' => $product->id,
                'financeEntryId' => $financeEntryId,
                'modalPakai' => $modalPakai,
                'stok' => $stok,
            ],
            $request
        );

        return response()->json([
            'ok' => true,
            'message' => 'Produk berhasil diperbarui. Pembukuan menyinkronkan pemakaian sumber dana.',
            'data' => $this->toApiRow($product->fresh(['category', 'financeEntry:id,kode_referensi,sumber_dana'])),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->requireKasirOrAdmin();
        $nama = $product->nama;
        $id = $product->id;
        $product->delete();

        ActivityLogger::info('product.delete', "Hapus produk: {$nama} ({$id})", ['productId' => $id]);

        return response()->json([
            'ok' => true,
            'message' => 'Produk dihapus.',
        ]);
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

    private function normalizeSku(string $sku): string
    {
        return trim($sku);
    }

    private function skuTaken(string $sku, ?string $exceptProductId = null): bool
    {
        $q = Product::query()->where('sku', $sku);
        if ($exceptProductId !== null && $exceptProductId !== '') {
            $q->where('id', '!=', $exceptProductId);
        }

        return $q->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function toApiRow(Product $p): array
    {
        $p->loadMissing(['category', 'financeEntry:id,kode_referensi,sumber_dana']);

        return [
            'id' => $p->id,
            'nama' => $p->nama,
            'sku' => $p->sku ?? '',
            'harga' => (int) $p->harga,
            'hargaBeli' => (int) $p->harga_beli,
            'categoryId' => $p->product_category_id,
            'kategori' => $p->category?->nama ?? '',
            'financeEntryId' => $p->finance_entry_id,
            'financeKodeReferensi' => $p->financeEntry?->kode_referensi ?? '',
            'financeSumberDana' => $p->financeEntry?->sumber_dana ?? '',
            'noFaktur' => $p->no_faktur ?? '',
            'tanggalTransaksi' => $p->tanggal_transaksi?->toDateString() ?? '',
            'supplier' => $p->supplier ?? '',
            'stokAwal' => (int) $p->stok,
            'aktif' => (bool) $p->aktif,
        ];
    }
}
