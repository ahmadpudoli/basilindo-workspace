<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('core');
        if (! $schema->hasTable('permissions')) return;

        $db = DB::connection('core');
        $now = now();
        $db->table('permissions')->insertOrIgnore([
            'name' => 'view_hris_payroll_audit_trail',
            'guard_name' => 'web',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (! $schema->hasTable('roles') || ! $schema->hasTable('role_has_permissions')) return;

        $permissionId = $db->table('permissions')
            ->where('name', 'view_hris_payroll_audit_trail')
            ->where('guard_name', 'web')
            ->value('id');
        $roleIds = $db->table('roles')
            ->where('guard_name', 'web')
            ->whereIn('name', ['super_admin', 'finance_admin'])
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            $db->table('role_has_permissions')->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $roleId,
            ]);
        }

        if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        // Retain the permission and grants for operator review on rollback.
    }
};
