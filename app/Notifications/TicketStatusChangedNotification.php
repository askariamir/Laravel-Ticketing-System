<?php

namespace App\Notifications;

use App\Enums\TicketStatus;
use App\Events\TicketReviewed;
use Illuminate\Notifications\Notification;

class TicketStatusChangedNotification extends Notification
{
    public function __construct(private readonly TicketReviewed $review) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->review->ticketId,
            'title' => $this->review->title,
            'status' => $this->review->status->value,
            'message' => match ($this->review->status) {
                TicketStatus::PENDING_LEVEL_2 => 'Approved at Level 1 and awaiting Level 2 review.',
                TicketStatus::APPROVED => 'Approved at Level 2 for external delivery.',
                TicketStatus::REJECTED_LEVEL_1 => 'Rejected at Level 1.',
                TicketStatus::REJECTED_LEVEL_2 => 'Rejected at Level 2.',
            },
            'rejection_reason' => $this->review->rejectionReason,
        ];
    }
}
