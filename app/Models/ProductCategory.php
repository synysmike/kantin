<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ProductCategory extends Model
{
    protected $fillable = [
        'nama',
        'format_kode_faktur',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'product_category_id');
    }

    /** Tiga huruf/angka pertama yang disimpan di master (kolom format_kode_faktur). */
    public function prefixFaktur(): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) $this->format_kode_faktur) ?? '');

        return str_pad(substr($clean, 0, 3), 3, 'X');
    }

    /**
     * Nomor faktur: 3 karakter master + tanggal/jam/sufiks acak (otomatis saat simpan produk).
     */
    public function renderNoFakturCandidate(): string
    {
        $now = now();
        $p = $this->prefixFaktur();

        return $p.'-'.$now->format('Ymd').'-'.$now->format('His').'-'.strtoupper(Str::random(4));
    }

    public function generateUniqueNoFaktur(): string
    {
        do {
            $candidate = $this->renderNoFakturCandidate();
        } while (Product::query()->where('no_faktur', $candidate)->exists());

        return $candidate;
    }
}
