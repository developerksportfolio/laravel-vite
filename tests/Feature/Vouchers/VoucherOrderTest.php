<?php

use App\Enums\VoucherSource;
use App\Enums\VoucherStatus;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use App\Notifications\VoucherRequested;
use App\Notifications\VoucherRequestedForProvider;
use App\Support\Settings;
use Illuminate\Support\Facades\Notification;

it('zeigt nur veröffentlichte Vorlagen', function () {
    $t = VoucherTemplate::factory()->create(['title' => 'Schwimm-Gutschein']);
    $d = VoucherTemplate::factory()->create(['title' => 'Geheim-Gutschein', 'is_published' => false]);

    $this->get('/de/gutscheine')->assertOk()->assertSee('Schwimm-Gutschein')->assertDontSee('Geheim-Gutschein');
    $this->get("/de/gutscheine/{$t->slug}")->assertOk()->assertSee("€\u{00A0}50,00", false);
    $this->get("/de/gutscheine/{$d->slug}")->assertNotFound();
    $this->get('/de/')->assertSee(route('vouchers.index'), false);
});

it('bestellt einen Gutschein als Anfrage und informiert Kunde und Team', function () {
    Notification::fake();
    app(Settings::class)->set('contact_email', 'team@example.at');
    app(Settings::class)->set('voucher_payment_info', 'IBAN AT61 1904 3002 3457 3201');
    $user = User::factory()->create(['name' => 'Eva Graf']);
    $t = VoucherTemplate::factory()->create();

    $this->actingAs($user)->post("/de/gutscheine/{$t->slug}", ['value_cents' => 5000, 'recipient_name' => 'Oma', 'message' => 'Alles Gute!', 'terms' => '1'])
        ->assertRedirect(route('account.vouchers.index'));

    $v = Voucher::sole();
    expect([$v->status, $v->source, $v->code, $v->value_cents, $v->remaining_cents, $v->buyer_id, $v->buyer_email, $v->recipient_name])
        ->toBe([VoucherStatus::Requested, VoucherSource::Order, null, 5000, 5000, $user->id, $user->email, 'Oma']);
    Notification::assertSentTo($user, VoucherRequested::class, fn ($n) => str_contains($n->toMail($user)->render(), 'IBAN AT61'));
    Notification::assertSentOnDemand(VoucherRequestedForProvider::class);
});

it('lehnt Werte außerhalb der Vorlage und unveröffentlichte Vorlagen ab', function () {
    $user = User::factory()->create();
    $t = VoucherTemplate::factory()->create();
    $this->actingAs($user)->post("/de/gutscheine/{$t->slug}", ['value_cents' => 4200, 'terms' => '1'])->assertSessionHasErrors('value_cents');

    $d = VoucherTemplate::factory()->create(['is_published' => false]);
    $this->post("/de/gutscheine/{$d->slug}", ['value_cents' => 5000, 'terms' => '1'])->assertNotFound();
    expect(Voucher::count())->toBe(0);
});

it('verlangt Login und AGB', function () {
    $t = VoucherTemplate::factory()->create();
    $this->post("/de/gutscheine/{$t->slug}", ['value_cents' => 5000, 'terms' => '1'])->assertRedirect('/de/login');
    $this->actingAs(User::factory()->create())->post("/de/gutscheine/{$t->slug}", ['value_cents' => 5000])->assertSessionHasErrors('terms');
});

it('zeigt nur eigene Gutscheine und PDFs', function () {
    $user = User::factory()->create();
    $eigen = Voucher::factory()->active()->create(['buyer_id' => $user->id, 'value_cents' => 7500, 'remaining_cents' => 2500]);
    $angefragt = Voucher::factory()->create(['buyer_id' => $user->id]);
    $fremd = Voucher::factory()->active()->create();

    $this->actingAs($user)->get('/de/konto/gutscheine')->assertOk()
        ->assertSee($eigen->code)->assertSee("€\u{00A0}25,00", false)->assertSee('Angefragt')->assertDontSee($fremd->code);
    $this->get("/de/konto/gutscheine/{$eigen->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get("/de/konto/gutscheine/{$angefragt->id}/pdf")->assertNotFound();
    $this->get("/de/konto/gutscheine/{$fremd->id}/pdf")->assertNotFound();
});
