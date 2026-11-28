<?php

namespace App\Models;

use Database\Factories\NewsletterSubscriberFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $email
 * @property string|null $name
 * @property string $token
 * @property int|null $user_id
 * @property Carbon|null $confirmation_sent_at
 * @property Carbon|null $confirmed_at
 * @property string|null $confirmed_ip
 * @property Carbon|null $unsubscribed_at
 * @property Carbon|null $created_at
 * @property string|null $locale
 */
class NewsletterSubscriber extends Model
{
    /** @use HasFactory<NewsletterSubscriberFactory> */
    use HasFactory;

    protected $fillable = ['email', 'name'];

    protected $hidden = ['token', 'confirmed_ip'];

    protected function casts(): array
    {
        return [
            'confirmation_sent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    public static function newToken(): string
    {
        return Str::random(40);
    }

    public function isActive(): bool
    {
        return $this->confirmed_at !== null && $this->unsubscribed_at === null;
    }

    public function isPending(): bool
    {
        return $this->confirmed_at === null && $this->unsubscribed_at === null;
    }

    /**
     * Bestätigt und nicht abgemeldet – nur diese erhalten Newsletter.
     *
     * @param  Builder<NewsletterSubscriber>  $query
     * @return Builder<NewsletterSubscriber>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');
    }

    /**
     * @param  Builder<NewsletterSubscriber>  $query
     * @return Builder<NewsletterSubscriber>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('confirmed_at')->whereNull('unsubscribed_at');
    }
}
