<x-dashboard.shell :user="$user" :navigation="$navigation" :title="$title" :today="$today">
    @php
        $actions = array_values(array_filter($navigation, fn ($item) => in_array($item[0], $shortcuts, true)));
        $primaryAction = $actions[0] ?? null;
        $hasMain = $trend || $assignments || $activity || (!$metrics && !$summary);
        $hasRail = $summary || $actions;
    @endphp

    <div class="dashboard-grid">
        <header class="dashboard-hero">
            <div>
                <p class="dashboard-role">{{ $role }} workspace</p>
                <h1>{{ $title }}</h1>
                <p class="dashboard-hero-copy">{{ $today->format('l, j F Y') }} &middot; {{ $user->academy?->name ?? 'MSZ ERP' }}</p>
            </div>
            @if($primaryAction)
                <a class="dashboard-hero-action" href="{{ route($primaryAction[0]) }}">
                    {{ $primaryAction[1] }} <x-dashboard.icon name="arrow" />
                </a>
            @endif
        </header>

        @if($metrics)
            <section class="dashboard-metrics" aria-label="Key metrics">
                @foreach($metrics as [$label, $value, $icon])
                    <div class="dashboard-metric">
                        <span class="dashboard-icon-box"><x-dashboard.icon :name="$icon" /></span>
                        <strong>{{ number_format($value) }}</strong>
                        <span>{{ $label }}</span>
                    </div>
                @endforeach
            </section>
        @endif

        @if($hasMain || $hasRail)
            <div @class(['dashboard-sections', 'has-rail' => $hasMain && $hasRail])>
                @if($hasMain)
                    <div class="dashboard-main">
                        @if($trend)<x-dashboard-trend :trend="$trend" />@endif
                        @if($assignments)<x-dashboard.rows :content="$assignments" />@endif
                        @if($activity)<x-dashboard.rows :content="$activity" />@endif
                        @unless($metrics || $summary || $trend || $assignments || $activity)
                            <x-dashboard.card>
                                <h2>Nothing to show yet</h2>
                                <p>{{ $empty }}</p>
                            </x-dashboard.card>
                        @endunless
                    </div>
                @endif

                @if($hasRail)
                    <aside class="dashboard-rail" aria-label="Highlights and shortcuts">
                        @if($summary)
                            <x-dashboard.card class="dashboard-summary">
                                <div class="dashboard-summary-heading">
                                    <h2>{{ $summary[0] }}</h2>
                                    <span class="dashboard-icon-box"><x-dashboard.icon :name="$summary[3]" /></span>
                                </div>
                                <strong>{{ $summary[1] }}</strong>
                                <p>{{ $summary[2] }}</p>
                            </x-dashboard.card>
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
        @endif
    </div>
</x-dashboard.shell>
