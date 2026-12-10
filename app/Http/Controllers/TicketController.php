<?php

namespace App\Http\Controllers;

use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\UpdateTicket;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Http\Requests\Tickets\UpdateTicketRequest;
use App\Http\Resources\TicketEventResource;
use App\Http\Resources\TicketMessageResource;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->only(['status', 'priority', 'category', 'assignee', 'search']);
        $filters['status'] ??= 'active';

        $tickets = Ticket::query()
            ->visibleTo($user)
            ->filter($filters, $user)
            ->with(['category', 'requester', 'assignee'])
            ->withCount('messages')
            // Overdue and urgent first, then by deadline.
            ->orderByRaw("case priority when 'urgent' then 4 when 'high' then 3 when 'normal' then 2 else 1 end desc")
            ->orderBy('due_at')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('tickets/Index', [
            'tickets' => TicketResource::collection($tickets),
            'filters' => $filters,
            'options' => [
                'statuses' => Options::statuses(),
                'priorities' => Options::priorities(),
                'categories' => Options::categories(),
                'agents' => $user->isStaff() ? Options::agents() : [],
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('tickets/Create', [
            'categories' => Options::categories(),
            'priorities' => Options::priorities(),
        ]);
    }

    public function store(StoreTicketRequest $request, CreateTicket $createTicket): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{subject: string, description: string, category_id: int, priority?: string} $data */
        $data = $request->safe()->except('attachments');
        $ticket = $createTicket->handle($user, $data, $request->file('attachments', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Ticket {$ticket->number()} wurde erstellt."]);

        return to_route('tickets.show', $ticket);
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        $this->authorize('view', $ticket);
        /** @var User $user */
        $user = $request->user();

        $ticket->load(['category', 'requester', 'assignee', 'attachments']);
        $messages = $ticket->messages()
            ->with(['author', 'attachments'])
            ->when(! $user->isStaff(), fn ($q) => $q->where('internal', false))
            ->get();

        return Inertia::render('tickets/Show', [
            'ticket' => new TicketResource($ticket),
            'messages' => TicketMessageResource::collection($messages),
            'events' => $user->isStaff() ? TicketEventResource::collection($ticket->events()->with('user')->get()) : [],
            'can' => [
                'reply' => $user->can('reply', $ticket),
                'addInternalNote' => $user->can('addInternalNote', $ticket),
                'update' => $user->can('update', $ticket),
            ],
            'options' => $user->isStaff() ? [
                'statuses' => Options::statuses(),
                'priorities' => Options::priorities(),
                'agents' => Options::agents(),
            ] : null,
        ]);
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket, UpdateTicket $updateTicket): RedirectResponse
    {
        $this->authorize('update', $ticket);
        /** @var User $user */
        $user = $request->user();
        /** @var array{status?: string, priority?: string, assignee_id?: int|null} $changes */
        $changes = $request->validated();
        $updateTicket->handle($ticket, $user, $changes);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ticket aktualisiert.']);

        return back();
    }
}
