<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketDeliveryAttempt extends Model
{
    use HasFactory;

    public const CREATED_AT = 'attempted_at';

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['successful' => 'boolean'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
