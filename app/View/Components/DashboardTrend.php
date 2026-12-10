<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class DashboardTrend extends Component
{
    public array $points = [];

    public array $segments = [];

    public array $ticks = [];

    public bool $hasData;

    public function __construct(public array $trend)
    {
        [, , $unit, $values] = $trend;
        $recorded = array_filter(array_column($values, 1), fn ($value) => $value !== null);
        $highest = $recorded ? max($recorded) : null;
        $this->hasData = $unit === 'Percent' ? $highest !== null : $highest > 0;

        if (! $this->hasData) {
            return;
        }

        $step = $unit === 'Percent' ? 25 : max(1, (int) ceil($highest / 4));
        $max = $step * 4;

        foreach (range(0, 4) as $index) {
            $this->ticks[] = [20 + $index * 40, $this->formatValue($max - $index * $step)];
        }

        $segment = [];
        foreach ($values as $index => [$label, $value]) {
            $x = round(52 + 644 * $index / (count($values) - 1), 2);

            if ($value === null) {
                $this->addSegment($segment);
                $segment = [];
                $this->points[] = [$x, null, $label];

                continue;
            }

            $y = round(180 - 160 * $value / $max, 2);
            $this->points[] = [$x, $y, $label];
            $segment[] = [$x, $y];
        }

        $this->addSegment($segment);
    }

    public function formatValue(?int $value): string
    {
        if ($value === null) {
            return 'No records';
        }

        return number_format($value).($this->trend[2] === 'Percent' ? '%' : '');
    }

    private function addSegment(array $points): void
    {
        if (count($points) < 2) {
            return;
        }

        $line = 'M '.implode(' L ', array_map(fn (array $point) => implode(' ', $point), $points));
        $firstX = $points[0][0];
        $lastX = $points[array_key_last($points)][0];
        $this->segments[] = [$line, "$line L $lastX 180 L $firstX 180 Z"];
    }

    public function render(): View
    {
        return view('components.dashboard-trend');
    }
}
