<?php

namespace App\Actions\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Kundenkonto durch das Team anlegen: zufälliges Passwort (Aktivierung über „Passwort vergessen“),
 * E-Mail unbestätigt, Kontoinhaber als erster Teilnehmer.
 */
final class CreateCustomer
{
    /**
     * @param  array{name: string, email: string, phone?: ?string, street?: ?string, zip_code?: ?string, city?: ?string}  $data
     */
    public function handle(array $data): User
    {
        $user = new User([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'password' => Hash::make(Str::random(40)),
            'phone' => $data['phone'] ?? null,
            'street' => $data['street'] ?? null,
            'zip_code' => $data['zip_code'] ?? null,
            'city' => $data['city'] ?? null,
        ]);
        $user->role = Role::Kunde;
        $user->save();
        $user->accountHolder();

        return $user;
    }
}
