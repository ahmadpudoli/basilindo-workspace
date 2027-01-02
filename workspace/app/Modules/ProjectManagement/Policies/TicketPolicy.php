<?php

namespace App\Modules\ProjectManagement\Policies;

use App\Modules\ProjectManagement\Domain\Models\Ticket;
use Core\Models\User;
use Illuminate\Support\Facades\DB;

class TicketPolicy
{
    public function viewAny(User $user): bool { return $user->hasRole('super_admin') || ($user->can('access_project_management') && DB::connection('pm')->table('project_members')->where('user_id', $user->getKey())->exists()); }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->hasRole('super_admin') || ($user->can('view_ticket') && DB::connection('pm')->table('project_members')->where('project_id', $ticket->project_id)->where('user_id', $user->getKey())->exists());
    }

    public function create(User $user): bool { return $user->hasRole('super_admin') || $user->can('create_ticket'); }
    public function update(User $user, Ticket $ticket): bool { return (int) $ticket->created_by === (int) $user->getKey() && ($user->hasRole('super_admin') || $user->can('update_ticket')) && $this->view($user, $ticket); }
    public function delete(User $user, Ticket $ticket): bool { return (int) $ticket->created_by === (int) $user->getKey() && ($user->hasRole('super_admin') || $user->can('delete_ticket')) && $this->view($user, $ticket); }

    public function changeStatus(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket)
            && ($user->hasRole('super_admin') || $user->can('update_ticket'))
            && ((int) $ticket->created_by === (int) $user->getKey()
                || DB::connection('pm')->table('ticket_users')->where('ticket_id', $ticket->getKey())->where('user_id', $user->getKey())->exists());
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket)
            && ($user->hasRole('super_admin') || $user->can('create_comment'))
            && ((int) $ticket->created_by === (int) $user->getKey()
                || DB::connection('pm')->table('ticket_users')->where('ticket_id', $ticket->getKey())->where('user_id', $user->getKey())->exists());
    }
}
