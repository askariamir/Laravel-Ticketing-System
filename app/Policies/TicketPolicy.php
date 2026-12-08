<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::USER || $this->bulkApprove($user);
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return Ticket::visibleTo($user)->whereKey($ticket->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::USER;
    }

    public function approve(User $user, Ticket $ticket): bool
    {
        return match ($user->role) {
            UserRole::ADMIN_LEVEL_1 => $ticket->status === TicketStatus::PENDING_LEVEL_1,
            UserRole::ADMIN_LEVEL_2 => $ticket->status === TicketStatus::PENDING_LEVEL_2,
            default => false,
        };
    }

    public function reject(User $user, Ticket $ticket): bool
    {
        return $this->approve($user, $ticket);
    }

    public function bulkApprove(User $user): bool
    {
        return in_array($user->role, [UserRole::ADMIN_LEVEL_1, UserRole::ADMIN_LEVEL_2], true);
    }

    public function downloadAttachment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }
}
