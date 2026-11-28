<?php

namespace App\Actions\Newsletter;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\NewsletterConfirm;
use App\Support\Locale;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Double-Opt-In: legt eine Anmeldung an bzw. erneuert sie und schickt den Bestätigungslink.
 * Bereits bestätigte Adressen bekommen nichts; pro Adresse höchstens eine Mail je 10 Minuten.
 */
final class Subscribe
{
    public function handle(string $email, ?string $name = null, ?User $user = null): void
    {
        $email = Str::lower(trim($email));
        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $email]);

        if ($subscriber->exists && $subscriber->isActive()) {
            return;
        }

        if (! $subscriber->exists || $subscriber->unsubscribed_at !== null) {
            $subscriber->token = NewsletterSubscriber::newToken();
            $subscriber->confirmed_at = null;
            $subscriber->confirmed_ip = null;
            $subscriber->unsubscribed_at = null;
            $subscriber->confirmation_sent_at = null;
        } elseif ($subscriber->confirmation_sent_at?->gt(now()->subMinutes(10))) {
            return;
        }

        $subscriber->name = $name ?: $subscriber->name;
        $subscriber->locale = app()->getLocale();
        $subscriber->user_id ??= $user?->id;
        $subscriber->confirmation_sent_at = now();
        try {
            $subscriber->save();
        } catch (UniqueConstraintViolationException) {
            // Gleichzeitige Anmeldung derselben Adresse: die andere Anfrage hat die Mail bereits verschickt.
            return;
        }

        Notification::route('mail', $subscriber->email)->notify((new NewsletterConfirm($subscriber))->locale(Locale::forCustomer($subscriber->locale)));
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): void
    {
        if ($subscriber->unsubscribed_at === null) {
            $subscriber->unsubscribed_at = now();
            $subscriber->save();
        }
    }
}
