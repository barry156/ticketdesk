<?php

namespace App\Actions\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Notifications\TicketReplied;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ReplyToTicket
{
    public function __construct(
        private StoreAttachments $attachments,
        private UpdateTicket $updateTicket,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $files
     * @param  TicketStatus|null  $status  staff can change the status in the same step
     */
    public function handle(
        Ticket $ticket,
        User $author,
        string $body,
        bool $internal = false,
        array $files = [],
        ?TicketStatus $status = null,
    ): TicketMessage {
        if ($internal && ! $author->isStaff()) {
            throw new AuthorizationException('Nur Support-Mitarbeitende können interne Notizen schreiben.');
        }

        $message = DB::transaction(function () use ($ticket, $author, $body, $internal, $files) {
            $message = new TicketMessage(['body' => $body, 'internal' => $internal]);
            $message->author()->associate($author);
            $ticket->messages()->save($message);

            $this->attachments->handle($ticket, $files, $message);

            if ($author->isStaff() && ! $internal && $ticket->first_responded_at === null) {
                $ticket->forceFill(['first_responded_at' => now()])->save();
            }

            return $message;
        });

        // A customer answer brings a waiting or resolved ticket back to the support team.
        if (! $author->isStaff() && in_array($ticket->status, [TicketStatus::Waiting, TicketStatus::Resolved], true)) {
            $status = TicketStatus::Open;
        }
        if ($status !== null && ($author->isStaff() || $status === TicketStatus::Open)) {
            $this->updateTicket->handle($ticket, $author, ['status' => $status->value]);
        }

        $this->notify($ticket, $message);

        return $message;
    }

    private function notify(Ticket $ticket, TicketMessage $message): void
    {
        if ($message->internal) {
            return;
        }

        $recipient = $message->author->isStaff() ? $ticket->requester : $ticket->assignee;
        if ($recipient && $recipient->isNot($message->author)) {
            $recipient->notify(new TicketReplied($ticket, $message));
        }
    }
}
