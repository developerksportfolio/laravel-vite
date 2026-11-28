<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Routing\LocalizedRoutes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * Nach dem Login: Team-Konten in den Admin, Kunden ins Konto – ein gemerktes Ziel hat Vorrang.
 */
class LoginResponse implements LoginResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        /** @var User|null $user */
        $user = $request->user();
        // Ziel in der Sprache des Kontos (Mitarbeitende: ihre Sprache, Kunden: aktive Sprache) – nicht in der Sprache der Login-Seite.
        $locale = $user?->preferredLocale() ?? app()->getLocale();
        $home = LocalizedRoutes::urlFor($locale, $user?->role->canAccessAdmin() ? 'admin.dashboard' : 'account');

        return redirect()->intended($home);
    }
}
