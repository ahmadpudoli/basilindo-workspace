<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('hris')->hasColumn('overtime_request_entries', 'end_date')) {
            Schema::connection('hris')->table('overtime_request_entries', function (Blueprint $table): void {
                $table->date('end_date')->nullable();
            });
        }

        DB::connection('hris')->table('overtime_request_entries')->whereNull('end_date')->update(['end_date' => DB::raw('work_date')]);
    }

    public function down(): void
    {
        // Forward-only: retaining end dates prevents data loss after overnight entries are recorded.
    }
};
