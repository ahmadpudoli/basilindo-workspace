<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('core');

        if (! $schema->hasTable('regions')) {
            $schema->create('regions', function (Blueprint $table): void {
                $table->string('code', 20);
                $table->string('parent_code', 20)->nullable();
                $table->string('level', 20);
                $table->string('name', 150);
                $table->boolean('is_active')->default(true);
                $table->string('source_name', 180)->nullable();
                $table->string('source_version', 80)->nullable();
                $table->timestamps();
                $table->index(['level', 'parent_code', 'is_active']);
                $table->index(['name', 'level']);
            });
        }

        $regionIndexes = collect($schema->getIndexes('regions'));
        if (! $regionIndexes->contains(fn (array $index): bool => ($index['unique'] ?? false) && ($index['columns'] ?? []) === ['code'])) {
            $schema->table('regions', fn (Blueprint $table) => $table->unique('code', 'regions_code_unique'));
        }

        if ($schema->hasTable('region_postal_codes') && ! $schema->hasColumn('region_postal_codes', 'is_active')) {
            $schema->table('region_postal_codes', fn (Blueprint $table) => $table->boolean('is_active')->default(true));
        }

        if (! $schema->hasTable('region_aliases')) {
            $schema->create('region_aliases', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('region_code', 20);
                $table->string('alias_type', 20);
                $table->string('alias_value', 180);
                $table->string('source_name', 180)->nullable();
                $table->string('source_version', 80)->nullable();
                $table->timestamps();
                $table->unique(['region_code', 'alias_type', 'alias_value'], 'region_aliases_identity_unique');
                $table->index(['alias_type', 'alias_value']);
            });
        }

        if (! $schema->hasTable('region_postal_codes')) {
            $schema->create('region_postal_codes', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('region_code', 20);
                $table->string('postal_code', 12);
                $table->string('source_name', 180)->nullable();
                $table->string('source_version', 80)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['region_code', 'postal_code'], 'region_postal_codes_identity_unique');
                $table->index('postal_code');
            });
        }

        if (! $schema->hasTable('region_import_batches')) {
            $schema->create('region_import_batches', function (Blueprint $table): void {
                $table->string('id', 26)->primary();
                $table->string('source_name', 180);
                $table->string('source_version', 255);
                $table->string('status', 20);
                $table->json('summary')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }

        $sourceVersionColumn = $schema->hasTable('region_import_batches')
            ? collect($schema->getColumns('region_import_batches'))->firstWhere('name', 'source_version')
            : null;
        if ($sourceVersionColumn && ($sourceVersionColumn['length'] ?? 255) < 255) {
            $schema->table('region_import_batches', fn (Blueprint $table) => $table->string('source_version', 255)->change());
        }

        if (! collect($schema->getForeignKeys('regions'))->contains(fn (array $key): bool => ($key['columns'] ?? []) === ['parent_code'])) {
            $schema->table('regions', fn (Blueprint $table) => $table->foreign('parent_code')->references('code')->on('regions')->restrictOnDelete());
        }
        foreach (['region_aliases', 'region_postal_codes'] as $tableName) {
            if (! collect($schema->getForeignKeys($tableName))->contains(fn (array $key): bool => ($key['columns'] ?? []) === ['region_code'])) {
                $schema->table($tableName, fn (Blueprint $table) => $table->foreign('region_code')->references('code')->on('regions')->restrictOnDelete());
            }
        }
    }

    public function down(): void
    {
        // Region references are retained during rollback to protect employee address data.
    }
};
