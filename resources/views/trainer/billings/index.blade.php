@php use App\Support\Money; use App\Support\Decimal; @endphp
<x-layouts.admin :title="__('trainer.billings.title')">
    <x-admin.page-header :title="__('trainer.billings.title')">
        <a href="{{ route('trainer.billings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('trainer.billings.new') }}</a>
    </x-admin.page-header>
    <div class="row g-3 mb-4">
        <div class="col-sm-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="small text-body-secondary">{{ __('trainer.billings.balance') }}</div>
            <div class="fs-4 fw-bold @if ($balance < 0) text-danger @endif">{{ Money::format($balance) }}</div>
        </div></div></div>
        <div class="col-sm-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="small text-body-secondary">{{ __('trainer.billings.approved_total') }}</div><div class="fs-5 fw-semibold">{{ Money::format($approved) }}</div>
        </div></div></div>
        <div class="col-sm-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="small text-body-secondary">{{ __('trainer.billings.submitted_review') }}</div><div class="fs-5 fw-semibold">{{ Money::format($submitted) }}</div>
        </div></div></div>
    </div>

    <h3 class="h6 text-body-secondary">{{ __('trainer.billings.billings') }}</h3>
    <div class="card border-0 shadow-sm mb-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('trainer.month') }}</th><th>{{ __('trainer.date') }}</th><th>{{ __('trainer.units') }}</th><th class="text-end">{{ __('trainer.amount') }}</th><th>{{ __('common.status') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
        <tbody>
            @forelse ($billings as $billing)
                <tr>
                    <td class="text-nowrap">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $billing->period)->isoFormat(__('formats.month_year')) }}</td>
                    <td class="small">{{ $billing->courseDate?->course->title ?? '–' }}@if ($billing->courseDate)<div class="text-body-secondary">{{ $billing->courseDate->starts_on->isoFormat(__('formats.date_short')) }}</div>@endif</td>
                    <td class="small">{{ $billing->units }} × {{ Decimal::format((string) $billing->hours_per_unit) }} h</td>
                    <td class="text-end text-nowrap">{{ Money::format($billing->amount_cents) }}</td>
                    <td>
                        <span class="badge text-bg-{{ $billing->status->badge() }}">{{ $billing->status->label() }}</span>
                        @if ($billing->review_note)<div class="small text-body-secondary mt-1">{{ $billing->review_note }}</div>@endif
                    </td>
                    <td class="text-end text-nowrap">
                        @if ($billing->status === \App\Enums\BillingStatus::Draft)
                            <a href="{{ route('trainer.billings.edit', $billing->id) }}" class="btn btn-sm btn-outline-primary">{{ __('common.edit') }}</a>
                            <form method="POST" action="{{ route('trainer.billings.submit', $billing->id) }}" class="d-inline" data-confirm="{{ __('trainer.billings.confirm_submit') }}">@csrf<button class="btn btn-sm btn-outline-success">{{ __('trainer.billings.submit') }}</button></form>
                            <form method="POST" action="{{ route('trainer.billings.destroy', $billing->id) }}" class="d-inline" data-confirm="{{ __('trainer.billings.confirm_delete') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="{{ __('common.delete') }}"><i class="bi bi-trash" aria-hidden="true"></i></button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-body-secondary py-3">{{ __('trainer.billings.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>

    <h3 class="h6 text-body-secondary">{{ __('trainer.billings.payouts') }}</h3>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>{{ __('trainer.paid_on') }}</th><th class="text-end">{{ __('trainer.amount') }}</th><th>{{ __('trainer.method') }}</th><th>{{ __('trainer.note') }}</th></tr></thead>
        <tbody>
            @forelse ($payouts as $payout)
                <tr><td>{{ $payout->paid_on->isoFormat(__('formats.date_numeric')) }}</td><td class="text-end">{{ Money::format($payout->amount_cents) }}</td><td>{{ $payout->method ?? '–' }}</td><td class="small">{{ $payout->note }}</td></tr>
            @empty
                <tr><td colspan="4" class="text-center text-body-secondary py-3">{{ __('trainer.billings.no_payouts') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
</x-layouts.admin>
