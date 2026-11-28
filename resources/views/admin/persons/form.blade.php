<x-layouts.admin :title="$user->exists ? __('admin.persons.edit_title') : __('admin.persons.new_title')">
    <x-admin.page-header :title="$user->exists ? __('admin.persons.edit_title_name', ['name' => $user->name]) : __('admin.persons.new_title')">
        <a href="{{ $user->exists ? route('admin.persons.show', $user) : route('admin.persons.index') }}" class="btn btn-outline-secondary">{{ __('common.cancel') }}</a>
    </x-admin.page-header>
    <div class="card border-0 shadow-sm" style="max-width: 720px"><div class="card-body">
        <form method="POST" action="{{ $user->exists ? route('admin.persons.update', $user) : route('admin.persons.store') }}">
            @csrf
            @if ($user->exists) @method('PUT') @endif
            <x-form.input name="name" :label="__('admin.persons.fields.name')" :value="$user->name" required />
            <x-form.input name="email" :label="__('admin.persons.fields.email')" type="email" :value="$user->email" required />
            <x-form.input name="phone" :label="__('admin.persons.fields.phone')" :value="$user->phone" />
            <x-form.input name="street" :label="__('admin.persons.fields.street')" :value="$user->street" />
            <div class="row g-3">
                <div class="col-sm-4"><x-form.input name="zip_code" :label="__('admin.persons.fields.zip_code')" :value="$user->zip_code" /></div>
                <div class="col-sm-8"><x-form.input name="city" :label="__('admin.persons.fields.city')" :value="$user->city" /></div>
            </div>
            @unless ($user->exists)
                <p class="small text-body-secondary">{{ __('admin.persons.random_password') }}</p>
            @endunless
            <button class="btn btn-primary">{{ __('common.save') }}</button>
        </form>
    </div></div>
</x-layouts.admin>
