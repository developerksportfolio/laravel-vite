@props(['edit', 'destroy', 'confirm'])
<td class="text-end text-nowrap">
    <a href="{{ $edit }}" class="btn btn-sm btn-outline-primary">{{ __('common.edit') }}</a>
    <form method="POST" action="{{ $destroy }}" class="d-inline" data-confirm="{{ $confirm }}">
        @csrf
        @method('DELETE')
        <button class="btn btn-sm btn-outline-danger">{{ __('common.delete') }}</button>
    </form>
</td>
