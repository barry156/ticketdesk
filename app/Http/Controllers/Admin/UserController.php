<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage-users');

        $users = User::query()
            ->when($request->string('search')->toString(), fn ($q, $s) => $q
                ->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->withCount(['requestedTickets', 'assignedTickets'])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role->value,
                'requested_tickets_count' => $u->requested_tickets_count,
                'assigned_tickets_count' => $u->assigned_tickets_count,
            ]);

        return Inertia::render('admin/Users', [
            'users' => $users,
            'filters' => $request->only('search'),
            'roles' => array_map(fn (Role $r) => ['value' => $r->value, 'label' => $r->label()], Role::cases()),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        $validated = $request->validate(['role' => ['required', Rule::enum(Role::class)]]);

        if ($user->isDemoAccount()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Die Rollen der Demo-Konten können nicht geändert werden.']);

            return back();
        }

        // Prevents locking everyone out of the administration.
        if ($user->is($request->user()) && $validated['role'] !== Role::Admin->value) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Sie können sich nicht selbst die Administratorrechte entziehen.']);

            return back();
        }

        $user->forceFill(['role' => $validated['role']])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Rolle von {$user->name} geändert."]);

        return back();
    }
}
