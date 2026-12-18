<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('hris')->hasTable('leave_requests') || Schema::connection('hris')->hasColumn('leave_requests', 'holiday_workday_exception')) {
            return;
        }

        Schema::connection('hris')->table('leave_requests', function (Blueprint $table): void {
            $table->boolean('holiday_workday_exception')->default(false);
        });
    }

    public function down(): void
    {
        if (! Schema::connection('hris')->hasTable('leave_requests') || ! Schema::connection('hris')->hasColumn('leave_requests', 'holiday_workday_exception')) {
            return;
        }

        Schema::connection('hris')->table('leave_requests', function (Blueprint $table): void {
            $table->dropColumn('holiday_workday_exception');
        });
    }
};
