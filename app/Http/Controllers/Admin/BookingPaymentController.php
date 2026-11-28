<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Vouchers\RedeemVoucher;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookingPaymentRequest;
use App\Models\Booking;
use App\Models\BookingPayment;
use Illuminate\Http\RedirectResponse;

class BookingPaymentController extends Controller
{
    public function store(BookingPaymentRequest $request, Booking $booking): RedirectResponse
    {
        $payment = new BookingPayment($request->toModel());
        $payment->booking_id = $booking->id;
        $payment->created_by = $request->user()?->id;
        $payment->save();

        return redirect()->route('admin.bookings.show', $booking)->with('status', __('admin.bookings.entry_saved', ['type' => $payment->type->label()]));
    }

    public function destroy(Booking $booking, BookingPayment $payment, RedeemVoucher $vouchers): RedirectResponse
    {
        // Gutschriften aus Gutscheinen gehen dabei auf den Gutschein zurück.
        $vouchers->revert($payment);

        return redirect()->route('admin.bookings.show', $booking)->with('status', __('admin.bookings.entry_deleted'));
    }
}
