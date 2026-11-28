<?php

namespace App\Http\Controllers\Account;

use App\Actions\Bookings\CancelBooking;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\BookingPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class BookingController extends Controller
{
    public function cancel(Booking $booking, CancelBooking $cancel): RedirectResponse
    {
        $cancel->handle($booking);

        return redirect()->route('account')->with('status', __('messages.booking_cancelled'));
    }

    public function pdf(Booking $booking): Response
    {
        abort_if($booking->status === BookingStatus::Cancelled, 404);

        return response(BookingPdf::render($booking), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.BookingPdf::filename($booking).'"',
        ]);
    }
}
