@php use App\Support\Money; @endphp
<x-layouts.public :title="__('account.vouchers.title')">
    <div class="container py-5">
        <h1 class="h2 mb-3">{{ __('account.index.title') }}</h1>
        <x-account-nav />
        <x-flash />
        @forelse ($vouchers as $voucher)
            <div class="card border-0 shadow-sm mb-3"><div class="card-body d-flex flex-wrap justify-content-between gap-3 align-items-center">
                <div>
                    <div class="fw-semibold">{{ $voucher->template?->title ?? __('account.vouchers.voucher') }} · {{ Money::format($voucher->value_cents) }}</div>
                    <div class="small text-body-secondary">
                        {{ $voucher->reference() }}
                        @if ($voucher->recipient_name) · {{ __('account.vouchers.for', ['name' => $voucher->recipient_name]) }}@endif
                        @if ($voucher->code) · {{ __('account.vouchers.code') }} <strong>{{ $voucher->code }}</strong> · {{ __('account.vouchers.remaining') }} {{ Money::format($voucher->remaining_cents) }}@endif
                        @if ($voucher->valid_until) · {{ __('account.vouchers.valid_until', ['date' => $voucher->valid_until->isoFormat(__('formats.date_numeric'))]) }}@endif
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge text-bg-{{ $voucher->status->badge() }}">{{ $voucher->status->label() }}</span>
                    @if ($voucher->code)<a href="{{ route('account.vouchers.pdf', $voucher->id) }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">PDF</a>@endif
                </div>
            </div></div>
        @empty
            <x-empty-state icon="gift" :text="__('account.vouchers.empty')" />
            <div class="text-center"><a href="{{ route('vouchers.index') }}" class="btn btn-primary">{{ __('account.vouchers.browse') }}</a></div>
        @endforelse
    </div>
</x-layouts.public>
