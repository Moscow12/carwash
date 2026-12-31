{{--
    Lines over time, read by mouse, touch or arrow keys.
    Needs: trend (rows with short, label and one amount per series; optional note), ticks, format, slice, label,
    series: key => [label, colour, area?].
--}}
@php
    $bottom = $ticks[0];
    $height = end($ticks) - $bottom;
    $last = $trend->count() - 1;
    $y = fn (float $amount) => round(100 - ($amount - $bottom) / $height * 100, 2);
    $points = $trend->values()->map(fn ($point, $i) => [
        'x' => $last > 0 ? round($i / $last * 100, 2) : 50,
        'label' => $point['label'],
        'note' => $point['note'] ?? '',
        'text' => collect($series)->map(fn ($line, $key) => $format->money($point[$key]))->all(),
        'y' => collect($series)->map(fn ($line, $key) => $y($point[$key]))->all(),
    ]);
    $path = fn (string $key) => 'M'.$points->map(fn ($point) => $point['x'].','.$point['y'][$key])->implode(' L');
    // Evenly spaced, counted back from the newest point so that one is always named
    $labelled = range($last, 0, -($last < 6 ? 1 : (int) ceil(($last + 1) / 5)));
@endphp
<div wire:key="trend-{{ $slice }}">
    <div class="plot daily" tabindex="0" role="group" aria-label="{{ $label }}"
         x-data="{
            points: @js($points),
            active: null,
            get point() { return this.points[this.active] ?? null },
            pick(event) {
                const box = this.$el.getBoundingClientRect();
                const x = (event.clientX - box.left) / box.width * 100;
                this.active = this.points.reduce((best, point, index) => Math.abs(point.x - x) < Math.abs(this.points[best].x - x) ? index : best, 0);
            },
            step(by) { this.active = Math.min(this.points.length - 1, Math.max(0, (this.active ?? this.points.length - 1) + by)) },
         }"
         x-on:pointermove="pick($event)" x-on:pointerdown="pick($event)" x-on:pointerleave="active = null"
         x-on:focus="active ??= points.length - 1" x-on:blur="active = null"
         x-on:keydown.left.prevent="step(-1)" x-on:keydown.right.prevent="step(1)">
        @foreach($ticks as $tick)
            <div class="plot-grid {{ $tick == 0 && $bottom < 0 ? 'zero' : '' }}" style="bottom: {{ ($tick - $bottom) / $height * 100 }}%"><span>{{ $format->compact($tick) }}</span></div>
        @endforeach
        <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
            @foreach($series as $key => $line)
                @if($line['area'] ?? false)
                    <path class="series-area" style="fill: {{ $line['colour'] }}" d="{{ $path($key) }} L{{ $points->last()['x'] }},{{ $y(0) }} L{{ $points->first()['x'] }},{{ $y(0) }} Z" />
                @endif
                <path class="series-line" style="stroke: {{ $line['colour'] }}" d="{{ $path($key) }}" />
            @endforeach
        </svg>
        @foreach($series as $key => $line)
            <span class="daily-dot end" style="left: {{ $points->last()['x'] }}%; top: {{ $points->last()['y'][$key] }}%; background: {{ $line['colour'] }}"></span>
        @endforeach
        <template x-if="point">
            <div>
                <span class="daily-cross" :style="`left: ${point.x}%`"></span>
                <div class="chart-tooltip" style="top: 8px" aria-live="polite" :style="point.x > 50 ? `right: calc(${100 - point.x}% + 12px)` : `left: calc(${point.x}% + 12px)`">
                    <strong class="d-block mb-1" x-text="point.label"></strong>
                    @foreach($series as $key => $line)
                        <span class="d-flex justify-content-between gap-3"><span><span class="line-key me-1" style="background: {{ $line['colour'] }}"></span>{{ $line['label'] }}</span><span class="num" x-text="point.text.{{ $key }}"></span></span>
                    @endforeach
                    <span class="d-block text-muted" x-show="point.note" x-text="point.note"></span>
                </div>
            </div>
        </template>
    </div>
    <div class="daily-labels" aria-hidden="true">
        @foreach($labelled as $i)
            <span class="text-nowrap {{ $points[$i]['x'] > 95 ? 'at-end' : ($points[$i]['x'] < 5 ? 'at-start' : '') }}" style="left: {{ $points[$i]['x'] }}%">{{ $trend->values()[$i]['short'] }}</span>
        @endforeach
    </div>
</div>
