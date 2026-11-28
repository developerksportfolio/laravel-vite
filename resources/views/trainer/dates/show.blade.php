<x-layouts.admin :title="$date->course->title">
    <x-admin.page-header :title="$date->course->title">
        <a href="{{ route('trainer.dates.index') }}" class="btn btn-outline-secondary">{{ __('common.back') }}</a>
    </x-admin.page-header>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <div class="fw-semibold">{{ $date->starts_on->isoFormat(__('formats.date_weekday')) }}@if ($date->time_from) · {{ substr($date->time_from, 0, 5) }}–{{ substr((string) $date->time_to, 0, 5) }} {{ __('formats.time_suffix') }} @endif</div>
        <div class="small text-body-secondary">{{ $date->location?->name ?? __('trainer.dates.location_open') }}@if ($date->units) · {{ trans_choice('trainer.dates.units_count', $date->units) }} @endif</div>
        <div class="mt-2"><span class="badge text-bg-light border">{{ __('trainer.dates.participants_count', ['count' => $participants->count(), 'capacity' => $date->capacity]) }}</span> <span class="badge text-bg-light border">{{ __('trainer.dates.waitlist', ['count' => $waitlistCount]) }}</span></div>
    </div></div>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>{{ __('trainer.dates.number') }}</th><th>{{ __('trainer.dates.name') }}</th><th>{{ __('trainer.dates.age') }}</th><th>{{ __('trainer.dates.phone') }}</th></tr></thead>
        <tbody>
            @forelse ($participants as $participant)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="fw-semibold">{{ $participant->full_name }}</td>
                    <td>{{ $participant->age ?? '–' }}</td>
                    <td>@if ($participant->user->phone)<a href="tel:{{ $participant->user->phone }}">{{ $participant->user->phone }}</a>@else – @endif</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-body-secondary py-3">{{ __('trainer.dates.no_participants') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
</x-layouts.admin>
