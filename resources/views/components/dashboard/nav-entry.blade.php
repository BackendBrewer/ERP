@props(['item', 'mobile' => false])
@php([$target, $label, $icon, $active] = $item)

@if(isset($item[4]))
    <details @class(['dashboard-nav-group', 'is-current' => request()->routeIs(...(array) $active)]) @if(request()->routeIs(...(array) $active)) open @endif>
        <summary class="dashboard-nav-link" title="{{ $label }}"
            @if(!$mobile) @click="if (sidebarCollapsed) { $event.preventDefault(); toggleSidebar(); $el.parentElement.open = true }" @endif>
            <x-dashboard.icon :name="$icon" /><span>{{ $label }}</span>
            <x-dashboard.icon name="chevron-left" class="dashboard-nav-chevron" />
        </summary>
        <div class="dashboard-nav-children">
            @foreach($item[4] as [$child, $childLabel, $childActive])
                <a href="{{ route($child) }}" @if(request()->routeIs(...(array) $childActive)) aria-current="page" @endif>
                    <span>{{ $childLabel }}</span>
                </a>
            @endforeach
        </div>
    </details>
@else
    <x-dashboard.nav-item :target="$target" :label="$label" :icon="$icon" :active="$active" />
@endif
