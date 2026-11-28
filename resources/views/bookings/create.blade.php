@php
    use App\Enums\Availability;
    use App\Enums\BookingStatus;
    $availability = $date->availability();
    $free = $date->freeSpots();
    $bookable = $date->canBookOnline();
@endphp
<x-layouts.public :title="__('booking.create.title', ['title' => $date->course->title])">
    <x-page-header :title="__('booking.create.heading')"
        :trail="[[__('public.courses.title'), route('courses.index')], [$date->course->title, route('courses.show', $date->course)]]" />

    {{-- Wie die anderen Detailseiten: links der Termin, rechts das Formular --}}
    <div class="container py-4">
      <div class="row g-5">
        <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h5">{{ $date->course->title }}</h2>
                <p class="mb-1"><i class="bi bi-calendar-event me-2" aria-hidden="true"></i>{{ $date->starts_on->isoFormat(__('formats.date_day_month')) }}@if ($date->ends_on) – {{ $date->ends_on->isoFormat(__('formats.date')) }}@endif
                    · {{ $date->weekday_name ?? $date->starts_on->isoFormat(__('formats.weekday')) }}@if ($date->time_from), {{ substr($date->time_from, 0, 5) }} {{ __('formats.time_suffix') }} @endif</p>
                @if ($date->location)
                    <p class="mb-1"><i class="bi bi-geo-alt me-2" aria-hidden="true"></i>{{ $date->location->address }}</p>
                @endif
                <div class="d-flex gap-2 align-items-center mt-2">
                    @if ($date->price_cents !== null)<span class="fw-semibold">{{ \App\Support\Money::format($date->price_cents) }}</span>@endif
                    <span class="badge {{ $availability->badgeClass() }}">
                        {{ in_array($availability, [Availability::Free, Availability::AlmostFull], true) ? trans_choice('public.spots_free', (int) $free) : $availability->label() }}
                    </span>
                </div>
            </div>
        </div>
        </div>

        <div class="col-lg-6">
        @if (! $bookable)
            <div class="alert alert-warning"><i class="bi bi-info-circle me-2" aria-hidden="true"></i>{{ __('booking.create.not_online') }}
                @if ($site['contact_email']) {!! __('booking.create.contact', ['email' => '<a href="mailto:'.e($site['contact_email']).'">'.e($site['contact_email']).'</a>']) !!} @endif
            </div>
        @else
            @error('booking')<div class="alert alert-danger">{{ $message }}</div>@enderror
            @if ($availability === Availability::Waitlist)
                <div class="alert alert-info">{{ __('booking.create.waitlist_info') }}</div>
            @endif

            <form method="POST" action="{{ route('bookings.store', $date) }}" novalidate>
                @csrf
                <fieldset class="mb-4">
                    <legend class="h6">{{ __('booking.create.who') }}</legend>
                    @foreach ($participants as $participant)
                        @php $booked = $existing->get($participant->id); @endphp
                        <div class="form-check">
                            <input class="form-check-input @error('participant_ids') is-invalid @enderror" type="checkbox" name="participant_ids[]"
                                   value="{{ $participant->id }}" id="p{{ $participant->id }}"
                                   @checked(in_array($participant->id, (array) old('participant_ids', []))) @disabled($booked)>
                            <label class="form-check-label" for="p{{ $participant->id }}">
                                {{ $participant->full_name }}
                                @if ($participant->age !== null)<span class="text-body-secondary">({{ __('booking.create.age', ['age' => $participant->age]) }})</span>@endif
                                @if ($booked)
                                    <span class="badge text-bg-secondary ms-1">{{ $booked->status === BookingStatus::Waitlist ? __('booking.create.on_waitlist', ['position' => $booked->waitlist_position]) : __('booking.create.already_booked') }}</span>
                                @endif
                            </label>
                        </div>
                    @endforeach
                    @error('participant_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <a href="{{ route('account.participants.create', ['termin' => $date->id]) }}" class="small d-inline-block mt-2">{{ __('booking.create.add_participant') }}</a>
                </fieldset>

                <x-form.input name="phone" :label="__('booking.create.phone')" type="tel" :value="$user->phone" autocomplete="tel" required />

                <div class="mb-3">
                    <label for="voucher_code" class="form-label">{{ __('booking.create.voucher') }}</label>
                    <input type="text" id="voucher_code" name="voucher_code" value="{{ old('voucher_code') }}" autocomplete="off" placeholder="XXXX-XXXX"
                           class="form-control @error('voucher_code') is-invalid @enderror">
                    @error('voucher_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text mb-3">{{ __('booking.create.voucher_hint') }}</div>
                    <label for="note" class="form-label">{{ __('booking.create.note') }}</label>
                    <textarea id="note" name="note" rows="2" class="form-control @error('note') is-invalid @enderror">{{ old('note') }}</textarea>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" name="terms" value="1" id="terms" @checked(old('terms'))>
                    <label class="form-check-label" for="terms">{!! __('booking.create.terms', ['link' => '<a href="'.e(route('pages.show', 'agb')).'" target="_blank">'.e(__('booking.create.terms_link')).'</a>']) !!}</label>
                    @error('terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-primary btn-lg">{{ $availability === Availability::Waitlist ? __('public.courses.waitlist') : __('booking.create.submit') }}</button>
            </form>
        @endif
        </div>
      </div>
    </div>
</x-layouts.public>
