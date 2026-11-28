<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Bookings\CancelBooking;
use App\Actions\Vouchers\RedeemVoucher;
use App\Enums\BookingStatus;
use App\Enums\PaymentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminCancelRequest;
use App\Models\Booking;
use App\Support\BookingFilter;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status', 'zahlung', 'termin']);

        $bookings = BookingFilter::apply(Booking::query(), $filters)
            ->with(['participant.user', 'courseDate.course', 'payments'])
            ->latest('bookings.created_at')->latest('bookings.id')
            ->paginate(20)->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'filters' => $filters,
            'statuses' => BookingStatus::cases(),
        ]);
    }

    public function show(Booking $booking, Settings $settings): View
    {
        $booking->load(['participant.user', 'courseDate.course', 'courseDate.location', 'courseDate.trainer', 'payments.author']);

        return view('admin.bookings.show', [
            'booking' => $booking,
            'types' => PaymentType::cases(),
            'methods' => $settings->paymentMethods(),
        ]);
    }

    public function cancel(AdminCancelRequest $request, Booking $booking, CancelBooking $cancel): RedirectResponse
    {
        if ($booking->status === BookingStatus::Cancelled) {
            return redirect()->route('admin.bookings.show', $booking)->with('status', __('admin.bookings.already_cancelled'));
        }

        $promoted = $cancel->handle($booking, $request->feeCents(), $request->boolean('notify'), $request->user());

        $message = (string) __('admin.bookings.cancelled');
        if ($promoted !== []) {
            $message .= ' '.(string) __('admin.bookings.promoted', ['names' => collect($promoted)->map(fn (Booking $b) => $b->participant->full_name)->join(', ')]);
        }

        return redirect()->route('admin.bookings.show', $booking)->with('status', $message);
    }

    public function redeemVoucher(Request $request, Booking $booking, RedeemVoucher $redeem): RedirectResponse
    {
        $request->validate(['voucher_code' => ['required', 'string', 'max:20']], [], ['voucher_code' => __('admin.bookings.fields.voucher_code')]);
        $redemption = $redeem->handle($request->string('voucher_code')->toString(), $booking, $request->user());
        $redemption->load('voucher');

        return redirect()->route('admin.bookings.show', $booking)
            ->with('status', __('admin.bookings.voucher_redeemed', ['code' => $redemption->voucher->code, 'amount' => Money::format($redemption->amount_cents)]));
    }

    public function updateNote(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);
        $booking->update(['note' => $data['note'] ?? null]);

        return redirect()->route('admin.bookings.show', $booking)->with('status', __('admin.bookings.note_saved'));
    }
}
