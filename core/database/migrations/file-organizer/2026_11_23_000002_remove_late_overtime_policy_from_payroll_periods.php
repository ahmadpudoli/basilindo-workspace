<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('hris');

        if ($schema->hasTable('payroll_periods') && $schema->hasColumn('payroll_periods', 'late_overtime_policy')) {
            $schema->table('payroll_periods', function (Blueprint $table): void {
                $table->dropColumn('late_overtime_policy');
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('hris');

        if ($schema->hasTable('payroll_periods') && ! $schema->hasColumn('payroll_periods', 'late_overtime_policy')) {
            $schema->table('payroll_periods', function (Blueprint $table): void {
                $table->string('late_overtime_policy', 24)->default('carry_forward');
            });
        }
    }
};
