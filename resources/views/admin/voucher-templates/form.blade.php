<x-layouts.admin :title="$template->exists ? __('admin.voucher_templates.edit') : __('admin.voucher_templates.new')">
    <x-admin.page-header :title="$template->exists ? $template->title : __('admin.voucher_templates.new_heading')" />
    <form method="POST" action="{{ $template->exists ? route('admin.voucher-templates.update', $template) : route('admin.voucher-templates.store') }}" enctype="multipart/form-data" class="card border-0 shadow-sm" novalidate>
        <div class="card-body">
            @csrf
            @if ($template->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-8"><x-form.translated name="title" :label="__('admin.voucher_templates.title_label')" :model="$template" type="input" :required="true" /></div>
                <div class="col-md-4"><x-form.input name="sort_order" :label="__('admin.voucher_templates.sort_order')" type="number" min="0" :value="$template->sort_order ?? 0" /></div>
            </div>
            <x-form.input name="values" :label="__('admin.voucher_templates.values_label')" :value="$valuesText" required />
            <x-form.select name="course_id" :label="__('admin.voucher_templates.course_label')" :options="$courses" :value="$template->course_id" :placeholder="__('admin.voucher_templates.no_course')" />
            <x-form.translated name="description" :label="__('admin.voucher_templates.description')" :model="$template" type="editor" />
            <x-form.image name="image" :label="__('admin.voucher_templates.image')" :current="$template->image_path" />
            <x-form.checkbox name="is_published" :label="__('admin.voucher_templates.published_label')" :checked="$template->is_published ?? true" />
            <x-form.locales :model="$template->exists ? $template : null" />
            <button class="btn btn-primary">{{ __('common.save') }}</button>
            <a href="{{ route('admin.voucher-templates.index') }}" class="btn btn-link">{{ __('common.cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
