<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Carbon\CarbonImmutable as Carbon;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $subject
 * @property string $description
 * @property TicketStatus $status
 * @property TicketPriority $priority
 * @property int $category_id
 * @property int $requester_id
 * @property int|null $assignee_id
 * @property Carbon $due_at
 * @property Carbon|null $first_responded_at
 * @property Carbon|null $resolved_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Category $category
 * @property-read User $requester
 * @property-read User|null $assignee
 */
#[Fillable(['subject', 'description', 'priority', 'category_id'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'open',
        'priority' => 'normal',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'due_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /** Human readable number, e.g. "T-1042". */
    public function number(): string
    {
        return 'T-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function isOverdue(?Carbon $now = null): bool
    {
        return $this->status->isActive() && $this->due_at->lt($now ?? now());
    }

    /** Recalculate the SLA deadline from the creation time and the priority. */
    public function applySla(): void
    {
        $start = $this->created_at ?? now();
        $this->due_at = $start->copy()->addHours($this->priority->slaHours());
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** @return HasMany<TicketMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->oldest();
    }

    /**
     * Files attached when the ticket was created (replies carry their own).
     *
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->whereNull('ticket_message_id');
    }

    /** @return HasMany<TicketEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class)->oldest('created_at');
    }

    /**
     * Customers only see their own tickets, staff sees everything.
     *
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isStaff() ? $query : $query->where('requester_id', $user->id);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(fn (TicketStatus $s) => $s->value, TicketStatus::active()));
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->active()->where('due_at', '<', now());
    }

    /**
     * Apply the filters of the ticket list (all optional).
     *
     * @param  Builder<Ticket>  $query
     * @param  array{status?: string|null, priority?: string|null, category?: int|string|null, assignee?: string|null, search?: string|null}  $filters
     * @return Builder<Ticket>
     */
    public function scopeFilter(Builder $query, array $filters, User $user): Builder
    {
        return $query
            ->when($filters['status'] ?? null, function (Builder $q, string $status) {
                $status === 'active' ? $q->active() : ($status === 'overdue' ? $q->overdue() : $q->where('status', $status));
            })
            ->when($filters['priority'] ?? null, fn (Builder $q, string $p) => $q->where('priority', $p))
            ->when($filters['category'] ?? null, fn (Builder $q, $c) => $q->where('category_id', $c))
            ->when($filters['assignee'] ?? null, function (Builder $q, string $assignee) use ($user) {
                match ($assignee) {
                    'me' => $q->where('assignee_id', $user->id),
                    'none' => $q->whereNull('assignee_id'),
                    default => $q->where('assignee_id', (int) $assignee),
                };
            })
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                // "!" as escape character behaves the same on SQLite, MySQL and PostgreSQL.
                $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
                $id = (int) ltrim(preg_replace('/^T-?/i', '', $search) ?? '', '0');
                $q->where(fn (Builder $w) => $w
                    ->whereRaw("LOWER(subject) LIKE ? ESCAPE '!'", [mb_strtolower($term)])
                    ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [mb_strtolower($term)])
                    ->when($id > 0, fn (Builder $w2) => $w2->orWhere('id', $id)));
            });
    }
}
