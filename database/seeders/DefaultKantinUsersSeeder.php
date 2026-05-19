<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DefaultKantinUsersSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'username' => 'admin.kantin',
                'name' => 'Administrator Kantin',
                'email' => 'admin.kantin@kantin.local',
                'password' => 'Admin#2026',
                'role' => 'admin',
                'student_uid' => null,
            ],
            [
                'username' => 'kasir.utama',
                'name' => 'Kasir Utama',
                'email' => 'kasir.utama@kantin.local',
                'password' => 'Kasir#2026',
                'role' => 'kasir',
                'student_uid' => null,
            ],
            [
                'username' => 'wali.siswa',
                'name' => 'Wali Murid',
                'email' => 'wali.siswa@kantin.local',
                'password' => 'Wali#2026',
                'role' => 'wali',
                'student_uid' => '1099283',
            ],
        ];

        foreach ($users as $item) {
            $roleName = $item['role'];
            $user = User::query()->updateOrCreate(
                ['username' => $item['username']],
                [
                    'name' => $item['name'],
                    'email' => $item['email'],
                    'password' => Hash::make($item['password']),
                    'student_uid' => $item['student_uid'],
                ]
            );
            if (in_array($roleName, ['admin', 'kasir', 'wali'], true)) {
                $user->syncRoles([$roleName]);
            }
        }
    }
}
