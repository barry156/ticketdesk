<?php

namespace App\Http\Requests\Tickets;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(TicketStatus::class)],
            'priority' => ['sometimes', Rule::enum(TicketPriority::class)],
            'assignee_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->whereIn('role', [Role::Agent->value, Role::Admin->value]),
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['status' => 'Status', 'priority' => 'Priorität', 'assignee_id' => 'Bearbeiter'];
    }
}
