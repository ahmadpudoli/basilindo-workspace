<?php

namespace App\Modules\Core\Application\Services;

use App\Modules\Core\Domain\Models\Announcement;
use Core\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AnnouncementVisibility
{
    public const MODULES = [
        'core' => 'Core',
        'company' => 'Company',
        'crm' => 'CRM',
        'project-management' => 'Project Management',
        'documents' => 'Document Management',
        'hris' => 'HRIS',
    ];

    public function visibleTo(User $user, ?string $module = null, int $limit = 5)
    {
        $companyIds = $user->companies()->pluck('companies.id')->map(fn ($id) => (string) $id)->all();
        $roleIds = $user->roles()->pluck('roles.id')->map(fn ($id) => (string) $id)->all();

        return Announcement::query()
            ->where('status', 'published')
            ->where('starts_at', '<=', now())
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->where(function (Builder $query) use ($roleIds): void {
                $query->where('user_scope', 'all')
                    ->orWhere(fn (Builder $roles) => $roles->where('user_scope', 'roles')
                        ->where(fn (Builder $target) => $this->whereTargetsMatch($target, 'role', $roleIds)));
            })
            ->where(function (Builder $query) use ($companyIds): void {
                $query->where('company_scope', 'all')
                    ->orWhere(fn (Builder $companies) => $companies->where('company_scope', 'companies')
                        ->where(fn (Builder $target) => $this->whereTargetsMatch($target, 'company', $companyIds)));
            })
            ->where(function (Builder $query) use ($module): void {
                if ($module === null) {
                    $query->where('location_scope', 'dashboard');
                    return;
                }

                $query->where('location_scope', 'modules')
                    ->where(fn (Builder $target) => $this->whereTargetsMatch($target, 'module', [$module]));
            })
            ->whereDoesntHave('userStates', fn (Builder $query) => $query->where('user_id', $user->getKey())->whereNotNull('dismissed_at'))
            ->with(['userStates' => fn ($query) => $query->where('user_id', $user->getKey())])
            ->orderByRaw("CASE WHEN priority = 'important' THEN 0 ELSE 1 END")
            ->orderByDesc('starts_at')
            ->limit($limit)
            ->get();
    }

    public function canSee(User $user, Announcement $announcement, ?string $module = null): bool
    {
        $roleIds = $user->roles()->pluck('roles.id')->map(fn ($id) => (string) $id)->all();
        $companyIds = $user->companies()->pluck('companies.id')->map(fn ($id) => (string) $id)->all();

        if (! in_array($announcement->user_scope, ['all', 'roles'], true)
            || ! in_array($announcement->company_scope, ['all', 'companies'], true)
            || ! in_array($announcement->location_scope, ['dashboard', 'modules'], true)) {
            return false;
        }

        if ($announcement->user_scope === 'roles' && ! $this->targetMatches($announcement, 'role', $roleIds)) {
            return false;
        }
        if ($announcement->company_scope === 'companies' && ! $this->targetMatches($announcement, 'company', $companyIds)) {
            return false;
        }
        if ($module === null) {
            return $announcement->location_scope === 'dashboard';
        }

        return $announcement->location_scope === 'modules'
            && $this->targetMatches($announcement, 'module', [$module]);
    }

    public function historyFor(User $user, int $perPage = 10)
    {
        $companyIds = $user->companies()->pluck('companies.id')->map(fn ($id) => (string) $id)->all();
        $roleIds = $user->roles()->pluck('roles.id')->map(fn ($id) => (string) $id)->all();
        $modules = $this->accessibleModulesFor($user);

        return Announcement::query()
            ->where('starts_at', '<=', now())
            ->where(function (Builder $query) use ($user): void {
                $query->where(fn (Builder $published) => $published->where('status', 'published')
                    ->where(fn (Builder $state) => $state->whereHas('userStates', fn (Builder $userState) => $userState->where('user_id', $user->getKey())->where(fn (Builder $seen) => $seen->whereNotNull('read_at')->orWhereNotNull('dismissed_at')))
                        ->orWhere(fn (Builder $expired) => $expired->whereNotNull('ends_at')->where('ends_at', '<=', now()))))
                    ->orWhere(fn (Builder $archived) => $archived->where('status', 'archived')->whereHas('userStates', fn (Builder $userState) => $userState->where('user_id', $user->getKey())->where(fn (Builder $seen) => $seen->whereNotNull('read_at')->orWhereNotNull('dismissed_at'))));
            })
            ->where(function (Builder $query) use ($roleIds): void {
                $query->where('user_scope', 'all')
                    ->orWhere(fn (Builder $roles) => $roles->where('user_scope', 'roles')
                        ->where(fn (Builder $target) => $this->whereTargetsMatch($target, 'role', $roleIds)));
            })
            ->where(function (Builder $query) use ($companyIds): void {
                $query->where('company_scope', 'all')
                    ->orWhere(fn (Builder $companies) => $companies->where('company_scope', 'companies')
                        ->where(fn (Builder $target) => $this->whereTargetsMatch($target, 'company', $companyIds)));
            })
            ->where(function (Builder $query) use ($modules): void {
                $query->where('location_scope', 'dashboard')
                    ->orWhere(fn (Builder $moduleQuery) => $moduleQuery->where('location_scope', 'modules')
                        ->where(fn (Builder $target) => $this->whereTargetsMatch($target, 'module', $modules)));
            })
            ->with(['targets', 'userStates' => fn ($query) => $query->where('user_id', $user->getKey())])
            ->orderByDesc('starts_at')
            ->paginate($perPage)->withQueryString();
    }

    public function accessibleModulesFor(User $user): array
    {
        $registry = app(WorkspaceModuleRegistry::class);
        $modulePermissions = ['company' => 'access_company', 'crm' => 'access_crm', 'project-management' => 'access_project_management', 'documents' => 'access_documents', 'hris' => 'access_hris', 'core' => 'access_settings'];

        return collect($modulePermissions)
            ->filter(fn ($permission, $module) => ($module === 'core' || $registry->isEnabled($module)) && ($user->hasRole('super_admin') || $user->can($permission)))
            ->keys()->all();
    }

    private function whereTargetsMatch(Builder $query, string $type, array $values): void
    {
        if ($values === []) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->where(fn (Builder $matches) => $matches
            ->whereHas('targets', fn (Builder $target) => $target->where('audience_type', $type)->whereIn('audience_value', $values))
            ->orWhere(fn (Builder $legacy) => $legacy->whereDoesntHave('targets')
                ->where('audience_type', $type)->whereIn('audience_value', $values)));
    }

    private function targetMatches(Announcement $announcement, string $type, array $values): bool
    {
        if ($values === []) {
            return false;
        }

        $targets = $announcement->targets();
        if ($targets->exists()) {
            return $targets->where('audience_type', $type)->whereIn('audience_value', $values)->exists();
        }

        return $announcement->audience_type === $type && in_array((string) $announcement->audience_value, $values, true);
    }

    public function moduleForCurrentRoute(): ?string
    {
        $route = request()->route()?->getName() ?? '';

        return match (true) {
            str_starts_with($route, 'workspace.hris') => 'hris',
            str_starts_with($route, 'workspace.documents') || str_starts_with($route, 'documents.') => 'documents',
            str_starts_with($route, 'workspace.crm') => 'crm',
            str_starts_with($route, 'workspace.project-management') => 'project-management',
            str_starts_with($route, 'workspace.company') => 'company',
            str_starts_with($route, 'workspace.settings'),
            str_starts_with($route, 'workspace.core') => 'core',
            default => null,
        };
    }
}
