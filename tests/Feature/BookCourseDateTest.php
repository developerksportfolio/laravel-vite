<?php

use App\Actions\Bookings\BookCourseDate;
use App\Actions\Bookings\WaitlistPromoter;
use App\Enums\BookingStatus;
use App\Exceptions\BookingNotPossible;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function kunde(int $kinder = 2): User
{
    $u = User::factory()->create();
    Participant::factory()->count($kinder)->for($u)->create();

    return $u;
}

it('bucht freie Plätze, dann Warteliste, dann abgewiesen', function () {
    $date = CourseDate::factory()->create(['capacity' => 1, 'waitlist_capacity' => 1, 'starts_on' => now()->addWeek()]);
    $u = kunde(3);

    $r = app(BookCourseDate::class)->handle($u, $date, $u->participants->pluck('id')->all());

    expect(count($r->confirmed))->toBe(1)->and(count($r->waitlisted))->toBe(1)->and(count($r->rejected))->toBe(1)
        ->and($r->waitlisted[0]->waitlist_position)->toBe(1);
});

it('vergibt den letzten Platz nur einmal an zwei Kunden nacheinander', function () {
    $date = CourseDate::factory()->create(['capacity' => 1, 'waitlist_capacity' => 0, 'starts_on' => now()->addWeek()]);
    [$a, $b] = [kunde(1), kunde(1)];

    $ra = app(BookCourseDate::class)->handle($a, $date, $a->participants->pluck('id')->all());
    $rb = app(BookCourseDate::class)->handle($b, $date, $b->participants->pluck('id')->all());

    expect(count($ra->confirmed))->toBe(1)->and(count($rb->confirmed))->toBe(0)->and(count($rb->rejected))->toBe(1)
        ->and($date->bookings()->where('status', 'confirmed')->count())->toBe(1);
});

it('bucht denselben Teilnehmer nicht doppelt', function () {
    $date = CourseDate::factory()->create(['starts_on' => now()->addWeek()]);
    $u = kunde(1);
    $ids = $u->participants->pluck('id')->all();

    app(BookCourseDate::class)->handle($u, $date, $ids);
    $r = app(BookCourseDate::class)->handle($u, $date, $ids);

    expect(count($r->alreadyBooked))->toBe(1)->and(Booking::count())->toBe(1);
});

it('reaktiviert eine stornierte Buchung', function () {
    $date = CourseDate::factory()->create(['starts_on' => now()->addWeek()]);
    $u = kunde(1);
    $p = $u->participants->first();
    Booking::factory()->for($date)->for($p)->create(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);

    $r = app(BookCourseDate::class)->handle($u, $date, [$p->id]);

    expect(count($r->confirmed))->toBe(1)->and(Booking::sole()->cancelled_at)->toBeNull();
});

it('weist fremde Teilnehmer und nicht buchbare Termine ab', function (string $case) {
    $u = kunde(1);
    $date = CourseDate::factory()->create(['starts_on' => now()->addWeek()]);
    $ids = $u->participants->pluck('id')->all();
    match ($case) {
        'fremd' => $ids[] = Participant::factory()->create()->id,
        'vergangen' => $date->update(['starts_on' => now()->subDay()]),
        'nicht online' => $date->update(['is_bookable_online' => false]),
        'unveröffentlicht' => $date->course->update(['is_published' => false]),
    };

    expect(fn () => app(BookCourseDate::class)->handle($u, $date->fresh(), $ids))->toThrow(BookingNotPossible::class);
    expect(Booking::count())->toBe(0);
})->with(['fremd', 'vergangen', 'nicht online', 'unveröffentlicht']);

it('lässt Wartende nachrücken und nummeriert neu', function () {
    $date = CourseDate::factory()->create(['capacity' => 2, 'waitlist_capacity' => 5, 'starts_on' => now()->addWeek()]);
    $w = collect(range(1, 3))->map(fn ($i) => Booking::factory()->for($date)->create(['status' => BookingStatus::Waitlist, 'waitlist_position' => $i]));
    Booking::factory()->for($date)->create();

    $promoted = DB::transaction(fn () => app(WaitlistPromoter::class)->promote(CourseDate::whereKey($date->id)->lockForUpdate()->first()));

    expect(collect($promoted)->pluck('id')->all())->toBe([$w[0]->id])
        ->and($w[1]->fresh()->waitlist_position)->toBe(1)->and($w[2]->fresh()->waitlist_position)->toBe(2);
});

it('rückt nicht nach, wenn automatisches Nachrücken aus ist', function () {
    $date = CourseDate::factory()->create(['capacity' => 2, 'auto_advance_waitlist' => false, 'starts_on' => now()->addWeek()]);
    Booking::factory()->for($date)->create(['status' => BookingStatus::Waitlist, 'waitlist_position' => 1]);

    expect(DB::transaction(fn () => app(WaitlistPromoter::class)->promote($date)))->toBe([]);
});
