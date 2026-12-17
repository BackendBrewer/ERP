<x-dashboard.shell :user="$account" :navigation="$navigation" :title="$title" :today="$today" module>
    <div class="portal-content">
        @if(isset($header))
            <header class="portal-header">
                <p class="portal-eyebrow">Academy workspace</p>
                {{ $header }}
            </header>
        @endif

        {{ $slot }}
    </div>
</x-dashboard.shell>
