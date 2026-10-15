<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allow only administrators through.
 *
 * Registered as the "admin" route middleware alias in bootstrap/app.php, so
 * routes can opt in with ->middleware('admin').
 */
class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            abort(Response::HTTP_FORBIDDEN, 'You must be an administrator to perform this action.');
        }

        return $next($request);
    }
}
