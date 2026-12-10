<x-dashboard.shell :user="$account" :navigation="$navigation" :title="$title" :today="$today" module>
    <div class="portal-content">
        @if(isset($header))
            <header class="portal-header">{{ $header }}</header>
        @endif

        {{ $slot }}
    </div>
</x-dashboard.shell>
