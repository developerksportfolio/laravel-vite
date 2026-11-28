<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use App\Routing\LocalizedRoutes;
use App\Support\Settings;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Translation\Translator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Seitennavigation im Bootstrap-5-Stil (Laravel nutzt sonst Tailwind-Markup mit großen SVG-Pfeilen).
        Paginator::useBootstrapFive();

        Carbon::setLocale((string) config('app.locale'));
        // Fehlt einer Sprache eine Carbon-Form (z. B. „vor 2 Tagen“ auf Albanisch), Englisch statt Deutsch nehmen – sonst entstehen Mischtexte.
        $carbonTranslator = \Carbon\Carbon::getTranslator();
        if ($carbonTranslator instanceof Translator) {
            $carbonTranslator->setFallbackLocales(['en']);
        }
        // Datums- und Zahlformate folgen jedem Sprachwechsel – auch beim Mailversand in der Sprache des Empfängers.
        Event::listen(LocaleUpdated::class, function (LocaleUpdated $event): void {
            Carbon::setLocale($event->locale);
            Number::useLocale($event->locale);
        });

        // route('courses.index') ohne Sprache → Route der aktiven Sprache („en.courses.index“ → /en/courses).
        // Die Ressourcen-Verben (/neu, /bearbeiten) setzt LocalizedRoutes::registering() je Sprache.
        URL::resolveMissingNamedRoutesUsing(function (string $name, mixed $parameters, bool $absolute): ?string {
            $locale = app()->getLocale();
            $route = app('router')->getRoutes()->getByName("{$locale}.{$name}");

            return $route === null ? null
                : app('url')->toRoute($route, LocalizedRoutes::translateParameters($name, $parameters, $locale), $absolute);
        });

        // Einstellungen (Name, Kontakt, Farbe …) in allen Views verfügbar machen.
        View::composer('*', fn ($view) => $view->with('site', app(Settings::class)->all()));

        Gate::define('access-admin', fn (User $user): bool => $user->role->canAccessAdmin());
        Gate::define('manage-content', fn (User $user): bool => $user->hasRole(Role::Admin, Role::Mitarbeiter));
        Gate::define('manage-bookings', fn (User $user): bool => $user->hasRole(Role::Admin, Role::Mitarbeiter));
        Gate::define('trainer-area', fn (User $user): bool => $user->role === Role::Trainer);
        Gate::define('manage-system', fn (User $user): bool => $user->hasRole(Role::Admin));
    }
}
