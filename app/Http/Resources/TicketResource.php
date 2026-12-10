<?php

namespace App\Http\Resources;

use App\Enums\TicketStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $delivery = match ($this->status) {
            TicketStatus::APPROVED => 'Pending delivery',
            TicketStatus::DELIVERY_FAILED => 'Failed · awaiting retry',
            TicketStatus::DELIVERED => 'Delivered',
            default => null,
        };

        return [
            'id' => $this->id,
            'title' => $this->title,
            'owner' => $this->user->name,
            'status' => $this->status->value,
            'approval' => $delivery ? 'Approved' : str($this->status->value)->replace('_', ' ')->headline()->toString(),
            'delivery' => $delivery,
            'created_at' => $this->created_at,
            'can_approve' => $request->user()->can('approve', $this->resource),
            'can_reject' => $request->user()->can('reject', $this->resource),
            'detail_url' => route('tickets.show', $this->resource),
            $this->mergeWhen($this->resource->relationLoaded('statusHistories'), fn () => [
                'description' => $this->description,
                'attachment_url' => route('tickets.attachment', $this->resource),
                'attachment_name' => $this->attachment_name,
                'history' => $this->statusHistories->map(fn ($entry) => [
                    'id' => $entry->id, 'status' => $entry->to_status->value, 'actor' => $entry->actor?->name ?? 'System',
                    'reason' => $entry->reason, 'at' => $entry->created_at,
                ]),
            ]),
            'attempts' => $this->whenLoaded('deliveryAttempts', fn () => $this->deliveryAttempts->map(fn ($attempt) => $attempt->only([
                'attempt_number', 'attempted_at', 'successful', 'http_status', 'response_message', 'error_message',
            ]))),
        ];
    }
}
