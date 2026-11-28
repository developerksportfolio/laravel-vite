<?php

namespace App\Http\Middleware;

use App\Routing\LocalizedRoutes;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Base;
use Illuminate\Http\Request;

/**
 * CSRF-Schutz mit Ausnahme der Ein-Klick-Abmeldung (RFC 8058): Mailprogramme schicken den POST ohne Token.
 * Ausnahme über den Routen-Namen, weil der Pfad je Sprache anders heißt (/en/newsletter/unsubscribe/{token}/now …).
 */
class PreventRequestForgery extends Base
{
    /** Routen-Namen ohne Sprachteil, die kein CSRF-Token brauchen. */
    public const EXCEPT_ROUTES = ['newsletter.unsubscribe.oneclick', 'legacy.newsletter.unsubscribe.oneclick'];

    /**
     * @param  Request  $request
     */
    protected function inExceptArray($request)
    {
        $name = $request->route()?->getName();

        return ($name !== null && in_array(LocalizedRoutes::stripLocale($name), self::EXCEPT_ROUTES, true))
            || parent::inExceptArray($request);
    }
}
