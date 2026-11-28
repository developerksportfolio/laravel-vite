<?php

namespace App\Notifications;

use App\Models\Voucher;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VoucherRequested extends Notification implements ShouldQueue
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
        $info = app(Settings::class)->get('voucher_payment_info');
        $mail = (new MailMessage)
            ->subject(__('mail.voucher.requested_subject', ['reference' => $this->voucher->reference()]))
            ->greeting(__('mail.voucher.requested_greeting'))
            ->line(__('mail.voucher.requested_line', ['amount' => Money::format($this->voucher->value_cents), 'reference' => $this->voucher->reference()]));
        if (is_string($info) && $info !== '') {
            $mail->line(__('mail.voucher.how_to_pay'))->line($info)->line(__('mail.voucher.reference', ['reference' => $this->voucher->reference()]));
        }

        return $mail->line(__('mail.voucher.after_payment'))
            ->action(__('mail.voucher.my_vouchers'), route('account.vouchers.index'));
    }
}
