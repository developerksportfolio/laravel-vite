<?php

use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\NewsletterController;
use App\Routing\LocalizedRoutes as L;
use App\Support\Locale;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;

// Jede Route gibt es je Sprache: /de/kurse, /en/courses, /sq/kurset (Namen intern „de.courses.index“ …).
foreach (Locale::SUPPORTED as $locale) {
    L::registering($locale);
    Route::prefix($locale)->name("{$locale}.")->group(base_path('routes/localized.php'));
}
L::registering(null);

// Alte Links aus bereits verschickten Mails bleiben ohne Weiterleitung gültig –
// eine Weiterleitung würde die Signatur der E-Mail-Bestätigung zerstören, und Mailprogramme folgen
// bei der Ein-Klick-Abmeldung (POST, RFC 8058) keiner Weiterleitung.
Route::name('legacy.')->group(function () {
    Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->middleware('guest')->name('password.reset');
    Route::get('/newsletter/bestaetigen/{token}', [NewsletterController::class, 'confirmForm'])->name('newsletter.confirm');
    Route::post('/newsletter/bestaetigen/{token}', [NewsletterController::class, 'confirm'])->middleware('throttle:20,1')->name('newsletter.confirm.store');
    Route::get('/newsletter/abmelden/{token}', [NewsletterController::class, 'unsubscribeForm'])->name('newsletter.unsubscribe');
    Route::post('/newsletter/abmelden/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe.store');
    Route::post('/newsletter/abmelden/{token}/sofort', [NewsletterController::class, 'oneClick'])->middleware('throttle:30,1')->name('newsletter.unsubscribe.oneclick');
});

// Alle übrigen Adressen ohne Sprache (Lesezeichen, alte Links): 302 auf dieselbe Seite in der ermittelten Sprache.
Route::get('/', LegacyRedirectController::class);
// Alle Methoden, damit z. B. ein alter POST sauber 404 liefert statt 405.
Route::any('{fallbackPlaceholder}', LegacyRedirectController::class)->where('fallbackPlaceholder', '.*')->fallback();
