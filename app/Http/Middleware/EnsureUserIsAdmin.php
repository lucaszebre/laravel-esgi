<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Registered as the "admin" alias in bootstrap/app.php. Use after "auth". */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_admin, Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
