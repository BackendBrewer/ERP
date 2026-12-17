<x-dashboard.shell :user="$user" :navigation="$navigation" :title="$title" :today="$today">
    @php
        $actions = \App\Support\PortalNavigation::quickActions($navigation, $shortcuts);
        $primaryAction = $actions[0] ?? null;
        $secondaryActions = array_slice($actions, 1, 5);
        $hasMain = $trend || $assignments || $activity || (!$metrics && !$summary);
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

        @if($secondaryActions)
            <section class="dashboard-work" aria-labelledby="dashboard-work-heading">
                <div class="dashboard-work-heading">
                    <h2 id="dashboard-work-heading">Quick actions</h2>
                    <p>Open a daily task without searching the sidebar.</p>
                </div>
                <div class="dashboard-work-links">
                    @foreach($secondaryActions as [$target, $label, $icon])
                        <a href="{{ route($target) }}">
                            <span class="dashboard-icon-box"><x-dashboard.icon :name="$icon" /></span>
                            <span>{{ $label }}</span>
                            <x-dashboard.icon name="arrow" />
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if($metrics)
            <section class="dashboard-metrics" aria-label="Key metrics">
                @foreach($metrics as $metric)
                    @php([$label, $value, $icon] = $metric)
                    @if(isset($metric[3]))
                        <a @class(['dashboard-metric dashboard-metric-link', 'dashboard-metric-money' => is_string($value)]) href="{{ $metric[3] }}">
                    @else
                        <div class="dashboard-metric">
                    @endif
                        <span class="dashboard-icon-box"><x-dashboard.icon :name="$icon" /></span>
                        <strong>{{ is_int($value) ? number_format($value) : $value }}</strong>
                        <span>{{ $label }} @if(isset($metric[3]))<x-dashboard.icon name="arrow" />@endif</span>
                    @if(isset($metric[3]))
                        </a>
                    @else
                        </div>
                    @endif
                @endforeach
            </section>
        @endif

        @if($hasMain || $summary)
            <div @class(['dashboard-sections', 'has-rail' => $hasMain && $summary])>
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

                @if($summary)
                    <aside class="dashboard-rail" aria-label="Highlights">
                        <x-dashboard.card class="dashboard-summary">
                            <div class="dashboard-summary-heading">
                                <h2>{{ $summary[0] }}</h2>
                                <span class="dashboard-icon-box"><x-dashboard.icon :name="$summary[3]" /></span>
                            </div>
                            <strong>{{ $summary[1] }}</strong>
                            <p>{{ $summary[2] }}</p>
                        </x-dashboard.card>
                    </aside>
                @endif
            </div>
        @endif
    </div>
</x-dashboard.shell>
