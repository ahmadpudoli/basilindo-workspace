<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSIONS = ['view_hris_payroll', 'manage_hris_payroll'];

    public function up(): void
    {
        Schema::connection('hris')->create('payroll_periods', function (Blueprint $table): void {
            $table->string('id', 26)->primary();
            $table->unsignedBigInteger('company_id');
            $table->string('name', 120);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('late_overtime_policy', 24)->default('carry_forward');
            $table->string('status', 16)->default('open');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('reopened_by')->nullable();
            $table->timestamp('reopened_at')->nullable();
            $table->text('reopen_reason')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'start_date', 'end_date']);
            $table->index(['company_id', 'status']);
        });

        Schema::connection('hris')->create('payroll_overtime_entries', function (Blueprint $table): void {
            $table->string('id', 26)->primary();
            $table->string('payroll_period_id', 26);
            $table->string('overtime_request_entry_id', 26)->unique();
            $table->string('overtime_request_id', 26);
            $table->string('employee_id', 26);
            $table->unsignedBigInteger('company_id');
            $table->date('work_date');
            $table->unsignedInteger('duration_minutes');
            $table->unsignedBigInteger('recorded_by');
            $table->timestamp('recorded_at');
            $table->timestamps();
            $table->foreign('payroll_period_id')->references('id')->on('payroll_periods');
            $table->index(['payroll_period_id', 'work_date']);
            $table->index(['company_id', 'employee_id', 'work_date']);
        });

        Schema::connection('hris')->create('payroll_events', function (Blueprint $table): void {
            $table->id();
            $table->string('payroll_period_id', 26)->index();
            $table->string('event', 40);
            $table->unsignedBigInteger('actor_id');
            $table->text('reason')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['payroll_period_id', 'created_at']);
            $table->foreign('payroll_period_id')->references('id')->on('payroll_periods');
        });

        $this->provisionPermissions();
    }

    private function provisionPermissions(): void
    {
        if (! Schema::connection('core')->hasTable('permissions')) return;

        $db = DB::connection('core');
        $now = now();
        foreach (self::PERMISSIONS as $permission) {
            $db->table('permissions')->insertOrIgnore([
                'name' => $permission,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (! Schema::connection('core')->hasTable('roles') || ! Schema::connection('core')->hasTable('role_has_permissions')) return;

        $permissionIds = $db->table('permissions')->where('guard_name', 'web')->whereIn('name', self::PERMISSIONS)->pluck('id');
        $roleIds = $db->table('roles')->where('guard_name', 'web')->whereIn('name', ['super_admin', 'finance_admin'])->pluck('id');
        foreach ($roleIds as $roleId) {
            foreach ($permissionIds as $permissionId) {
                $db->table('role_has_permissions')->updateOrInsert(['permission_id' => $permissionId, 'role_id' => $roleId], []);
            }
        }

        if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::connection('hris')->dropIfExists('payroll_events');
        Schema::connection('hris')->dropIfExists('payroll_overtime_entries');
        Schema::connection('hris')->dropIfExists('payroll_periods');
        // Permission rows and assignments are retained on rollback for operator review.
    }
};
