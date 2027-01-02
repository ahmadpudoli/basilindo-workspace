<?php

use Core\Models\Permission;
use Core\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('core')->hasTable('roles') || ! Schema::connection('core')->hasTable('permissions')) {
            return;
        }

        $permissionNames = [
            'access_project_management',
            'view_company', 'view_any_company',
            'view_project', 'view_any_project', 'create_project', 'update_project', 'delete_project',
            'view_ticket', 'view_any_ticket', 'create_ticket', 'update_ticket', 'delete_ticket',
            'view_note', 'view_any_note', 'create_note', 'update_note', 'delete_note',
            'view_comment', 'view_any_comment', 'create_comment', 'update_comment', 'delete_comment',
        ];

        $permissions = collect($permissionNames)->map(fn (string $name) => Permission::on('core')->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]));

        $role = Role::on('core')->firstOrCreate(['name' => 'project_admin', 'guard_name' => 'web']);
        $role->givePermissionTo($permissions);
    }

    public function down(): void
    {
        // Keep additive role grants on rollback to avoid silently removing access.
    }
};
