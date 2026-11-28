<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BillingStatus;
use App\Http\Controllers\Controller;
use App\Models\Trainer;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Übersicht der Trainer-Abrechnung (nur Admin): Saldo je Trainer, eingereichte Abrechnungen.
 */
class PayrollController extends Controller
{
    public function index(Request $request): View
    {
        $status = BillingStatus::tryFrom($request->string('status')->toString());

        $trainers = Trainer::query()
            ->withCount(['billings as submitted_count' => fn ($q) => $q->where('status', BillingStatus::Submitted->value)])
            ->withSum(['billings as approved_cents' => fn ($q) => $q->where('status', BillingStatus::Approved->value)], 'amount_cents')
            ->withSum('payouts as paid_out_cents', 'amount_cents')
            ->when($status, fn ($q) => $q->whereHas('billings', fn ($b) => $b->where('status', $status?->value)))
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate(20)->withQueryString();

        return view('admin.payroll.index', ['trainers' => $trainers, 'status' => $status, 'statuses' => BillingStatus::cases()]);
    }

    public function show(Trainer $trainer, Settings $settings): View
    {
        return view('admin.payroll.show', [
            'trainer' => $trainer,
            'billings' => $trainer->billings()->with('courseDate.course')->latest('period')->latest('id')->get(),
            'payouts' => $trainer->payouts()->latest('paid_on')->latest('id')->get(),
            'balance' => $trainer->balanceCents(),
            'methods' => $settings->paymentMethods(),
        ]);
    }
}
