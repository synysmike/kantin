<?php

use App\Models\User;
use App\Support\RbacInstaller;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        RbacInstaller::install();
        RbacInstaller::migrateLegacyUserRoleColumn();
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function ($table) {
                $table->string('role')->default('kasir')->after('password');
            });
        }

        foreach (User::query()->cursor() as $user) {
            $r = $user->getRoleNames()->first();
            $legacy = (is_string($r) && $r !== '') ? $r : 'kasir';
            User::query()->whereKey($user->id)->update(['role' => $legacy]);
            $user->syncRoles([]);
        }
    }
};
