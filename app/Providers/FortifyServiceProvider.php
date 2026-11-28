<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponse::class, \App\Http\Responses\LoginResponse::class);
        // Fortify-Routen stehen je Sprache in routes/localized.php.
        Fortify::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        // Registrierung: max. 5 pro Stunde und IP (angewendet in App\Http\Middleware\ThrottleRegistration).
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(5)->by($request->ip()));

        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::where('email', Str::lower(trim((string) $request->input('email'))))->first();
            $password = (string) $request->input('password');

            if (! $user) {
                return null;
            }

            // Altsystem: md5-Hash einmalig prüfen und sofort auf einen sicheren Hash umstellen.
            if ($user->legacy_password !== null && hash_equals($user->legacy_password, md5($password))) {
                $user->forceFill(['password' => $password, 'legacy_password' => null])->save();

                return $user;
            }

            return Hash::check($password, $user->password) ? $user : null;
        });

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::registerView(fn () => view('auth.register'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn ($request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView(fn () => view('auth.verify-email'));
    }
}
