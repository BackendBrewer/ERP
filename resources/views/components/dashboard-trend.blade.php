<x-dashboard.card class="dashboard-chart dashboard-sheen">
    <div class="dashboard-chart-heading">
        <div>
            <h2>{{ $trend[0] }}</h2>
            <p>{{ $trend[1] }}</p>
        </div>
        <span class="dashboard-icon-box"><x-dashboard.icon name="trend" /></span>
    </div>

    @if($hasData)
        <svg class="dashboard-plot" viewBox="0 0 720 212" aria-hidden="true">
            <defs>
                <linearGradient id="dashboard-chart-fill" x1="0" x2="0" y1="0" y2="1">
                    <stop stop-color="#77e5cc" stop-opacity=".39" />
                    <stop offset="1" stop-color="#77e5cc" stop-opacity=".025" />
                </linearGradient>
                <clipPath id="dashboard-chart-clip">
                    <rect class="dashboard-chart-wipe" x="0" y="0" width="720" height="212" />
                </clipPath>
            </defs>

            @foreach($ticks as [$y, $label])
                <line x1="52" y1="{{ $y }}" x2="696" y2="{{ $y }}" />
                <text x="42" y="{{ $y + 4 }}" text-anchor="end">{{ $label }}</text>
            @endforeach

            @foreach($segments as [$line, $area])
                <path class="dashboard-chart-area" d="{{ $area }}" clip-path="url(#dashboard-chart-clip)" />
                <path class="dashboard-chart-line" d="{{ $line }}" pathLength="1" />
            @endforeach

            @foreach($points as [$x, $y, $label])
                @if($y !== null)
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="4" />
                @endif
                <text x="{{ $x }}" y="205" text-anchor="middle">{{ $label }}</text>
            @endforeach
        </svg>

        <details class="dashboard-chart-values">
            <summary>View data</summary>
            <dl>
                @foreach($trend[3] as [$label, $value])
                    <div><dt>{{ $label }}</dt><dd>{{ $formatValue($value) }}</dd></div>
                @endforeach
            </dl>
        </details>
    @else
        <div class="dashboard-chart-empty">
            <x-dashboard.icon name="trend" />
            <p>{{ $trend[4] }}</p>
        </div>
    @endif
</x-dashboard.card>
