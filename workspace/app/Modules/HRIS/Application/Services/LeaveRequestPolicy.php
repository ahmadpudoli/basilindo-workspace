<?php

namespace App\Modules\HRIS\Application\Services;

use App\Modules\HRIS\Domain\Models\LeaveRequest;
use Core\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool { return $user->hasRole('super_admin') || $user->can('view_any_leave_request') || $user->can('access_hris'); }
    public function view(User $user, LeaveRequest $request): bool
    {
        if ($user->hasRole('super_admin')) return true;
        if ($user->can('view_leave_request') && $user->companies()->whereKey($request->company_id)->exists()) return true;
        return (int) $request->created_by === (int) $user->getKey() || (int) $request->employee?->user_id === (int) $user->getKey();
    }

    public function viewOwner(User $user, LeaveRequest $request): bool
    {
        return (int) $request->requester_user_id === (int) $user->getKey()
            || (int) $request->created_by === (int) $user->getKey()
            || (int) $request->employee?->user_id === (int) $user->getKey();
    }
    public function print(User $user, LeaveRequest $request): bool
    {
        if ($request->status !== 'approved') return false;
        if ($this->viewOwner($user, $request)) return true;
        return $user->hasRole('super_admin')
            || ($user->can('print_hris_leave') && $user->companies()->whereKey($request->company_id)->exists());
    }
    public function create(User $user): bool { return $user->hasRole('super_admin') || $user->can('create_leave_request'); }
    public function update(User $user, LeaveRequest $request): bool
    {
        return in_array($request->status, ['draft', 'needs_revision'], true)
            && ((int) $request->requester_user_id === (int) $user->getKey() || (int) $request->created_by === (int) $user->getKey());
    }
}
