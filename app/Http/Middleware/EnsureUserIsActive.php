<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sign out an account that has been switched off mid-session.
 *
 * The login form already refuses a disabled account, but a shopkeeper may
 * switch a staff member off while that person is still signed in. This
 * middleware closes the session on the next request rather than waiting for
 * the tab to be closed.
 *
 * It is appended to the whole "web" group in bootstrap/app.php.
 */
class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Guests simply pass through; the auth middleware handles them.
        if ($user === null || $user->isActive()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('error', 'Your account has been switched off. Ask an administrator for help.');
    }
}
