<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'leave_requests';

    private const LEGACY_INDEX = 'ws_hris_leave_requests_employee_id_start_date_end_date_index';

    public function up(): void
    {
        $schema = Schema::connection('hris');

        if (! $schema->hasTable(self::TABLE)) {
            return;
        }

        if ($schema->hasColumn(self::TABLE, 'start_date') && $schema->hasColumn(self::TABLE, 'end_date')) {
            $hasLegacyDates = DB::connection('hris')->table(self::TABLE)
                ->whereNotNull('start_date')
                ->orWhereNotNull('end_date')
                ->exists();

            if ($hasLegacyDates) {
                throw new RuntimeException('Kolom tanggal legacy masih berisi data. Rekonsiliasi data ke hris_leave_request_dates sebelum menjalankan migration penghapusan kolom.');
            }

            $legacyIndexes = collect($schema->getIndexes(self::TABLE))
                ->filter(fn (array $index): bool => array_map('strtolower', $index['columns'] ?? []) === ['employee_id', 'start_date', 'end_date'])
                ->pluck('name')
                ->all();

            $schema->table(self::TABLE, function (Blueprint $table) use ($legacyIndexes): void {
                foreach ($legacyIndexes as $indexName) {
                    $table->dropIndex($indexName);
                }

                $table->dropColumn(['start_date', 'end_date']);
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('hris');

        if (! $schema->hasTable(self::TABLE)) {
            return;
        }

        $hasStartDate = $schema->hasColumn(self::TABLE, 'start_date');
        $hasEndDate = $schema->hasColumn(self::TABLE, 'end_date');

        if (! $hasStartDate || ! $hasEndDate) {
            $schema->table(self::TABLE, function (Blueprint $table) use ($hasStartDate, $hasEndDate): void {
                if (! $hasStartDate) {
                    $table->date('start_date')->nullable();
                }

                if (! $hasEndDate) {
                    $table->date('end_date')->nullable();
                }
            });
        }

        DB::connection('hris')->statement(<<<'SQL'
            UPDATE "hris_leave_requests" AS request
            SET "start_date" = dates.first_date,
                "end_date" = dates.last_date
            FROM (
                SELECT "leave_request_id", MIN("leave_date") AS first_date, MAX("leave_date") AS last_date
                FROM "hris_leave_request_dates"
                GROUP BY "leave_request_id"
            ) AS dates
            WHERE request."id" = dates."leave_request_id"
        SQL);

        $indexes = collect($schema->getIndexes(self::TABLE));
        if (! $indexes->contains(fn (array $index): bool => $index['name'] === self::LEGACY_INDEX)) {
            $schema->table(self::TABLE, function (Blueprint $table): void {
                $table->index(['employee_id', 'start_date', 'end_date'], self::LEGACY_INDEX);
            });
        }
    }
};
