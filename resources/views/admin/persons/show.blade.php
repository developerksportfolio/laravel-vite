<x-layouts.admin :title="$user->name">
    <x-admin.page-header :title="$user->name">
        @if ($user->role === \App\Enums\Role::Kunde || auth()->user()->can('manage-system'))
            <a href="{{ route('admin.persons.edit', $user) }}" class="btn btn-outline-primary">{{ __('admin.persons.edit_contact') }}</a>
        @endif
        <a href="{{ route('admin.persons.index') }}" class="btn btn-outline-secondary">{{ __('common.to_list') }}</a>
    </x-admin.page-header>
    @error('user')<div class="alert alert-danger">{{ $message }}</div>@enderror
    @if ($user->isAnonymized())<div class="alert alert-secondary">{{ __('admin.persons.anonymized_on', ['date' => $user->anonymized_at?->isoFormat(__('formats.date'))]) }}</div>@endif
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4"><div class="card-body">
                <h3 class="h6 text-body-secondary">{{ __('admin.persons.contact') }}</h3>
                <p class="small mb-0">
                    <a href="mailto:{{ $user->email }}">{{ $user->email }}</a>
                    @if ($user->phone)<br>{{ $user->phone }}@endif
                    @if ($user->street || $user->city)<br>{{ $user->street }}<br>{{ $user->zip_code }} {{ $user->city }}@endif
                </p>
                <p class="small text-body-secondary mt-2 mb-0">
                    {{ __('admin.persons.role_line', ['role' => $user->role->label()]) }} · {{ __('admin.persons.email_line', ['state' => $user->email_verified_at ? __('admin.persons.verified') : __('admin.persons.not_verified')]) }}
                </p>
            </div></div>

            <div class="card border-0 shadow-sm mb-4"><div class="card-body">
                <h3 class="h6 text-body-secondary">{{ __('admin.persons.participants') }}</h3>
                <ul class="list-unstyled small mb-0">
                    @forelse ($user->participants as $participant)
                        <li>{{ $participant->full_name }}@if ($participant->age !== null) ({{ __('admin.persons.age_short', ['age' => $participant->age]) }})@endif @if ($participant->is_account_holder)<span class="badge text-bg-light border">{{ __('admin.persons.account_holder') }}</span>@endif</li>
                    @empty
                        <li class="text-body-secondary">{{ __('admin.persons.no_participants') }}</li>
                    @endforelse
                </ul>
            </div></div>

            @can('manage-system')
                <div class="card border-0 shadow-sm"><div class="card-body">
                    <h3 class="h6 text-body-secondary">{{ __('admin.persons.role') }}</h3>
                    <form method="POST" action="{{ route('admin.persons.role', $user) }}">
                        @csrf @method('PUT')
                        <x-form.select name="role" :label="__('admin.persons.role')" :options="collect($roles)->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" :value="$user->role->value" />
                        <button class="btn btn-sm btn-outline-primary">{{ __('admin.persons.save_role') }}</button>
                    </form>
                    @unless ($user->isAnonymized() || $user->is(auth()->user()))
                        <hr>
                        <h3 class="h6 text-body-secondary">{{ __('admin.persons.privacy') }}</h3>
                        <form method="POST" action="{{ route('admin.persons.anonymize', $user) }}" data-confirm="{{ __('admin.persons.confirm_anonymize', ['name' => $user->name]) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-danger">{{ __('admin.persons.anonymize') }}</button>
                        </form>
                        <p class="small text-body-secondary mt-2 mb-0">{{ __('admin.persons.anonymize_hint') }}</p>
                    @endunless
                </div></div>
            @endcan
        </div>
        <div class="col-lg-8">
            <h3 class="h6 text-body-secondary">{{ __('admin.persons.bookings_count', ['count' => $bookings->count()]) }}</h3>
            <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>{{ __('admin.persons.participants') }}</th><th>{{ __('admin.persons.course_date') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.persons.payment') }}</th></tr></thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td><a href="{{ route('admin.bookings.show', $booking) }}">{{ $booking->participant->full_name }}</a></td>
                            <td class="small">{{ $booking->courseDate->course->title }}<div class="text-body-secondary">{{ $booking->courseDate->starts_on->isoFormat(__('formats.date_short')) }}</div></td>
                            <td><x-admin.booking-status :booking="$booking" /></td>
                            <td><x-admin.payment-status :booking="$booking" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-body-secondary py-4">{{ __('admin.persons.no_bookings') }}</td></tr>
                    @endforelse
                </tbody>
            </table></div></div>
        </div>
    </div>
</x-layouts.admin>
