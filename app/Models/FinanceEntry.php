<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceEntry extends Model
{
    protected $fillable = [
        'kode_referensi',
        'nominal',
        'sumber_dana',
        'keterangan',
        'tanggal_transaksi',
        'metode_setor',
        'nama_pengirim',
        'no_referensi_bank',
        'bukti_path',
        'bukti_original_name',
        'bukti_mime',
        'bukti_sha256',
        'ip_pencatat',
        'user_agent',
        'catatan_keamanan',
        'created_by_user_id',
        'verified_by_user_id',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'tanggal_transaksi' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'finance_entry_id');
    }
}
