<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection('hris');

        // Preserve legacy requests that have not yet received their detail entry.
        $connection->table('overtime_requests')->orderBy('id')->chunk(200, function ($requests) use ($connection): void {
            foreach ($requests as $request) {
                $hasEntries = $connection->table('overtime_request_entries')
                    ->where('overtime_request_id', $request->id)
                    ->exists();

                if ($hasEntries) {
                    continue;
                }

                $connection->table('overtime_request_entries')->insert([
                    'id' => (string) Str::ulid(),
                    'overtime_request_id' => $request->id,
                    'work_date' => $request->work_date,
                    'start_time' => $request->start_time,
                    'end_time' => $request->end_time,
                    'duration_minutes' => $request->duration_minutes,
                    'work_description' => $request->reason ?: 'Pengajuan lembur',
                    'sort_order' => 0,
                    'created_at' => $request->created_at,
                    'updated_at' => $request->updated_at,
                ]);
            }
        });

        $schema = Schema::connection('hris');
        $indexesUsingWorkDate = collect($schema->getIndexes('overtime_requests'))
            ->filter(fn (array $index): bool => in_array('work_date', $index['columns'], true))
            ->pluck('name');

        if ($indexesUsingWorkDate->isNotEmpty()) {
            $schema->table('overtime_requests', function (Blueprint $table) use ($indexesUsingWorkDate): void {
                foreach ($indexesUsingWorkDate as $indexName) {
                    $table->dropIndex($indexName);
                }
            });
        }

        $schema->table('overtime_requests', function (Blueprint $table): void {
            $table->dropColumn(['work_date', 'start_time', 'end_time']);
        });
    }

    public function down(): void
    {
        Schema::connection('hris')->table('overtime_requests', function (Blueprint $table): void {
            $table->date('work_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
        });

        $connection = DB::connection('hris');
        $connection->table('overtime_requests')->orderBy('id')->chunk(200, function ($requests) use ($connection): void {
            foreach ($requests as $request) {
                $entry = $connection->table('overtime_request_entries')
                    ->where('overtime_request_id', $request->id)
                    ->orderBy('sort_order')
                    ->orderBy('work_date')
                    ->first();

                if ($entry) {
                    $connection->table('overtime_requests')->where('id', $request->id)->update([
                        'work_date' => $entry->work_date,
                        'start_time' => $entry->start_time,
                        'end_time' => $entry->end_time,
                    ]);
                }
            }
        });

        $schema = Schema::connection('hris');
        if (! $schema->hasIndex('overtime_requests', ['employee_id', 'work_date'])) {
            $schema->table('overtime_requests', function (Blueprint $table): void {
                $table->index(['employee_id', 'work_date']);
            });
        }
    }
};
