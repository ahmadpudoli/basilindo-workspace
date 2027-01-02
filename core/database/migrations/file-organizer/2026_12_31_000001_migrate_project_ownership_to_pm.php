<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $pm = Schema::connection('pm');

        if (! $pm->hasTable('projects')) {
            $pm->create('projects', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('project_number', 32)->nullable()->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('ticket_prefix')->nullable();
                $table->string('color', 7)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->timestamp('pinned_date')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_database')->nullable();
                $table->string('external_id')->nullable();
                $table->boolean('is_integrated')->default(false);
                $table->timestamp('last_synced_at')->nullable();
                $table->timestamps();
                $table->unique(['source_system', 'source_database', 'external_id'], 'pm_projects_external_identity_unique');
            });
        }

        if (! $pm->hasTable('project_parties')) {
            $pm->create('project_parties', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('project_id');
                $table->unsignedBigInteger('company_id');
                $table->string('role');
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
                $table->foreign('project_id', 'pm_project_parties_project_fk')->references('id')->on('projects')->cascadeOnDelete();
                $table->unique(['project_id', 'company_id', 'role'], 'pm_project_parties_unique');
                $table->index(['project_id', 'role']);
                $table->index(['company_id', 'role']);
            });
        }

        if (! $pm->hasTable('project_members')) {
            $pm->create('project_members', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('project_id');
                $table->unsignedBigInteger('user_id');
                $table->timestamps();
                $table->foreign('project_id', 'pm_project_members_project_fk')->references('id')->on('projects')->cascadeOnDelete();
                $table->unique(['project_id', 'user_id'], 'pm_project_members_project_user_unique');
                $table->index('user_id');
            });
        }

        $this->backfill('projects', ['id', 'company_id', 'project_number', 'name', 'description', 'ticket_prefix', 'color', 'start_date', 'end_date', 'pinned_date', 'source_system', 'source_database', 'external_id', 'is_integrated', 'last_synced_at', 'created_at', 'updated_at']);
        $this->backfill('project_parties', ['id', 'project_id', 'company_id', 'role', 'is_primary', 'created_at', 'updated_at']);
        $this->backfill('project_members', ['id', 'project_id', 'user_id', 'created_at', 'updated_at']);

        foreach (['projects', 'project_parties', 'project_members'] as $table) {
            $physical = $this->physicalName('pm', $table);
            DB::connection('pm')->statement("SELECT setval(pg_get_serial_sequence(?, 'id'), COALESCE((SELECT MAX(id) FROM \"{$physical}\"), 1), EXISTS (SELECT 1 FROM \"{$physical}\"))", ['public.'.$physical]);
        }
    }

    private function backfill(string $table, array $columns): void
    {
        $source = DB::connection('core')->table($table);
        $target = DB::connection('pm')->table($table);

        $source->orderBy('id')->chunk(500, function ($rows) use ($target, $columns): void {
            $payload = $rows->map(fn ($row): array => array_intersect_key((array) $row, array_flip($columns)))->all();
            if ($payload !== []) {
                $target->upsert($payload, ['id'], array_values(array_diff($columns, ['id', 'created_at'])));
            }
        });
    }

    private function physicalName(string $connection, string $table): string
    {
        $config = config("database.connections.{$connection}");
        return ($config['prefix'] ?? '').$table;
    }

    public function down(): void
    {
        // Keep the copied tables as the rollback source after application cutover.
    }
};
