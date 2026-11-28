<?php

use App\Enums\BillingStatus;
use App\Enums\BookingStatus;
use App\Enums\PaymentType;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\CourseDate;
use App\Models\Trainer;
use App\Models\TrainerBilling;
use App\Models\User;
use App\Support\DashboardStats;
use App\Support\Money;
use Illuminate\Support\Carbon;

it('zählt Buchungen heute und in dieser Woche ohne Stornos', function () {
    $this->travelTo(Carbon::parse('2026-11-25 10:00')); // Mittwoch
    Booking::factory()->create(['created_at' => '2026-11-25 08:00']);
    Booking::factory()->create(['created_at' => '2026-11-23 09:00']); // Montag
    Booking::factory()->create(['created_at' => '2026-11-22 23:30']); // Sonntag der Vorwoche
    Booking::factory()->create(['created_at' => '2026-11-25 09:00', 'status' => BookingStatus::Cancelled]);

    $s = app(DashboardStats::class);
    expect([$s->bookingsToday(), $s->bookingsThisWeek()])->toBe([1, 2]);
});

it('zählt nur kommende volle Termine und Wartende in kommenden Terminen', function () {
    $voll = CourseDate::factory()->create(['capacity' => 1, 'starts_on' => today()->addDay()]);
    Booking::factory()->for($voll)->create();
    Booking::factory()->for($voll)->waitlist()->create();
    $alt = CourseDate::factory()->create(['capacity' => 1, 'starts_on' => today()->subDay()]);
    Booking::factory()->for($alt)->create();
    Booking::factory()->for($alt)->waitlist()->create();
    CourseDate::factory()->create(['capacity' => 0, 'starts_on' => today()->addDay()]);

    $s = app(DashboardStats::class);
    expect([$s->fullUpcomingDates(), $s->waitlistUpcoming()])->toBe([1, 1]);
});

it('summiert offene Zahlungen wie der Listenfilter', function () {
    Booking::factory()->create(['price_cents' => 8900]);
    $teil = Booking::factory()->create(['price_cents' => 5000]);
    BookingPayment::factory()->for($teil)->create(['type' => PaymentType::Payment, 'amount_cents' => 2000]);
    Booking::factory()->waitlist()->create(['price_cents' => 8900]);
    $storno = Booking::factory()->create(['price_cents' => 8900, 'status' => BookingStatus::Cancelled]);
    BookingPayment::factory()->for($storno)->create(['type' => PaymentType::CancellationFee, 'amount_cents' => 1500]);

    expect(app(DashboardStats::class)->openPayments())->toBe(['count' => 3, 'cents' => 13400])
        ->and(Booking::whereOpen()->count())->toBe(3);
});

it('liefert die nächsten Termine und die neuesten Buchungen', function () {
    $bald = CourseDate::factory()->create(['starts_on' => today()->addDays(2)]);
    CourseDate::factory()->create(['starts_on' => today()->addDays(10)]);
    Booking::factory()->count(6)->create();

    $s = app(DashboardStats::class);
    expect($s->nextDates()->pluck('id')->all())->toContain($bald->id)
        ->and($s->nextDates()->every(fn ($d) => $d->starts_on->lte(today()->addDays(7))))->toBeTrue()
        ->and($s->latestBookings())->toHaveCount(5);
});

it('zeigt Mitarbeitern Kennzahlen ohne Trainer-Abrechnung', function () {
    $this->actingAs(User::factory()->mitarbeiter()->create())->get('/de/admin')->assertOk()
        ->assertSee('Offene Zahlungen')->assertSee(route('admin.bookings.index', ['zahlung' => 'offen']), false)
        ->assertSee(route('admin.bookings.index', ['status' => 'waitlist']), false)
        ->assertDontSee('Eingereichte Abrechnungen');
});

it('zeigt Admins eingereichte Abrechnungen', function () {
    TrainerBilling::factory()->create(['status' => BillingStatus::Submitted]);

    $this->actingAs(User::factory()->admin()->create())->get('/de/admin')->assertOk()
        ->assertSee('Eingereichte Abrechnungen')->assertSee(route('admin.payroll.index', ['status' => 'submitted']), false);
});

it('zeigt Trainern ihre nächsten Termine und ihren Saldo', function () {
    $u = User::factory()->trainer()->create();
    $t = Trainer::factory()->create(['user_id' => $u->id]);
    $date = CourseDate::factory()->create(['trainer_id' => $t->id, 'starts_on' => today()->addDay()]);
    $date->course->update(['title' => 'Trainerkurs']);
    TrainerBilling::factory()->for($t)->create(['status' => BillingStatus::Approved, 'amount_cents' => 18000]);
    TrainerBilling::factory()->for($t)->create(['status' => BillingStatus::Draft, 'period' => '2026-01']);

    $this->actingAs($u)->get('/de/admin')->assertOk()
        ->assertSee('Trainerkurs')->assertSee(Money::format(18000))->assertSee('1 Entwurf')
        ->assertDontSee('Offene Zahlungen');
});

it('zeigt Trainern ohne Datensatz einen Hinweis', function () {
    $this->actingAs(User::factory()->trainer()->create())->get('/de/admin')->assertOk()
        ->assertSee('Dein Konto ist noch keinem Trainer zugeordnet.');
});

it('beginnt die Woche unabhängig vom Locale am Montag', function () {
    Carbon::setLocale('en_US');
    $this->travelTo(Carbon::parse('2026-11-25 10:00'));
    Booking::factory()->create(['created_at' => '2026-11-22 12:00']); // Sonntag

    expect(app(DashboardStats::class)->bookingsThisWeek())->toBe(0);
    Carbon::setLocale('de');
});
