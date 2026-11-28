<x-layouts.admin :title="__('admin.pages.title')">
    <x-admin.page-header :title="__('admin.pages.heading')" />
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>{{ __('admin.pages.col_page') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.pages.col_updated') }}</th><th class="text-end">{{ __('admin.pages.col_action') }}</th></tr></thead>
                <tbody>
                    @foreach ($slugs as $slug)
                        @php $page = $pages->get($slug); @endphp
                        <tr>
                            <td>{{ $page?->title ?? \Illuminate\Support\Str::headline(str_replace('-', ' ', $slug)) }} <span class="text-body-secondary small">/{{ $slug }}</span>@if ($page) <x-admin.locale-badges :model="$page" />@endif</td>
                            <td>
                                @if ($page)
                                    <x-admin.status-badge :published="$page->is_published" />
                                @else
                                    <span class="badge text-bg-light">{{ __('admin.pages.still_empty') }}</span>
                                @endif
                            </td>
                            <td class="small text-body-secondary">{{ $page?->updated_at?->isoFormat(__('formats.datetime')) ?? '–' }}</td>
                            <td class="text-end"><a href="{{ route('admin.pages.edit', $slug) }}" class="btn btn-sm btn-outline-primary">{{ __('common.edit') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
