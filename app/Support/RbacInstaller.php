<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class RbacInstaller
{
    public static function install(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $clusters = config('kantin_permissions.clusters', []);
        foreach ($clusters as $names) {
            foreach ($names as $name) {
                Permission::findOrCreate($name, 'web');
            }
        }

        $roleMap = config('kantin_permissions.roles', []);
        $allNames = Permission::query()->where('guard_name', 'web')->pluck('name')->all();

        foreach ($roleMap as $roleName => $permSpec) {
            $role = Role::findOrCreate($roleName, 'web');
            if ($permSpec === '*') {
                $role->syncPermissions($allNames);

                continue;
            }
            if (is_array($permSpec)) {
                $role->syncPermissions($permSpec);
            }
        }
    }

    /**
     * Satu kali: salin kolom legacy `users.role` ke Spatie, lalu hapus kolom.
     */
    public static function migrateLegacyUserRoleColumn(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return;
        }

        foreach (User::query()->cursor() as $user) {
            $legacy = $user->getRawOriginal('role') ?? null;
            if (is_string($legacy) && in_array($legacy, ['admin', 'kasir', 'wali'], true)) {
                $user->syncRoles([$legacy]);
            }
        }

        Schema::table('users', function ($table) {
            $table->dropColumn('role');
        });
    }
}
