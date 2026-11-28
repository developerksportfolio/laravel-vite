<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Trainer\ReviewBilling;
use App\Http\Controllers\Controller;
use App\Models\TrainerBilling;
use App\Models\User;
use App\Support\Decimal;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayrollBillingController extends Controller
{
    public function show(TrainerBilling $billing): View
    {
        $billing->load(['trainer', 'courseDate.course']);

        return view('admin.payroll.billing', ['billing' => $billing]);
    }

    public function approve(Request $request, TrainerBilling $billing, ReviewBilling $review): RedirectResponse
    {
        $request->validate(['value_factor' => ['nullable', function (string $attribute, mixed $value, Closure $fail) {
            $factor = Decimal::parse(is_scalar($value) ? (string) $value : null);
            if ($factor === null || (float) $factor < 0.1 || (float) $factor > 5) {
                $fail(__('admin.payroll.value_factor_range'));
            }
        }]], [], ['value_factor' => __('admin.payroll.value_factor')]);

        /** @var User $admin */
        $admin = $request->user();
        $review->approve($billing, $admin, $request->filled('value_factor') ? Decimal::parse($request->string('value_factor')->toString()) : null);

        return redirect()->route('admin.payroll.show', $billing->trainer_id)->with('status', __('admin.payroll.approved'));
    }

    public function return(Request $request, TrainerBilling $billing, ReviewBilling $review): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']], [], ['note' => __('admin.payroll.note')]);
        $review->return($billing, $data['note']);

        return redirect()->route('admin.payroll.show', $billing->trainer_id)->with('status', __('admin.payroll.returned'));
    }
}
