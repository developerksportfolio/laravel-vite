<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Enums\NewsletterStatus;
use Database\Factories\NewsletterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $subject
 * @property string $body
 * @property int|null $voucher_template_id
 * @property int|null $voucher_value_cents
 * @property NewsletterStatus $status
 * @property Carbon|null $queued_at
 * @property Carbon|null $sent_at
 * @property int $recipients_count
 * @property int|null $created_by
 * @property-read VoucherTemplate|null $voucherTemplate
 */
class Newsletter extends Model
{
    /** @use HasFactory<NewsletterFactory> */
    use HasFactory;

    protected $fillable = ['subject', 'body', 'voucher_template_id', 'voucher_value_cents'];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return [
            'body' => CleanHtml::class,
            'status' => NewsletterStatus::class,
            'voucher_value_cents' => 'integer',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'recipients_count' => 'integer',
        ];
    }

    public function hasVoucher(): bool
    {
        return $this->voucher_template_id !== null && $this->voucher_value_cents !== null;
    }

    /**
     * @return BelongsTo<VoucherTemplate, $this>
     */
    public function voucherTemplate(): BelongsTo
    {
        return $this->belongsTo(VoucherTemplate::class);
    }

    /**
     * @return HasMany<NewsletterDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(NewsletterDelivery::class);
    }
}
