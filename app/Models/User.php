<?php

namespace App\Models;

use App\Enums\Role;
use App\Support\Locale;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property Role $role
 * @property string|null $legacy_password
 * @property string|null $phone
 * @property string|null $street
 * @property string|null $zip_code
 * @property string|null $city
 * @property string|null $locale
 * @property Carbon|null $anonymized_at
 * @property-read Collection<int, Participant> $participants
 * @property-read Trainer|null $trainer
 */
#[Fillable(['name', 'email', 'password', 'phone', 'street', 'zip_code', 'city'])]
#[Hidden(['password', 'legacy_password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'anonymized_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * @return HasMany<Participant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /**
     * Der Kontoinhaber als Teilnehmer (wird bei Bedarf angelegt).
     */
    /**
     * @return HasManyThrough<Booking, Participant, $this>
     */
    public function bookings(): HasManyThrough
    {
        return $this->hasManyThrough(Booking::class, Participant::class);
    }

    /**
     * @return HasOne<Trainer, $this>
     */
    public function trainer(): HasOne
    {
        return $this->hasOne(Trainer::class);
    }

    /**
     * Sprachen, die die Person im Profil wählen kann: Mitarbeitende alle, Kunden die aktiven Sprachen der Website.
     *
     * @return list<string>
     */
    public function selectableLocales(): array
    {
        return $this->role->canAccessAdmin() ? Locale::SUPPORTED : Locale::active();
    }

    /** Sprache für Mails und PDFs; ohne Wahl Deutsch. */
    public function preferredLocale(): string
    {
        // Mitarbeitende in ihrer Sprache; Kunden nur in aktiven Sprachen der Website, sonst Deutsch.
        return $this->role->canAccessAdmin() ? ($this->locale ?? Locale::DEFAULT) : Locale::forCustomer($this->locale);
    }

    public function isAnonymized(): bool
    {
        return $this->anonymized_at !== null;
    }

    public function accountHolder(): Participant
    {
        [$first, $last] = self::splitName($this->name);

        return $this->participants()->firstOrCreate(
            ['is_account_holder' => true],
            ['first_name' => $first, 'last_name' => $last],
        );
    }

    /**
     * "Anna Maria Huber" → ["Anna Maria", "Huber"], "Cher" → ["Cher", ""].
     *
     * @return array{0: string, 1: string}
     */
    public static function splitName(string $name): array
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        if (count($parts) < 2) {
            return [trim($name), ''];
        }
        $last = (string) array_pop($parts);

        return [implode(' ', $parts), $last];
    }
}
