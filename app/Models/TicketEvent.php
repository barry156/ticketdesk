<?php

namespace App\Models;

use App\Enums\TicketEventType;
use Carbon\CarbonImmutable as Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit trail entry: who changed what on a ticket.
 *
 * @property int $id
 * @property int $ticket_id
 * @property int|null $user_id
 * @property TicketEventType $type
 * @property string|null $from
 * @property string|null $to
 * @property Carbon $created_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'type', 'from', 'to', 'created_at'])]
class TicketEvent extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'type' => TicketEventType::class,
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
