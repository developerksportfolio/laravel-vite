@props(['published' => true, 'publishAt' => null])
@if (! $published || ($publishAt && $publishAt->isFuture()))
    <div class="alert alert-warning rounded-0 mb-0 text-center small" role="status">
        <i class="bi bi-eye-slash me-1" aria-hidden="true"></i>
        @if (! $published)
            {{ __('admin.components.draft_banner') }}
        @else
            {{ __('admin.components.scheduled_banner', ['date' => $publishAt->isoFormat(__('formats.datetime_long'))]) }}
        @endif
    </div>
@endif
