<x-layouts.admin :title="__('admin.participants.title', ['course' => $course->title])">
    <x-admin.page-header :title="$course->title">
        <a href="{{ route('admin.courses.dates.participants.import', [$course, $date]) }}" class="btn btn-outline-secondary"><i class="bi bi-upload me-1" aria-hidden="true"></i>{{ __('admin.participants.import_csv') }}</a>
        <a href="{{ route('admin.courses.dates.participants.pdf', [$course, $date]) }}" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>PDF</a>
        <a href="{{ route('admin.courses.dates.participants.print', [$course, $date]) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener"><i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('admin.participants.print') }}</a>
        <a href="{{ route('admin.bookings.export.csv', ['termin' => $date->id]) }}" class="btn btn-outline-secondary">CSV</a>
        <a href="{{ route('admin.bookings.export.xlsx', ['termin' => $date->id]) }}" class="btn btn-outline-secondary">Excel</a>
        <a href="{{ route('admin.courses.edit', $course) }}" class="btn btn-outline-secondary">{{ __('admin.participants.to_course') }}</a>
    </x-admin.page-header>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <div class="row g-3 align-items-center">
            <div class="col-md-7">
                <div class="fw-semibold">{{ $date->starts_on->isoFormat(__('formats.date_weekday')) }}@if ($date->time_from) · {{ substr($date->time_from, 0, 5) }}–{{ substr((string) $date->time_to, 0, 5) }} {{ __('formats.time_suffix') }} @endif</div>
                <div class="small text-body-secondary">{{ $date->location?->name ?? __('admin.participants.location_open') }} · {{ $date->trainer?->full_name ?? __('admin.participants.trainer_open') }}</div>
                <div class="mt-2">
                    <span class="badge text-bg-light border">{{ __('admin.participants.badge_taken') }} {{ $date->confirmedCount() }} / {{ $date->capacity }}</span>
                    <span class="badge text-bg-light border">{{ __('admin.participants.badge_online') }} {{ $date->onlineCapacity() }}</span>
                    <span class="badge text-bg-light border">{{ __('admin.participants.waitlist') }} {{ $date->waitlistCount() }} / {{ $date->waitlist_capacity }}</span>
                </div>
            </div>
            <div class="col-md-5">
                <form method="POST" action="{{ route('admin.courses.dates.participants.autoAdvance', [$course, $date]) }}" class="d-flex align-items-center gap-2 justify-content-md-end">
                    @csrf @method('PUT')
                    <input type="hidden" name="auto_advance_waitlist" value="{{ $date->auto_advance_waitlist ? 0 : 1 }}">
                    <span class="small">{{ __('admin.participants.auto_advance') }} <strong>{{ $date->auto_advance_waitlist ? __('admin.participants.auto_on') : __('admin.participants.auto_paused') }}</strong></span>
                    <button class="btn btn-sm btn-outline-secondary">{{ $date->auto_advance_waitlist ? __('admin.participants.pause') : __('admin.participants.switch_on') }}</button>
                </form>
            </div>
        </div>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h3 class="h6 text-body-secondary">{{ __('admin.participants.add') }}</h3>
        <form method="GET" action="{{ route('admin.courses.dates.participants.index', [$course, $date]) }}" class="row g-2 mb-2" role="search">
            <div class="col-sm-9"><input type="email" name="kunde" value="{{ $customerEmail }}" class="form-control" placeholder="{{ __('admin.participants.customer_email') }}" aria-label="{{ __('admin.participants.customer_email') }}"></div>
            <div class="col-sm-3 d-grid"><button class="btn btn-outline-primary">{{ __('admin.participants.find_account') }}</button></div>
        </form>
        @if ($customerEmail !== '' && ! $customer)
            <p class="small mb-0">{{ __('admin.participants.no_account') }}@if (\App\Routing\LocalizedRoutes::has('admin.persons.create')) <a href="{{ route('admin.persons.create', ['email' => $customerEmail]) }}">{{ __('admin.participants.create_account') }}</a>@endif</p>
        @elseif ($customer)
            <form method="POST" action="{{ route('admin.courses.dates.participants.store', [$course, $date]) }}">
                @csrf
                <p class="small mb-2">{!! __('admin.participants.account', ['name' => '<strong>'.e($customer->name).'</strong>']) !!}</p>
                @foreach ($customer->participants as $participant)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="participant_ids[]" value="{{ $participant->id }}" id="p{{ $participant->id }}">
                        <label class="form-check-label" for="p{{ $participant->id }}">{{ $participant->full_name }}@if ($participant->age !== null) {{ __('admin.participants.age_short', ['age' => $participant->age]) }}@endif</label>
                    </div>
                @endforeach
                @error('participant_ids')<div class="text-danger small">{{ $message }}</div>@enderror
                <x-form.checkbox name="notify" :label="__('admin.participants.send_confirmation')" />
                <button class="btn btn-primary btn-sm">{{ __('admin.participants.book') }}</button>
                <p class="small text-body-secondary mt-2 mb-0">{{ __('admin.participants.book_hint') }}</p>
            </form>
        @endif
    </div></div>

    <h3 class="h6 text-body-secondary">{{ __('admin.participants.confirmed_count', ['count' => $confirmed->count()]) }}</h3>
    <div class="card border-0 shadow-sm mb-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>#</th><th>{{ __('admin.participants.col_participant') }}</th><th>{{ __('admin.participants.col_age') }}</th><th>{{ __('admin.participants.col_account') }}</th><th>{{ __('admin.participants.col_payment') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
        <tbody>
            @forelse ($confirmed as $booking)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="fw-semibold">{{ $booking->participant->full_name }}</td>
                    <td>{{ $booking->participant->age ?? '–' }}</td>
                    <td class="small">{{ $booking->participant->user->email }}@if ($booking->participant->user->phone)<br>{{ $booking->participant->user->phone }}@endif</td>
                    <td><x-admin.payment-status :booking="$booking" /></td>
                    <td class="text-end"><a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">{{ __('common.details') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-body-secondary py-3">{{ __('admin.participants.none_confirmed_yet') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>

    <h3 class="h6 text-body-secondary">{{ __('admin.participants.waitlist_count', ['count' => $waitlist->count()]) }}</h3>
    <div class="card border-0 shadow-sm mb-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.participants.col_place') }}</th><th>{{ __('admin.participants.col_participant') }}</th><th>{{ __('admin.participants.col_account') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
        <tbody>
            @forelse ($waitlist as $booking)
                <tr>
                    <td>{{ $booking->waitlist_position }}</td>
                    <td class="fw-semibold">{{ $booking->participant->full_name }}</td>
                    <td class="small">{{ $booking->participant->user->email }}</td>
                    <td class="text-end text-nowrap">
                        <form method="POST" action="{{ route('admin.courses.dates.participants.up', [$course, $date, $booking]) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary" @disabled($loop->first) aria-label="{{ __('admin.participants.move_up') }}"><i class="bi bi-arrow-up" aria-hidden="true"></i></button></form>
                        <form method="POST" action="{{ route('admin.courses.dates.participants.down', [$course, $date, $booking]) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary" @disabled($loop->last) aria-label="{{ __('admin.participants.move_down') }}"><i class="bi bi-arrow-down" aria-hidden="true"></i></button></form>
                        <form method="POST" action="{{ route('admin.courses.dates.participants.promote', [$course, $date, $booking]) }}" class="d-inline" data-confirm="{{ __('admin.participants.promote_confirm', ['name' => $booking->participant->full_name]) }}">@csrf<button class="btn btn-sm btn-outline-success">{{ __('admin.participants.promote') }}</button></form>
                        <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">{{ __('common.details') }}</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-body-secondary py-3">{{ __('admin.participants.waitlist_empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>

    @if ($cancelled->isNotEmpty())
        <details class="mb-4">
            <summary class="h6 text-body-secondary">{{ __('admin.participants.cancelled_count', ['count' => $cancelled->count()]) }}</summary>
            <ul class="list-group list-group-flush mt-2">
                @foreach ($cancelled as $booking)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $booking->participant->full_name }}</span><a href="{{ route('admin.bookings.show', $booking) }}" class="small">{{ __('common.details') }}</a></li>
                @endforeach
            </ul>
        </details>
    @endif
</x-layouts.admin>
