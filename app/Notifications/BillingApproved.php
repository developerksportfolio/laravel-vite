<?php

namespace App\Notifications;

use App\Models\TrainerBilling;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class BillingApproved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public TrainerBilling $billing)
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
        $month = Carbon::createFromFormat('Y-m', $this->billing->period)?->isoFormat(__('formats.month_year'));
        $course = $this->billing->courseDate?->course->title ?? __('mail.billing.fallback');

        return (new MailMessage)
            ->subject(__('mail.billing.approved_subject', ['course' => $course, 'month' => $month]))
            ->greeting(__('mail.hello'))
            ->line(__('mail.billing.approved_line', ['course' => $course, 'month' => $month, 'amount' => Money::format($this->billing->amount_cents)]))
            ->action(__('mail.billing.my_billings'), route('trainer.billings.index'));
    }
}
