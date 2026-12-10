<?php

namespace App\Actions\Tickets;

use App\Enums\TicketEventType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketStatusChanged;
use Illuminate\Support\Facades\DB;

/**
 * Changes status, priority or assignee and records every change in the audit trail.
 */
class UpdateTicket
{
    /**
     * @param  array{status?: string, priority?: string, assignee_id?: int|string|null}  $changes
     */
    public function handle(Ticket $ticket, User $actor, array $changes): Ticket
    {
        $statusChanged = false;
        $newAssignee = null;

        DB::transaction(function () use ($ticket, $actor, $changes, &$statusChanged, &$newAssignee) {
            if (isset($changes['status']) && $changes['status'] !== $ticket->status->value) {
                $status = TicketStatus::from($changes['status']);
                $this->record($ticket, $actor, TicketEventType::StatusChanged, $ticket->status->value, $status->value);
                $ticket->status = $status;
                $ticket->resolved_at = $status->isActive() ? null : ($ticket->resolved_at ?? now());
                $statusChanged = true;
            }

            if (isset($changes['priority']) && $changes['priority'] !== $ticket->priority->value) {
                $priority = TicketPriority::from($changes['priority']);
                $this->record($ticket, $actor, TicketEventType::PriorityChanged, $ticket->priority->value, $priority->value);
                $ticket->priority = $priority;
                $ticket->applySla();
            }

            // Form requests deliver ids as strings, JSON as integers.
            $assigneeId = isset($changes['assignee_id']) ? (int) $changes['assignee_id'] : null;
            if (array_key_exists('assignee_id', $changes) && $assigneeId !== $ticket->assignee_id) {
                $newAssignee = $assigneeId ? User::staff()->findOrFail($assigneeId) : null;
                $this->record($ticket, $actor, TicketEventType::Assigned, $ticket->assignee?->name, $newAssignee?->name);
                $ticket->assignee()->associate($newAssignee);
            }

            $ticket->save();
        });

        if ($statusChanged && $actor->isNot($ticket->requester)) {
            $ticket->requester->notify(new TicketStatusChanged($ticket));
        }
        if ($newAssignee && $newAssignee->isNot($actor)) {
            $newAssignee->notify(new TicketAssigned($ticket));
        }

        return $ticket;
    }

    private function record(Ticket $ticket, User $actor, TicketEventType $type, ?string $from, ?string $to): void
    {
        $ticket->events()->create([
            'user_id' => $actor->id,
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'created_at' => now(),
        ]);
    }
}
