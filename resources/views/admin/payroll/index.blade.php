<x-layouts.admin :title="__('admin.payroll.title')">
    <x-admin.page-header :title="__('admin.payroll.title')" />
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <select name="status" class="form-select" aria-label="{{ __('common.status') }}">
                <option value="">{{ __('admin.payroll.all_trainers') }}</option>
                @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($status === $s)>{{ __('admin.payroll.with_billings', ['status' => $s->label()]) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">{{ __('common.filter') }}</button></div>
    </form>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.payroll.trainer') }}</th><th>{{ __('admin.payroll.hourly_wage') }}</th><th>{{ __('admin.payroll.open_for_review') }}</th><th class="text-end">{{ __('admin.payroll.balance') }}</th></tr></thead>
        <tbody>
            @forelse ($trainers as $trainer)
                @php $balance = $trainer->opening_balance_cents + (int) $trainer->approved_cents - (int) $trainer->paid_out_cents; @endphp
                <tr>
                    <td><a href="{{ route('admin.payroll.show', $trainer) }}" class="fw-semibold">{{ $trainer->full_name }}</a></td>
                    <td>{{ $trainer->hourly_wage_cents ? \App\Support\Money::format($trainer->hourly_wage_cents) : '–' }}</td>
                    <td>@if ($trainer->submitted_count)<span class="badge text-bg-warning">{{ __('admin.payroll.submitted_count', ['count' => $trainer->submitted_count]) }}</span>@else – @endif</td>
                    <td class="text-end text-nowrap @if ($balance < 0) text-danger @endif">{{ \App\Support\Money::format($balance) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-body-secondary py-4">{{ __('admin.payroll.no_trainers') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $trainers->links() }}</div>
</x-layouts.admin>
