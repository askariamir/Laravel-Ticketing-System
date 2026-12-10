<?php

namespace App\Actions\Tickets;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BulkApproveTicketsAction
{
    public function __construct(private readonly ApproveTicketAction $approve) {}

    /** @return Collection<int, Ticket> */
    public function execute(array $ticketIds, User $admin, string $reason): Collection
    {
        Gate::forUser($admin)->authorize('bulkApprove', Ticket::class);

        if (count($ticketIds) !== count(array_unique($ticketIds))) {
            throw ValidationException::withMessages(['ticket_ids' => 'Each ticket must appear only once.']);
        }

        return DB::transaction(function () use ($ticketIds, $admin, $reason): Collection {
            $tickets = Ticket::whereKey($ticketIds)->orderBy('id')->get();
            if ($tickets->count() !== count($ticketIds)) {
                throw ValidationException::withMessages(['ticket_ids' => 'One or more selected tickets do not exist.']);
            }

            return $tickets->map(
                fn (Ticket $ticket) => $this->approve->execute($ticket, $admin, $reason)
            );
        });
    }
}
