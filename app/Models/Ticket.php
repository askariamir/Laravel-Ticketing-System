<?php

namespace App\Models;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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

    #[Scope]
    protected function visibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            UserRole::USER => $query->where('user_id', $user->getKey()),
            UserRole::ADMIN_LEVEL_1 => $query->whereIn('status', TicketStatus::cases()),
            UserRole::ADMIN_LEVEL_2 => $query->whereIn('status', [
                TicketStatus::PENDING_LEVEL_2,
                TicketStatus::REJECTED_LEVEL_2,
                TicketStatus::APPROVED,
                TicketStatus::DELIVERY_FAILED,
                TicketStatus::DELIVERED,
            ]),
        };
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
