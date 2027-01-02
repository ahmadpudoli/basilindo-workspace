<?php

declare(strict_types=1);

namespace App\Modules\ProjectManagement\Policies;

use App\Modules\ProjectManagement\Domain\Models\Project;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Illuminate\Support\Facades\DB;

class ProjectPolicy
{
    use HandlesAuthorization;

    /**
     * Mirrors ProjectResource::getEloquentQuery() so a permission alone
     * can never grant access to a project the user is not a member of.
     */
    private function hasAccessToProject(AuthUser $authUser, Project $project): bool
    {
        if (method_exists($authUser, 'hasRole') && $authUser->hasRole(['super_admin'])) {
            return true;
        }

        return DB::connection('pm')->table('project_members')
            ->where('project_id', $project->getKey())
            ->where('user_id', $authUser->getKey())
            ->exists();
    }

    private function hasGlobalProjectView(AuthUser $authUser): bool
    {
        return method_exists($authUser, 'hasRole')
            && ($authUser->hasRole(['super_admin']) || $authUser->can('view_any_project'));
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->hasRole('super_admin') || $authUser->can('access_project_management');
    }

    public function view(AuthUser $authUser, Project $project): bool
    {
        return ($authUser->hasRole('super_admin') || $authUser->can('view_project'))
            && ($this->hasGlobalProjectView($authUser) || $this->hasAccessToProject($authUser, $project));
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->hasRole('super_admin') || $authUser->can('create_project');
    }

    public function update(AuthUser $authUser, Project $project): bool
    {
        return ($authUser->hasRole('super_admin') || $authUser->can('update_project')) && $this->hasAccessToProject($authUser, $project);
    }

    public function delete(AuthUser $authUser, Project $project): bool
    {
        return ! $this->isIntegrated($project) && ($authUser->hasRole('super_admin') || $authUser->can('delete_project')) && $this->hasAccessToProject($authUser, $project);
    }

    public function restore(AuthUser $authUser, Project $project): bool
    {
        return $authUser->can('restore_project') && $this->hasAccessToProject($authUser, $project);
    }

    public function forceDelete(AuthUser $authUser, Project $project): bool
    {
        return $authUser->can('force_delete_project') && $this->hasAccessToProject($authUser, $project);
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('force_delete_any_project');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('restore_any_project');
    }

    public function replicate(AuthUser $authUser, Project $project): bool
    {
        return $authUser->can('replicate_project') && $this->hasAccessToProject($authUser, $project);
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('reorder_project');
    }

    private function isIntegrated(Project $project): bool
    {
        return (bool) $project->is_integrated || filled($project->source_system);
    }
}
