<x-layouts.admin :title="__('admin.newsletters.title')">
    <x-admin.page-header :title="__('admin.newsletters.issues')">
        <span class="badge text-bg-light border align-self-center">{{ __('admin.newsletters.confirmed_subscribers', ['count' => $activeCount]) }}</span>
        <a href="{{ route('admin.newsletters.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.newsletters.new_issue') }}</a>
    </x-admin.page-header>
    @error('newsletter')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>{{ __('admin.newsletters.subject') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.newsletters.recipients') }}</th><th>{{ __('admin.newsletters.sent') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
        <tbody>
            @forelse ($newsletters as $n)
                <tr>
                    <td class="fw-semibold">{{ $n->subject }}@if ($n->hasVoucher()) <span class="badge text-bg-light border"><i class="bi bi-gift" aria-hidden="true"></i> {{ __('admin.newsletters.voucher') }}</span>@endif</td>
                    <td><span class="badge text-bg-{{ $n->status->badge() }}">{{ $n->status->label() }}</span></td>
                    <td>{{ $n->recipients_count ?: '–' }}</td>
                    <td class="small">{{ $n->sent_at?->isoFormat(__('formats.datetime_numeric')) ?? '–' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.newsletters.preview', $n) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener">{{ __('admin.newsletters.preview') }}</a>
                        @if ($n->status === \App\Enums\NewsletterStatus::Sending)
                            <form method="POST" action="{{ route('admin.newsletters.resume', $n) }}" class="d-inline" data-confirm="{{ __('admin.newsletters.confirm_resume') }}">
                                @csrf<button class="btn btn-sm btn-outline-warning">{{ __('admin.newsletters.resume') }}</button>
                            </form>
                        @endif
                        @if ($n->status === \App\Enums\NewsletterStatus::Draft)
                            <a href="{{ route('admin.newsletters.edit', $n) }}" class="btn btn-sm btn-outline-primary">{{ __('common.edit') }}</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('admin.newsletters.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $newsletters->links() }}</div>
</x-layouts.admin>
