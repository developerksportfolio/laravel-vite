@php use App\Support\Money; use App\Enums\VoucherStatus; @endphp
<x-layouts.admin :title="__('admin.vouchers.title_ref', ['ref' => $voucher->reference()])">
    <x-admin.page-header :title="__('admin.vouchers.title_ref', ['ref' => $voucher->reference()])">
        @if ($voucher->code)<a href="{{ route('admin.vouchers.pdf', $voucher) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>PDF</a>@endif
        <a href="{{ route('admin.vouchers.index') }}" class="btn btn-outline-secondary">{{ __('common.to_list') }}</a>
    </x-admin.page-header>
    @error('status')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <h3 class="h6 text-body-secondary mb-0">{{ $voucher->template?->title ?? __('admin.vouchers.voucher') }}</h3>
                    <span class="badge text-bg-{{ $voucher->status->badge() }}">{{ $voucher->status->label() }}</span>
                </div>
                <dl class="row small mb-0">
                    <dt class="col-5">{{ __('admin.vouchers.code') }}</dt><dd class="col-7 font-monospace fs-6">{{ $voucher->code ?? __('admin.vouchers.code_pending') }}</dd>
                    <dt class="col-5">{{ __('admin.vouchers.value_remaining') }}</dt><dd class="col-7">{{ Money::format($voucher->value_cents) }} / {{ Money::format($voucher->remaining_cents) }}</dd>
                    <dt class="col-5">{{ __('admin.vouchers.buyer') }}</dt><dd class="col-7">{{ $voucher->buyer_name }}@if ($voucher->buyer_email)<br>{{ $voucher->buyer_email }}@endif</dd>
                    @if ($voucher->recipient_name)<dt class="col-5">{{ __('admin.vouchers.recipient') }}</dt><dd class="col-7">{{ $voucher->recipient_name }}</dd>@endif
                    @if ($voucher->message)<dt class="col-5">{{ __('admin.vouchers.message') }}</dt><dd class="col-7">{{ $voucher->message }}</dd>@endif
                    <dt class="col-5">{{ __('admin.vouchers.source_label') }}</dt><dd class="col-7">{{ __('admin.vouchers.source.'.$voucher->source->value) }}</dd>
                    @if ($voucher->payment_method)<dt class="col-5">{{ __('admin.vouchers.paid_with') }}</dt><dd class="col-7">{{ $voucher->payment_method }}</dd>@endif
                    @if ($voucher->activated_at)<dt class="col-5">{{ __('admin.vouchers.activated') }}</dt><dd class="col-7">{{ $voucher->activated_at->isoFormat(__('formats.date_numeric')) }}</dd>@endif
                    <dt class="col-5">{{ __('admin.vouchers.valid_until') }}</dt><dd class="col-7">{{ $voucher->valid_until?->isoFormat(__('formats.date_numeric')) ?? ($voucher->code ? __('admin.vouchers.unlimited') : '–') }}</dd>
                </dl>
            </div></div>
        </div>
        <div class="col-lg-6">
            @if ($voucher->status === VoucherStatus::Requested)
                <div class="card border-0 shadow-sm mb-4"><div class="card-body">
                    <h3 class="h6 text-body-secondary">{{ __('admin.vouchers.activate_heading') }}</h3>
                    <form method="POST" action="{{ route('admin.vouchers.activate', $voucher) }}" data-confirm="{{ __('admin.vouchers.confirm_activate') }}">
                        @csrf
                        <x-form.select name="payment_method" :label="__('admin.vouchers.paid_with')" :options="collect($methods)->mapWithKeys(fn ($m) => [$m => $m])->all()" />
                        <button class="btn btn-success btn-sm">{{ __('admin.vouchers.activate') }}</button>
                    </form>
                </div></div>
            @endif
            @if (in_array($voucher->status, [VoucherStatus::Requested, VoucherStatus::Active], true) && $voucher->redemptions->isEmpty())
                <form method="POST" action="{{ route('admin.vouchers.cancel', $voucher) }}" class="mb-4" data-confirm="{{ __('admin.vouchers.confirm_cancel', ['ref' => $voucher->reference()]) }}">
                    @csrf<button class="btn btn-outline-danger btn-sm">{{ __('admin.vouchers.cancel') }}</button>
                </form>
            @endif
            <h3 class="h6 text-body-secondary">{{ __('admin.vouchers.redemptions') }}</h3>
            <div class="card border-0 shadow-sm"><ul class="list-group list-group-flush">
                @forelse ($voucher->redemptions as $r)
                    <li class="list-group-item d-flex justify-content-between">
                        <span><a href="{{ route('admin.bookings.show', $r->booking) }}">{{ $r->booking->participant->full_name }}</a> · {{ $r->booking->courseDate->course->title }}<div class="small text-body-secondary">{{ $r->created_at?->isoFormat(__('formats.date_numeric')) }}</div></span>
                        <span>{{ Money::format($r->amount_cents) }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-body-secondary">{{ __('admin.vouchers.not_redeemed') }}</li>
                @endforelse
            </ul></div>
        </div>
    </div>
</x-layouts.admin>
