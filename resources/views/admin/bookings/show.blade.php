@php use App\Support\Money; @endphp
<x-layouts.admin :title="__('admin.bookings.show_title', ['id' => $booking->id])">
    @php $date = $booking->courseDate; $user = $booking->participant->user; @endphp
    <x-admin.page-header :title="__('admin.bookings.show_title', ['id' => $booking->id])">
        <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-secondary">{{ __('common.to_list') }}</a>
    </x-admin.page-header>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h3 class="h6 text-body-secondary mb-0">{{ __('admin.bookings.booking') }}</h3>
                    <x-admin.booking-status :booking="$booking" />
                </div>
                <dl class="row small mb-0">
                    <dt class="col-5">{{ __('admin.bookings.fields.course') }}</dt><dd class="col-7">{{ $date->course->title }}</dd>
                    <dt class="col-5">{{ __('admin.bookings.fields.date') }}</dt><dd class="col-7">{{ $date->starts_on->isoFormat(__('formats.date_weekday_long_month')) }}@if ($date->time_from), {{ substr($date->time_from, 0, 5) }}–{{ substr((string) $date->time_to, 0, 5) }} {{ __('formats.time_suffix') }} @endif</dd>
                    <dt class="col-5">{{ __('admin.bookings.fields.location') }}</dt><dd class="col-7">{{ $date->location?->name ?? '–' }}</dd>
                    <dt class="col-5">{{ __('admin.bookings.fields.trainer') }}</dt><dd class="col-7">{{ $date->trainer?->full_name ?? '–' }}</dd>
                    <dt class="col-5">{{ __('admin.bookings.fields.participant') }}</dt><dd class="col-7">{{ $booking->participant->full_name }}@if ($booking->participant->age !== null) {{ __('admin.bookings.age_short', ['age' => $booking->participant->age]) }}@endif</dd>
                    <dt class="col-5">{{ __('admin.bookings.fields.booked_on') }}</dt><dd class="col-7">{{ $booking->created_at?->isoFormat(__('formats.datetime')) }} ({{ $booking->source === \App\Enums\BookingSource::Admin ? __('admin.bookings.by_admin') : __('admin.bookings.online') }})</dd>
                    @if ($booking->cancelled_at)<dt class="col-5">{{ __('admin.bookings.fields.cancelled_on') }}</dt><dd class="col-7">{{ $booking->cancelled_at->isoFormat(__('formats.date_short')) }}</dd>@endif
                </dl>
            </div></div>

            <div class="card border-0 shadow-sm mb-4"><div class="card-body">
                <h3 class="h6 text-body-secondary">{{ __('admin.bookings.fields.account') }}</h3>
                <p class="mb-1 fw-semibold">{{ $user->name }}</p>
                <p class="small mb-0">
                    <a href="mailto:{{ $user->email }}">{{ $user->email }}</a>
                    @if ($user->phone)<br><a href="tel:{{ $user->phone }}">{{ $user->phone }}</a>@endif
                    @if ($user->street || $user->city)<br>{{ $user->street }}, {{ $user->zip_code }} {{ $user->city }}@endif
                </p>
            </div></div>

            @if ($booking->status !== \App\Enums\BookingStatus::Cancelled)
                <div class="card border-0 shadow-sm mb-4 border-danger-subtle"><div class="card-body">
                    <h3 class="h6 text-body-secondary">{{ __('admin.bookings.cancel_heading') }}</h3>
                    <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" data-confirm="{{ __('admin.bookings.cancel_confirm', ['name' => $booking->participant->full_name]) }}">
                        @csrf
                        <x-form.money name="fee" :label="__('admin.bookings.fee_optional')" />
                        <x-form.checkbox name="notify" :label="__('admin.bookings.notify_customer')" :checked="true" />
                        <button class="btn btn-outline-danger btn-sm">{{ __('admin.bookings.cancel_button') }}</button>
                    </form>
                    <p class="small text-body-secondary mt-2 mb-0">{{ __('admin.bookings.cancel_hint') }}</p>
                </div></div>
            @endif

            <div class="card border-0 shadow-sm"><div class="card-body">
                <h3 class="h6 text-body-secondary">{{ __('admin.bookings.internal_note') }}</h3>
                <form method="POST" action="{{ route('admin.bookings.note', $booking) }}">
                    @csrf @method('PUT')
                    <x-form.textarea name="note" :label="__('admin.bookings.note_label')" :value="$booking->note" rows="3" />
                    <button class="btn btn-outline-primary btn-sm">{{ __('admin.bookings.save_note') }}</button>
                </form>
            </div></div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h3 class="h6 text-body-secondary mb-0">{{ __('admin.bookings.payments') }}</h3>
                    <x-admin.payment-status :booking="$booking" />
                </div>
                <div class="row text-center g-2 mb-3">
                    <div class="col-4"><div class="small text-body-secondary">{{ __('admin.bookings.due') }}</div><div class="fw-semibold">{{ Money::format($booking->dueCents()) }}</div></div>
                    <div class="col-4"><div class="small text-body-secondary">{{ __('admin.bookings.paid') }}</div><div class="fw-semibold">{{ Money::format($booking->paidCents()) }}</div></div>
                    <div class="col-4">
                        @if ($booking->creditBalanceCents() > 0)
                            <div class="small text-body-secondary">{{ __('admin.bookings.credit') }}</div><div class="fw-semibold text-success">{{ Money::format($booking->creditBalanceCents()) }}</div>
                        @else
                            <div class="small text-body-secondary">{{ __('admin.bookings.open') }}</div><div class="fw-semibold">{{ Money::format($booking->openCents()) }}</div>
                        @endif
                    </div>
                </div>
                <p class="small text-body-secondary">{{ __('admin.bookings.price_as_booked', ['price' => $booking->price_cents !== null ? Money::format($booking->price_cents) : __('admin.bookings.no_price')]) }}@if ($booking->status !== \App\Enums\BookingStatus::Confirmed) – {{ __('admin.bookings.price_note') }}@endif</p>
                <div class="table-responsive"><table class="table table-sm align-middle">
                    <thead><tr><th>{{ __('admin.bookings.fields.day') }}</th><th>{{ __('admin.bookings.fields.type') }}</th><th class="text-end">{{ __('admin.bookings.fields.amount') }}</th><th>{{ __('admin.bookings.fields.method') }}</th><th>{{ __('admin.bookings.fields.note') }}</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($booking->payments as $payment)
                            <tr>
                                <td class="text-nowrap">{{ $payment->booked_on->isoFormat(__('formats.date_numeric')) }}</td>
                                <td>{{ $payment->type->label() }}</td>
                                <td class="text-end text-nowrap {{ $payment->type->isCharge() ? '' : 'text-success' }}">{{ $payment->type->isCharge() ? '+' : '−' }} {{ Money::format($payment->amount_cents) }}</td>
                                <td>{{ $payment->method ?? '–' }}</td>
                                <td class="small">{{ $payment->note }}@if ($payment->author)<div class="text-body-secondary">{{ $payment->author->name }}</div>@endif</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.bookings.payments.destroy', [$booking, $payment]) }}" data-confirm="{{ __('admin.bookings.delete_entry_confirm', ['type' => $payment->type->label(), 'amount' => Money::format($payment->amount_cents)]) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" aria-label="{{ __('admin.bookings.delete_entry') }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-body-secondary py-3">{{ __('admin.bookings.no_entries') }}</td></tr>
                        @endforelse
                    </tbody>
                </table></div>

                @if ($booking->status === \App\Enums\BookingStatus::Confirmed && $booking->openCents() > 0)
                    <form method="POST" action="{{ route('admin.bookings.voucher', $booking) }}" class="row g-2 align-items-end mt-2">
                        @csrf
                        <div class="col-sm-8"><x-form.input name="voucher_code" :label="__('admin.bookings.redeem_voucher')" placeholder="XXXX-XXXX" autocomplete="off" /></div>
                        <div class="col-sm-4 mb-3 d-grid"><button class="btn btn-outline-success">{{ __('admin.bookings.redeem') }}</button></div>
                    </form>
                @endif

                <h4 class="h6 mt-3">{{ __('admin.bookings.add_entry') }}</h4>
                <form method="POST" action="{{ route('admin.bookings.payments.store', $booking) }}" class="row g-2">
                    @csrf
                    <div class="col-sm-6">
                        <x-form.select name="type" :label="__('admin.bookings.fields.type')" :options="collect($types)->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()" :value="old('type', 'payment')" />
                    </div>
                    <div class="col-sm-6"><x-form.money name="amount" :label="__('admin.bookings.fields.amount')" /></div>
                    <div class="col-sm-6"><x-form.input name="booked_on" :label="__('admin.bookings.fields.day')" type="date" :value="today()->toDateString()" /></div>
                    <div class="col-sm-6">
                        <x-form.select name="method" :label="__('admin.bookings.fields.method')" :options="['' => '–'] + collect($methods)->mapWithKeys(fn ($m) => [$m => $m])->all()" :value="old('method')" />
                    </div>
                    <div class="col-12"><x-form.input name="note" :label="__('admin.bookings.fields.note')" /></div>
                    <div class="col-12"><button class="btn btn-primary">{{ __('admin.bookings.save_entry') }}</button></div>
                </form>
            </div></div>
        </div>
    </div>
</x-layouts.admin>
