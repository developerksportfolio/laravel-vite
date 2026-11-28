<x-layouts.admin :title="__('admin.voucher_templates.title')">
    <x-admin.page-header :title="__('admin.voucher_templates.title')">
        <a href="{{ route('admin.voucher-templates.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.voucher_templates.new') }}</a>
    </x-admin.page-header>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.voucher_templates.title_label') }}</th><th>{{ __('admin.voucher_templates.values') }}</th><th>{{ __('admin.voucher_templates.issued') }}</th><th>{{ __('common.status') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
        <tbody>
            @forelse ($templates as $template)
                <tr>
                    <td class="fw-semibold">{{ $template->title }} <x-admin.locale-badges :model="$template" /></td>
                    <td class="small">{{ collect($template->values)->map(fn ($c) => \App\Support\Money::format($c))->join(' · ') }}</td>
                    <td>{{ $template->vouchers_count }}</td>
                    <td><x-admin.status-badge :published="$template->is_published" /></td>
                    <x-admin.row-actions :edit="route('admin.voucher-templates.edit', $template)" :destroy="route('admin.voucher-templates.destroy', $template)" :confirm="__('admin.voucher_templates.confirm_delete', ['title' => $template->title])" />
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('admin.voucher_templates.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $templates->links() }}</div>
</x-layouts.admin>
