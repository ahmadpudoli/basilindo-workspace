<?php

namespace App\Modules\ProjectManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ProjectManagement\Domain\Models\Project;
use App\Modules\ProjectManagement\Application\ProjectManagementVisibility;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;

class ProjectManagementDashboardController extends Controller
{
    public function __invoke(ProjectManagementVisibility $visibility): View
    {
        Gate::authorize('viewAny', Project::class);
        $user = request()->user();
        return view('modules.project-management.dashboard', [
            'stats' => [
                ['label' => 'Project', 'value' => $visibility->projects($user)->count(), 'caption' => 'Project dalam scope akses Anda'],
                ['label' => 'Tugas', 'value' => $visibility->tickets($user)->count(), 'caption' => 'Tugas dalam scope project Anda'],
                ['label' => 'Tugas terbuka', 'value' => $visibility->tickets($user)->where(function ($query): void {
                    $query->whereDoesntHave('status')->orWhereHas('status', fn ($status) => $status->where('is_completed', false));
                })->count(), 'caption' => 'Belum berada pada status selesai'],
            ],
            'tickets' => $visibility->tickets($user)->with(['project', 'creator', 'status', 'priority'])->latest()->limit(10)->get(),
        ]);
    }
}
