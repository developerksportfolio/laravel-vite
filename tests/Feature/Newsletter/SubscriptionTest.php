<?php

use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\NewsletterConfirm;
use Illuminate\Support\Facades\Notification;

const NL_STATUS = 'Bitte bestätige deine Anmeldung in der E-Mail, die wir dir geschickt haben.';

it('meldet an und schickt eine Bestätigungsmail', function () {
    Notification::fake();

    $this->post('/de/newsletter', ['email' => 'Neu@Example.at', 'name' => 'Nina', 'consent' => '1'])->assertRedirect()
        ->assertSessionHas('status', NL_STATUS);

    $s = NewsletterSubscriber::sole();
    expect([$s->email, $s->name, $s->confirmed_at, strlen($s->token)])->toBe(['neu@example.at', 'Nina', null, 40]);
    Notification::assertSentOnDemand(NewsletterConfirm::class, fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === 'neu@example.at');
});

it('bestätigt per Link mit Zeitpunkt und IP', function () {
    $s = NewsletterSubscriber::factory()->create();

    $this->post(route('newsletter.confirm.store', $s->token))->assertOk()->assertSee('Anmeldung bestätigt');
    $s->refresh();
    expect($s->confirmed_at)->not->toBeNull()->and($s->confirmed_ip)->toBe('127.0.0.1');

    $this->get(route('newsletter.confirm', str_repeat('x', 40)))->assertNotFound();
    $this->post(route('newsletter.confirm.store', str_repeat('x', 40)))->assertNotFound();
});

it('verrät nicht, ob eine Adresse schon angemeldet ist, und schickt höchstens eine Mail pro 10 Minuten', function () {
    Notification::fake();
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'da@example.at']);

    $this->post('/de/newsletter', ['email' => 'da@example.at', 'consent' => '1'])->assertSessionHas('status', NL_STATUS);
    Notification::assertNothingSent();

    $this->post('/de/newsletter', ['email' => 'neu@example.at', 'consent' => '1']);
    $this->post('/de/newsletter', ['email' => 'neu@example.at', 'consent' => '1']);
    Notification::assertSentOnDemandTimes(NewsletterConfirm::class, 1);

    $this->travel(11)->minutes();
    $this->post('/de/newsletter', ['email' => 'neu@example.at', 'consent' => '1']);
    Notification::assertSentOnDemandTimes(NewsletterConfirm::class, 2);
});

it('meldet ab und wieder an', function () {
    Notification::fake();
    $s = NewsletterSubscriber::factory()->confirmed()->create(['email' => 'weg@example.at']);
    $token = $s->token;

    $this->get(route('newsletter.unsubscribe', $token))->assertOk()->assertSee('Abmelden');
    $this->post(route('newsletter.unsubscribe.store', $token))->assertOk()->assertSee('abgemeldet');
    expect($s->refresh()->unsubscribed_at)->not->toBeNull();

    $this->post('/de/newsletter', ['email' => 'weg@example.at', 'consent' => '1']);
    $s->refresh();
    expect([$s->unsubscribed_at, $s->confirmed_at])->toBe([null, null])->and($s->token)->not->toBe($token);
    $this->get(route('newsletter.confirm', $token))->assertNotFound();
    Notification::assertSentOnDemand(NewsletterConfirm::class);
});

it('verlangt Einwilligung und ignoriert Bots', function () {
    Notification::fake();
    $this->post('/de/newsletter', ['email' => 'a@example.at'])->assertSessionHasErrorsIn('newsletter', 'consent');
    $this->post('/de/newsletter', ['email' => 'keine-mail', 'consent' => '1'])->assertSessionHasErrorsIn('newsletter', 'email');

    $this->post('/de/newsletter', ['email' => 'bot@example.at', 'consent' => '1', 'website' => 'http://spam'])->assertSessionHas('status', NL_STATUS);
    expect(NewsletterSubscriber::count())->toBe(0);
    Notification::assertNothingSent();
});

it('räumt alte unbestätigte Anmeldungen auf', function () {
    $alt = NewsletterSubscriber::factory()->create(['created_at' => now()->subDays(31), 'confirmation_sent_at' => now()->subDays(31)]);
    $neu = NewsletterSubscriber::factory()->create(['created_at' => now()->subDays(5), 'confirmation_sent_at' => now()->subDays(5)]);
    $ohneMail = NewsletterSubscriber::factory()->create(['created_at' => now()->subDays(40), 'confirmation_sent_at' => null]);
    $bestaetigt = NewsletterSubscriber::factory()->confirmed()->create(['created_at' => now()->subDays(90)]);

    $this->artisan('newsletter:prune')->assertSuccessful();

    expect([$alt->fresh(), $ohneMail->fresh(), $neu->fresh() !== null, $bestaetigt->fresh() !== null])->toBe([null, null, true, true]);
});

it('zeigt das Formular in der Fußzeile und auf /newsletter', function () {
    $this->get('/de/')->assertSee(route('newsletter.subscribe'), false);
    $this->get('/de/newsletter')->assertOk()->assertSee('Newsletter');
});

it('verbindet die Profil-Checkbox mit dem Bestätigungsweg', function () {
    Notification::fake();
    $u = User::factory()->create();
    $profil = fn (string $nl) => ['name' => $u->name, 'email' => $u->email, 'newsletter' => $nl];

    $this->actingAs($u)->put('/de/konto/profil', $profil('1'))->assertSessionHasNoErrors();
    $s = NewsletterSubscriber::where('email', $u->email)->sole();
    expect([$s->user_id, $s->confirmed_at])->toBe([$u->id, null]);
    Notification::assertSentOnDemand(NewsletterConfirm::class);
    $this->get('/de/konto/profil')->assertSee('Bestätigung ausstehend');

    $this->put('/de/konto/profil', $profil('0'));
    expect($s->refresh()->unsubscribed_at)->not->toBeNull();
});

it('löscht erneute Anmeldungen nicht beim Aufräumen', function () {
    Notification::fake();
    $s = NewsletterSubscriber::factory()->confirmed()->create(['email' => 'zurueck@example.at', 'created_at' => now()->subYear(), 'unsubscribed_at' => now()->subMonths(2)]);

    $this->post('/de/newsletter', ['email' => 'zurueck@example.at', 'consent' => '1']);
    $this->artisan('newsletter:prune')->assertSuccessful();

    expect($s->fresh())->not->toBeNull();
    $this->get(route('newsletter.confirm', $s->fresh()->token))->assertOk();
});

it('bestätigt erst per Klick, nicht schon beim Öffnen des Links', function () {
    $s = NewsletterSubscriber::factory()->create();

    $this->get(route('newsletter.confirm', $s->token))->assertOk()->assertSee('Anmeldung bestätigen');
    expect($s->refresh()->confirmed_at)->toBeNull();

    $this->post(route('newsletter.confirm.store', $s->token))->assertOk()->assertSee('Anmeldung bestätigt');
    expect($s->refresh()->confirmed_at)->not->toBeNull()->and($s->confirmed_ip)->toBe('127.0.0.1');
});
