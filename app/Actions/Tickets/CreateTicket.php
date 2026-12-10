<?php

namespace App\Actions\Tickets;

use App\Enums\TicketEventType;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketCreated;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CreateTicket
{
    public function __construct(private StoreAttachments $attachments) {}

    /**
     * @param  array{subject: string, description: string, category_id: int, priority?: string}  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function handle(User $requester, array $data, array $files = []): Ticket
    {
        $ticket = DB::transaction(function () use ($requester, $data, $files) {
            $ticket = new Ticket($data);
            $ticket->requester()->associate($requester);
            $ticket->created_at = now();
            $ticket->applySla();
            $ticket->save();

            $ticket->events()->create([
                'user_id' => $requester->id,
                'type' => TicketEventType::Created,
                'to' => $ticket->status->value,
                'created_at' => now(),
            ]);

            $this->attachments->handle($ticket, $files);

            return $ticket;
        });

        $requester->notify(new TicketCreated($ticket));

        return $ticket;
    }
}
