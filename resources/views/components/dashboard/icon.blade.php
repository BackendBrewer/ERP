@props(['name'])

<svg {{ $attributes->class(['dashboard-icon']) }} aria-hidden="true" focusable="false">
    <use href="#dashboard-icon-{{ $name }}"></use>
</svg>
