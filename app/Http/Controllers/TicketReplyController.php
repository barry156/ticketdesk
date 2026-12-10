<?php

namespace App\Http\Controllers;

use App\Actions\Tickets\ReplyToTicket;
use App\Enums\TicketStatus;
use App\Http\Requests\Tickets\ReplyRequest;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class TicketReplyController extends Controller
{
    public function store(ReplyRequest $request, Ticket $ticket, ReplyToTicket $reply): RedirectResponse
    {
        $this->authorize('reply', $ticket);
        $internal = $request->boolean('internal');
        if ($internal) {
            $this->authorize('addInternalNote', $ticket);
        }
        /** @var User $user */
        $user = $request->user();

        $reply->handle(
            $ticket,
            $user,
            $request->string('body')->toString(),
            $internal,
            $request->file('attachments', []),
            $user->isStaff() ? $request->enum('status', TicketStatus::class) : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => $internal ? 'Interne Notiz gespeichert.' : 'Antwort gesendet.']);

        return back();
    }
}
