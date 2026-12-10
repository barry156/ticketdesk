<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() || $ticket->requester_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Closed tickets are read-only for customers; staff can still add notes. */
    public function reply(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket)
            && ($user->isStaff() || $ticket->status !== TicketStatus::Closed);
    }

    public function addInternalNote(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    /** Status, priority and assignment. */
    public function update(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    public function downloadAttachment(User $user, Ticket $ticket, Attachment $attachment): bool
    {
        return $attachment->ticket_id === $ticket->id
            && $this->view($user, $ticket)
            && ($user->isStaff() || ! $attachment->isInternal());
    }
}
