<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $fillable = [
        'uid',
        'nama',
        'saldo',
        'kelas',
        'tanggal_lahir',
        'alamat_rumah',
        'no_induk',
        'jenis_kelamin',
        'nama_wali',
        'no_hp_wali',
        'status_kartu',
        'limit_harian',
        'alergi_makanan',
        'catatan_khusus',
    ];
}
