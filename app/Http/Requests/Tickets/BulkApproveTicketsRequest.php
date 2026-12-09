<?php

namespace App\Http\Requests\Tickets;

use App\Models\Ticket;

class BulkApproveTicketsRequest extends ReviewTicketRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('bulkApprove', Ticket::class);
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'ticket_ids' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'ticket_ids.*' => ['bail', 'required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
