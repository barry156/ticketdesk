<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Files are stored on a private disk and only served through a policy-checked route.
 *
 * @property int $id
 * @property int $ticket_id
 * @property int|null $ticket_message_id
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property-read Ticket $ticket
 * @property-read TicketMessage|null $message
 */
#[Fillable(['disk', 'path', 'original_name', 'mime_type', 'size'])]
class Attachment extends Model
{
    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** Files of internal notes are only visible to staff. */
    public function isInternal(): bool
    {
        return $this->message !== null && $this->message->internal;
    }

    /** @return BelongsTo<TicketMessage, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(TicketMessage::class, 'ticket_message_id');
    }

    protected static function booted(): void
    {
        static::deleted(fn (Attachment $a) => Storage::disk($a->disk)->delete($a->path));
    }
}
