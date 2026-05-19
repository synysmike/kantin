<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopupTransaction extends Model
{
    public const STATUS_SETUJUI = 'Disetujui';

    public const STATUS_DIPROSES = 'Diproses';

    public const STATUS_DIBATALKAN = 'Dibatalkan';

    protected $fillable = [
        'kode_transaksi',
        'student_uid',
        'student_name',
        'nominal',
        'tanggal_transaksi',
        'status',
        'channel_pembayaran',
        'petugas_verifikator',
        'kode_referensi',
        'bukti_transaksi',
        'catatan_keamanan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transaksi' => 'date',
            'bukti_transaksi' => 'array',
        ];
    }
}
