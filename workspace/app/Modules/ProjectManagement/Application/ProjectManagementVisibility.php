<?php

namespace App\Modules\ProjectManagement\Application;

use App\Modules\ProjectManagement\Domain\Models\Project;
use App\Modules\ProjectManagement\Domain\Models\Ticket;
use Core\Models\User;
use Illuminate\Support\Facades\DB;

final class ProjectManagementVisibility
{
    public function projects(User $user)
    {
        $query = Project::query();
        if ($user->hasRole('super_admin')) return $query;
        if (! $user->can('view_project')) return $query->whereRaw('1 = 0');
        if (! $user->can('view_any_project')) {
            $query->whereIn('id', DB::connection('pm')->table('project_members')->select('project_id')->where('user_id', $user->getKey()));
        }
        return $query;
    }

    public function tickets(User $user)
    {
        $query = Ticket::query();
        if ($user->hasRole('super_admin')) return $query;
        if (! $user->can('view_ticket')) return $query->whereRaw('1 = 0');
        return $query->whereIn('project_id', DB::connection('pm')->table('project_members')->select('project_id')->where('user_id', $user->getKey()));
    }

    public function ticketProjects(User $user)
    {
        $query = Project::query();
        if ($user->hasRole('super_admin')) return $query;
        if (! $user->can('view_ticket')) return $query->whereRaw('1 = 0');
        return $query->whereIn('id', DB::connection('pm')->table('project_members')->select('project_id')->where('user_id', $user->getKey()));
    }
}
