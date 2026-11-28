<?php

namespace App\Http\Middleware;

use App\Routing\LocalizedRoutes;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify drosselt die Registrierung nicht selbst. Diese Middleware hängt an der
 * web-Gruppe (funktioniert damit auch mit route:cache) und greift nur bei POST /register.
 */
class ThrottleRegistration
{
    public function __construct(private ThrottleRequests $throttle) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (LocalizedRoutes::is('register.store')) {
            return $this->throttle->handle($request, $next, 'register');
        }

        return $next($request);
    }
}
