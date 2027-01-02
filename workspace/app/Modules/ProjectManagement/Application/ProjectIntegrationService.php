<?php

namespace App\Modules\ProjectManagement\Application;

use App\Modules\ProjectManagement\Domain\Models\Project;
use Illuminate\Support\Facades\DB;

final class ProjectIntegrationService
{
    public function upsertExternalProject(array $attributes, ?int $localId = null): Project
    {
        return DB::connection('pm')->transaction(function () use ($attributes, $localId): Project {
            $project = $localId ? Project::query()->lockForUpdate()->find($localId) : null;
            $project ??= Project::query()
                ->where('source_system', $attributes['source_system'] ?? null)
                ->where('source_database', $attributes['source_database'] ?? null)
                ->where('external_id', $attributes['external_id'] ?? null)
                ->lockForUpdate()
                ->first();
            $project ??= new Project();
            $project->fill($attributes);
            $project->is_integrated = true;
            $project->last_synced_at = now();
            $project->save();
            return $project;
        });
    }
}
