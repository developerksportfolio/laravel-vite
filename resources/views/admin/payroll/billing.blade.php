@php use App\Support\Money; use App\Support\Decimal; use App\Enums\BillingStatus; @endphp
<x-layouts.admin :title="__('admin.payroll.review_title')">
    <x-admin.page-header :title="__('admin.payroll.billing_title', ['name' => $billing->trainer->full_name])">
        <a href="{{ route('admin.payroll.show', $billing->trainer) }}" class="btn btn-outline-secondary">{{ __('common.back') }}</a>
    </x-admin.page-header>
    @error('status')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <h3 class="h6 text-body-secondary mb-0">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $billing->period)->isoFormat(__('formats.month_year')) }}</h3>
                    <span class="badge text-bg-{{ $billing->status->badge() }}">{{ $billing->status->label() }}</span>
                </div>
                <dl class="row small mb-0">
                    <dt class="col-6">{{ __('admin.payroll.date') }}</dt><dd class="col-6">{{ $billing->courseDate?->course->title ?? '–' }}@if ($billing->courseDate)<br>{{ $billing->courseDate->starts_on->isoFormat(__('formats.date_short')) }}@endif</dd>
                    <dt class="col-6">{{ __('admin.payroll.hourly_wage') }}</dt><dd class="col-6">{{ Money::format($billing->hourly_wage_cents) }}</dd>
                    <dt class="col-6">{{ __('admin.payroll.value_factor') }}</dt><dd class="col-6">{{ Decimal::format((string) $billing->value_factor) }}</dd>
                    <dt class="col-6">{{ __('admin.payroll.hours_per_unit') }}</dt><dd class="col-6">{{ Decimal::format((string) $billing->hours_per_unit) }}</dd>
                    <dt class="col-6">{{ __('admin.payroll.units') }}</dt><dd class="col-6">{{ $billing->units }}</dd>
                    <dt class="col-6">{{ __('admin.payroll.amount') }}</dt><dd class="col-6 fw-bold">{{ Money::format($billing->amount_cents) }}</dd>
                    @if ($billing->note)<dt class="col-6">{{ __('admin.payroll.note_trainer') }}</dt><dd class="col-6">{{ $billing->note }}</dd>@endif
                    @if ($billing->review_note)<dt class="col-6">{{ __('admin.payroll.note_review') }}</dt><dd class="col-6">{{ $billing->review_note }}</dd>@endif
                </dl>
            </div></div>
        </div>
        <div class="col-lg-6">
            @if ($billing->status === BillingStatus::Submitted)
                <div class="card border-0 shadow-sm mb-4"><div class="card-body">
                    <h3 class="h6 text-body-secondary">{{ __('admin.payroll.approve') }}</h3>
                    <form method="POST" action="{{ route('admin.payroll.approve', $billing) }}">
                        @csrf
                        <x-form.input name="value_factor" :label="__('admin.payroll.value_factor')" inputmode="decimal" :value="Decimal::format((string) $billing->value_factor)" />
                        <button class="btn btn-success btn-sm">{{ __('admin.payroll.approve') }}</button>
                    </form>
                </div></div>
            @endif
            @if ($billing->status !== BillingStatus::Draft)
                <div class="card border-0 shadow-sm"><div class="card-body">
                    <h3 class="h6 text-body-secondary">{{ __('admin.payroll.return') }}</h3>
                    <form method="POST" action="{{ route('admin.payroll.return', $billing) }}">
                        @csrf
                        <x-form.textarea name="note" :label="__('admin.payroll.return_note')" rows="2" />
                        <button class="btn btn-outline-warning btn-sm">{{ __('admin.payroll.return') }}</button>
                    </form>
                </div></div>
            @else
                <p class="text-body-secondary small">{{ __('admin.payroll.draft_hint') }}</p>
            @endif
        </div>
    </div>
</x-layouts.admin>
