<?php

namespace App\Listeners;

use App\Events\TicketReviewed;
use App\Models\User;
use App\Notifications\TicketStatusChangedNotification;

class NotifyTicketOwner
{
    public function handle(TicketReviewed $event): void
    {
        User::findOrFail($event->ownerId)->notify(new TicketStatusChangedNotification($event));
    }
}
