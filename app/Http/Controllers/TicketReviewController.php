<?php

namespace App\Http\Controllers;

use App\Actions\Tickets\ApproveTicketAction;
use App\Actions\Tickets\BulkApproveTicketsAction;
use App\Actions\Tickets\RejectTicketAction;
use App\Http\Requests\Tickets\BulkApproveTicketsRequest;
use App\Http\Requests\Tickets\ReviewTicketRequest;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;

class TicketReviewController extends Controller
{
    public function approve(ReviewTicketRequest $request, Ticket $ticket, ApproveTicketAction $action): JsonResponse
    {
        $updated = $action->execute($ticket, $request->user(), $request->validated('reason'));

        return response()->json(['data' => $updated->only(['id', 'status'])]);
    }

    public function reject(ReviewTicketRequest $request, Ticket $ticket, RejectTicketAction $action): JsonResponse
    {
        $updated = $action->execute($ticket, $request->user(), $request->validated('reason'));

        return response()->json(['data' => $updated->only(['id', 'status'])]);
    }

    public function bulkApprove(BulkApproveTicketsRequest $request, BulkApproveTicketsAction $action): JsonResponse
    {
        $tickets = $action->execute($request->validated('ticket_ids'), $request->user(), $request->validated('reason'));

        return response()->json(['data' => $tickets->map->only(['id', 'status'])]);
    }
}
