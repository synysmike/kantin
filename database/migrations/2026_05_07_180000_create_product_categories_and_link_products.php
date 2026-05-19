<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('format_kode_faktur', 255);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('product_category_id')
                ->nullable()
                ->after('harga_beli')
                ->constrained('product_categories')
                ->restrictOnDelete();
        });

        if (Schema::hasColumn('products', 'kategori')) {
            $this->backfillCategoriesFromLegacyKategori();
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('kategori');
            });
        }

        if (DB::table('product_categories')->count() === 0) {
            DB::table('product_categories')->insert([
                'nama' => 'Lainnya',
                'format_kode_faktur' => 'LNY-{Ymd}-{His}-{rand4}',
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $firstCat = DB::table('product_categories')->value('id');
        if ($firstCat) {
            DB::table('products')->whereNull('product_category_id')->update([
                'product_category_id' => $firstCat,
            ]);
        }
    }

    private function backfillCategoriesFromLegacyKategori(): void
    {
        $names = DB::table('products')
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->pluck('kategori');

        $defaultFormat = 'KAT-{Ymd}-{His}-{rand4}';

        foreach ($names as $nama) {
            $trim = trim((string) $nama);
            if ($trim === '') {
                continue;
            }
            $exists = DB::table('product_categories')->where('nama', $trim)->exists();
            if (! $exists) {
                DB::table('product_categories')->insert([
                    'nama' => $trim,
                    'format_kode_faktur' => $defaultFormat,
                    'aktif' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $fallbackId = DB::table('product_categories')->orderBy('id')->value('id');

        $map = DB::table('product_categories')->pluck('id', 'nama');

        foreach (DB::table('products')->select('id', 'kategori')->cursor() as $row) {
            $k = trim((string) ($row->kategori ?? ''));
            $catId = ($k !== '' && isset($map[$k])) ? $map[$k] : $fallbackId;
            DB::table('products')->where('id', $row->id)->update(['product_category_id' => $catId]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('kategori')->nullable()->after('harga_beli');
        });

        $map = DB::table('product_categories')->pluck('nama', 'id');
        foreach (DB::table('products')->select('id', 'product_category_id')->cursor() as $row) {
            $nama = $map[$row->product_category_id] ?? null;
            DB::table('products')->where('id', $row->id)->update(['kategori' => $nama]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['product_category_id']);
            $table->dropColumn('product_category_id');
        });

        Schema::dropIfExists('product_categories');
    }
};
