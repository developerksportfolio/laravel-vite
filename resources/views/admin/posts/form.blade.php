@php
    $editing = $post->exists;
    $types = collect(\App\Enums\PostType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
@endphp
<x-layouts.admin :title="$editing ? __('admin.posts.edit') : __('admin.posts.new')">
    <x-admin.page-header :title="$editing ? $post->title : __('admin.posts.new')" />
    <form method="POST" action="{{ $editing ? route('admin.posts.update', $post) : route('admin.posts.store') }}" enctype="multipart/form-data" class="card border-0 shadow-sm" novalidate>
        <div class="card-body">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-4"><x-form.select name="type" :label="__('admin.posts.type')" :options="$types" :value="$post->type?->value" /></div>
                <div class="col-md-8"><x-form.translated name="title" :label="__('admin.posts.title_label')" :model="$post" type="input" :required="true" /></div>
            </div>
            <x-form.translated name="body" :label="__('admin.posts.body')" :model="$post" type="editor" />
            <div class="row g-3">
                <div class="col-md-4"><x-form.input name="published_on" type="date" :label="__('admin.posts.date_label')" :value="$post->published_on?->toDateString()" required /></div>
                <div class="col-md-4"><x-form.input name="publish_at" type="datetime-local" :label="__('admin.posts.publish_at_label')" :value="$post->publish_at?->format('Y-m-d\TH:i')" /></div>
                <div class="col-md-4 pt-md-4"><x-form.checkbox name="is_published" :label="__('admin.posts.published')" :checked="$post->is_published" /></div>
            </div>
            <x-form.image name="image" :label="__('admin.posts.image')" :current="$post->image_path" />
            <x-form.locales :model="$post->exists ? $post : null" />
            <button type="submit" class="btn btn-primary">{{ __('common.save') }}</button>
            <a href="{{ route('admin.posts.index') }}" class="btn btn-link">{{ __('common.cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
