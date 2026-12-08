<?php

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketDeliveryAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TicketDeliveryAttempt> */
class TicketDeliveryAttemptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory()->withStatus(TicketStatus::DELIVERY_FAILED),
            'attempt_number' => 1,
            'successful' => false,
            'http_status' => null,
            'error_message' => 'Connection timed out.',
            'duration_ms' => 3000,
            'attempted_at' => now(),
        ];
    }
}
