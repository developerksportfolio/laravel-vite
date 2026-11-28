<?php

use App\Models\CourseDate;
use App\Models\NewsletterSubscriber;
use App\Models\Participant;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->date = CourseDate::factory()->create(['capacity' => 5, 'starts_on' => now()->addWeek()]);
});

function kundeIn(string $locale): User
{
    $user = User::factory()->create(['locale' => $locale]);
    Participant::factory()->for($user)->create(['first_name' => 'Lena']);

    return $user;
}

it('zeigt Konto, Teilnehmer, Profil, Gutscheine und Buchen auf Englisch', function () {
    $user = kundeIn('en');
    $t = VoucherTemplate::factory()->create();

    $this->actingAs($user)->get(pfad('en', '/konto'))->assertOk()->assertSee('My bookings')->assertDontSee('Meine Buchungen');
    $this->get(pfad('en', '/konto/teilnehmer'))->assertOk()->assertSee('Participants')->assertSee('Lena')->assertDontSee('Teilnehmer hinzufügen');
    $this->get(pfad('en', '/konto/profil'))->assertOk()->assertSee('Profile')->assertDontSee('Passwort ändern');
    $this->get(pfad('en', '/konto/gutscheine'))->assertOk()->assertSee('My vouchers')->assertDontSee('Meine Gutscheine');
    $this->get(pfad('en', '/gutscheine'))->assertOk()->assertSee('Vouchers')->assertDontSee('Gutscheine verschenken');
    $this->get(pfad('en', "/gutscheine/{$t->slug}"))->assertOk()->assertSee('Order voucher')->assertDontSee('Gutschein bestellen');
    $this->get(pfad('en', "/buchen/{$this->date->id}"))->assertOk()->assertSee('Confirm booking')->assertDontSee('Verbindlich buchen');
    $this->get(pfad('en', '/newsletter'))->assertOk()->assertSee('Subscribe')->assertDontSee('Anmelden');
});

it('zeigt Konto und Buchen auf Albanisch', function () {
    $this->actingAs(kundeIn('sq'))->get(pfad('sq', '/konto'))->assertOk()->assertSee('Rezervimet e mia')->assertDontSee('Meine Buchungen');
    $this->get(pfad('sq', "/buchen/{$this->date->id}"))->assertOk()->assertSee('Konfirmo rezervimin')->assertDontSee('Verbindlich buchen');
});

it('meldet Validierungsfehler auf Englisch', function () {
    $this->actingAs(kundeIn('en'))->post(pfad('en', "/buchen/{$this->date->id}"), ['participant_ids' => [], 'phone' => '0660 1', 'terms' => '1'])
        ->assertSessionHasErrors(['participant_ids' => 'Please choose at least one participant.']);
});

it('meldet einen ungültigen Gutscheincode auf Englisch', function () {
    $user = kundeIn('en');
    $this->actingAs($user)->post(pfad('en', "/buchen/{$this->date->id}"), [
        'participant_ids' => [$user->participants()->value('id')], 'phone' => '0660 1', 'terms' => '1', 'voucher_code' => 'XXXX-XXXX',
    ])->assertSessionHasErrors(['voucher_code' => 'This voucher code is invalid or can no longer be redeemed.']);
});

it('merkt sich die Sprache bei Newsletter-Anmeldung und Gutschein-Bestellung', function () {
    $this->post(pfad('sq', '/newsletter'), ['email' => 'nl@example.at', 'consent' => '1'])->assertRedirect();
    expect(NewsletterSubscriber::sole()->locale)->toBe('sq');

    $t = VoucherTemplate::factory()->create();
    $this->actingAs(kundeIn('en'))->post(pfad('en', "/gutscheine/{$t->slug}"), ['value_cents' => 5000, 'terms' => '1'])->assertRedirect();
    expect(Voucher::sole()->locale)->toBe('en');
});
