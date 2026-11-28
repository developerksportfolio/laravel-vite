<?php

namespace App\Support;

use App\Enums\BillingStatus;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\TrainerBilling;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Kennzahlen für das Dashboard. Stornierte Buchungen zählen nie mit.
 */
final class DashboardStats
{
    public function bookingsToday(): int
    {
        return Booking::query()->where('status', '!=', BookingStatus::Cancelled->value)
            ->where('created_at', '>=', today())->count();
    }

    /** Buchungen seit Montag 00:00 dieser Woche. */
    public function bookingsThisWeek(): int
    {
        return Booking::query()->where('status', '!=', BookingStatus::Cancelled->value)
            ->where('created_at', '>=', now()->startOfWeek(Carbon::MONDAY))->count();
    }

    public function fullUpcomingDates(): int
    {
        return CourseDate::query()
            ->whereDate('starts_on', '>=', today())
            ->where('capacity', '>', 0)
            ->whereRaw('(select count(*) from bookings where bookings.course_date_id = course_dates.id and bookings.status = ?) >= course_dates.capacity', [BookingStatus::Confirmed->value])
            ->count();
    }

    /**
     * Gleiche Regel wie der Listenfilter „offen“ (Booking::whereOpen): Preis nur bei bestätigt, plus Gebühren, minus Zahlungen.
     *
     * @return array{count: int, cents: int}
     */
    public function openPayments(): array
    {
        $open = Booking::query()->select(['bookings.id', 'bookings.status', 'bookings.price_cents'])->whereOpen()->withOpenAmount();

        $row = DB::query()->fromSub($open, 'o')
            ->selectRaw('count(*) as c, coalesce(sum((case when status = ? then coalesce(price_cents, 0) else 0 end) + fees_cents - paid_cents), 0) as s', [BookingStatus::Confirmed->value])
            ->first();

        return ['count' => (int) ($row->c ?? 0), 'cents' => (int) ($row->s ?? 0)];
    }

    public function waitlistUpcoming(): int
    {
        return Booking::query()->where('status', BookingStatus::Waitlist->value)
            ->whereHas('courseDate', fn ($q) => $q->whereDate('starts_on', '>=', today()))
            ->count();
    }

    /**
     * @return Collection<int, CourseDate>
     */
    public function nextDates(int $days = 7): Collection
    {
        return CourseDate::withBookingCounts()->with(['course', 'location'])
            ->whereDate('starts_on', '>=', today())
            ->whereDate('starts_on', '<=', today()->addDays($days))
            ->orderBy('starts_on')->orderBy('time_from')
            ->limit(20)->get();
    }

    /**
     * @return Collection<int, Booking>
     */
    public function latestBookings(int $limit = 5): Collection
    {
        return Booking::with(['participant', 'courseDate.course'])->latest()->latest('id')->limit($limit)->get();
    }

    public function submittedBillings(): int
    {
        return TrainerBilling::query()->where('status', BillingStatus::Submitted->value)->count();
    }
}
