<x-layouts.admin :title="__('admin.trainers.title')">
    <x-admin.page-header :title="__('admin.trainers.title')"><a href="{{ route('admin.trainers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.trainers.new') }}</a></x-admin.page-header>
    <x-admin.search :q="$q" />
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.trainers.name') }}</th><th>{{ __('admin.trainers.contact') }}</th><th>{{ __('admin.trainers.account') }}</th><th>{{ __('admin.trainers.dates') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
        <tbody>
            @forelse ($items as $trainer)
                <tr><td>{{ $trainer->full_name }}</td><td class="small">{{ $trainer->email }}@if ($trainer->email && $trainer->phone) · @endif{{ $trainer->phone }}</td>
                    <td class="small">{{ $trainer->user?->email ?? '–' }}</td><td>{{ $trainer->course_dates_count }}</td>
                    <x-admin.row-actions :edit="route('admin.trainers.edit', $trainer)" :destroy="route('admin.trainers.destroy', $trainer)" :confirm="__('admin.trainers.confirm_delete', ['name' => $trainer->full_name])" /></tr>
            @empty
                <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('admin.trainers.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $items->links() }}</div>
</x-layouts.admin>
