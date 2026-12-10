<?php

namespace App\Actions\Tickets;

use App\Enums\TicketStatus;
use App\Events\TicketReviewed;
use App\Jobs\DeliverTicketJob;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\TicketWorkflowService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

abstract class ReviewTicketAction
{
    public function __construct(private readonly TicketWorkflowService $workflow) {}

    protected function review(Ticket $ticket, User $admin, string $reason, bool $approve): Ticket
    {
        return DB::transaction(function () use ($ticket, $admin, $reason, $approve): Ticket {
            $locked = Ticket::lockForUpdate()->findOrFail($ticket->getKey());
            $ability = $approve ? 'approve' : 'reject';
            $gate = Gate::forUser($admin);
            $permission = $gate->inspect($ability, $locked);
            if ($permission->denied() && $ticket->status !== $locked->status && $gate->allows($ability, $ticket)) {
                throw new ConflictHttpException('The ticket changed before the decision could be saved.');
            }
            $permission->authorize();

            $previous = $locked->status;
            $locked->status = $approve
                ? $this->workflow->approve($previous, $admin->role)
                : $this->workflow->reject($previous, $admin->role);
            $locked->save();

            $history = new TicketStatusHistory;
            $history->actor()->associate($admin);
            $history->from_status = $previous;
            $history->to_status = $locked->status;
            $history->reason = $reason;
            $locked->statusHistories()->save($history);

            event(new TicketReviewed($locked->user_id, $locked->id, $locked->title, $locked->status, $approve ? null : $reason));

            if ($locked->status === TicketStatus::APPROVED) {
                DB::afterCommit(fn () => DeliverTicketJob::dispatch($locked->id));
            }

            return $locked;
        });
    }
}
