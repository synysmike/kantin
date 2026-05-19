<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleTransaction extends Model
{
    protected $fillable = [
        'kode_transaksi',
        'student_uid',
        'student_name',
        'nominal',
        'occurred_at',
        'items',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'items' => 'array',
        ];
    }
}
