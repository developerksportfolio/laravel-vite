<?php

namespace App\Http\Controllers\Account;

use App\Enums\VoucherStatus;
use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Support\VoucherPdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.vouchers.index', [
            'vouchers' => Voucher::with('template')->where('buyer_id', $request->user()?->id)->latest()->get(),
        ]);
    }

    public function pdf(Request $request, int $voucher): Response
    {
        $model = Voucher::where('buyer_id', $request->user()?->id)
            ->whereIn('status', [VoucherStatus::Active->value, VoucherStatus::Redeemed->value])
            ->findOrFail($voucher);

        return response(VoucherPdf::render($model), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.VoucherPdf::filename($model).'"',
        ]);
    }
}
