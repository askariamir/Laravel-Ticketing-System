<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Exceptions\InvalidTicketTransitionException;

class TicketWorkflowService
{
    public function canReview(TicketStatus $status, UserRole $role): bool
    {
        return match ($status) {
            TicketStatus::PENDING_LEVEL_1 => $role === UserRole::ADMIN_LEVEL_1,
            TicketStatus::PENDING_LEVEL_2 => $role === UserRole::ADMIN_LEVEL_2,
            default => false,
        };
    }

    public function approve(TicketStatus $status, UserRole $role): TicketStatus
    {
        $this->requireReviewer($status, $role);

        return $status === TicketStatus::PENDING_LEVEL_1 ? TicketStatus::PENDING_LEVEL_2 : TicketStatus::APPROVED;
    }

    public function reject(TicketStatus $status, UserRole $role): TicketStatus
    {
        $this->requireReviewer($status, $role);

        return $status === TicketStatus::PENDING_LEVEL_1 ? TicketStatus::REJECTED_LEVEL_1 : TicketStatus::REJECTED_LEVEL_2;
    }

    public function deliveryResult(TicketStatus $status, bool $successful): TicketStatus
    {
        if (! in_array($status, [TicketStatus::APPROVED, TicketStatus::DELIVERY_FAILED], true)) {
            throw new InvalidTicketTransitionException("Cannot record delivery from {$status->value}.");
        }

        return $successful ? TicketStatus::DELIVERED : TicketStatus::DELIVERY_FAILED;
    }

    private function requireReviewer(TicketStatus $status, UserRole $role): void
    {
        if (! $this->canReview($status, $role)) {
            throw new InvalidTicketTransitionException("Role {$role->value} cannot review a ticket in {$status->value}.");
        }
    }
}
