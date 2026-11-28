@php use App\Support\Money; use App\Support\Decimal; @endphp
<x-layouts.admin :title="__('admin.payroll.show_title', ['name' => $trainer->full_name])">
    <x-admin.page-header :title="$trainer->full_name">
        <a href="{{ route('admin.trainers.edit', $trainer) }}" class="btn btn-outline-secondary">{{ __('admin.payroll.master_data') }}</a>
        <a href="{{ route('admin.payroll.index') }}" class="btn btn-outline-secondary">{{ __('admin.payroll.to_overview') }}</a>
    </x-admin.page-header>
    @error('status')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div class="row g-4">
        <div class="col-lg-8">
            <h3 class="h6 text-body-secondary">{{ __('admin.payroll.billings') }}</h3>
            <div class="card border-0 shadow-sm mb-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>{{ __('admin.payroll.month') }}</th><th>{{ __('admin.payroll.date') }}</th><th>{{ __('admin.payroll.calculation') }}</th><th class="text-end">{{ __('admin.payroll.amount') }}</th><th>{{ __('common.status') }}</th></tr></thead>
                <tbody>
                    @forelse ($billings as $billing)
                        <tr>
                            <td class="text-nowrap"><a href="{{ route('admin.payroll.billing', $billing) }}">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $billing->period)->isoFormat(__('formats.month_year_short')) }}</a></td>
                            <td class="small">{{ $billing->courseDate?->course->title ?? '–' }}</td>
                            <td class="small text-nowrap">{{ $billing->units }} × {{ Decimal::format((string) $billing->hours_per_unit) }} h × {{ Decimal::format((string) $billing->value_factor) }}</td>
                            <td class="text-end text-nowrap">{{ Money::format($billing->amount_cents) }}</td>
                            <td><span class="badge text-bg-{{ $billing->status->badge() }}">{{ $billing->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-3">{{ __('admin.payroll.no_billings') }}</td></tr>
                    @endforelse
                </tbody>
            </table></div></div>

            <h3 class="h6 text-body-secondary">{{ __('admin.payroll.payouts') }}</h3>
            <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th>{{ __('admin.payroll.paid_on') }}</th><th class="text-end">{{ __('admin.payroll.amount') }}</th><th>{{ __('admin.payroll.method') }}</th><th>{{ __('admin.payroll.note') }}</th><th></th></tr></thead>
                <tbody>
                    @forelse ($payouts as $payout)
                        <tr>
                            <td>{{ $payout->paid_on->isoFormat(__('formats.date_numeric')) }}</td>
                            <td class="text-end">{{ Money::format($payout->amount_cents) }}</td>
                            <td>{{ $payout->method ?? '–' }}</td>
                            <td class="small">{{ $payout->note }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.payroll.payouts.destroy', [$trainer, $payout]) }}" data-confirm="{{ __('admin.payroll.confirm_delete_payout', ['amount' => Money::format($payout->amount_cents)]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" aria-label="{{ __('admin.payroll.delete_payout') }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-3">{{ __('admin.payroll.no_payouts') }}</td></tr>
                    @endforelse
                </tbody>
            </table></div></div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4"><div class="card-body">
                <div class="small text-body-secondary">{{ __('admin.payroll.balance') }}</div>
                <div class="fs-3 fw-bold @if ($balance < 0) text-danger @endif">{{ Money::format($balance) }}</div>
                <div class="small text-body-secondary">{{ __('admin.payroll.incl_opening_balance', ['amount' => Money::format($trainer->opening_balance_cents)]) }}</div>
            </div></div>
            <div class="card border-0 shadow-sm"><div class="card-body">
                <h3 class="h6 text-body-secondary">{{ __('admin.payroll.record_payout') }}</h3>
                <form method="POST" action="{{ route('admin.payroll.payouts.store', $trainer) }}">
                    @csrf
                    <x-form.input name="paid_on" :label="__('admin.payroll.paid_on')" type="date" :value="today()->toDateString()" />
                    <x-form.money name="amount" :label="__('admin.payroll.amount')" :cents="$balance > 0 ? $balance : null" />
                    <x-form.select name="method" :label="__('admin.payroll.method')" :options="['' => '–'] + collect($methods)->mapWithKeys(fn ($m) => [$m => $m])->all()" />
                    <x-form.input name="note" :label="__('admin.payroll.note')" />
                    <button class="btn btn-primary btn-sm">{{ __('admin.payroll.save_payout') }}</button>
                    <p class="small text-body-secondary mt-2 mb-0">{{ __('admin.payroll.negative_allowed') }}</p>
                </form>
            </div></div>
        </div>
    </div>
</x-layouts.admin>
