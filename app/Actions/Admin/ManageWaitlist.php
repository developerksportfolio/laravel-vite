<?php

namespace App\Actions\Admin;

use App\Actions\Bookings\WaitlistPromoter;
use App\Enums\BookingStatus;
use App\Exceptions\BookingNotPossible;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Notifications\WaitlistPromoted;
use Illuminate\Support\Facades\DB;

/**
 * Manuelle Eingriffe in die Warteliste eines Termins – immer unter der Termin-Sperre.
 */
final class ManageWaitlist
{
    public function __construct(
        private readonly WaitlistPromoter $promoter,
        private readonly SaveCourseDate $saveCourseDate,
    ) {}

    /**
     * Tauscht die Position mit dem Nachbarn; an den Rändern passiert nichts.
     */
    public function move(Booking $booking, string $direction): void
    {
        DB::transaction(function () use ($booking, $direction) {
            $date = CourseDate::lockForBooking($booking->course_date_id);
            $this->promoter->renumber($date);

            $booking = Booking::whereKey($booking->id)->firstOrFail();
            if ($booking->status !== BookingStatus::Waitlist) {
                return;
            }

            $target = (int) $booking->waitlist_position + ($direction === 'up' ? -1 : 1);
            $neighbour = $date->bookings()
                ->where('status', BookingStatus::Waitlist->value)
                ->where('waitlist_position', $target)
                ->first();

            if ($neighbour) {
                $neighbour->update(['waitlist_position' => $booking->waitlist_position]);
                $booking->update(['waitlist_position' => $target]);
            }
        });
    }

    /**
     * Bestätigt eine wartende Buchung, solange die Gesamtkapazität (inkl. Zusatzplätze) reicht.
     *
     * @throws BookingNotPossible
     */
    public function promote(Booking $booking): Booking
    {
        $promoted = DB::transaction(function () use ($booking) {
            $date = CourseDate::lockForBooking($booking->course_date_id);
            $booking = Booking::whereKey($booking->id)->firstOrFail();

            if ($booking->status !== BookingStatus::Waitlist) {
                throw new BookingNotPossible((string) __('admin.participants.not_on_waitlist'));
            }
            if ($date->confirmedCount() >= $date->capacity) {
                throw new BookingNotPossible((string) __('admin.participants.date_full'));
            }

            $booking->update(['status' => BookingStatus::Confirmed, 'waitlist_position' => null]);
            $this->promoter->renumber($date);

            return $booking;
        });

        $promoted->participant->user->notify(new WaitlistPromoted($promoted));

        return $promoted;
    }

    /**
     * Schaltet automatisches Nachrücken um; beim Einschalten rücken Wartende sofort nach.
     *
     * @return list<Booking>
     */
    public function setAutoAdvance(CourseDate $date, bool $on): array
    {
        [, $promoted] = $this->saveCourseDate->handle($date->course, [
            'capacity' => $date->capacity,
            'auto_advance_waitlist' => $on,
        ], $date);

        return $promoted;
    }
}
