@props(['user', 'navigation', 'title', 'today', 'module' => false])
@php($brand = config('app.name') === 'Laravel' ? 'MSZ ERP' : config('app.name', 'MSZ ERP'))

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => $module])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ $brand }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap">
    <script>
        try {
            document.documentElement.toggleAttribute('data-sidebar-collapsed', localStorage.getItem('erp-sidebar-collapsed') === 'true');
        } catch {
            // Use the default layout if browser storage is unavailable.
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body @class(['erp-dashboard', 'erp-module-page' => $module]) x-data="dashboardShell">
    <x-dashboard.symbols />
    <a class="dashboard-skip" href="#dashboard-content">Skip to content</a>

    <aside class="dashboard-sidebar dashboard-glass">
        <div class="dashboard-sidebar-header">
            <x-dashboard.brand :user="$user" :brand="$brand" :target="$navigation[0][0]" />
            <button type="button" class="dashboard-sidebar-toggle" x-cloak @click="toggleSidebar"
                aria-controls="dashboard-sidebar-navigation" :aria-expanded="!sidebarCollapsed"
                :aria-label="sidebarToggleLabel" :title="sidebarToggleLabel">
                <x-dashboard.icon name="chevron-left" />
            </button>
        </div>

        <nav id="dashboard-sidebar-navigation" class="dashboard-sidebar-links" aria-label="Main navigation">
            @foreach($navigation as [$target, $label, $icon, $active])
                <x-dashboard.nav-item :target="$target" :label="$label" :icon="$icon" :active="$active" />
            @endforeach
        </nav>

        <form class="dashboard-sidebar-exit" method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" title="Sign out"><x-dashboard.icon name="exit" /><span>Sign out</span></button>
        </form>
    </aside>

    <div class="dashboard-page">
        <header class="dashboard-top">
            <div class="dashboard-account">
                <x-dashboard.brand :user="$user" :brand="$brand" :target="$navigation[0][0]" class="dashboard-mobile-brand" />
                <div class="dashboard-identity">
                    <p>{{ $user->hasRole('Superadmin') ? $brand . ' platform' : ($user->academy?->name ?? $brand) }}</p>
                    <strong>{{ $user->name }}</strong>
                </div>
            </div>

            <div class="dashboard-tools">
                <time class="dashboard-date" datetime="{{ $today->toDateString() }}">
                    <x-dashboard.icon name="calendar" />
                    {{ $today->format('D, M j') }}
                </time>

                @if(in_array('students.find', array_column($navigation, 0), true))
                    <a class="dashboard-tool dashboard-glass" href="{{ route('students.find') }}" aria-label="Find Student" title="Find Student">
                        <x-dashboard.icon name="search" />
                    </a>
                @endif

                <details class="dashboard-profile" @click.outside="$el.open = false"
                    @keydown.escape.stop="if ($el.open) { $el.open = false; $refs.profileTrigger.focus() }">
                    <summary class="dashboard-tool dashboard-avatar dashboard-glass" aria-label="Account menu" x-ref="profileTrigger">
                        @if($user->photo)
                            <img src="{{ asset('storage/'.$user->photo) }}" alt="">
                        @else
                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                        @endif
                    </summary>
                    <div class="dashboard-profile-menu">
                        <a href="{{ route('profile.edit') }}"><x-dashboard.icon name="users" /> Profile</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"><x-dashboard.icon name="exit" /> Sign out</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        <main id="dashboard-content" tabindex="-1">{{ $slot }}</main>
    </div>

    <nav class="dashboard-dock dashboard-glass" aria-label="Mobile navigation">
        <x-dashboard.nav-item :target="$navigation[0][0]" label="Dashboard" icon="grid" :active="$navigation[0][3]" />
        <button type="button" @click="$refs.navigation.showModal()" aria-controls="dashboard-navigation" aria-haspopup="dialog">
            <x-dashboard.icon name="menu" /><span>Menu</span>
        </button>
    </nav>

    <dialog id="dashboard-navigation" class="dashboard-drawer" aria-labelledby="dashboard-drawer-title" x-ref="navigation"
        @keydown.escape.prevent="$el.close()">
        <header>
            <h2 id="dashboard-drawer-title">Navigation</h2>
            <form method="dialog"><button type="submit" autofocus aria-label="Close navigation"><x-dashboard.icon name="close" /></button></form>
        </header>
        <nav aria-label="Dashboard destinations">
            @foreach($navigation as [$target, $label, $icon, $active])
                <x-dashboard.nav-item :target="$target" :label="$label" :icon="$icon" :active="$active" />
            @endforeach
        </nav>
    </dialog>
</body>
</html>
