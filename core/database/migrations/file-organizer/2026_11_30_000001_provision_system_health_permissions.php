<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('core')->hasTable('permissions') || ! Schema::connection('core')->hasTable('roles')) {
            return;
        }

        $db = DB::connection('core');
        $permissions = ['view_system_health', 'test_system_connections'];
        foreach ($permissions as $name) {
            $db->table('permissions')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['created_at' => now(), 'updated_at' => now()],
            );
        }

        $permissionIds = $db->table('permissions')->where('guard_name', 'web')->whereIn('name', $permissions)->pluck('id');
        $adminIds = $db->table('roles')->where('guard_name', 'web')->whereIn('name', ['super_admin', 'admin'])->pluck('id');
        if (Schema::connection('core')->hasTable('role_has_permissions')) {
            foreach ($adminIds as $roleId) {
                foreach ($permissionIds as $permissionId) {
                    $db->table('role_has_permissions')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep live permission assignments intact during rollback.
    }
};
