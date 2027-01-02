<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('core');

        if (! $schema->hasColumn('projects', 'project_number')) {
            $schema->table('projects', function (Blueprint $table): void {
                $table->string('project_number', 32)->nullable();
            });
        }

        DB::connection('core')->table('projects')
            ->whereNull('project_number')
            ->orderBy('id')
            ->chunkById(500, function ($projects): void {
                foreach ($projects as $project) {
                    DB::connection('core')->table('projects')
                        ->where('id', $project->id)
                        ->update(['project_number' => self::formatNumber((int) $project->id)]);
                }
            });

        $schema->table('projects', function (Blueprint $table): void {
            $table->unique('project_number', 'core_projects_project_number_unique');
        });
    }

    public function down(): void
    {
        Schema::connection('core')->table('projects', function (Blueprint $table): void {
            $table->dropUnique('core_projects_project_number_unique');
        });
    }

    private static function formatNumber(int $id): string
    {
        return 'PRJ-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
};
