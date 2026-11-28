<x-layouts.admin :title="__('admin.pages.edit_title', ['title' => $page->title])">
    <x-admin.page-header :title="$page->title">
        <a href="{{ route('pages.show', $page->slug) }}" class="btn btn-outline-secondary" target="_blank">{{ __('admin.pages.view') }}</a>
    </x-admin.page-header>
    <form method="POST" action="{{ route('admin.pages.update', $page->slug) }}" class="card border-0 shadow-sm" enctype="multipart/form-data" novalidate>
        <div class="card-body">
            @csrf
            @method('PUT')
            <x-form.translated name="title" :label="__('admin.pages.title_label')" :model="$page" type="input" :required="true" />
            <x-form.translated name="body" :label="__('admin.pages.body')" :model="$page" type="editor" />
            <x-form.image name="image" :label="__('admin.pages.image')" :current="$page->image_path" />
            <x-form.checkbox name="is_published" :label="__('admin.pages.published')" :checked="$page->is_published" />
            <x-form.locales :model="$page" />
            <button type="submit" class="btn btn-primary">{{ __('common.save') }}</button>
            <a href="{{ route('admin.pages.index') }}" class="btn btn-link">{{ __('common.cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
