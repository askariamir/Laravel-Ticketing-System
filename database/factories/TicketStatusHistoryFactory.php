<?php

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TicketStatusHistory> */
class TicketStatusHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'actor_id' => null,
            'from_status' => null,
            'to_status' => TicketStatus::PENDING_LEVEL_1,
            'reason' => null,
        ];
    }
}
