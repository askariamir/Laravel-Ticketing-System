<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'description'])]
class Ticket extends Model
{
    use HasFactory;

    protected $attributes = ['status' => TicketStatus::PENDING_LEVEL_1->value];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'delivered_at' => 'datetime',
            'next_retry_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class);
    }

    public function deliveryAttempts(): HasMany
    {
        return $this->hasMany(TicketDeliveryAttempt::class);
    }
}
