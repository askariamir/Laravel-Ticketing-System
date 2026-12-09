<?php

namespace App\Services\Delivery;

use App\Contracts\TicketDeliveryStrategy;
use App\Data\DeliveryResult;
use App\Models\Ticket;
use Illuminate\Support\Facades\Http;

class MockTicketDeliveryStrategy implements TicketDeliveryStrategy
{
    public function deliver(Ticket $ticket): DeliveryResult
    {
        $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(2)->timeout(5)
            ->withHeaders(['Idempotency-Key' => 'ticket-' . $ticket->getKey()])
            ->post(config('services.ticket_delivery.url'), $ticket->only(['id', 'title', 'description']));

        return new DeliveryResult(
            $response->status(),
            mb_substr((string)($response->json('message') ?? $response->reason()), 0, 2000)
        );
    }
}
