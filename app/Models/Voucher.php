<?php

namespace App\Models;

use App\Enums\VoucherSource;
use App\Enums\VoucherStatus;
use Database\Factories\VoucherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ausgestellter (oder angefragter) Gutschein.
 *
 * @property int $id
 * @property string|null $code
 * @property int|null $voucher_template_id
 * @property int $value_cents
 * @property int $remaining_cents
 * @property VoucherStatus $status
 * @property VoucherSource $source
 * @property int|null $buyer_id
 * @property string|null $buyer_name
 * @property string|null $buyer_email
 * @property string|null $recipient_name
 * @property string|null $message
 * @property string|null $payment_method
 * @property Carbon|null $activated_at
 * @property Carbon|null $valid_until
 * @property Carbon|null $cancelled_at
 * @property int|null $created_by
 * @property string|null $locale
 * @property-read VoucherTemplate|null $template
 * @property-read User|null $buyer
 */
class Voucher extends Model
{
    /** @use HasFactory<VoucherFactory> */
    use HasFactory;

    protected $fillable = ['voucher_template_id', 'value_cents', 'buyer_name', 'buyer_email', 'recipient_name', 'message'];

    protected function casts(): array
    {
        return [
            'value_cents' => 'integer',
            'remaining_cents' => 'integer',
            'status' => VoucherStatus::class,
            'source' => VoucherSource::class,
            'activated_at' => 'datetime',
            'valid_until' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    /** Bestellnummer für Anfragen und Zahlungsverweise. */
    public function reference(): string
    {
        return 'G-'.$this->id;
    }

    public function isRedeemable(): bool
    {
        return $this->status === VoucherStatus::Active
            && $this->remaining_cents > 0
            && ($this->valid_until === null || $this->valid_until->gte(today()));
    }

    /** Gültig bis Jahresende nach $years Jahren; null = unbegrenzt. */
    public static function validUntilFor(Carbon $activatedAt, ?int $years): ?Carbon
    {
        return $years ? $activatedAt->copy()->addYears($years)->endOfYear()->startOfDay() : null;
    }

    /**
     * @return BelongsTo<VoucherTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(VoucherTemplate::class, 'voucher_template_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /**
     * @return HasMany<VoucherRedemption, $this>
     */
    public function redemptions(): HasMany
    {
        return $this->hasMany(VoucherRedemption::class);
    }
}
