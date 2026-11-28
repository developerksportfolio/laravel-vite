<?php

use App\Http\Middleware\PreventRequestForgery;
use App\Jobs\SendNewsletterToSubscriber;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\WaitlistPromoted;
use App\Routing\LocalizedRoutes;
use App\Support\Locale;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mime\Email;

/** @return list<Email> */
function gesendeteMails(): array
{
    return array_map(fn ($m) => $m->getOriginalMessage(), iterator_to_array(app('mailer')->getSymfonyTransport()->messages()));
}

it('verlinkt Kundenmails in der Sprache des Empfängers, auch wenn ein deutscher Admin sie auslöst', function () {
    $kunde = User::factory()->create(['locale' => 'sq']);
    $p = Participant::factory()->for($kunde)->create();
    $booking = Booking::factory()->for($p)->for(CourseDate::factory()->create(['starts_on' => now()->addWeek()]))->create();
    app()->setLocale('de');

    $kunde->notify(new WaitlistPromoted($booking));

    $html = (string) collect(gesendeteMails())->first()?->getHtmlBody();
    expect($html)->toContain('/sq/llogaria')->not->toContain('/de/konto');
});

it('setzt List-Unsubscribe in der Sprache des Abonnenten (Queue, ohne Request)', function () {
    $s = NewsletterSubscriber::forceCreate(['email' => 'nl@example.at', 'token' => str_repeat('b', 40), 'locale' => 'en', 'confirmed_at' => now()]);
    $n = Newsletter::factory()->create();
    $d = NewsletterDelivery::forceCreate(['newsletter_id' => $n->id, 'newsletter_subscriber_id' => $s->id]);
    app()->setLocale('de');

    (new SendNewsletterToSubscriber($d->id))->handle();

    $header = collect(gesendeteMails())->first()?->getHeaders()->get('List-Unsubscribe')?->getBodyAsString();
    expect($header)->toContain('/en/newsletter/unsubscribe/'.$s->token.'/now>')
        ->toContain('/en/newsletter/unsubscribe/'.$s->token.'>');
});

it('lässt alte signierte Bestätigungslinks funktionieren', function () {
    $u = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('legacy.verification.verify', now()->addHour(), ['id' => $u->id, 'hash' => sha1($u->email)]);
    expect($url)->toContain('/email/verify/')->not->toContain('/de/');

    $this->actingAs($u)->get($url)->assertRedirect();
    expect($u->refresh()->hasVerifiedEmail())->toBeTrue();
});

it('nimmt die Ein-Klick-Abmeldung an der alten Adresse an', function () {
    $s = NewsletterSubscriber::forceCreate(['email' => 'eins@example.at', 'token' => str_repeat('c', 40), 'confirmed_at' => now()]);

    $this->withMiddleware()->post('/newsletter/abmelden/'.$s->token.'/sofort', ['List-Unsubscribe' => 'One-Click'])->assertOk();
    expect($s->refresh()->unsubscribed_at)->not->toBeNull();
});

it('zeigt alte Token-Seiten ohne Weiterleitung', function () {
    $s = NewsletterSubscriber::forceCreate(['email' => 'zwei@example.at', 'token' => str_repeat('d', 40), 'confirmed_at' => now()]);

    $this->get('/newsletter/abmelden/'.$s->token)->assertOk();
    $this->get('/reset-password/abc?email=x@example.at')->assertOk();
});

it('bestätigt neue Registrierungen mit Link in der Sprache', function () {
    Notification::fake();
    $this->get('/en/register');
    $this->post('/en/register', ['name' => 'Eva Graf', 'email' => 'eva@example.at', 'password' => 'Sicher-Passwort-2026!', 'password_confirmation' => 'Sicher-Passwort-2026!']);

    $user = User::where('email', 'eva@example.at')->sole();
    Notification::assertSentTo($user, VerifyEmail::class, function ($n) use ($user) {
        $mail = Locale::using('en', fn () => $n->toMail($user));

        return str_contains((string) $mail->actionUrl, '/en/email/verify/');
    });
});

it('nimmt die Ein-Klick-Abmeldung in allen Sprachen ohne CSRF-Token an (echte CSRF-Prüfung)', function () {
    // Laravel überspringt die CSRF-Prüfung in Tests – hier eine Variante, die wirklich prüft.
    app()->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
    {
        protected function runningUnitTests()
        {
            return false;
        }
    });
    $this->withMiddleware()->post('/de/newsletter', ['email' => 'x@example.at'])->assertStatus(419);

    foreach (['de', 'en', 'sq'] as $i => $locale) {
        $s = NewsletterSubscriber::forceCreate(['email' => "csrf{$i}@example.at", 'token' => str_repeat((string) $i, 40), 'confirmed_at' => now()]);
        $url = LocalizedRoutes::urlFor($locale, 'newsletter.unsubscribe.oneclick', $s->token);
        $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk();
        expect($s->refresh()->unsubscribed_at)->not->toBeNull();
    }
});
