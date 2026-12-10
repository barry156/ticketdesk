<?php

namespace App\Http\Resources;

use App\Enums\TicketEventType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\TicketEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TicketEvent */
class TicketEventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'description' => $this->describe(),
            'user' => $this->user?->name,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    private function describe(): string
    {
        $status = fn (?string $v) => $v ? (TicketStatus::tryFrom($v)?->label() ?? $v) : '–';
        $priority = fn (?string $v) => $v ? (TicketPriority::tryFrom($v)?->label() ?? $v) : '–';

        return match ($this->type) {
            TicketEventType::Created => 'hat das Ticket erstellt',
            TicketEventType::StatusChanged => "Status: {$status($this->from)} → {$status($this->to)}",
            TicketEventType::PriorityChanged => "Priorität: {$priority($this->from)} → {$priority($this->to)}",
            TicketEventType::Assigned => $this->to ? "zugewiesen an {$this->to}" : 'Zuweisung entfernt',
        };
    }
}
