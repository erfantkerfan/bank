@props(['action', 'confirm'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}" onsubmit="return confirm(this.dataset.confirm)">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-link btn-xs" aria-label="حذف">
        <x-icon name="trash-fill" style="color:red" />
    </button>
</form>
