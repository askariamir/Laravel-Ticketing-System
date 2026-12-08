<?php

namespace App\Http\Controllers;

use App\Actions\Tickets\CreateTicketAction;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public function store(StoreTicketRequest $request, CreateTicketAction $createTicket): RedirectResponse
    {
        $ticket = $createTicket->execute(
            $request->user(),
            $request->validated('title'),
            $request->validated('description'),
            $request->file('attachment'),
        );

        return redirect()->route('dashboard')->with('created_ticket_id', $ticket->getKey());
    }

    public function download(Ticket $ticket): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($ticket->attachment_path), 404);

        return $disk->download($ticket->attachment_path, $ticket->attachment_name, [
            'Content-Type' => $ticket->attachment_mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
