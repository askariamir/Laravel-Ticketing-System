<?php

namespace App\Console\Commands;

use App\Jobs\DeliverTicketJob;
use App\Models\Ticket;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

class RetryTicketDelivery extends Command
{
    protected $signature = 'tickets:retry-delivery';

    protected $description = 'Queue approved tickets ready for delivery or retry';

    public function handle(): int
    {
        Ticket::eligibleForDelivery()->select('id')->chunkById(100, function (Collection $tickets): void {
            foreach ($tickets as $ticket) {
                DeliverTicketJob::dispatch($ticket->id);
            }
        });

        return self::SUCCESS;
    }
}
