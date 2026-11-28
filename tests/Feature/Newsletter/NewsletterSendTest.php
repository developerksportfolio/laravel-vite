<?php

use App\Actions\Newsletter\SendNewsletter;
use App\Enums\NewsletterStatus;
use App\Enums\VoucherSource;
use App\Jobs\SendNewsletterToSubscriber;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->admin = User::factory()->mitarbeiter()->create(['email' => 'team@example.at']);
    $this->actingAs($this->admin);
});

it('legt Ausgaben an und bearbeitet sie im Entwurf', function () {
    $this->post('/de/admin/newsletter/ausgaben', ['subject' => 'Herbstkurse', 'body' => '<p>Jetzt buchen</p><script>x()</script>'])->assertRedirect();
    $n = Newsletter::sole();
    expect([$n->subject, $n->status, $n->body])->toBe(['Herbstkurse', NewsletterStatus::Draft, '<p>Jetzt buchen</p>']);

    $this->put("/de/admin/newsletter/ausgaben/{$n->id}", ['subject' => 'Winterkurse', 'body' => '<p>Neu</p>'])->assertRedirect();
    expect($n->refresh()->subject)->toBe('Winterkurse');
    $this->get('/de/admin/newsletter/ausgaben')->assertOk()->assertSee('Winterkurse');
    $this->get("/de/admin/newsletter/ausgaben/{$n->id}/vorschau")->assertOk()->assertSee('Neu')->assertSee('abmelden');
});

it('prüft den Aktionsgutschein gegen die Werte der Vorlage', function () {
    $t = VoucherTemplate::factory()->create(['values' => [1000, 2000]]);
    $this->post('/de/admin/newsletter/ausgaben', ['subject' => 'X', 'body' => '<p>x</p>', 'voucher_template_id' => $t->id, 'voucher_value_cents' => 1500])
        ->assertSessionHasErrors('voucher_value_cents');
});

it('versendet an bestätigte Abonnenten genau einmal', function () {
    Mail::fake();
    $a = NewsletterSubscriber::factory()->confirmed()->create();
    NewsletterSubscriber::factory()->confirmed()->create();
    NewsletterSubscriber::factory()->create();
    NewsletterSubscriber::factory()->confirmed()->create(['unsubscribed_at' => now()]);
    $n = Newsletter::factory()->create();

    $this->post("/de/admin/newsletter/ausgaben/{$n->id}/senden")->assertRedirect()->assertSessionHas('status', 'Newsletter wird an 2 Abonnenten versendet.');

    Mail::assertSent(NewsletterMail::class, 2);
    $n->refresh();
    expect([$n->status, $n->recipients_count, $n->sent_at !== null])->toBe([NewsletterStatus::Sent, 2, true]);

    $delivery = NewsletterDelivery::where('newsletter_subscriber_id', $a->id)->sole();
    (new SendNewsletterToSubscriber($delivery->id))->handle();
    Mail::assertSent(NewsletterMail::class, 2);
});

it('überspringt Personen, die sich während des Versands abmelden', function () {
    Mail::fake();
    Queue::fake();
    $s = NewsletterSubscriber::factory()->confirmed()->create();
    $n = Newsletter::factory()->create();
    app(SendNewsletter::class)->handle($n, $this->admin);

    $s->forceFill(['unsubscribed_at' => now()])->save();
    (new SendNewsletterToSubscriber(NewsletterDelivery::sole()->id))->handle();

    Mail::assertNothingSent();
    expect(NewsletterDelivery::sole()->sent_at)->toBeNull()->and($n->refresh()->status)->toBe(NewsletterStatus::Sent);
});

it('legt pro Empfänger einen eigenen Aktionsgutschein an', function () {
    Mail::fake();
    $t = VoucherTemplate::factory()->create(['values' => [1000]]);
    NewsletterSubscriber::factory()->confirmed()->count(2)->create();
    $n = Newsletter::factory()->create(['voucher_template_id' => $t->id, 'voucher_value_cents' => 1000]);

    app(SendNewsletter::class)->handle($n, $this->admin);

    $vouchers = Voucher::all();
    expect($vouchers)->toHaveCount(2)
        ->and($vouchers->pluck('code')->unique())->toHaveCount(2)
        ->and($vouchers->every(fn ($v) => $v->source === VoucherSource::Campaign && $v->isRedeemable() && $v->value_cents === 1000))->toBeTrue()
        ->and(NewsletterDelivery::whereNull('voucher_id')->exists())->toBeFalse();
    Mail::assertSent(NewsletterMail::class, fn (NewsletterMail $m) => $m->voucher !== null && count($m->attachments()) === 1);
});

it('setzt Abmeldelink und List-Unsubscribe', function () {
    $s = NewsletterSubscriber::factory()->confirmed()->create();
    $mail = new NewsletterMail(Newsletter::factory()->create(), $s);

    $mail->assertSeeInHtml(route('newsletter.unsubscribe', $s->token));
    expect($mail->headers()->text['List-Unsubscribe'])->toContain('<'.route('newsletter.unsubscribe', $s->token).'>');
});

it('versendet nicht ohne Abonnenten und nicht zweimal', function () {
    Mail::fake();
    $n = Newsletter::factory()->create();
    $this->post("/de/admin/newsletter/ausgaben/{$n->id}/senden")->assertSessionHasErrors(['newsletter' => 'Es gibt noch keine bestätigten Abonnenten.']);
    expect($n->refresh()->status)->toBe(NewsletterStatus::Draft);

    NewsletterSubscriber::factory()->confirmed()->create();
    $this->post("/de/admin/newsletter/ausgaben/{$n->id}/senden");
    $this->post("/de/admin/newsletter/ausgaben/{$n->id}/senden")->assertSessionHasErrors('newsletter');
    Mail::assertSent(NewsletterMail::class, 1);
});

it('schickt eine Testmail an die eigene Adresse', function () {
    Mail::fake();
    $n = Newsletter::factory()->create();

    $this->post("/de/admin/newsletter/ausgaben/{$n->id}/test")->assertRedirect();

    Mail::assertSent(NewsletterMail::class, fn (NewsletterMail $m) => $m->hasTo('team@example.at'));
    expect(NewsletterDelivery::count())->toBe(0)->and($n->refresh()->status)->toBe(NewsletterStatus::Draft);
});

it('sperrt Bearbeiten und Löschen nach dem Versand', function () {
    $n = Newsletter::factory()->create(['status' => NewsletterStatus::Sent]);
    $this->put("/de/admin/newsletter/ausgaben/{$n->id}", ['subject' => 'Neu', 'body' => '<p>x</p>'])->assertForbidden();
    $this->delete("/de/admin/newsletter/ausgaben/{$n->id}")->assertForbidden();
});

it('sperrt Ausgaben für Kunden', function () {
    $this->actingAs(User::factory()->create())->get('/de/admin/newsletter/ausgaben')->assertForbidden();
});
