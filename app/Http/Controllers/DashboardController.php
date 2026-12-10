<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->isStaff()) {
            return Inertia::render('Dashboard', [
                'role' => 'customer',
                'myTickets' => TicketResource::collection(
                    $user->requestedTickets()->with('category')->latest()->limit(5)->get()
                ),
                'openCount' => $user->requestedTickets()->active()->count(),
            ]);
        }

        $base = Ticket::query();
        $resolvedLastWeek = (clone $base)->where('resolved_at', '>=', now()->subDays(7));

        return Inertia::render('Dashboard', [
            'role' => 'staff',
            'stats' => [
                'active' => (clone $base)->active()->count(),
                'unassigned' => (clone $base)->active()->whereNull('assignee_id')->count(),
                'overdue' => (clone $base)->overdue()->count(),
                'mine' => (clone $base)->active()->where('assignee_id', $user->id)->count(),
                'resolved_week' => $resolvedLastWeek->count(),
                'avg_first_response_hours' => $this->averageFirstResponseHours(),
            ],
            'byStatus' => collect(TicketStatus::cases())->map(fn (TicketStatus $s) => [
                'label' => $s->label(),
                'value' => $s->value,
                'count' => Ticket::where('status', $s)->count(),
            ]),
            'byCategory' => Ticket::query()->active()
                ->join('categories', 'categories.id', '=', 'tickets.category_id')
                ->groupBy('categories.name')
                ->orderByDesc('total')
                ->get([DB::raw('categories.name as name'), DB::raw('count(*) as total')]),
            'attention' => TicketResource::collection(
                Ticket::query()->active()
                    ->where(fn ($q) => $q->where('due_at', '<', now()->addHours(4))->orWhereNull('assignee_id'))
                    ->with(['category', 'assignee'])
                    ->orderBy('due_at')
                    ->limit(8)
                    ->get()
            ),
        ]);
    }

    /** Average time to the first public staff reply over the last 30 days. */
    private function averageFirstResponseHours(): ?float
    {
        $tickets = Ticket::query()
            ->whereNotNull('first_responded_at')
            ->where('created_at', '>=', now()->subDays(30))
            ->get(['created_at', 'first_responded_at']);

        if ($tickets->isEmpty()) {
            return null;
        }

        $minutes = $tickets->avg(fn (Ticket $t) => $t->created_at->diffInMinutes($t->first_responded_at));

        return round(((float) $minutes) / 60, 1);
    }
}
