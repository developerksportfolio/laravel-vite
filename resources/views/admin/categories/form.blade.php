<x-layouts.admin :title="$category->exists ? __('admin.categories.edit') : __('admin.categories.new')">
    <x-admin.page-header :title="$category->exists ? $category->name : __('admin.categories.new')" />
    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data" class="card border-0 shadow-sm" novalidate>
        <div class="card-body">
            @csrf
            @if ($category->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-6"><x-form.translated name="name" :label="__('admin.categories.name')" :model="$category" type="input" :required="true" /></div>
                <div class="col-md-3"><x-form.select name="parent_id" :label="__('admin.categories.parent')" :options="$parents" :value="$category->parent_id" :placeholder="__('admin.categories.parent_none')" /></div>
                <div class="col-md-3"><x-form.select name="sport_id" :label="__('admin.categories.sport')" :options="$sports" :value="$category->sport_id" :placeholder="__('admin.categories.sport_none')" /></div>
            </div>
            <x-form.translated name="description" :label="__('admin.categories.description')" :model="$category" type="editor" />
            <div class="row g-3">
                <div class="col-md-8"><x-form.image name="image" :label="__('admin.categories.image')" :current="$category->image_path" /></div>
                <div class="col-md-4"><x-form.input name="sort_order" :label="__('admin.categories.sort_order')" type="number" min="0" :value="$category->sort_order ?? 0" /></div>
            </div>
            <button class="btn btn-primary">{{ __('common.save') }}</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-link">{{ __('common.cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
