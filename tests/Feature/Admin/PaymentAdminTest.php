<?php

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\User;
use App\Support\Settings;

beforeEach(fn () => $this->actingAs(User::factory()->mitarbeiter()->create()));

it('bucht eine Zahlung und löscht sie wieder', function () {
    $b = Booking::factory()->create(['price_cents' => 8900]);

    $this->post("/de/admin/buchungen/{$b->id}/zahlungen", ['type' => 'payment', 'amount' => '89,00', 'booked_on' => today()->toDateString(), 'method' => 'Bar'])
        ->assertRedirect(route('admin.bookings.show', $b));

    $p = BookingPayment::sole();
    expect([$p->amount_cents, $p->created_by, $b->refresh()->paymentStatus()])->toBe([8900, auth()->id(), PaymentStatus::Paid]);

    $this->delete("/de/admin/buchungen/{$b->id}/zahlungen/{$p->id}")->assertRedirect();
    expect(BookingPayment::count())->toBe(0);
});

it('prüft Betrag, Art, Datum und Zahlungsart', function () {
    $b = Booking::factory()->create();

    $this->post("/de/admin/buchungen/{$b->id}/zahlungen", ['type' => 'geschenk', 'amount' => '0', 'booked_on' => 'gestern', 'method' => 'Bitcoin'])
        ->assertSessionHasErrors(['type', 'amount', 'booked_on', 'method']);
    expect(BookingPayment::count())->toBe(0);
});

it('löscht keine Zahlung einer fremden Buchung', function () {
    $p = BookingPayment::factory()->create();
    $andere = Booking::factory()->create();

    $this->delete("/de/admin/buchungen/{$andere->id}/zahlungen/{$p->id}")->assertNotFound();
    expect($p->fresh())->not->toBeNull();
});

it('ändert die Zahlungsarten in den Einstellungen', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->put('/de/admin/einstellungen', ['site_name' => 'Kursplatz', 'accent_color' => '#0e7490', 'payment_methods' => 'Bar, PayPal ,'])
        ->assertSessionHasNoErrors();

    expect(app(Settings::class)->paymentMethods())->toBe(['Bar', 'PayPal']);
});
