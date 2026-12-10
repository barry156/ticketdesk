<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * In the public demo everybody shares the same accounts. Changes that would lock
 * other visitors out (password, e-mail, 2FA, passkeys, deleting the account) are refused.
 */
class ProtectDemoAccounts
{
    /** @var list<string> */
    public const PROTECTED_ROUTES = [
        'profile.update',
        'profile.destroy',
        'user-password.update',
        'two-factor.enable',
        'two-factor.disable',
        'two-factor.confirm',
        'two-factor.regenerate-recovery-codes',
        'passkey.store',
        'passkey.destroy',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->isDemoAccount() && $request->routeIs(...self::PROTECTED_ROUTES)) {
            $message = 'In der Demo können die gemeinsamen Konten nicht geändert werden.';

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json(['message' => $message], Response::HTTP_FORBIDDEN);
            }

            Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

            return back();
        }

        return $next($request);
    }
}
