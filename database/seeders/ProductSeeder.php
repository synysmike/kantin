<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $catId = fn (string $nama) => ProductCategory::query()->where('nama', $nama)->value('id')
            ?? ProductCategory::query()->orderBy('id')->value('id');

        $rows = [
            [
                'id' => 'PRD-001',
                'sku' => '8990000000001',
                'nama' => 'Nasi Goreng',
                'harga' => 15000,
                'harga_beli' => 11000,
                'kategori_nama' => 'Makanan',
                'no_faktur' => 'FKT-PRD-001',
                'tanggal_transaksi' => '2026-04-01',
                'supplier' => 'CV Pangan Sejahtera',
                'stok' => 50,
                'aktif' => true,
            ],
            [
                'id' => 'PRD-002',
                'sku' => '8990000000002',
                'nama' => 'Es Teh Manis',
                'harga' => 5000,
                'harga_beli' => 3200,
                'kategori_nama' => 'Minuman',
                'no_faktur' => 'FKT-PRD-002',
                'tanggal_transaksi' => '2026-04-01',
                'supplier' => 'CV Segar Abadi',
                'stok' => 120,
                'aktif' => true,
            ],
            [
                'id' => 'PRD-003',
                'sku' => '8990000000003',
                'nama' => 'Gorengan',
                'harga' => 2000,
                'harga_beli' => 1200,
                'kategori_nama' => 'Snack',
                'no_faktur' => 'FKT-PRD-003',
                'tanggal_transaksi' => '2026-04-02',
                'supplier' => 'UMKM Jajan Nusantara',
                'stok' => 200,
                'aktif' => true,
            ],
            [
                'id' => 'PRD-004',
                'sku' => '8990000000004',
                'nama' => 'Ayam Bakar',
                'harga' => 20000,
                'harga_beli' => 15000,
                'kategori_nama' => 'Makanan',
                'no_faktur' => 'FKT-PRD-004',
                'tanggal_transaksi' => '2026-04-02',
                'supplier' => 'PT Protein Prima',
                'stok' => 40,
                'aktif' => true,
            ],
        ];

        foreach ($rows as $row) {
            $namaKat = $row['kategori_nama'];
            unset($row['kategori_nama']);
            $row['product_category_id'] = $catId($namaKat);
            Product::query()->updateOrCreate(
                ['id' => $row['id']],
                [
                    ...$row,
                    'tanggal_transaksi' => Carbon::parse($row['tanggal_transaksi'])->toDateString(),
                ]
            );
        }
    }
}
