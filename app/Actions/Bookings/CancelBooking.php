<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Enums\PaymentType;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\CourseDate;
use App\Models\User;
use App\Notifications\BookingCancelled;
use App\Notifications\WaitlistPromoted;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Storniert eine Buchung und lässt bei frei werdendem Platz die Warteliste nachrücken.
 */
final class CancelBooking
{
    public function __construct(private readonly WaitlistPromoter $promoter) {}

    /**
     * @param  int|null  $feeCents  Stornogebühr (wird als Journal-Eintrag gebucht)
     * @param  User|null  $by  Admin, der storniert (dann keine Anbieter-Mail)
     * @return list<Booking> beförderte Buchungen
     */
    public function handle(Booking $booking, ?int $feeCents = null, bool $notifyCustomer = true, ?User $by = null): array
    {
        [$cancelled, $promoted] = DB::transaction(function () use ($booking, $feeCents, $by) {
            $date = CourseDate::lockForBooking($booking->course_date_id);
            $booking = Booking::whereKey($booking->id)->firstOrFail();

            if ($booking->status === BookingStatus::Cancelled) {
                return [null, []];
            }

            $wasConfirmed = $booking->status === BookingStatus::Confirmed;
            $booking->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now(), 'waitlist_position' => null]);

            if ($feeCents) {
                $fee = new BookingPayment(['type' => PaymentType::CancellationFee, 'amount_cents' => $feeCents, 'booked_on' => today()]);
                $fee->booking_id = $booking->id;
                $fee->created_by = $by?->id;
                $fee->save();
            }

            if ($wasConfirmed) {
                return [$booking, $this->promoter->promote($date)];
            }

            $this->promoter->renumber($date);

            return [$booking, []];
        });

        if ($cancelled) {
            if ($notifyCustomer) {
                $cancelled->participant->user->notify(new BookingCancelled($cancelled));
            }
            if (! $by && $provider = app(Settings::class)->get('contact_email')) {
                Notification::route('mail', $provider)->notify((new BookingCancelled($cancelled, forProvider: true))->locale(app(Settings::class)->teamLocale()));
            }
        }

        foreach ($promoted as $booking) {
            $booking->participant->user->notify(new WaitlistPromoted($booking));
        }

        return $promoted;
    }
}
