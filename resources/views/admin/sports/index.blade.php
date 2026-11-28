<x-layouts.admin :title="__('admin.sports.title')">
    <x-admin.page-header :title="__('admin.sports.title')"><a href="{{ route('admin.sports.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.sports.new') }}</a></x-admin.page-header>
    <x-admin.search :q="$q" />
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.sports.name') }}</th><th>{{ __('admin.sports.sort_order') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
        <tbody>
            @forelse ($items as $sport)
                <tr><td>{{ $sport->name }}</td><td>{{ $sport->sort_order }}</td>
                    <x-admin.row-actions :edit="route('admin.sports.edit', $sport)" :destroy="route('admin.sports.destroy', $sport)" :confirm="__('admin.sports.confirm_delete', ['name' => $sport->name])" /></tr>
            @empty
                <tr><td colspan="3" class="text-center text-body-secondary py-4">{{ __('admin.sports.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $items->links() }}</div>
</x-layouts.admin>
