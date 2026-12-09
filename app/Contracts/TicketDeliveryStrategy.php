<?php

namespace App\Contracts;

use App\Data\DeliveryResult;
use App\Models\Ticket;

interface TicketDeliveryStrategy
{
    public function deliver(Ticket $ticket): DeliveryResult;
}
