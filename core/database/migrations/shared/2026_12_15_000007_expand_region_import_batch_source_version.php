<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('core');
        if (! $schema->hasTable('region_import_batches')) return;
        $column = collect($schema->getColumns('region_import_batches'))->firstWhere('name', 'source_version');
        if ($column && ($column['length'] ?? 0) < 255) {
            $schema->table('region_import_batches', fn (Blueprint $table) => $table->string('source_version', 255)->change());
        }
    }

    public function down(): void
    {
        // Keep extended provenance strings during rollback.
    }
};
