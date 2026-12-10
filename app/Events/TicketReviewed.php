<?php

namespace App\Events;

use App\Enums\TicketStatus;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class TicketReviewed implements ShouldDispatchAfterCommit
{
    public function __construct(public int $ownerId, public int $ticketId, public string $title, public TicketStatus $status, public ?string $rejectionReason) {}
}
