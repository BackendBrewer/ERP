@props(['target', 'label', 'icon', 'active'])

<a href="{{ route($target) }}" class="dashboard-nav-link" title="{{ $label }}"
    @if(request()->routeIs(...(array) $active)) aria-current="page" @endif>
    <x-dashboard.icon :name="$icon" />
    <span>{{ $label }}</span>
</a>
