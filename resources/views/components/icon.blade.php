@props(['name'])

<svg {{ $attributes }} width="1em" height="1em" fill="currentColor" aria-hidden="true" focusable="false">
    <use href="{{ url('vendor/bootstrap-icons-1.13.2/icons.svg') }}#{{ $name }}"></use>
</svg>
