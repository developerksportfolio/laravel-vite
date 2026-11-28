<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;

/**
 * Lässt Wartende automatisch nachrücken, sobald Online-Plätze frei sind.
 * Aufruf nur innerhalb einer Transaktion mit gesperrtem Termin.
 */
final class WaitlistPromoter
{
    /**
     * @return list<Booking> beförderte Buchungen
     */
    public function promote(CourseDate $date): array
    {
        $promoted = [];

        if ($date->auto_advance_waitlist && $date->starts_on->greaterThanOrEqualTo(today())) {
            while (CourseDate::withBookingCounts()->findOrFail($date->id)->freeSpots() > 0) {
                $next = $date->bookings()
                    ->where('status', BookingStatus::Waitlist->value)
                    ->orderBy('waitlist_position')->orderBy('id')
                    ->first();

                if (! $next) {
                    break;
                }

                $next->update(['status' => BookingStatus::Confirmed, 'waitlist_position' => null]);
                $promoted[] = $next;
            }
        }

        $this->renumber($date);

        return $promoted;
    }

    /**
     * Wartelisten-Positionen lückenlos 1..n.
     */
    public function renumber(CourseDate $date): void
    {
        $date->bookings()
            ->where('status', BookingStatus::Waitlist->value)
            ->orderBy('waitlist_position')->orderBy('id')
            ->get()
            ->each(function (Booking $booking, int $index) {
                if ($booking->waitlist_position !== $index + 1) {
                    $booking->update(['waitlist_position' => $index + 1]);
                }
            });
    }
}
