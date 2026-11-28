<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentType;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\CourseDate;
use App\Models\User;
use App\Notifications\BookingCancelled;
use App\Notifications\WaitlistPromoted;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => $this->actingAs(User::factory()->mitarbeiter()->create()));

it('listet Buchungen und filtert nach Suche, Status und offenen Zahlungen', function () {
    $mia = Booking::factory()->create(['price_cents' => 5000]);
    $mia->participant->update(['first_name' => 'Mia', 'last_name' => 'Berger']);
    $bezahlt = Booking::factory()->create(['price_cents' => 5000]);
    $bezahlt->participant->update(['first_name' => 'Paul', 'last_name' => 'Zahler']);
    BookingPayment::factory()->for($bezahlt)->create(['type' => PaymentType::Payment, 'amount_cents' => 5000]);
    $warte = Booking::factory()->waitlist()->create();
    $warte->participant->update(['first_name' => 'Wanda', 'last_name' => 'Warte']);
    // Kontonamen festlegen – Zufallsnamen könnten sonst den Suchbegriff enthalten.
    foreach ([$mia, $bezahlt, $warte] as $b) {
        $b->participant->user->update(['name' => $b->participant->full_name, 'email' => 'konto'.$b->id.'@example.test']);
    }

    $this->get('/de/admin/buchungen?q=berger')->assertOk()->assertSee('Mia Berger')->assertDontSee('Wanda Warte');
    $this->get('/de/admin/buchungen?status=waitlist')->assertSee('Wanda Warte')->assertDontSee('Mia Berger');
    $this->get('/de/admin/buchungen?zahlung=offen')->assertSee('Mia Berger')->assertDontSee('Paul Zahler');
    $this->get('/de/admin/buchungen?termin='.$mia->course_date_id)->assertSee('Mia Berger')->assertDontSee('Paul Zahler');
});

it('zeigt eine Buchung mit Kontakt und Summen', function () {
    $b = Booking::factory()->create(['price_cents' => 8900]);

    $this->get("/de/admin/buchungen/{$b->id}")->assertOk()
        ->assertSee($b->participant->user->email)->assertSee("€\u{00A0}89,00", false)->assertSee('offen');
});

it('speichert die interne Notiz', function () {
    $b = Booking::factory()->create();

    $this->put("/de/admin/buchungen/{$b->id}/notiz", ['note' => 'Allergie: Nüsse'])->assertRedirect(route('admin.bookings.show', $b));

    expect($b->refresh()->note)->toBe('Allergie: Nüsse');
});

it('storniert als Admin auch nach der Frist, mit Gebühr, und lässt nachrücken', function () {
    Notification::fake();
    $date = CourseDate::factory()->create(['capacity' => 1, 'cancel_until' => today()->subDay(), 'starts_on' => today()->addDays(3)]);
    $b = Booking::factory()->for($date)->create(['price_cents' => 8900]);
    $w = Booking::factory()->for($date)->waitlist()->create();

    $this->post("/de/admin/buchungen/{$b->id}/stornieren", ['fee' => '20,00', 'notify' => '1'])->assertRedirect(route('admin.bookings.show', $b));

    expect($b->refresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($b->openCents())->toBe(2000)
        ->and($b->payments->sole()->type)->toBe(PaymentType::CancellationFee)
        ->and($w->refresh()->status)->toBe(BookingStatus::Confirmed);
    Notification::assertSentTo($b->participant->user, BookingCancelled::class);
    Notification::assertSentTo($w->participant->user, WaitlistPromoted::class);
});

it('storniert ohne Mail, wenn abgewählt', function () {
    Notification::fake();
    $b = Booking::factory()->create();

    $this->post("/de/admin/buchungen/{$b->id}/stornieren", [])->assertRedirect();

    expect($b->refresh()->status)->toBe(BookingStatus::Cancelled)->and($b->payments)->toHaveCount(0);
    Notification::assertNothingSentTo($b->participant->user);
});

it('legt bei bereits stornierter Buchung keine zweite Gebühr an', function () {
    $b = Booking::factory()->create();

    $this->post("/de/admin/buchungen/{$b->id}/stornieren", ['fee' => '10']);
    $this->post("/de/admin/buchungen/{$b->id}/stornieren", ['fee' => '10']);

    expect(BookingPayment::count())->toBe(1);
});

it('prüft die Stornogebühr', function () {
    $b = Booking::factory()->create();

    $this->post("/de/admin/buchungen/{$b->id}/stornieren", ['fee' => 'viel'])->assertSessionHasErrors('fee');
    expect($b->refresh()->status)->toBe(BookingStatus::Confirmed);
});
