<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Trainer;
use App\Models\TrainerPayout;
use App\Rules\EuroAmount;
use App\Support\Money;
use App\Support\Settings;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayoutController extends Controller
{
    public function store(Request $request, Trainer $trainer, Settings $settings): RedirectResponse
    {
        $data = $request->validate([
            'paid_on' => ['required', 'date'],
            'amount' => ['required', new EuroAmount, function (string $attribute, mixed $value, Closure $fail) {
                if (Money::parse(is_scalar($value) ? (string) $value : null) === 0) {
                    $fail(__('admin.payroll.amount_positive'));
                }
            }],
            'method' => ['nullable', 'string', Rule::in($settings->paymentMethods())],
            'note' => ['nullable', 'string', 'max:255'],
        ], [], [
            'paid_on' => __('admin.payroll.paid_on'), 'amount' => __('admin.payroll.amount'),
            'method' => __('admin.payroll.method'), 'note' => __('admin.payroll.note'),
        ]);

        $payout = new TrainerPayout([
            'paid_on' => $data['paid_on'],
            'amount_cents' => (int) Money::parse((string) $data['amount']),
            'method' => $data['method'] ?? null,
            'note' => $data['note'] ?? null,
        ]);
        $payout->trainer_id = $trainer->id;
        $payout->created_by = $request->user()?->id;
        $payout->save();

        return redirect()->route('admin.payroll.show', $trainer)->with('status', __('admin.payroll.payout_recorded'));
    }

    public function destroy(Trainer $trainer, TrainerPayout $payout): RedirectResponse
    {
        $payout->delete();

        return redirect()->route('admin.payroll.show', $trainer)->with('status', __('admin.payroll.payout_deleted'));
    }
}
