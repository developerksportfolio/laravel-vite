<x-layouts.admin :title="$location->exists ? __('admin.locations.edit') : __('admin.locations.new')">
    <x-admin.page-header :title="$location->exists ? $location->name : __('admin.locations.new')" />
    <form method="POST" action="{{ $location->exists ? route('admin.locations.update', $location) : route('admin.locations.store') }}" class="card border-0 shadow-sm" style="max-width: 40rem;" novalidate>
        <div class="card-body">
            @csrf
            @if ($location->exists) @method('PUT') @endif
            <x-form.input name="name" :label="__('admin.locations.name')" :value="$location->name" required />
            <x-form.input name="street" :label="__('admin.locations.street_label')" :value="$location->street" />
            <div class="row g-3">
                <div class="col-4"><x-form.input name="zip_code" :label="__('admin.locations.zip_code')" :value="$location->zip_code" /></div>
                <div class="col-8"><x-form.input name="city" :label="__('admin.locations.city')" :value="$location->city" required /></div>
            </div>
            <button class="btn btn-primary">{{ __('common.save') }}</button>
            <a href="{{ route('admin.locations.index') }}" class="btn btn-link">{{ __('common.cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
