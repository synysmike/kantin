<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['uid' => '1099283', 'nama' => 'Aulia Rahma', 'kelas' => '7A', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-03-12', 'nama_wali' => 'Rina', 'no_hp_wali' => '081234567801', 'no_induk' => '20260001', 'saldo' => 50000],
            ['uid' => '1099284', 'nama' => 'Bagas Pratama', 'kelas' => '7B', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2012-07-01', 'nama_wali' => 'Dedi', 'no_hp_wali' => '081234567802', 'no_induk' => '20260002', 'saldo' => 30000],
            ['uid' => '1099285', 'nama' => 'Citra Lestari', 'kelas' => '8A', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2011-01-19', 'nama_wali' => 'Sari', 'no_hp_wali' => '081234567803', 'no_induk' => '20260003', 'saldo' => 40000],
            ['uid' => '1099286', 'nama' => 'Dimas Saputra', 'kelas' => '8B', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2011-11-09', 'nama_wali' => 'Bambang', 'no_hp_wali' => '081234567804', 'no_induk' => '20260004', 'saldo' => 25000],
            ['uid' => '1099287', 'nama' => 'Eka Putri', 'kelas' => '9A', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2010-05-22', 'nama_wali' => 'Yuni', 'no_hp_wali' => '081234567805', 'no_induk' => '20260005', 'saldo' => 45000],
            ['uid' => '1099288', 'nama' => 'Fajar Hidayat', 'kelas' => '9B', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2010-09-30', 'nama_wali' => 'Hadi', 'no_hp_wali' => '081234567806', 'no_induk' => '20260006', 'saldo' => 20000],
            ['uid' => '1099289', 'nama' => 'Gita Maharani', 'kelas' => '7C', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-02-15', 'nama_wali' => 'Rudi', 'no_hp_wali' => '081234567807', 'no_induk' => '20260007', 'saldo' => 35000],
            ['uid' => '1099290', 'nama' => 'Hafiz Maulana', 'kelas' => '8C', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2011-06-10', 'nama_wali' => 'Anita', 'no_hp_wali' => '081234567808', 'no_induk' => '20260008', 'saldo' => 50000],
            ['uid' => '1099291', 'nama' => 'Intan Permata', 'kelas' => '9C', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2010-12-03', 'nama_wali' => 'Wawan', 'no_hp_wali' => '081234567809', 'no_induk' => '20260009', 'saldo' => 15000],
            ['uid' => '1099292', 'nama' => 'Joko Susilo', 'kelas' => '7D', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2012-10-26', 'nama_wali' => 'Nur', 'no_hp_wali' => '081234567810', 'no_induk' => '20260010', 'saldo' => 28000],
        ];

        foreach ($rows as $row) {
            Student::query()->updateOrCreate(
                ['uid' => $row['uid']],
                [
                    'nama' => $row['nama'],
                    'saldo' => $row['saldo'],
                    'kelas' => $row['kelas'],
                    'tanggal_lahir' => $row['tanggal_lahir'],
                    'alamat_rumah' => 'Jl. Melati No. 1',
                    'no_induk' => $row['no_induk'],
                    'jenis_kelamin' => $row['jenis_kelamin'],
                    'nama_wali' => $row['nama_wali'],
                    'no_hp_wali' => $row['no_hp_wali'],
                    'status_kartu' => 'Aktif',
                    'limit_harian' => 30000,
                    'alergi_makanan' => null,
                    'catatan_khusus' => null,
                ]
            );
        }
    }
}
