<x-layouts.admin :title="__('admin.courses.title')">
    <x-admin.page-header :title="__('admin.courses.heading')"><a href="{{ route('admin.courses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.courses.new') }}</a></x-admin.page-header>
    <form method="GET" class="row g-2 mb-3" role="search">
        <div class="col-md-5"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('admin.courses.search_placeholder') }}" aria-label="{{ __('admin.common.search_label') }}"></div>
        <div class="col-md-3">
            <select name="kategorie" class="form-select" aria-label="{{ __('admin.courses.category') }}">
                <option value="">{{ __('admin.courses.all_categories') }}</option>
                @foreach ($categories as $id => $name)<option value="{{ $id }}" @selected((string) $category === (string) $id)>{{ $name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select" aria-label="{{ __('common.status') }}">
                <option value="">{{ __('common.all') }}</option>
                <option value="veroeffentlicht" @selected($status === 'veroeffentlicht')>{{ __('admin.courses.published') }}</option>
                <option value="entwurf" @selected($status === 'entwurf')>{{ __('admin.courses.draft') }}</option>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">{{ __('common.filter') }}</button></div>
    </form>
    @error('course')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.courses.col_title') }}</th><th>{{ __('admin.courses.category') }}</th><th>{{ __('admin.courses.col_upcoming') }}</th><th>{{ __('common.status') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
        <tbody>
            @forelse ($courses as $course)
                <tr>
                    <td>{{ $course->title }} <x-admin.locale-badges :model="$course" /></td>
                    <td class="small">{{ $course->category?->name ?? '–' }}</td>
                    <td>{{ $course->upcoming_count }}</td>
                    <td><x-admin.status-badge :published="$course->is_published" /></td>
                    <x-admin.row-actions :edit="route('admin.courses.edit', $course)" :destroy="route('admin.courses.destroy', $course)" :confirm="__('admin.courses.confirm_delete', ['title' => $course->title])" />
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('admin.courses.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $courses->links() }}</div>
</x-layouts.admin>
