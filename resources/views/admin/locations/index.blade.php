<x-layouts.admin :title="__('admin.locations.title')">
    <x-admin.page-header :title="__('admin.locations.title')"><a href="{{ route('admin.locations.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.locations.new') }}</a></x-admin.page-header>
    <x-admin.search :q="$q" />
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.locations.name') }}</th><th>{{ __('admin.locations.address') }}</th><th>{{ __('admin.locations.dates') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
        <tbody>
            @forelse ($items as $location)
                <tr><td>{{ $location->name }}</td><td class="small">{{ $location->address }}</td><td>{{ $location->course_dates_count }}</td>
                    <x-admin.row-actions :edit="route('admin.locations.edit', $location)" :destroy="route('admin.locations.destroy', $location)"
                        :confirm="__('admin.locations.confirm_delete', ['name' => $location->name]).($location->course_dates_count ? ' '.trans_choice('admin.locations.confirm_dates', $location->course_dates_count) : '')" /></tr>
            @empty
                <tr><td colspan="4" class="text-center text-body-secondary py-4">{{ __('admin.locations.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $items->links() }}</div>
</x-layouts.admin>
