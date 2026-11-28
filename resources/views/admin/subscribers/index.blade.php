<x-layouts.admin :title="__('admin.subscribers.page_title')">
    <x-admin.page-header :title="__('admin.subscribers.title')">
        <span class="badge text-bg-light border align-self-center">{{ __('admin.subscribers.confirmed_count', ['count' => $activeCount]) }}</span>
        <a href="{{ route('admin.subscribers.export') }}" class="btn btn-outline-secondary">{{ __('admin.subscribers.export') }}</a>
    </x-admin.page-header>
    <form method="GET" class="row g-2 mb-3" role="search">
        <div class="col-md-7"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('admin.subscribers.search_placeholder') }}" aria-label="{{ __('admin.subscribers.search_label') }}"></div>
        <div class="col-md-3">
            <select name="status" class="form-select" aria-label="{{ __('common.status') }}">
                <option value="">{{ __('common.all') }}</option>
                @foreach (['bestaetigt' => __('admin.subscribers.filter.confirmed'), 'offen' => __('admin.subscribers.filter.pending'), 'abgemeldet' => __('admin.subscribers.filter.unsubscribed')] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">{{ __('common.filter') }}</button></div>
    </form>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.subscribers.email') }}</th><th>{{ __('admin.subscribers.name') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.subscribers.subscribed') }}</th><th></th></tr></thead>
        <tbody>
            @forelse ($subscribers as $s)
                <tr>
                    <td>{{ $s->email }}</td>
                    <td>{{ $s->name ?? '–' }}</td>
                    <td>
                        @if ($s->unsubscribed_at)<span class="badge text-bg-secondary">{{ __('admin.subscribers.badge_unsubscribed') }}</span>
                        @elseif ($s->confirmed_at)<span class="badge text-bg-success">{{ __('admin.subscribers.badge_confirmed', ['date' => $s->confirmed_at->isoFormat(__('formats.date_numeric'))]) }}</span>
                        @else<span class="badge text-bg-warning">{{ __('admin.subscribers.badge_pending') }}</span>@endif
                    </td>
                    <td class="small">{{ $s->created_at?->isoFormat(__('formats.date_numeric')) }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('admin.subscribers.destroy', $s) }}" data-confirm="{{ __('admin.subscribers.confirm_delete', ['email' => $s->email]) }}">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="{{ __('common.delete') }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('admin.subscribers.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $subscribers->links() }}</div>
</x-layouts.admin>
