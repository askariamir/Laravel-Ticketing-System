<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketBrowseController
{
    public function page(Ticket $ticket): View
    {
        return view('tickets.browse', compact('ticket'));
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $input = $request->validate(['status' => ['nullable', Rule::enum(TicketStatus::class)], 'page' => ['sometimes', 'integer', 'min:1']]);
        $query = Ticket::query()->visibleTo($request->user())->with('user:id,name')->latest('id');
        if ($status = $input['status'] ?? null) {
            $query->where('status', $status);
        }

        return TicketResource::collection($query->paginate(15)->withQueryString());
    }

    public function show(Request $request, Ticket $ticket): TicketResource
    {
        $ticket->load(['user:id,name', 'statusHistories' => fn ($query) => $query->orderBy('id'), 'statusHistories.actor:id,name']);
        if ($request->user()->can('viewDeliveryAttempts', $ticket)) {
            $ticket->load(['deliveryAttempts' => fn ($query) => $query->orderBy('attempt_number')]);
        }

        return new TicketResource($ticket);
    }
}
