<x-layouts.admin :title="__('admin.bookings.title')">
    <x-admin.page-header :title="__('admin.bookings.title')">
        <a href="{{ route('admin.bookings.export.csv', request()->query()) }}" class="btn btn-outline-secondary"><i class="bi bi-filetype-csv me-1" aria-hidden="true"></i>CSV</a>
        <a href="{{ route('admin.bookings.export.xlsx', request()->query()) }}" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i>Excel</a>
    </x-admin.page-header>
    <form method="GET" class="row g-2 mb-3" role="search">
        @if (!empty($filters['termin']))<input type="hidden" name="termin" value="{{ $filters['termin'] }}">@endif
        <div class="col-md-5"><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('admin.bookings.search_placeholder') }}" aria-label="{{ __('admin.bookings.search_label') }}"></div>
        <div class="col-md-3">
            <select name="status" class="form-select" aria-label="{{ __('common.status') }}">
                <option value="">{{ __('admin.bookings.all_statuses') }}</option>
                @foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="zahlung" class="form-select" aria-label="{{ __('admin.bookings.fields.payment') }}">
                <option value="">{{ __('admin.bookings.all_payments') }}</option>
                <option value="offen" @selected(($filters['zahlung'] ?? '') === 'offen')>{{ __('admin.bookings.amount_open') }}</option>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">{{ __('common.filter') }}</button></div>
    </form>
    @if (!empty($filters['termin']))
        <p class="small">{{ __('admin.bookings.filtered_date') }} · <a href="{{ route('admin.bookings.index', \Illuminate\Support\Arr::except($filters, 'termin')) }}">{{ __('admin.bookings.remove_filter') }}</a></p>
    @endif
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.bookings.col_nr') }}</th><th>{{ __('admin.bookings.fields.participant') }}</th><th>{{ __('admin.bookings.col_course_date') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.bookings.fields.payment') }}</th><th>{{ __('admin.bookings.col_booked') }}</th></tr></thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr>
                    <td><a href="{{ route('admin.bookings.show', $booking) }}">#{{ $booking->id }}</a></td>
                    <td>
                        <a href="{{ route('admin.bookings.show', $booking) }}" class="fw-semibold text-body">{{ $booking->participant->full_name }}</a>
                        <div class="small text-body-secondary">{{ $booking->participant->user->email }}</div>
                    </td>
                    <td class="small">{{ $booking->courseDate->course->title }}<div class="text-body-secondary">{{ $booking->courseDate->starts_on->isoFormat(__('formats.date_weekday_short')) }}</div></td>
                    <td><x-admin.booking-status :booking="$booking" /></td>
                    <td><x-admin.payment-status :booking="$booking" /></td>
                    <td class="small text-nowrap">{{ $booking->created_at?->isoFormat(__('formats.date_short')) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-body-secondary py-4">{{ __('admin.bookings.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $bookings->links() }}</div>
</x-layouts.admin>
