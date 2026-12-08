<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('hris')->hasTable('overtime_requests')) {
            return;
        }

        foreach (['submitted_at', 'revision_submitted_at'] as $column) {
            if (! Schema::connection('hris')->hasColumn('overtime_requests', $column)) {
                Schema::connection('hris')->table('overtime_requests', function (Blueprint $table) use ($column): void {
                    $table->timestamp($column)->nullable();
                });
            }
        }

        DB::connection('hris')->table('overtime_requests')
            ->where('status', '!=', 'draft')
            ->whereNull('submitted_at')
            ->update(['submitted_at' => DB::raw('created_at')]);

        if (Schema::connection('hris')->hasTable('approval_events')) {
            DB::connection('hris')->table('approval_events')
                ->selectRaw('request_id, MAX(created_at) AS submitted_at')
                ->where('request_type', 'overtime')
                ->where('action', 'resubmit')
                ->groupBy('request_id')
                ->orderBy('request_id')
                ->chunk(200, function ($events): void {
                    foreach ($events as $event) {
                        DB::connection('hris')->table('overtime_requests')
                            ->where('id', $event->request_id)
                            ->whereNull('revision_submitted_at')
                            ->update(['revision_submitted_at' => $event->submitted_at]);
                    }
                });
        }
    }

    public function down(): void
    {
        // Forward-only to preserve submission timestamps during rollback.
    }
};
