@php use App\Support\Money; @endphp
<x-layouts.admin :title="__('admin.vouchers.title')">
    <x-admin.page-header :title="__('admin.vouchers.title')">
        <a href="{{ route('admin.vouchers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.vouchers.issue_title') }}</a>
    </x-admin.page-header>
    <form method="GET" class="row g-2 mb-3" role="search">
        <div class="col-md-7"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('admin.vouchers.search_placeholder') }}" aria-label="{{ __('admin.vouchers.search_label') }}"></div>
        <div class="col-md-3">
            <select name="status" class="form-select" aria-label="{{ __('common.status') }}">
                <option value="">{{ __('admin.vouchers.all_statuses') }}</option>
                @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">{{ __('common.filter') }}</button></div>
    </form>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.vouchers.number') }}</th><th>{{ __('admin.vouchers.buyer') }}</th><th>{{ __('admin.vouchers.code') }}</th><th class="text-end">{{ __('admin.vouchers.value') }}</th><th class="text-end">{{ __('admin.vouchers.remaining') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.vouchers.date') }}</th></tr></thead>
        <tbody>
            @forelse ($vouchers as $voucher)
                <tr>
                    <td><a href="{{ route('admin.vouchers.show', $voucher) }}">{{ $voucher->reference() }}</a></td>
                    <td>{{ $voucher->buyer_name }}<div class="small text-body-secondary">{{ $voucher->buyer_email }}</div></td>
                    <td class="font-monospace">{{ $voucher->code ?? '–' }}</td>
                    <td class="text-end text-nowrap">{{ Money::format($voucher->value_cents) }}</td>
                    <td class="text-end text-nowrap">{{ Money::format($voucher->remaining_cents) }}</td>
                    <td><span class="badge text-bg-{{ $voucher->status->badge() }}">{{ $voucher->status->label() }}</span></td>
                    <td class="small text-nowrap">{{ $voucher->created_at?->isoFormat(__('formats.date_numeric')) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-body-secondary py-4">{{ __('admin.vouchers.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $vouchers->links() }}</div>
</x-layouts.admin>
