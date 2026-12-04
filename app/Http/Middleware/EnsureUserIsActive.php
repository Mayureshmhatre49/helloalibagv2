<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the session of any authenticated user whose account has been
 * suspended (is_active = false), so a suspension takes effect immediately
 * rather than only at the next password login.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        // Strict check: a freshly created model may not have the DB default
        // (true) loaded yet, so only an explicit false means "suspended".
        if ($user && $user->is_active === false) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                abort(403, 'This account has been suspended.');
            }

            return redirect()->route('login')
                ->withErrors(['email' => 'This account has been suspended. Please contact support.']);
        }

        return $next($request);
    }
}
