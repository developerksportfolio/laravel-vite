<?php

namespace App\Jobs;

use App\Actions\Vouchers\ActivateVoucher;
use App\Enums\NewsletterStatus;
use App\Enums\VoucherSource;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use App\Models\User;
use App\Models\Voucher;
use App\Support\Locale;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Schickt einen Newsletter an eine Person. Prüft beim Senden erneut, ob sie noch angemeldet ist,
 * und sendet nie doppelt (sent_at unter Sperre).
 */
class SendNewsletterToSubscriber implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $deliveryId) {}

    public function handle(): void
    {
        DB::transaction(function () {
            $delivery = NewsletterDelivery::with(['newsletter', 'subscriber'])->lockForUpdate()->find($this->deliveryId);
            if (! $delivery || $delivery->sent_at !== null || ! $delivery->subscriber->isActive()) {
                return;
            }

            $newsletter = $delivery->newsletter;
            $voucher = $delivery->voucher_id ? Voucher::find($delivery->voucher_id) : null;
            if (! $voucher && $newsletter->hasVoucher()) {
                $voucher = $this->campaignVoucher($newsletter, $delivery);
                $delivery->voucher_id = $voucher->id;
            }

            Mail::to($delivery->subscriber->email)->locale(Locale::forCustomer($delivery->subscriber->locale))->send(new NewsletterMail($newsletter, $delivery->subscriber, $voucher));

            $delivery->sent_at = now();
            $delivery->save();
        });

        $this->finishIfDone();
    }

    private function campaignVoucher(Newsletter $newsletter, NewsletterDelivery $delivery): Voucher
    {
        $voucher = new Voucher([
            'voucher_template_id' => $newsletter->voucher_template_id,
            'value_cents' => (int) $newsletter->voucher_value_cents,
            'buyer_name' => $delivery->subscriber->name ?: $delivery->subscriber->email,
            'buyer_email' => $delivery->subscriber->email,
        ]);
        $voucher->remaining_cents = (int) $newsletter->voucher_value_cents;
        $voucher->source = VoucherSource::Campaign;
        $voucher->locale = $delivery->subscriber->locale;
        // Mit Kundenkonto erscheint der Gutschein unter „Meine Gutscheine“.
        $voucher->buyer_id = $delivery->subscriber->user_id
            ?? User::where('email', $delivery->subscriber->email)->value('id');
        $voucher->created_by = $newsletter->created_by;
        ActivateVoucher::activate($voucher, null);
        $voucher->save();

        return $voucher;
    }

    /** Fertig, wenn keine offene Zustellung an eine noch angemeldete Person übrig ist. */
    private function finishIfDone(): void
    {
        $delivery = NewsletterDelivery::find($this->deliveryId);
        if (! $delivery) {
            return;
        }
        $open = NewsletterDelivery::where('newsletter_id', $delivery->newsletter_id)
            ->whereNull('sent_at')
            ->whereHas('subscriber', fn ($q) => $q->active())
            ->exists();
        if (! $open) {
            Newsletter::whereKey($delivery->newsletter_id)->where('status', NewsletterStatus::Sending->value)
                ->update(['status' => NewsletterStatus::Sent->value, 'sent_at' => now()]);
        }
    }
}
