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
        $names = ['view_announcements', 'create_announcements', 'update_announcements', 'delete_announcements'];
        foreach ($names as $name) {
            $db->table('permissions')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['created_at' => now(), 'updated_at' => now()],
            );
        }

        if (Schema::connection('core')->hasTable('role_has_permissions')) {
            $permissionIds = $db->table('permissions')->where('guard_name', 'web')->whereIn('name', $names)->pluck('id');
            $roleIds = $db->table('roles')->where('guard_name', 'web')->whereIn('name', ['admin', 'super_admin'])->pluck('id');
            foreach ($roleIds as $roleId) {
                foreach ($permissionIds as $permissionId) {
                    $db->table('role_has_permissions')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep live permission grants intact during rollback.
    }
};
