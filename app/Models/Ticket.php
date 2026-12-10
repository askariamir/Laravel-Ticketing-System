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

    // Approved or failed tickets due to send: never delivered, no attempt in the past hour.
    #[Scope]
    protected function eligibleForDelivery(Builder $query): Builder
    {
        return $query->whereIn('status', [TicketStatus::APPROVED, TicketStatus::DELIVERY_FAILED])
            ->whereNull('delivered_at')
            ->where(fn (Builder $due) => $due->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', now()))
            ->whereDoesntHave('deliveryAttempts', fn (Builder $recent) => $recent->where('attempted_at', '>', now()->subHour())
                ->orWhere('successful', true));
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): Builder
    {
        switch ($user->role) {
            case UserRole::USER:
                return $query->where('user_id', $user->getKey());

            case UserRole::ADMIN_LEVEL_1:
                return $query->whereIn('status', TicketStatus::cases());

            case UserRole::ADMIN_LEVEL_2:
                return $query->whereIn('status', [
                    TicketStatus::PENDING_LEVEL_2,
                    TicketStatus::REJECTED_LEVEL_2,
                    TicketStatus::APPROVED,
                    TicketStatus::DELIVERY_FAILED,
                    TicketStatus::DELIVERED,
                ]);

            default:
                return $query->whereRaw('1 = 0');
        }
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
