<?php

use App\Actions\Newsletter\Subscribe;
use App\Actions\Vouchers\ActivateVoucher;
use App\Jobs\SendNewsletterToSubscriber;
use App\Mail\NewsletterMail;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use App\Models\Participant;
use App\Models\User;
use App\Models\Voucher;
use App\Notifications\BookingConfirmed;
use App\Notifications\BookingReceivedForProvider;
use App\Notifications\NewsletterConfirm;
use App\Notifications\VoucherActivated;
use App\Notifications\WaitlistPromoted;
use App\Support\Locale;
use App\Support\Settings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

function kundeMitBuchung(?string $locale): array
{
    $user = User::factory()->create(['locale' => $locale]);
    $p = Participant::factory()->for($user)->create(['first_name' => 'Lena']);
    $booking = Booking::factory()->for($p)->for(CourseDate::factory()->create(['starts_on' => now()->addWeek()]))->create();

    return [$user, $booking];
}

it('schickt die Nachrück-Mail in der Sprache des Kunden, auch wenn ein Admin auf Deutsch auslöst', function () {
    Notification::fake();
    [$kunde, $booking] = kundeMitBuchung('sq');
    app()->setLocale('de');

    $kunde->notify(new WaitlistPromoted($booking));

    Notification::assertSentTo($kunde, WaitlistPromoted::class, fn ($n, $ch, $notifiable, $locale) => $locale === 'sq');
    $sq = Locale::using('sq', fn () => (new WaitlistPromoted($booking))->toMail($kunde));
    $de = Locale::using('de', fn () => (new WaitlistPromoted($booking))->toMail($kunde));
    expect($sq->subject)->toStartWith('Ke kaluar në listë:')
        ->and($de->subject)->toStartWith('Du bist nachgerückt:')
        ->and($sq->rawAttachments[0]['name'])->toBe("Regjistrimi-{$booking->id}.pdf");
});

it('schickt die Bestätigung ohne gewählte Sprache auf Deutsch', function () {
    Notification::fake();
    [$kunde] = kundeMitBuchung(null);
    app()->setLocale('en');

    $kunde->notify(new WaitlistPromoted(Booking::sole()));

    Notification::assertSentTo($kunde, WaitlistPromoted::class, fn ($n, $ch, $notifiable, $locale) => $locale === 'de');
});

it('schickt die Gutschein-Freischaltung in der Sprache der Bestellung', function () {
    Notification::fake();
    $voucher = Voucher::factory()->create(['locale' => 'en']);
    app()->setLocale('de');

    app(ActivateVoucher::class)->handle($voucher, 'Bar', User::factory()->admin()->create());

    Notification::assertSentOnDemand(VoucherActivated::class, fn ($n, $ch, $notifiable, $locale) => $locale === 'en');
    $mail = Locale::using('en', fn () => (new VoucherActivated($voucher->fresh()))->toMail(new stdClass));
    expect($mail->subject)->toStartWith('Your voucher for');
});

it('schickt Team-Mails in der Teamsprache', function () {
    Notification::fake();
    app(Settings::class)->set('contact_email', 'team@example.at');
    app(Settings::class)->set('team_locale', 'en');
    $user = User::factory()->create(['locale' => 'sq']);
    $p = Participant::factory()->for($user)->create();
    $date = CourseDate::factory()->create(['capacity' => 5, 'starts_on' => now()->addWeek()]);

    $this->actingAs($user)->post(pfad('sq', "/buchen/{$date->id}"), ['participant_ids' => [$p->id], 'phone' => '0660 1', 'terms' => '1'])->assertRedirect();

    Notification::assertSentTo($user, BookingConfirmed::class, fn ($n, $ch, $notifiable, $locale) => $locale === 'sq');
    Notification::assertSentOnDemand(BookingReceivedForProvider::class, fn ($n, $ch, $notifiable, $locale) => $locale === 'en');
});

it('wählt die Teamsprache nur aus den erlaubten Sprachen', function () {
    app(Settings::class)->set('team_locale', 'fr');
    expect(app(Settings::class)->teamLocale())->toBe('de');
});

it('schickt Newsletter und Bestätigung in der Sprache des Abonnenten', function () {
    Notification::fake();
    Locale::using('sq', fn () => app(Subscribe::class)->handle('nl@example.at'));
    Notification::assertSentOnDemand(NewsletterConfirm::class, fn ($n, $ch, $notifiable, $locale) => $locale === 'sq');

    Mail::fake();
    $s = NewsletterSubscriber::sole();
    $s->forceFill(['confirmed_at' => now()])->save();
    $n = Newsletter::factory()->create();
    $d = NewsletterDelivery::forceCreate(['newsletter_id' => $n->id, 'newsletter_subscriber_id' => $s->id]);
    app()->setLocale('de');

    (new SendNewsletterToSubscriber($d->id))->handle();

    Mail::assertSent(NewsletterMail::class, function (NewsletterMail $mail) {
        return $mail->locale === 'sq' && str_contains($mail->render(), 'Çabonohu këtu');
    });
});

it('rendert PDFs in der übergebenen Sprache', function () {
    [, $booking] = kundeMitBuchung(null);
    app()->setLocale('de');

    $html = Locale::using('en', fn () => view('pdf.booking', ['booking' => $booking, 'site' => app(Settings::class)->all()])->render());
    expect($html)->toContain('Booking confirmation')->not->toContain('Anmeldebestätigung');
    expect(app()->getLocale())->toBe('de');
});

it('lässt den Admin die Teamsprache wählen', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/de/admin/einstellungen')->assertOk()->assertSee('name="team_locale"', false);
    $this->put('/de/admin/einstellungen', ['site_name' => 'Kursplatz', 'accent_color' => '#0e7490', 'team_locale' => 'fr'])
        ->assertSessionHasErrors('team_locale');
    $this->put('/de/admin/einstellungen', ['site_name' => 'Kursplatz', 'accent_color' => '#0e7490', 'team_locale' => 'sq'])
        ->assertSessionHasNoErrors();

    expect(app(Settings::class)->teamLocale())->toBe('sq');
});
