<?php

namespace App\Models;

use App\Enums\BillingStatus;
use Database\Factories\TrainerFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $bio
 * @property int|null $hourly_wage_cents
 * @property int $opening_balance_cents
 * @property string|null $account_holder
 * @property string|null $iban
 * @property string|null $bic
 * @property-read string $full_name
 */
class Trainer extends Model
{
    /** @use HasFactory<TrainerFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'first_name', 'last_name', 'email', 'phone', 'bio'];

    /** Lohn- und Bankdaten nie versehentlich serialisieren. */
    protected $hidden = ['hourly_wage_cents', 'opening_balance_cents', 'account_holder', 'iban', 'bic'];

    protected function casts(): array
    {
        return [
            'hourly_wage_cents' => 'integer',
            'opening_balance_cents' => 'integer',
            'iban' => 'encrypted',
            'bic' => 'encrypted',
        ];
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_name.' '.$this->last_name));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CourseDate, $this>
     */
    public function courseDates(): HasMany
    {
        return $this->hasMany(CourseDate::class);
    }

    /**
     * @return HasMany<TrainerBilling, $this>
     */
    public function billings(): HasMany
    {
        return $this->hasMany(TrainerBilling::class);
    }

    /**
     * @return HasMany<TrainerPayout, $this>
     */
    public function payouts(): HasMany
    {
        return $this->hasMany(TrainerPayout::class);
    }

    /**
     * Saldo: Vorjahr + freigegebene Abrechnungen − Auszahlungen (negativ = Vorschuss).
     */
    public function balanceCents(): int
    {
        $approved = (int) $this->billings()->where('status', BillingStatus::Approved->value)->sum('amount_cents');

        return $this->opening_balance_cents + $approved - (int) $this->payouts()->sum('amount_cents');
    }
}
