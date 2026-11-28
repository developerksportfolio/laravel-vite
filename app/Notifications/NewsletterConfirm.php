<?php

namespace App\Notifications;

use App\Models\NewsletterSubscriber;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewsletterConfirm extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public NewsletterSubscriber $subscriber)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $site = app(Settings::class)->get('site_name');

        return (new MailMessage)
            ->subject(__('mail.newsletter_confirm.subject'))
            ->greeting(__('mail.newsletter_confirm.greeting'))
            ->line(__('mail.newsletter_confirm.line', ['site' => $site]))
            ->action(__('mail.newsletter_confirm.action'), route('newsletter.confirm', $this->subscriber->token))
            ->line(__('mail.newsletter_confirm.ignore'));
    }
}
