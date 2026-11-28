<x-layouts.admin :title="__('admin.persons.title')">
    <x-admin.page-header :title="__('admin.persons.title')">
        <a href="{{ route('admin.persons.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.persons.new_title') }}</a>
    </x-admin.page-header>
    <form method="GET" class="row g-2 mb-3" role="search">
        <div class="col-md-7"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('admin.persons.search_placeholder') }}" aria-label="{{ __('admin.persons.search_label') }}"></div>
        <div class="col-md-3">
            <select name="rolle" class="form-select" aria-label="{{ __('admin.persons.role') }}">
                <option value="">{{ __('admin.persons.all_roles') }}</option>
                @foreach ($roles as $r)<option value="{{ $r->value }}" @selected($role === $r)>{{ $r->label() }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">{{ __('common.filter') }}</button></div>
    </form>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.persons.fields.name') }}</th><th>{{ __('admin.persons.fields.email') }}</th><th>{{ __('admin.persons.role') }}</th><th>{{ __('admin.persons.participants') }}</th><th>{{ __('admin.persons.bookings') }}</th></tr></thead>
        <tbody>
            @forelse ($users as $user)
                <tr>
                    <td>
                        <a href="{{ route('admin.persons.show', $user) }}" class="fw-semibold text-body">{{ $user->name }}</a>
                        @if ($user->isAnonymized())<span class="badge text-bg-secondary ms-1">{{ __('admin.persons.anonymized') }}</span>@endif
                    </td>
                    <td class="small">{{ $user->email }}</td>
                    <td><span class="badge text-bg-light border">{{ $user->role->label() }}</span></td>
                    <td>{{ $user->participants_count }}</td>
                    <td>{{ $user->bookings_count }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('admin.persons.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $users->links() }}</div>
</x-layouts.admin>
