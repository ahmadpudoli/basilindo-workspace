<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'view_epic',
        'view_any_epic',
        'create_epic',
        'update_epic',
        'delete_epic',
    ];

    public function up(): void
    {
        $db = DB::connection('core');
        $schema = Schema::connection('core');
        $tables = config('permission.table_names');
        $columns = config('permission.column_names');
        $permissionsTable = $tables['permissions'] ?? 'permissions';

        if (! $schema->hasTable($permissionsTable)) {
            return;
        }

        $permissionIds = $db->table($permissionsTable)
            ->where('guard_name', 'web')
            ->whereIn('name', self::PERMISSIONS)
            ->pluck('id');

        if ($permissionIds->isEmpty()) {
            return;
        }

        $permissionKey = $columns['permission_pivot_key'] ?? 'permission_id';
        foreach (['role_has_permissions', 'model_has_permissions'] as $pivotName) {
            $pivotTable = $tables[$pivotName] ?? $pivotName;
            if ($schema->hasTable($pivotTable)) {
                $db->table($pivotTable)->whereIn($permissionKey, $permissionIds)->delete();
            }
        }

        $db->table($permissionsTable)->whereIn('id', $permissionIds)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $db = DB::connection('core');
        $permissionsTable = config('permission.table_names.permissions', 'permissions');
        if (! Schema::connection('core')->hasTable($permissionsTable)) {
            return;
        }

        $now = now();
        $rows = array_map(fn (string $name): array => [
            'name' => $name,
            'guard_name' => 'web',
            'created_at' => $now,
            'updated_at' => $now,
        ], self::PERMISSIONS);

        $db->table($permissionsTable)->insertOrIgnore($rows);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        // Removed role and user grants are not restored; the Epic feature was deferred.
    }
};
