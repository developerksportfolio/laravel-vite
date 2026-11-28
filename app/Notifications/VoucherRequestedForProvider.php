<?php

namespace App\Notifications;

use App\Models\Voucher;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VoucherRequestedForProvider extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Voucher $voucher)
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
        return (new MailMessage)
            ->subject(__('mail.voucher.provider_subject', ['reference' => $this->voucher->reference()]))
            ->line(__('mail.voucher.provider_line', ['name' => $this->voucher->buyer_name, 'email' => $this->voucher->buyer_email, 'amount' => Money::format($this->voucher->value_cents)]))
            ->action(__('mail.voucher.view_admin'), route('admin.vouchers.show', $this->voucher));
    }
}
