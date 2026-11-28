<?php

namespace App\Actions\Admin;

use App\Actions\Bookings\BookingResult;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Notifications\BookingConfirmed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Buchung durch das Team: bis zur Gesamtkapazität (inkl. Zusatzplätze), danach Warteliste ohne Obergrenze.
 * Keine Online-Prüfungen (Vergangenheit, „online buchbar“) – das Team entscheidet bewusst.
 */
final class AdminBookCourseDate
{
    /**
     * @param  Collection<int, Participant>  $participants  alle aus demselben Konto, wenn $notify
     */
    public function handle(CourseDate $date, Collection $participants, bool $notify = false): BookingResult
    {
        $result = DB::transaction(function () use ($date, $participants) {
            $date = CourseDate::lockForBooking($date->id);
            $result = new BookingResult;

            foreach ($participants as $participant) {
                $existing = Booking::where('course_date_id', $date->id)->where('participant_id', $participant->id)->first();
                if ($existing && $existing->status !== BookingStatus::Cancelled) {
                    $result->alreadyBooked[] = $participant;

                    continue;
                }

                $confirmed = $date->confirmedCount() < $date->capacity;
                $booking = Booking::updateOrCreate(
                    ['course_date_id' => $date->id, 'participant_id' => $participant->id],
                    [
                        'status' => $confirmed ? BookingStatus::Confirmed : BookingStatus::Waitlist,
                        'source' => BookingSource::Admin,
                        'price_cents' => $date->price_cents,
                        'waitlist_position' => $confirmed ? null
                            : (int) $date->bookings()->where('status', BookingStatus::Waitlist->value)->max('waitlist_position') + 1,
                        'terms_accepted_at' => null,
                        'cancelled_at' => null,
                    ],
                );

                if ($confirmed) {
                    $result->confirmed[] = $booking;
                } else {
                    $result->waitlisted[] = $booking;
                }
            }

            return $result;
        });

        if ($notify && ! $result->isEmpty()) {
            $participants->first()?->user->notify(new BookingConfirmed($result));
        }

        return $result;
    }
}
