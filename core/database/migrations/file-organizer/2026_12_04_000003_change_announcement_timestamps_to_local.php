<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Timezone used to preserve each existing timestamp's intended clock value. */
    private const COLUMNS = [
        'announcements' => [
            'starts_at' => 'Asia/Jakarta',
            'ends_at' => 'Asia/Jakarta',
            'created_at' => 'UTC',
            'updated_at' => 'UTC',
        ],
        'announcement_user_states' => [
            'read_at' => 'UTC',
            'dismissed_at' => 'UTC',
            'created_at' => 'UTC',
            'updated_at' => 'UTC',
        ],
    ];

    public function up(): void
    {
        $this->convertColumns(toTimezoneAware: false);
    }

    public function down(): void
    {
        $this->convertColumns(toTimezoneAware: true);
    }

    private function convertColumns(bool $toTimezoneAware): void
    {
        $connection = DB::connection('core');
        $grammar = $connection->getQueryGrammar();

        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::connection('core')->hasTable($table)) {
                continue;
            }

            $wrappedTable = $grammar->wrapTable($table);
            $actualTable = $connection->getTablePrefix().$table;

            foreach ($columns as $column => $timezone) {
                $metadata = $connection->selectOne(
                    'select data_type from information_schema.columns where table_schema = current_schema() and table_name = ? and column_name = ?',
                    [$actualTable, $column],
                );

                if ($metadata === null) {
                    continue;
                }

                $isTimezoneAware = $metadata->data_type === 'timestamp with time zone';
                if ($isTimezoneAware === $toTimezoneAware) {
                    continue;
                }

                $wrappedColumn = $grammar->wrap($column);
                $targetType = $toTimezoneAware
                    ? 'timestamp(0) with time zone'
                    : 'timestamp(0) without time zone';

                $connection->statement(
                    "alter table {$wrappedTable} alter column {$wrappedColumn} type {$targetType} using {$wrappedColumn} at time zone '{$timezone}'",
                );
            }
        }
    }
};
