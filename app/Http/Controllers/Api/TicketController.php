<?php

namespace App\Http\Controllers\Api;

use App\Actions\Tickets\CreateTicket;
use App\Actions\Tickets\ReplyToTicket;
use App\Actions\Tickets\UpdateTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\ReplyRequest;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Http\Requests\Tickets\UpdateTicketRequest;
use App\Http\Resources\TicketMessageResource;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * REST API for integrations (Sanctum tokens). Same rules as the web interface.
 */
class TicketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return TicketResource::collection(
            Ticket::query()
                ->visibleTo($user)
                ->filter($request->only(['status', 'priority', 'category', 'assignee', 'search']), $user)
                ->with(['category', 'requester', 'assignee'])
                ->latest()
                ->paginate(min(100, max(1, $request->integer('per_page', 25))))
        );
    }

    public function store(StoreTicketRequest $request, CreateTicket $createTicket): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{subject: string, description: string, category_id: int, priority?: string} $data */
        $data = $request->safe()->except('attachments');
        $ticket = $createTicket->handle($user, $data, $request->file('attachments', []));

        return (new TicketResource($ticket->load(['category', 'requester'])))->response()->setStatusCode(201);
    }

    public function show(Ticket $ticket): TicketResource
    {
        $this->authorize('view', $ticket);

        return new TicketResource($ticket->load(['category', 'requester', 'assignee', 'attachments']));
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket, UpdateTicket $updateTicket): TicketResource
    {
        $this->authorize('update', $ticket);
        /** @var User $user */
        $user = $request->user();
        /** @var array{status?: string, priority?: string, assignee_id?: int|null} $changes */
        $changes = $request->validated();

        return new TicketResource($updateTicket->handle($ticket, $user, $changes)->load(['category', 'requester', 'assignee']));
    }

    public function messages(Request $request, Ticket $ticket): AnonymousResourceCollection
    {
        $this->authorize('view', $ticket);
        /** @var User $user */
        $user = $request->user();

        return TicketMessageResource::collection(
            $ticket->messages()
                ->with(['author', 'attachments'])
                ->when(! $user->isStaff(), fn ($q) => $q->where('internal', false))
                ->get()
        );
    }

    public function reply(ReplyRequest $request, Ticket $ticket, ReplyToTicket $reply): JsonResponse
    {
        $this->authorize('reply', $ticket);
        $internal = $request->boolean('internal');
        if ($internal) {
            $this->authorize('addInternalNote', $ticket);
        }
        /** @var User $user */
        $user = $request->user();

        $message = $reply->handle($ticket, $user, $request->string('body')->toString(), $internal, $request->file('attachments', []));

        return (new TicketMessageResource($message->load(['author', 'attachments'])))->response()->setStatusCode(201);
    }
}
