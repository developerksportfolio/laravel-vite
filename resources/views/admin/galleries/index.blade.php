<x-layouts.admin :title="__('admin.galleries.title')">
    <x-admin.page-header :title="__('admin.galleries.title')">
        <a href="{{ route('admin.galleries.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.galleries.new') }}</a>
    </x-admin.page-header>
    <form method="GET" class="row g-2 mb-3" role="search">
        <div class="col-sm-10"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('admin.galleries.search_placeholder') }}" aria-label="{{ __('admin.galleries.search_label') }}"></div>
        <div class="col-sm-2 d-grid"><button class="btn btn-outline-primary">{{ __('common.search') }}</button></div>
    </form>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>{{ __('admin.galleries.title_label') }}</th><th>{{ __('admin.galleries.date') }}</th><th>{{ __('admin.galleries.items') }}</th><th>{{ __('common.status') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
                <tbody>
                    @forelse ($galleries as $gallery)
                        <tr>
                            <td>{{ $gallery->title }} <x-admin.locale-badges :model="$gallery" /></td>
                            <td class="small">{{ $gallery->taken_on?->isoFormat(__('formats.date_short')) ?? '–' }}</td>
                            <td>{{ $gallery->items_count }}</td>
                            <td><x-admin.status-badge :published="$gallery->is_published" /></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.galleries.edit', $gallery) }}" class="btn btn-sm btn-outline-primary">{{ __('common.edit') }}</a>
                                <form method="POST" action="{{ route('admin.galleries.destroy', $gallery) }}" class="d-inline" data-confirm="{{ __('admin.galleries.confirm_delete', ['title' => $gallery->title]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">{{ __('common.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('admin.galleries.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $galleries->links() }}</div>
</x-layouts.admin>
