<x-layouts.admin :title="$sport->exists ? __('admin.sports.edit') : __('admin.sports.new')">
    <x-admin.page-header :title="$sport->exists ? $sport->name : __('admin.sports.new')" />
    <form method="POST" action="{{ $sport->exists ? route('admin.sports.update', $sport) : route('admin.sports.store') }}" class="card border-0 shadow-sm" style="max-width: 36rem;" novalidate>
        <div class="card-body">
            @csrf
            @if ($sport->exists) @method('PUT') @endif
            <x-form.translated name="name" :label="__('admin.sports.name')" :model="$sport" type="input" :required="true" />
            <x-form.input name="sort_order" :label="__('admin.sports.sort_order')" type="number" min="0" :value="$sport->sort_order ?? 0" />
            <button class="btn btn-primary">{{ __('common.save') }}</button>
            <a href="{{ route('admin.sports.index') }}" class="btn btn-link">{{ __('common.cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
