<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('hris')->table('claims', function (Blueprint $table): void {
            $table->text('purpose')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::connection('hris')->table('claims')->whereNull('purpose')->update(['purpose' => '']);

        Schema::connection('hris')->table('claims', function (Blueprint $table): void {
            $table->text('purpose')->nullable(false)->change();
        });
    }
};
