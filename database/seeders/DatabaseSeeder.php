<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Legt nur lokal Testzugänge (Passwort jeweils "password") und Demo-Daten an.
     */
    public function run(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        foreach (Role::cases() as $role) {
            User::factory()->create([
                'name' => $role->label().' Test',
                'email' => $role->value.'@example.test',
                'role' => $role,
            ]);
        }

        $this->call(DemoSeeder::class);
    }
}
