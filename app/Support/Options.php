<?php

namespace App\Support;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\User;

/**
 * Select options shared by several pages.
 */
class Options
{
    /** @return list<array{value: string, label: string}> */
    public static function statuses(): array
    {
        return array_map(fn (TicketStatus $s) => ['value' => $s->value, 'label' => $s->label()], TicketStatus::cases());
    }

    /** @return list<array{value: string, label: string, sla_hours: int}> */
    public static function priorities(): array
    {
        return array_map(fn (TicketPriority $p) => ['value' => $p->value, 'label' => $p->label(), 'sla_hours' => $p->slaHours()], TicketPriority::cases());
    }

    /** @return array<int, array{id: int, name: string}> */
    public static function categories(): array
    {
        return Category::orderBy('name')->get(['id', 'name'])
            ->map(fn (Category $c) => ['id' => $c->id, 'name' => $c->name])
            ->values()
            ->all();
    }

    /** @return array<int, array{id: int, name: string}> */
    public static function agents(): array
    {
        return User::staff()->orderBy('name')->get(['id', 'name'])
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])
            ->values()
            ->all();
    }
}
