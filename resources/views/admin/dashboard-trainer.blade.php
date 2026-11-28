<x-layouts.admin :title="__('admin.dashboard.title')">
    <x-admin.page-header :title="__('admin.dashboard.hello', ['name' => $trainer->first_name])" />
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4"><div class="card border-0 shadow-sm h-100 position-relative"><div class="card-body">
            <div class="small text-body-secondary">{{ __('admin.dashboard.balance') }}</div>
            <div class="fs-3 fw-bold @if ($balance < 0) text-danger @endif">{{ \App\Support\Money::format($balance) }}</div>
            <a href="{{ route('trainer.billings.index') }}" class="stretched-link" aria-label="{{ __('admin.dashboard.my_billings') }}"></a>
        </div></div></div>
        <div class="col-sm-6 col-xl-4"><div class="card border-0 shadow-sm h-100 position-relative"><div class="card-body">
            <div class="small text-body-secondary">{{ __('admin.dashboard.draft_billings') }}</div>
            <div class="fs-3 fw-bold">{{ trans_choice('admin.dashboard.drafts_count', $drafts) }}</div>
            <a href="{{ route('trainer.billings.index') }}" class="stretched-link" aria-label="{{ __('admin.dashboard.view_drafts') }}"></a>
        </div></div></div>
    </div>
    <h3 class="h6 text-body-secondary">{{ __('admin.dashboard.my_next_dates') }}</h3>
    <div class="card border-0 shadow-sm"><ul class="list-group list-group-flush">
        @forelse ($dates as $date)
            <li class="list-group-item">
                <a href="{{ route('trainer.dates.show', $date) }}" class="fw-semibold">{{ $date->course->title }}</a>
                <div class="small text-body-secondary">{{ $date->starts_on->isoFormat(__('formats.date_weekday_short')) }}@if ($date->time_from) · {{ substr($date->time_from, 0, 5) }} {{ __('formats.time_suffix') }} @endif · {{ $date->location?->name ?? __('admin.dashboard.location_open') }}</div>
            </li>
        @empty
            <li class="list-group-item text-body-secondary">{{ __('admin.dashboard.no_upcoming') }}</li>
        @endforelse
    </ul></div>
</x-layouts.admin>
