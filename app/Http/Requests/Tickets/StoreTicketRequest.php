<?php

namespace App\Http\Requests\Tickets;

use App\Enums\TicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'priority' => ['sometimes', Rule::enum(TicketPriority::class)],
            ...AttachmentRules::rules(),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'subject' => 'Betreff',
            'description' => 'Beschreibung',
            'category_id' => 'Kategorie',
            'priority' => 'Priorität',
            ...AttachmentRules::attributes(),
        ];
    }
}
