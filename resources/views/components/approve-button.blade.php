@props(['action', 'confirm'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}" onsubmit="return confirm(this.dataset.confirm)">
    @csrf
    <button type="submit" {{ $attributes->class(['btn', 'btn-success']) }}>تایید</button>
</form>
