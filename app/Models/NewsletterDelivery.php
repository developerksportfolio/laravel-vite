<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ein Newsletter an einen Abonnenten – eindeutig, damit nichts doppelt verschickt wird.
 *
 * @property int $id
 * @property int $newsletter_id
 * @property int $newsletter_subscriber_id
 * @property int|null $voucher_id
 * @property Carbon|null $sent_at
 * @property-read Newsletter $newsletter
 * @property-read NewsletterSubscriber $subscriber
 * @property-read Voucher|null $voucher
 */
class NewsletterDelivery extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Newsletter, $this>
     */
    public function newsletter(): BelongsTo
    {
        return $this->belongsTo(Newsletter::class);
    }

    /**
     * @return BelongsTo<NewsletterSubscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(NewsletterSubscriber::class, 'newsletter_subscriber_id');
    }

    /**
     * @return BelongsTo<Voucher, $this>
     */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }
}
