<?php

namespace App\Http\Controllers\Trainer;

use App\Enums\BillingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Trainer\BillingRequest;
use App\Models\CourseDate;
use App\Models\Trainer;
use App\Models\TrainerBilling;
use App\Support\Decimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Eigene Abrechnungen: Entwurf anlegen, bearbeiten, einreichen. Danach entscheidet der Admin.
 */
class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $trainer = $request->user()?->trainer;
        if (! $trainer) {
            return view('trainer.unlinked');
        }

        $billings = $trainer->billings()->with('courseDate.course')->latest('period')->latest('id')->get();

        return view('trainer.billings.index', [
            'trainer' => $trainer,
            'billings' => $billings,
            'payouts' => $trainer->payouts()->latest('paid_on')->get(),
            'balance' => $trainer->balanceCents(),
            'approved' => (int) $billings->where('status', BillingStatus::Approved)->sum('amount_cents'),
            'submitted' => (int) $billings->where('status', BillingStatus::Submitted)->sum('amount_cents'),
        ]);
    }

    public function create(Request $request): View
    {
        $trainer = $this->trainer($request);
        $date = $trainer->courseDates()->find($request->integer('termin'));

        $billing = new TrainerBilling([
            'course_date_id' => $date?->id,
            'period' => now()->format('Y-m'),
            'units' => $date?->units,
            'hours_per_unit' => $date?->hoursPerUnit(),
        ]);

        return view('trainer.billings.form', $this->formData($trainer, $billing));
    }

    public function store(BillingRequest $request): RedirectResponse
    {
        $trainer = $this->trainer($request);
        $billing = new TrainerBilling($request->toModel());
        $billing->trainer_id = $trainer->id;
        $billing->hourly_wage_cents = (int) $trainer->hourly_wage_cents;
        $billing->value_factor = '1.00';
        $billing->status = BillingStatus::Draft;
        $billing->recalculate();
        $billing->save();

        return redirect()->route('trainer.billings.index')->with('status', __('trainer.billings.saved_draft'));
    }

    public function edit(Request $request, int $billing): View
    {
        $trainer = $this->trainer($request);
        $model = $this->editable($trainer, $billing);

        return view('trainer.billings.form', $this->formData($trainer, $model));
    }

    public function update(BillingRequest $request, int $billing): RedirectResponse
    {
        $model = $this->editable($this->trainer($request), $billing);
        $model->fill($request->toModel());
        $model->recalculate();
        $model->save();

        return redirect()->route('trainer.billings.index')->with('status', __('trainer.billings.saved'));
    }

    public function destroy(Request $request, int $billing): RedirectResponse
    {
        $this->editable($this->trainer($request), $billing)->delete();

        return redirect()->route('trainer.billings.index')->with('status', __('trainer.billings.draft_deleted'));
    }

    public function submit(Request $request, int $billing): RedirectResponse
    {
        $model = $this->editable($this->trainer($request), $billing);
        $model->status = BillingStatus::Submitted;
        $model->submitted_at = now();
        $model->save();

        return redirect()->route('trainer.billings.index')->with('status', __('trainer.billings.submitted'));
    }

    private function trainer(Request $request): Trainer
    {
        $trainer = $request->user()?->trainer;
        abort_unless($trainer !== null, 404);

        return $trainer;
    }

    /**
     * Nur eigene Entwürfe – fremde ergeben 404, eingereichte und freigegebene 403.
     */
    private function editable(Trainer $trainer, int $id): TrainerBilling
    {
        $billing = $trainer->billings()->findOrFail($id);
        abort_unless($billing->status === BillingStatus::Draft, 403, (string) __('trainer.billings.locked'));

        return $billing;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Trainer $trainer, TrainerBilling $billing): array
    {
        $dates = $trainer->courseDates()->with('course')->whereDate('starts_on', '>=', today()->subYear())->orderByDesc('starts_on')->get()
            ->mapWithKeys(fn (CourseDate $d) => [$d->id => $d->course->title.' – '.$d->starts_on->isoFormat((string) __('formats.date_short'))])->all();

        return [
            'trainer' => $trainer,
            'billing' => $billing,
            'dates' => $dates,
            'hours' => filled($billing->hours_per_unit) ? Decimal::format((string) $billing->hours_per_unit) : null,
        ];
    }
}
