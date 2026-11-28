<?php

use App\Actions\Newsletter\SendNewsletter;
use App\Actions\Newsletter\Subscribe;
use App\Enums\NewsletterStatus;
use App\Jobs\SendNewsletterToSubscriber;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('setzt einen hängengebliebenen Versand fort, ohne doppelt zu senden', function () {
    Queue::fake();
    [$a, $b] = NewsletterSubscriber::factory()->confirmed()->count(2)->create()->all();
    $n = Newsletter::factory()->create();
    app(SendNewsletter::class)->handle($n, User::factory()->admin()->create());
    NewsletterDelivery::where('newsletter_subscriber_id', $a->id)->update(['sent_at' => now()]);
    Queue::fake();

    $this->actingAs(User::factory()->mitarbeiter()->create())
        ->post(route('admin.newsletters.resume', $n))->assertRedirect()
        ->assertSessionHas('status', 'Versand fortgesetzt: 1 offene Empfänger.');

    Queue::assertPushed(SendNewsletterToSubscriber::class, 1);
    Queue::assertPushed(SendNewsletterToSubscriber::class, fn ($job) => $job->deliveryId === NewsletterDelivery::where('newsletter_subscriber_id', $b->id)->value('id'));
});

it('schließt einen Versand ohne offene Empfänger ab', function () {
    Queue::fake();
    $s = NewsletterSubscriber::factory()->confirmed()->create();
    $n = Newsletter::factory()->create();
    app(SendNewsletter::class)->handle($n, User::factory()->admin()->create());
    $s->forceFill(['unsubscribed_at' => now()])->save();

    expect(app(SendNewsletter::class)->resume($n))->toBe(0)->and($n->refresh()->status)->toBe(NewsletterStatus::Sent);
});

it('setzt keinen Entwurf und keinen fertigen Versand fort', function (NewsletterStatus $status) {
    $n = Newsletter::factory()->create(['status' => $status]);

    $this->actingAs(User::factory()->mitarbeiter()->create())
        ->post(route('admin.newsletters.resume', $n))
        ->assertSessionHasErrors(['newsletter' => 'Nur laufende Versände können fortgesetzt werden.']);
})->with([NewsletterStatus::Draft, NewsletterStatus::Sent]);

it('meldet per Ein-Klick ohne Login und ohne CSRF-Token ab', function () {
    $s = NewsletterSubscriber::factory()->confirmed()->create();

    $this->withMiddleware()->post(route('newsletter.unsubscribe.oneclick', $s->token), ['List-Unsubscribe' => 'One-Click'])->assertOk();
    expect($s->refresh()->unsubscribed_at)->not->toBeNull();

    $this->post(route('newsletter.unsubscribe.oneclick', str_repeat('x', 40)))->assertNotFound();
    // Ältere Mailprogramme öffnen den Link per GET: Weiterleitung zur Abmeldeseite, ohne etwas zu ändern.
    $t = NewsletterSubscriber::factory()->confirmed()->create();
    $this->get(route('newsletter.unsubscribe.oneclick', $t->token))->assertRedirect(route('newsletter.unsubscribe', $t->token));
    expect($t->refresh()->unsubscribed_at)->toBeNull();
});

it('setzt List-Unsubscribe-Post', function () {
    $s = NewsletterSubscriber::factory()->confirmed()->create();
    $headers = (new NewsletterMail(Newsletter::factory()->create(), $s))->headers()->text;

    expect($headers['List-Unsubscribe-Post'])->toBe('List-Unsubscribe=One-Click')
        ->and($headers['List-Unsubscribe'])->toBe('<'.route('newsletter.unsubscribe.oneclick', $s->token).'>, <'.route('newsletter.unsubscribe', $s->token).'>');
});

it('übersteht eine doppelte gleichzeitige Anmeldung', function () {
    Notification::fake();
    $once = false;
    NewsletterSubscriber::creating(function () use (&$once) {
        if (! $once) {
            $once = true;
            DB::table('newsletter_subscribers')->insert(['email' => 'zwei@example.at', 'token' => str_repeat('a', 40), 'confirmation_sent_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }
    });

    app(Subscribe::class)->handle('zwei@example.at');

    expect(NewsletterSubscriber::where('email', 'zwei@example.at')->count())->toBe(1);
});

it('zeigt auf 404-Seiten mit Sitzung das Formular samt CSRF-Token', function () {
    // Unbekannte Adressen laufen jetzt über die Fallback-Route (mit Sitzung) – das Formular funktioniert dort.
    $this->get('/de/gibt-es-nicht')->assertNotFound()
        ->assertSee('name="consent"', false)->assertSee('name="_token"', false);
});
