<?php

namespace App\Notifications;

use App\Models\Voucher;
use App\Support\Money;
use App\Support\VoucherPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VoucherActivated extends Notification implements ShouldQueue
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
        $v = $this->voucher;

        return (new MailMessage)
            ->subject(__('mail.voucher.activated_subject', ['amount' => Money::format($v->value_cents)]))
            ->greeting(__('mail.voucher.activated_greeting'))
            ->line(__('mail.voucher.activated_line', ['code' => $v->code]))
            ->line($v->valid_until ? __('mail.voucher.valid_until', ['date' => $v->valid_until->isoFormat(__('formats.date_numeric'))]) : __('mail.voucher.unlimited'))
            ->line(__('mail.voucher.redeem'))
            ->attachData(VoucherPdf::render($v), VoucherPdf::filename($v), ['mime' => 'application/pdf'])
            ->action(__('mail.view_courses'), route('courses.index'));
    }
}
