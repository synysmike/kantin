<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'nama',
        'sku',
        'harga',
        'harga_beli',
        'product_category_id',
        'finance_entry_id',
        'no_faktur',
        'tanggal_transaksi',
        'supplier',
        'stok',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'harga_beli' => 'integer',
            'stok' => 'integer',
            'aktif' => 'boolean',
            'tanggal_transaksi' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function financeEntry(): BelongsTo
    {
        return $this->belongsTo(FinanceEntry::class, 'finance_entry_id');
    }
}
