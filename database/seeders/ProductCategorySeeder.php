<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class ProductCategorySeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['nama' => 'Makanan', 'format_kode_faktur' => 'MKN'],
            ['nama' => 'Minuman', 'format_kode_faktur' => 'MNM'],
            ['nama' => 'Snack', 'format_kode_faktur' => 'SNK'],
            ['nama' => 'Lainnya', 'format_kode_faktur' => 'LNY'],
        ];

        foreach ($defaults as $row) {
            ProductCategory::query()->firstOrCreate(
                ['nama' => $row['nama']],
                [
                    'format_kode_faktur' => $row['format_kode_faktur'],
                    'aktif' => true,
                ]
            );
        }
    }
}
