<?php

use App\Actions\Bookings\BookCourseDate;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;

it('berechnet offene Beträge aus Preis, Gebühren und Zahlungen', function () {
    $b = Booking::factory()->create(['price_cents' => 8900]);
    expect([$b->dueCents(), $b->openCents(), $b->paymentStatus()])->toBe([8900, 8900, PaymentStatus::Open]);

    BookingPayment::factory()->for($b)->create(['type' => PaymentType::Admission, 'amount_cents' => 1100]);
    BookingPayment::factory()->for($b)->create(['type' => PaymentType::Payment, 'amount_cents' => 5000]);
    $b->refresh();
    expect([$b->dueCents(), $b->paidCents(), $b->openCents(), $b->paymentStatus()])->toBe([10000, 5000, 5000, PaymentStatus::Partial]);

    BookingPayment::factory()->for($b)->create(['type' => PaymentType::Credit, 'amount_cents' => 6000]);
    $b->refresh();
    expect([$b->openCents(), $b->creditBalanceCents(), $b->paymentStatus()])->toBe([0, 1000, PaymentStatus::Paid]);
});

it('verlangt bei stornierten Buchungen nur die Stornogebühr', function () {
    $b = Booking::factory()->create(['price_cents' => 8900, 'status' => BookingStatus::Cancelled]);
    expect($b->paymentStatus())->toBe(PaymentStatus::None);

    BookingPayment::factory()->for($b)->create(['type' => PaymentType::CancellationFee, 'amount_cents' => 2000]);
    expect($b->refresh()->openCents())->toBe(2000);
});

it('filtert offene Buchungen in SQL genauso wie die Anzeige', function () {
    $offen = Booking::factory()->create(['price_cents' => 8900]);
    $bezahlt = Booking::factory()->create(['price_cents' => 8900]);
    BookingPayment::factory()->for($bezahlt)->create(['type' => PaymentType::Payment, 'amount_cents' => 8900]);
    Booking::factory()->create(['price_cents' => null]);
    Booking::factory()->create(['price_cents' => 8900, 'status' => BookingStatus::Cancelled]);
    $storniertMitGebuehr = Booking::factory()->create(['price_cents' => 8900, 'status' => BookingStatus::Cancelled]);
    BookingPayment::factory()->for($storniertMitGebuehr)->create(['type' => PaymentType::CancellationFee, 'amount_cents' => 2000]);

    expect(Booking::whereOpen()->pluck('id')->sort()->values()->all())->toBe([$offen->id, $storniertMitGebuehr->id]);

    $row = Booking::withOpenAmount()->findOrFail($storniertMitGebuehr->id);
    expect([(int) $row->fees_cents, (int) $row->paid_cents])->toBe([2000, 0]);
});

it('merkt sich den Preis beim Online-Buchen', function () {
    $date = CourseDate::factory()->create(['price_cents' => 8900, 'capacity' => 5, 'starts_on' => now()->addWeek()]);
    $u = User::factory()->create();
    $p = Participant::factory()->for($u)->create();

    app(BookCourseDate::class)->handle($u, $date, [$p->id]);
    $date->update(['price_cents' => 9900]);

    expect(Booking::sole()->price_cents)->toBe(8900);
});

it('verlangt von Wartenden keinen Preis', function () {
    $w = Booking::factory()->waitlist()->create(['price_cents' => 8900]);

    expect([$w->dueCents(), $w->paymentStatus()])->toBe([0, PaymentStatus::None])
        ->and(Booking::whereOpen()->whereKey($w->id)->exists())->toBeFalse();
});
