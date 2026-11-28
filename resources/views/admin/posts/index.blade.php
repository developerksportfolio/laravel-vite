<x-layouts.admin :title="__('admin.posts.title')">
    <x-admin.page-header :title="__('admin.posts.title')">
        <a href="{{ route('admin.posts.create', $type ? ['typ' => $type->value] : []) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.posts.new') }}</a>
    </x-admin.page-header>

    <form method="GET" class="row g-2 mb-3" role="search">
        <div class="col-sm-4">
            <select name="typ" class="form-select" aria-label="{{ __('admin.posts.type') }}" onchange="this.form.requestSubmit()">
                <option value="">{{ __('admin.posts.all_types') }}</option>
                @foreach (\App\Enums\PostType::cases() as $case)
                    <option value="{{ $case->value }}" @selected($type === $case)>{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('admin.posts.search_placeholder') }}" aria-label="{{ __('admin.posts.search_label') }}"></div>
        <div class="col-sm-2 d-grid"><button class="btn btn-outline-primary">{{ __('common.search') }}</button></div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>{{ __('admin.posts.title_label') }}</th><th>{{ __('admin.posts.type') }}</th><th>{{ __('admin.posts.date') }}</th><th>{{ __('common.status') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
                <tbody>
                    @forelse ($posts as $post)
                        <tr>
                            <td>{{ $post->title }} <x-admin.locale-badges :model="$post" /></td>
                            <td>{{ $post->type->label() }}</td>
                            <td class="small">{{ $post->published_on->isoFormat(__('formats.date_short')) }}</td>
                            <td><x-admin.status-badge :published="$post->is_published" :publish-at="$post->publish_at" /></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.posts.edit', $post) }}" class="btn btn-sm btn-outline-primary">{{ __('common.edit') }}</a>
                                <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" class="d-inline" data-confirm="{{ __('admin.posts.confirm_delete', ['title' => $post->title]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">{{ __('common.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('admin.posts.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $posts->links() }}</div>
</x-layouts.admin>
