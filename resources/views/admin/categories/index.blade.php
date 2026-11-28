<x-layouts.admin :title="__('admin.categories.title')">
    <x-admin.page-header :title="__('admin.categories.title')"><a href="{{ route('admin.categories.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.categories.new') }}</a></x-admin.page-header>
    @error('category')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.categories.name') }}</th><th>{{ __('admin.categories.sport') }}</th><th>{{ __('admin.categories.courses') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
        <tbody>
            @forelse ($roots as $root)
                <tr class="fw-semibold"><td>{{ $root->name }}</td><td>{{ $root->sport?->name ?? '–' }}</td><td>{{ $root->courses_count }}</td>
                    <x-admin.row-actions :edit="route('admin.categories.edit', $root)" :destroy="route('admin.categories.destroy', $root)" :confirm="__('admin.categories.confirm_delete', ['name' => $root->name])" /></tr>
                @foreach ($root->children as $child)
                    <tr><td class="ps-4">↳ {{ $child->name }}</td><td>{{ $child->sport?->name ?? '–' }}</td><td>{{ $child->courses_count }}</td>
                        <x-admin.row-actions :edit="route('admin.categories.edit', $child)" :destroy="route('admin.categories.destroy', $child)" :confirm="__('admin.categories.confirm_delete', ['name' => $child->name])" /></tr>
                @endforeach
            @empty
                <tr><td colspan="4" class="text-center text-body-secondary py-4">{{ __('admin.categories.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
</x-layouts.admin>
