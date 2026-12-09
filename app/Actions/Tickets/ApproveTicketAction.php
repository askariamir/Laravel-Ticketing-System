<?php

namespace App\Actions\Tickets;

use App\Models\Ticket;
use App\Models\User;

class ApproveTicketAction extends ReviewTicketAction
{
    public function execute(Ticket $ticket, User $admin, string $reason): Ticket
    {
        return $this->review($ticket, $admin, $reason, approve: true);
    }
}
