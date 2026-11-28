<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'user:admin {email : E-Mail-Adresse} {name? : Name (nur für neue Konten)}';

    protected $description = 'Legt einen Administrator an (oder macht ein Konto zum Admin) und schickt einen Link zum Passwort-Setzen.';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Bitte eine gültige E-Mail-Adresse angeben.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        if ($user) {
            $user->role = Role::Admin;
            // Wer per Konsole zum Admin wird, ist bestätigt – sonst endet /admin bei der E-Mail-Bestätigung.
            $user->email_verified_at ??= now();
            $user->save();
            $this->info("$email ist jetzt Administrator.");
        } else {
            $user = new User([
                'name' => (string) ($this->argument('name') ?: Str::before($email, '@')),
                'email' => $email,
                'password' => Hash::make(Str::random(64)),
            ]);
            $user->role = Role::Admin;
            $user->email_verified_at = now();
            $user->save();
            $user->accountHolder();
            $this->info("Administrator $email angelegt.");
        }

        // Kein Passwort in der Konsole: die Person setzt es selbst über den Link.
        Password::sendResetLink(['email' => $email]);
        $this->info("Link zum Passwort-Setzen an $email geschickt.");

        return self::SUCCESS;
    }
}
