@php $editing = $gallery->exists; @endphp
<x-layouts.admin :title="$editing ? __('admin.galleries.edit') : __('admin.galleries.new')">
    <x-admin.page-header :title="$editing ? $gallery->title : __('admin.galleries.new')">
        @if ($editing)
            <a href="{{ route('galleries.show', $gallery) }}" class="btn btn-outline-secondary" target="_blank">{{ __('admin.galleries.view') }}</a>
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.galleries.update', $gallery) : route('admin.galleries.store') }}" class="card border-0 shadow-sm mb-4" novalidate>
        <div class="card-body">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-8"><x-form.translated name="title" :label="__('admin.galleries.title_label')" :model="$gallery" type="input" :required="true" /></div>
                <div class="col-md-4"><x-form.input name="taken_on" type="date" :label="__('admin.galleries.date')" :value="$gallery->taken_on?->toDateString()" /></div>
            </div>
            <x-form.translated name="description" :label="__('admin.galleries.description')" :model="$gallery" type="editor" />
            <x-form.checkbox name="is_published" :label="__('admin.galleries.published')" :checked="$gallery->is_published" />
            <x-form.locales :model="$gallery->exists ? $gallery : null" />
            <button type="submit" class="btn btn-primary">{{ __('common.save') }}</button>
            <a href="{{ route('admin.galleries.index') }}" class="btn btn-link">{{ __('common.back') }}</a>
        </div>
    </form>

    @if ($editing)
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <form method="POST" action="{{ route('admin.galleries.photos.store', $gallery) }}" enctype="multipart/form-data" class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        @csrf
                        <h3 class="h6">{{ __('admin.galleries.upload_heading') }}</h3>
                        <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" class="form-control mb-2 @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror" aria-label="{{ __('admin.galleries.photos') }}">
                        @error('photos')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        @foreach ($errors->get('photos.*') as $messages)<div class="invalid-feedback d-block">{{ $messages[0] }}</div>@endforeach
                        <div class="form-text mb-2">{{ __('admin.galleries.upload_hint') }}</div>
                        <button class="btn btn-primary btn-sm">{{ __('admin.galleries.upload') }}</button>
                    </div>
                </form>
            </div>
            <div class="col-md-6">
                <form method="POST" action="{{ route('admin.galleries.videos.store', $gallery) }}" class="card border-0 shadow-sm h-100" novalidate>
                    <div class="card-body">
                        @csrf
                        <h3 class="h6">{{ __('admin.galleries.video_heading') }}</h3>
                        <x-form.input name="url" :label="__('admin.galleries.video_url_label')" type="url" />
                        <x-form.translated name="caption" :label="__('admin.galleries.caption')" type="input" />
                        <button class="btn btn-outline-primary btn-sm">{{ __('admin.galleries.add') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <h3 class="h5 mb-3">{{ __('admin.galleries.items_heading', ['count' => $gallery->items->count()]) }}</h3>
        <div class="row g-3">
            @forelse ($gallery->items as $item)
                <div class="col-sm-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        @if ($item->path)
                            <x-image :path="$item->path" :alt="$item->caption ?? ''" ratio="4x3" class="card-img-top" />
                        @else
                            <div class="ratio ratio-4x3 image-placeholder"><div class="d-flex flex-column align-items-center justify-content-center"><i class="bi bi-play-circle fs-1" aria-hidden="true"></i><span class="small text-truncate px-2 w-100 text-center">{{ $item->url }}</span></div></div>
                        @endif
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.galleries.items.update', [$gallery, $item]) }}" class="row g-2">
                                @csrf
                                @method('PUT')
                                {{-- Bildunterschrift je Sprache (DE/EN/SQ), leer = deutscher Text. --}}
                                @foreach (\App\Support\Locale::SUPPORTED as $l)
                                    <div class="col-12 input-group input-group-sm">
                                        <span class="input-group-text text-uppercase" style="min-width: 2.75rem">{{ $l }}</span>
                                        <input type="text" name="caption[{{ $l }}]" value="{{ $item->getTranslation('caption', $l, false) }}" lang="{{ $l }}" class="form-control"
                                               placeholder="{{ __('admin.galleries.caption') }}" aria-label="{{ __('admin.galleries.caption') }} ({{ strtoupper($l) }})">
                                    </div>
                                @endforeach
                                <div class="col-4"><input type="number" name="sort_order" value="{{ $item->sort_order }}" min="0" class="form-control form-control-sm" aria-label="{{ __('admin.galleries.sort_order') }}"></div>
                                <div class="col-12 d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-primary">{{ __('common.save') }}</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('admin.galleries.items.destroy', [$gallery, $item]) }}" class="mt-2" data-confirm="{{ __('admin.galleries.remove_confirm') }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-link text-danger p-0">{{ __('admin.galleries.remove') }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-body-secondary">{{ __('admin.galleries.no_items') }}</p>
            @endforelse
        </div>
    @endif
</x-layouts.admin>
