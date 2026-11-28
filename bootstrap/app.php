<?php

use App\Http\Middleware\PreventRequestForgery;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ThrottleRegistration;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // AuthenticateSession: nach Passwortänderung werden andere Sitzungen ungültig (logoutOtherDevices).
        $middleware->web(append: [AuthenticateSession::class, ThrottleRegistration::class, SecurityHeaders::class, SetLocale::class]);
        // Sprache auch für 404-Seiten unbekannter Adressen (ohne web-Gruppe) und vor der Routen-Bindung (fehlende Datensätze).
        $middleware->append(SetLocale::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, SetLocale::class);
        // Das Sprach-Cookie enthält nur de/en/sq und muss schon vor der Sitzung lesbar sein.
        $middleware->encryptCookies(except: [SetLocale::COOKIE]);
        // Ein-Klick-Abmeldung aus Mailprogrammen kann kein CSRF-Token mitschicken – Ausnahme je Routen-Name (alle Sprachen).
        $middleware->web(replace: [Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class => PreventRequestForgery::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
