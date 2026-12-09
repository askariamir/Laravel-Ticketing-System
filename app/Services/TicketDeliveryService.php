<?php

namespace App\Services;

use App\Contracts\TicketDeliveryStrategy;
use App\Data\DeliveryResult;
use App\Models\Ticket;
use App\Models\TicketDeliveryAttempt;
use App\Models\TicketStatusHistory;
use Exception;
use Illuminate\Support\Facades\DB;

class TicketDeliveryService
{
    public function __construct(private TicketDeliveryStrategy $strategy, private TicketWorkflowService $workflow) {}

    public function deliver(int $ticketId): void
    {
        DB::transaction(function () use ($ticketId): void {
            $ticket = Ticket::lockForUpdate()->find($ticketId);
            if (! $ticket || ! Ticket::eligibleForDelivery()->whereKey($ticketId)->exists()) {
                return;
            }

            $start = hrtime(true);
            try {
                $result = $this->strategy->deliver($ticket);
            } catch (Exception $exception) {
                $result = new DeliveryResult(null, 'Delivery exception: '.class_basename($exception));
            }

            $now = now();
            $attempt = new TicketDeliveryAttempt;
            $attempt->attempt_number = 1 + (int) $ticket->deliveryAttempts()->max('attempt_number');
            $attempt->successful = $result->successful();
            $attempt->http_status = $result->status;
            $attempt->response_message = $result->status === null ? null : $result->message;
            $attempt->error_message = $attempt->successful ? null : $result->message;
            $attempt->duration_ms = (int) ((hrtime(true) - $start) / 1_000_000);
            $attempt->attempted_at = $now;
            $ticket->deliveryAttempts()->save($attempt);

            $history = new TicketStatusHistory;
            $history->from_status = $ticket->status;
            $ticket->status = $this->workflow->deliveryResult($ticket->status, $attempt->successful);
            $ticket->delivered_at = $attempt->successful ? $now : null;
            $ticket->next_retry_at = $attempt->successful ? null : $now->copy()->addHour();
            $ticket->save();
            $history->to_status = $ticket->status;
            $ticket->statusHistories()->save($history);
        });
    }
}
