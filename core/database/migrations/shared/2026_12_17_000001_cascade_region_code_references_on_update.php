<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('core');
        foreach (['region_aliases', 'region_postal_codes'] as $tableName) {
            if (! $schema->hasTable($tableName)) continue;
            $foreignKeys = collect($schema->getForeignKeys($tableName));
            $regionForeignKey = $foreignKeys->first(fn (array $key): bool => ($key['columns'] ?? []) === ['region_code']);
            if (! $regionForeignKey || strtolower((string) ($regionForeignKey['on_update'] ?? '')) === 'cascade') continue;
            $schema->table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['region_code']);
                $table->foreign('region_code')->references('code')->on('regions')->cascadeOnUpdate()->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('core');
        foreach (['region_aliases', 'region_postal_codes'] as $tableName) {
            if (! $schema->hasTable($tableName)) continue;
            $foreignKeys = collect($schema->getForeignKeys($tableName));
            $regionForeignKey = $foreignKeys->first(fn (array $key): bool => ($key['columns'] ?? []) === ['region_code']);
            if (! $regionForeignKey || strtolower((string) ($regionForeignKey['on_update'] ?? '')) !== 'cascade') continue;
            $schema->table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['region_code']);
                $table->foreign('region_code')->references('code')->on('regions')->restrictOnDelete();
            });
        }
    }
};
