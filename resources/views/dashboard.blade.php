<x-dashboard.shell :user="$user" :navigation="$navigation" :title="$title" :today="$today">
    <div class="dashboard-grid">
        <header class="dashboard-hero">
            <p class="dashboard-role">{{ $role }}</p>
            <h1>{{ $title }}</h1>
        </header>

        @if($metrics)
            <section class="dashboard-metrics" aria-label="Key metrics">
                @foreach($metrics as [$label, $value, $icon])
                    <div class="dashboard-glass dashboard-metric">
                        <x-dashboard.icon :name="$icon" />
                        <strong>{{ number_format($value) }}</strong>
                        <span>{{ $label }}</span>
                    </div>
                @endforeach
            </section>
        @endif

        @if($summary)
            <x-dashboard.card class="dashboard-summary dashboard-sheen">
                <div class="dashboard-summary-heading">
                    <h2>{{ $summary[0] }}</h2>
                    <span class="dashboard-icon-box"><x-dashboard.icon :name="$summary[3]" /></span>
                </div>
                <strong>{{ $summary[1] }}</strong>
                <p>{{ $summary[2] }}</p>
            </x-dashboard.card>
        @endif

        <div class="dashboard-main">
            @if($trend)
                <x-dashboard-trend :trend="$trend" />
            @endif

            @if($assignments && !$trend)
                <x-dashboard.rows :content="$assignments" />
            @endif

            @unless($metrics || $summary || $trend || $assignments)
                <x-dashboard.card><p>{{ $empty }}</p></x-dashboard.card>
            @endunless
        </div>

        @php
            $actions = array_filter($navigation, fn ($item) => in_array($item[0], $shortcuts, true));
        @endphp

        @if($activity || $actions || ($assignments && $trend))
            <aside class="dashboard-rail" aria-label="Activity and shortcuts">
                @if($assignments && $trend)
                    <x-dashboard.rows :content="$assignments" />
                @endif

                @if($activity)
                    <x-dashboard.rows :content="$activity" />
                @endif

                @if($actions)
                    <x-dashboard.card>
                        <h2>Quick actions</h2>
                        <div class="dashboard-actions">
                            @foreach($actions as [$target, $label, $icon])
                                <a href="{{ route($target) }}">
                                    <span class="dashboard-icon-box"><x-dashboard.icon :name="$icon" /></span>
                                    <span>{{ $label }}</span>
                                    <x-dashboard.icon name="arrow" />
                                </a>
                            @endforeach
                        </div>
                    </x-dashboard.card>
                @endif
            </aside>
        @endif
    </div>
</x-dashboard.shell>
