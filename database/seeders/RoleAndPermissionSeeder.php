<?php

namespace Database\Seeders;

use App\Support\RbacInstaller;
use Illuminate\Database\Seeder;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        RbacInstaller::install();
    }
}
