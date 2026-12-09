<?php

namespace App\Jobs;

use App\Services\TicketDeliveryService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class DeliverTicketJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $ticketId)
    {
    }

    public function middleware(): array
    {
        return [
            //only one job per ticket id
            (new WithoutOverlapping('ticket-delivery:' . $this->ticketId))
                ->dontRelease() //if ticket is locked discard duplicate job
                ->expireAfter(75) //if worker craashed, lock expire after 75 sec
        ];
    }

    public function handle(TicketDeliveryService $service): void
    {
        $service->deliver($this->ticketId);
    }
}
