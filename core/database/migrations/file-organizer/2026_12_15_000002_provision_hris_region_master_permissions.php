<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('core')->hasTable('permissions')) return;

        $db = DB::connection('core');
        foreach (['view_hris_regions', 'manage_hris_regions'] as $name) {
            $db->table('permissions')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['updated_at' => now(), 'created_at' => now()],
            );
        }

        if (Schema::connection('core')->hasTable('roles') && Schema::connection('core')->hasTable('role_has_permissions')) {
            $permissionIds = $db->table('permissions')->where('guard_name', 'web')->whereIn('name', ['view_hris_regions', 'manage_hris_regions'])->pluck('id');
            $roleIds = $db->table('roles')->where('guard_name', 'web')->whereIn('name', ['super_admin', 'admin'])->pluck('id');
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
        // Preserve permission catalog and assignments during rollback.
    }
};
