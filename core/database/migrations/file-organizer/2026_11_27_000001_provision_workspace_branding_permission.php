<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection('core');
        $db->table('permissions')->updateOrInsert(['name' => 'manage_workspace_branding', 'guard_name' => 'web'], ['created_at' => now(), 'updated_at' => now()]);
        $permissionId = $db->table('permissions')->where(['name' => 'manage_workspace_branding', 'guard_name' => 'web'])->value('id');
        $roleIds = $db->table('roles')->whereIn('name', ['super_admin', 'admin'])->where('guard_name', 'web')->pluck('id');
        foreach ($roleIds as $roleId) {
            $db->table('role_has_permissions')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep permission assignments to avoid revoking live access.
    }
};
