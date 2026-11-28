@props(['published' => true, 'publishAt' => null])
@if (! $published)
    <span class="badge text-bg-secondary">{{ __('admin.components.draft') }}</span>
@elseif ($publishAt && $publishAt->isFuture())
    <span class="badge badge-almost">{{ __('admin.components.scheduled', ['date' => $publishAt->isoFormat(__('formats.datetime'))]) }}</span>
@else
    <span class="badge badge-free">{{ __('admin.components.published') }}</span>
@endif
