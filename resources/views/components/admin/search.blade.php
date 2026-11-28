@props(['q' => ''])
<form method="GET" class="row g-2 mb-3" role="search">
    <div class="col-sm-10"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('admin.components.search_placeholder') }}" aria-label="{{ __('admin.common.search_label') }}"></div>
    <div class="col-sm-2 d-grid"><button class="btn btn-outline-primary">{{ __('common.search') }}</button></div>
</form>
