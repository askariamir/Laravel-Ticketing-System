<?php

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ticket> */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'attachment_path' => 'tickets/'.fake()->uuid().'.png',
            'attachment_name' => 'screenshot.png',
            'attachment_mime_type' => 'image/png',
            'status' => TicketStatus::PENDING_LEVEL_1,
        ];
    }

    public function withStatus(TicketStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'next_retry_at' => $status === TicketStatus::DELIVERY_FAILED ? now()->addHour() : null,
            'delivered_at' => $status === TicketStatus::DELIVERED ? now() : null,
        ]);
    }
}
