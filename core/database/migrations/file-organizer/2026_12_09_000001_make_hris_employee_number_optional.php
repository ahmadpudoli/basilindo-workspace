<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('hris')->table('employees', function (Blueprint $table): void {
            $table->string('employee_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::connection('hris')->table('employees')->whereNull('employee_number')->exists()) {
            throw new RuntimeException('Rollback ditahan karena terdapat data karyawan tanpa NIP. Isi NIP yang kosong sebelum rollback.');
        }

        Schema::connection('hris')->table('employees', function (Blueprint $table): void {
            $table->string('employee_number')->nullable(false)->change();
        });
    }
};
