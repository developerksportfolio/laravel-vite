{{-- Gemeinsamer Inhalt für PDF und Druckansicht. --}}
<h1>{{ $date->course->title }}</h1>
<p class="meta">
    {{ $date->starts_on->isoFormat(__('formats.date_weekday')) }}@if ($date->time_from), {{ substr($date->time_from, 0, 5) }}–{{ substr((string) $date->time_to, 0, 5) }} {{ __('formats.time_suffix') }} @endif
    · {{ $date->location?->name ?? __('admin.participants.location_open') }} · {{ __('admin.participants.trainer', ['name' => $date->trainer?->full_name ?? __('admin.participants.open')]) }}
    · {{ __('admin.participants.places_taken', ['count' => $confirmed->count(), 'capacity' => $date->capacity]) }}
</p>
<table>
    <thead><tr><th class="nr">{{ __('admin.participants.col_nr') }}</th><th>{{ __('admin.participants.col_name') }}</th><th>{{ __('admin.participants.col_age') }}</th><th>{{ __('admin.participants.col_phone') }}</th><th>{{ __('admin.participants.col_paid') }}</th><th class="sign">{{ __('admin.participants.col_signature') }}</th></tr></thead>
    <tbody>
        @forelse ($confirmed as $booking)
            <tr>
                <td class="nr">{{ $loop->iteration }}</td>
                <td>{{ $booking->participant->full_name }}</td>
                <td>{{ $booking->participant->age ?? '' }}</td>
                <td>{{ $booking->participant->user->phone }}</td>
                <td>{{ $booking->paymentStatus()->label() }}</td>
                <td class="sign"></td>
            </tr>
        @empty
            <tr><td colspan="6">{{ __('admin.participants.none_confirmed') }}</td></tr>
        @endforelse
    </tbody>
</table>
@if ($waitlist->isNotEmpty())
    <h2>{{ __('admin.participants.waitlist') }}</h2>
    <table>
        <thead><tr><th class="nr">{{ __('admin.participants.col_place') }}</th><th>{{ __('admin.participants.col_name') }}</th><th>{{ __('admin.participants.col_age') }}</th><th>{{ __('admin.participants.col_phone') }}</th></tr></thead>
        <tbody>
            @foreach ($waitlist as $booking)
                <tr><td class="nr">{{ $booking->waitlist_position }}</td><td>{{ $booking->participant->full_name }}</td><td>{{ $booking->participant->age ?? '' }}</td><td>{{ $booking->participant->user->phone }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endif
