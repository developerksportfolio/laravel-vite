<?php

namespace App\Mail;

use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use App\Models\Voucher;
use App\Support\Settings;
use App\Support\VoucherPdf;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * Ein Newsletter an eine Person – mit persönlichem Abmeldelink und optional Aktionsgutschein.
 */
class NewsletterMail extends Mailable
{
    public function __construct(
        public Newsletter $newsletter,
        public NewsletterSubscriber $subscriber,
        public ?Voucher $voucher = null,
    ) {}

    public function unsubscribeUrl(): string
    {
        return route('newsletter.unsubscribe', $this->subscriber->token);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->newsletter->subject);
    }

    public function headers(): Headers
    {
        $oneClick = route('newsletter.unsubscribe.oneclick', $this->subscriber->token);

        return new Headers(text: [
            'List-Unsubscribe' => '<'.$oneClick.'>, <'.$this->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.newsletter', with: [
            'site' => app(Settings::class)->all(),
            'unsubscribeUrl' => $this->unsubscribeUrl(),
        ]);
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if (! $this->voucher) {
            return [];
        }
        $voucher = $this->voucher;

        return [Attachment::fromData(fn () => VoucherPdf::render($voucher), VoucherPdf::filename($voucher))->withMime('application/pdf')];
    }
}
