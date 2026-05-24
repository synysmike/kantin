<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ProductCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $this->requireKasirOrAdmin();

        $rows = ProductCategory::query()
            ->orderBy('nama')
            ->get()
            ->map(fn (ProductCategory $c) => $this->toApiRow($c));

        return response()->json([
            'ok' => true,
            'data' => $rows,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->requireKasirOrAdmin();

        $v = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'prefixFaktur' => ['required', 'string', 'regex:/^[A-Za-z0-9]{3}$/'],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        $nama = trim($v['nama']);
        if (ProductCategory::query()->whereRaw('LOWER(nama) = ?', [Str::lower($nama)])->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'Nama kategori sudah terdaftar.',
            ], 422);
        }

        $prefix = strtoupper($v['prefixFaktur']);

        $cat = ProductCategory::query()->create([
            'nama' => $nama,
            'format_kode_faktur' => $prefix,
            'aktif' => (bool) ($v['aktif'] ?? true),
        ]);

        ActivityLogger::info('category.create', "Kategori baru: {$cat->nama}", ['categoryId' => $cat->id], $request);

        return response()->json([
            'ok' => true,
            'message' => 'Kategori berhasil disimpan.',
            'data' => $this->toApiRow($cat),
        ]);
    }

    public function update(Request $request, ProductCategory $productCategory): JsonResponse
    {
        $this->requireKasirOrAdmin();

        $v = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'prefixFaktur' => ['required', 'string', 'regex:/^[A-Za-z0-9]{3}$/'],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        $nama = trim($v['nama']);
        $dup = ProductCategory::query()
            ->where('id', '!=', $productCategory->id)
            ->whereRaw('LOWER(nama) = ?', [Str::lower($nama)])
            ->exists();
        if ($dup) {
            return response()->json([
                'ok' => false,
                'message' => 'Nama kategori sudah dipakai.',
            ], 422);
        }

        $productCategory->nama = $nama;
        $productCategory->format_kode_faktur = strtoupper($v['prefixFaktur']);
        $productCategory->aktif = (bool) ($v['aktif'] ?? $productCategory->aktif);
        $productCategory->save();

        ActivityLogger::info('category.update', "Ubah kategori: {$productCategory->nama}", [
            'categoryId' => $productCategory->id,
        ], $request);

        return response()->json([
            'ok' => true,
            'message' => 'Kategori diperbarui.',
            'data' => $this->toApiRow($productCategory->fresh()),
        ]);
    }

    public function destroy(ProductCategory $productCategory): JsonResponse
    {
        $this->requireKasirOrAdmin();

        if (Product::query()->where('product_category_id', $productCategory->id)->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'Kategori masih dipakai oleh produk. Ubah kategori produk terlebih dahulu.',
            ], 422);
        }

        $nama = $productCategory->nama;
        $productCategory->delete();

        ActivityLogger::info('category.delete', "Hapus kategori: {$nama}");

        return response()->json([
            'ok' => true,
            'message' => 'Kategori dihapus.',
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

    /**
     * @return array<string, mixed>
     */
    private function toApiRow(ProductCategory $c): array
    {
        return [
            'id' => $c->id,
            'nama' => $c->nama,
            'prefixFaktur' => $c->prefixFaktur(),
            'aktif' => (bool) $c->aktif,
        ];
    }
}
