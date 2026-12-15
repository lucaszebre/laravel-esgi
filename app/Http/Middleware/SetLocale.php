<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the language chosen with the nav switch (LocaleController saves it in the session).
 * Added to the "web" group in bootstrap/app.php, so it runs after the session has started.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale($request->session()->get('locale', config('app.locale')));

        return $next($request);
    }
}
