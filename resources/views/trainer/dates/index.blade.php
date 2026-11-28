<x-layouts.admin :title="__('trainer.dates.title')">
    <x-admin.page-header :title="__('trainer.dates.title')" />
    @foreach ([__('trainer.dates.upcoming') => $upcoming, __('trainer.dates.past') => $past] as $heading => $dates)
        <h3 class="h6 text-body-secondary">{{ $heading }}</h3>
        <div class="card border-0 shadow-sm mb-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th>{{ __('trainer.dates.course') }}</th><th>{{ __('trainer.dates.start') }}</th><th>{{ __('trainer.dates.time') }}</th><th>{{ __('trainer.dates.location') }}</th><th>{{ __('trainer.dates.booked') }}</th></tr></thead>
            <tbody>
                @forelse ($dates as $date)
                    <tr>
                        <td><a href="{{ route('trainer.dates.show', $date) }}" class="fw-semibold">{{ $date->course->title }}</a></td>
                        <td class="text-nowrap">{{ $date->starts_on->isoFormat(__('formats.date_weekday_short')) }}</td>
                        <td class="small">{{ $date->time_from ? substr($date->time_from, 0, 5).'–'.substr((string) $date->time_to, 0, 5) : '–' }}</td>
                        <td class="small">{{ $date->location?->name ?? '–' }}</td>
                        <td>{{ $date->confirmedCount() }} / {{ $date->capacity }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-body-secondary py-3">{{ __('trainer.dates.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table></div></div>
    @endforeach
</x-layouts.admin>
