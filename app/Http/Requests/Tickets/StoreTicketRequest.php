<?php

namespace App\Http\Requests\Tickets;

use App\Models\Ticket;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Ticket::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:65535'],
            'attachment' => [
                'required',
                'file',
                'max:10240',
                'mimetypes:application/pdf,image/jpeg,image/png,image/webp',
                function (string $attribute, UploadedFile $file, Closure $fail) {
                    if (mb_strlen($file->getClientOriginalName()) > 255) {
                        $fail('The attachment name must not exceed 255 characters.');
                    }
                },
            ],
        ];
    }
}
