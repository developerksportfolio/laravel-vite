<?php

use App\Actions\Newsletter\Subscribe;
use App\Actions\Vouchers\ActivateVoucher;
use App\Jobs\SendNewsletterToSubscriber;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Models\Voucher;
use App\Notifications\NewsletterConfirm;
use App\Notifications\VoucherActivated;
use App\Support\Locale;
use App\Support\Settings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

it('schickt Kunden mit inaktiver Sprache Mails auf Deutsch, Mitarbeitenden in ihrer Sprache', function () {
    app(Settings::class)->set('active_locales', ['de']);
    expect(User::factory()->create(['locale' => 'en'])->preferredLocale())->toBe('de')
        ->and(User::factory()->admin()->create(['locale' => 'en'])->preferredLocale())->toBe('en');

    app(Settings::class)->set('active_locales', ['de', 'en']);
    expect(User::factory()->create(['locale' => 'en'])->preferredLocale())->toBe('en');
});

it('schickt Newsletter an Abonnenten mit inaktiver Sprache auf Deutsch mit deutschen Links', function () {
    app(Settings::class)->set('active_locales', ['de']);
    Mail::fake();
    $s = NewsletterSubscriber::forceCreate(['email' => 'nl@example.at', 'token' => str_repeat('e', 40), 'locale' => 'sq', 'confirmed_at' => now()]);
    $d = NewsletterDelivery::forceCreate(['newsletter_id' => Newsletter::factory()->create()->id, 'newsletter_subscriber_id' => $s->id]);

    (new SendNewsletterToSubscriber($d->id))->handle();

    Mail::assertSent(NewsletterMail::class, fn (NewsletterMail $m) => $m->locale === 'de' && str_contains(Locale::using('de', fn () => $m->unsubscribeUrl()), '/de/newsletter/abmelden/'));
    expect($s->refresh()->locale)->toBe('sq');
});

it('schickt Gutschein-Freischaltung und Newsletter-Bestätigung bei inaktiver Sprache auf Deutsch', function () {
    app(Settings::class)->set('active_locales', ['de']);
    Notification::fake();

    $voucher = Voucher::factory()->create(['locale' => 'en', 'buyer_email' => 'k@example.at']);
    app(ActivateVoucher::class)->handle($voucher, 'Bar', User::factory()->admin()->create());
    Notification::assertSentOnDemand(VoucherActivated::class, fn ($n, $ch, $notifiable, $locale) => $locale === 'de');

    Locale::using('en', fn () => app(Subscribe::class)->handle('neu@example.at'));
    Notification::assertSentOnDemand(NewsletterConfirm::class, fn ($n, $ch, $notifiable, $locale) => $locale === 'de');
});
