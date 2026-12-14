@props(['action', 'confirm'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}" onsubmit="return confirm(this.dataset.confirm)">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-link btn-xs" aria-label="حذف">
        <span class="glyphicon glyphicon-trash" style="color:red" aria-hidden="true"></span>
    </button>
</form>
