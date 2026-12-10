<?php

namespace App\Actions\Tickets;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Http\UploadedFile;

class StoreAttachments
{
    /**
     * Store uploaded files on the private disk under a random name.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function handle(Ticket $ticket, array $files, ?TicketMessage $message = null): void
    {
        foreach ($files as $file) {
            $attachment = new Attachment([
                'disk' => 'local',
                'path' => $file->store("tickets/{$ticket->id}", 'local'),
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => (int) $file->getSize(),
            ]);
            $attachment->ticket()->associate($ticket);
            $attachment->message()->associate($message);
            $attachment->save();
        }
    }
}
