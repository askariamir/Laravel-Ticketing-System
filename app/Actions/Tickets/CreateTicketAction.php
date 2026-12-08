<?php

namespace App\Actions\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class CreateTicketAction
{
    public function execute(User $owner, string $title, string $description, UploadedFile $attachment): Ticket
    {
        $path = $attachment->store('tickets', 'local');
        if ($path === false) {
            throw new RuntimeException('Unable to store the ticket attachment.');
        }

        try {
            return DB::transaction(function () use ($owner, $title, $description, $attachment, $path): Ticket {
                $ticket = new Ticket(['title' => $title, 'description' => $description]);
                $ticket->user()->associate($owner);
                $ticket->status = TicketStatus::PENDING_LEVEL_1;
                $ticket->attachment_path = $path;
                $ticket->attachment_name = $attachment->getClientOriginalName();
                $ticket->attachment_mime_type = $attachment->getMimeType();
                $ticket->save();

                $history = new TicketStatusHistory;
                $history->actor()->associate($owner);
                $history->to_status = $ticket->status;
                $ticket->statusHistories()->save($history);

                return $ticket;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }
}
