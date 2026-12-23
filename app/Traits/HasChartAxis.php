<?php

namespace App\Traits;

trait HasChartAxis
{
    /**
     * Round axis values from 0 to just above $max, e.g. 74,000 => 0, 20,000, 40,000, 60,000, 80,000.
     *
     * @return array<int, float>
     */
    private function axisTicks(float $max): array
    {
        if ($max <= 0) {
            return [0.0, 1.0];
        }

        $magnitude = 10 ** floor(log10($max / 4));
        $step = collect([1, 2, 2.5, 5, 10])->map(fn ($factor) => $factor * $magnitude)->first(fn ($step) => $step * 4 >= $max) ?? $magnitude * 10;

        return array_map(fn ($i) => (float) ($i * $step), range(0, (int) ceil($max / $step)));
    }
}
