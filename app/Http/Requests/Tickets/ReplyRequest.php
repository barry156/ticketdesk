<?php

namespace App\Http\Requests\Tickets;

use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReplyRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:5000'],
            'internal' => ['sometimes', 'boolean'],
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            ...AttachmentRules::rules(),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['body' => 'Nachricht', 'status' => 'Status', ...AttachmentRules::attributes()];
    }
}
