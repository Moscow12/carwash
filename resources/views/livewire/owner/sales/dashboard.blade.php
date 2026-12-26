<div class="owner-dashboard sales-dashboard">
    @include('livewire.owner.partials.dashboard-styles')
    <style>
        .sales-dashboard .count-up { font-variant-numeric: tabular-nums; }
        .sales-dashboard .period-picker { display: inline-flex; flex-wrap: wrap; gap: 4px; padding: 4px; border-radius: 12px; background: var(--ds-secondary-bg); }
        .sales-dashboard .period-picker label { min-height: 38px; display: inline-flex; align-items: center; padding: 0 14px; border-radius: 9px; cursor: pointer; font-size: .875rem; font-weight: 600; color: var(--ds-secondary-color); transition: background-color .18s, color .18s, box-shadow .18s; }
        .sales-dashboard .daily-labels span { white-space: nowrap; }
        @media (max-width: 575.98px) { .sales-dashboard .kpi-value { white-space: normal; } }
        .sales-dashboard .period-picker label:hover { color: var(--ds-body-color); }
        .sales-dashboard .period-picker input:checked + label { background: var(--chart-surface); color: var(--ds-body-color); box-shadow: 0 1px 4px rgba(0, 0, 0, .16); }
        .sales-dashboard .period-picker input:focus-visible + label { outline: 2px solid var(--ds-primary); }

        /* Busiest days: one column per weekday, the best one in full colour */
        .sales-dashboard .week { position: absolute; inset: 0; display: grid; grid-template-columns: repeat(7, 1fr); }
        .sales-dashboard .week-day { position: relative; display: flex; align-items: flex-end; justify-content: center; border-radius: 8px 8px 0 0; }
        .sales-dashboard .week-day:hover { background: rgba(var(--ds-primary-rgb), .08); }
        .sales-dashboard .week-day:focus-visible { outline: 2px solid var(--ds-primary); outline-offset: -2px; }
        .sales-dashboard .week-day > .bar { width: min(24px, 60%); border-radius: 4px 4px 0 0; background: var(--series-revenue); opacity: .45; animation: dash-grow .7s cubic-bezier(.2, .8, .2, 1) backwards; animation-delay: inherit; }
        .sales-dashboard .week-day.best > .bar, .sales-dashboard .week-day:hover > .bar { opacity: 1; }
        .sales-dashboard .week-day .chart-tooltip { display: none; min-width: 0; bottom: calc(100% - 40px); left: 50%; transform: translateX(-50%); }
        .sales-dashboard .week-day:first-child .chart-tooltip { left: 0; transform: none; }
        .sales-dashboard .week-day:nth-child(n+6) .chart-tooltip { left: auto; right: 0; transform: none; }
        .sales-dashboard .week-day:hover .chart-tooltip, .sales-dashboard .week-day:focus-visible .chart-tooltip { display: block; }
        .sales-dashboard .week-labels { display: grid; grid-template-columns: repeat(7, 1fr); margin: 8px 0 0 var(--axis-width); text-align: center; font-size: .75rem; color: var(--ds-secondary-color); }

        /* Top items: ranked bars on one scale */
        .sales-dashboard .rank-row { animation: dash-rise .4s ease-out backwards; }
        .sales-dashboard .rank-bar { height: 10px; border-radius: 0 4px 4px 0; background: var(--series-revenue); min-width: 2px; animation: dash-widen .8s cubic-bezier(.2, .8, .2, 1) backwards; animation-delay: inherit; }
        .sales-dashboard tbody tr { animation: dash-fade .4s ease-out backwards; }
    </style>

    @php
        $money = fn (float $amount) => 'TZS '.number_format($amount, 0);
        // Short form for axes: 7,500 · 74K · 1.2M
        $compact = fn (float $amount) => match (true) {
            $amount >= 1_000_000_000 => round($amount / 1_000_000_000, 1).'B',
            $amount >= 1_000_000 => round($amount / 1_000_000, 1).'M',
            $amount >= 10_000 => round($amount / 1_000, 1).'K',
            default => number_format($amount, $amount == floor($amount) ? 0 : 1),
        };
        $dates = fn ($start, $end) => $start->isSameDay($end) ? $start->translatedFormat('j M Y') : $start->translatedFormat($start->year === $end->year ? 'j M' : 'j M Y').' – '.$end->translatedFormat('j M Y');
        // Changes with the filters, so the charts draw themselves again for each new slice
        $slice = $period.'-'.($selectedBusiness ?: 'all');
        $monthly = $period === '12m';
        $hasSales = $current['count'] > 0;
    @endphp

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="mb-1">{{ __('Sales Dashboard') }}</h3>
            <p class="text-muted mb-0">{{ __('All time: :amount from :count sales', ['amount' => $money($allTime['revenue']), 'count' => number_format($allTime['count'])]) }}</p>
        </div>
        @can('create_sale')
            <a href="{{ route('owner.posscreen') }}" class="btn btn-primary align-self-start align-self-md-center">
                <i class="ti ti-plus me-1"></i> {{ __('New Sale') }}
            </a>
        @endcan
    </div>

    @if($businesses->isEmpty())
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="ti ti-building-store display-5 text-muted d-block mb-3"></i>
                <h5>{{ __('No business yet') }}</h5>
                <p class="text-muted">{{ __('You don\'t have any businesses yet. Create one under') }} {{ __('My Businesses') }} {{ __('to start selling.') }}</p>
                <a href="{{ route('owner.businesses') }}" class="btn btn-primary">{{ __('My Businesses') }}</a>
            </div>
        </div>
    @else

    {{-- Filters: everything below follows them --}}
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <div class="period-picker" role="radiogroup" aria-label="{{ __('Period') }}">
            @foreach($periods as $key => $label)
                <input type="radio" class="visually-hidden" id="period-{{ $key }}" name="period" value="{{ $key }}" wire:model.live="period">
                <label for="period-{{ $key }}">{{ Str::ucfirst($label) }}</label>
            @endforeach
        </div>
        @if($businesses->count() > 1)
            <select wire:model.live="selectedBusiness" class="form-select w-auto" aria-label="{{ __('Business') }}">
                <option value="">{{ __('All businesses') }}</option>
                @foreach($businesses as $business)
                    <option value="{{ $business->id }}">{{ $business->name }}</option>
                @endforeach
            </select>
        @endif
        <span class="text-muted small"><i class="ti ti-calendar-event me-1"></i>{{ $dates($from, $to) }}</span>
        <span wire:loading wire:target="period, selectedBusiness" class="spinner-border spinner-border-sm text-primary" role="status" aria-label="{{ __('Loading...') }}"></span>
    </div>

    <div wire:loading.class="opacity-50" wire:target="period, selectedBusiness" style="transition: opacity .15s;">

    {{-- Headline numbers --}}
    @php
        $versus = __('vs :dates', ['dates' => $dates($previousFrom, $previousTo)]);
        $cards = [
            ['key' => 'today', 'label' => __('Today\'s Revenue'), 'icon' => 'ti-sun', 'tone' => 'warning', 'value' => $today['revenue'], 'prefix' => 'TZS ', 'versus' => __('vs yesterday'),
             'note' => trans_choice(':count sale|:count sales', $today['count'], ['count' => number_format($today['count'])])],
            ['key' => 'revenue', 'label' => __('Revenue'), 'icon' => 'ti-trending-up', 'tone' => 'primary', 'value' => $current['revenue'], 'prefix' => 'TZS ', 'versus' => $versus, 'note' => $periods[$period]],
            ['key' => 'count', 'label' => __('Number of sales'), 'icon' => 'ti-receipt', 'tone' => 'info', 'value' => $current['count'], 'prefix' => '', 'versus' => $versus, 'note' => $periods[$period]],
            ['key' => 'average', 'label' => __('Average sale'), 'icon' => 'ti-basket', 'tone' => 'success', 'value' => $current['average'], 'prefix' => 'TZS ', 'versus' => $versus, 'note' => $periods[$period]],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach($cards as $card)
            @php $change = $changes[$card['key']]; @endphp
            <div class="col-6 col-xl-3" wire:key="kpi-{{ $card['key'] }}">
                <div class="card kpi-card shadow-sm h-100" style="animation-delay: {{ $loop->index * 60 }}ms">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="text-muted small fw-medium">{{ $card['label'] }}</span>
                            <span class="kpi-icon bg-{{ $card['tone'] }}-subtle text-{{ $card['tone'] }}"><i class="ti {{ $card['icon'] }} fs-4"></i></span>
                        </div>
                        <div class="kpi-value" wire:key="kpi-value-{{ $card['key'] }}-{{ $slice }}-{{ round($card['value']) }}">
                            <span class="visually-hidden">{{ $card['prefix'] }}{{ number_format($card['value'], 0) }}</span>
                            <span aria-hidden="true" class="count-up" x-data="{
                                run(end, prefix) {
                                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                    const el = this.$root, final = el.textContent, start = performance.now();
                                    const tick = (now) => {
                                        const progress = Math.min(1, Math.max(0, (now - start) / 800));
                                        el.textContent = progress < 1 ? prefix + Math.round(end * (1 - (1 - progress) ** 3)).toLocaleString('en-US') : final;
                                        if (progress < 1) requestAnimationFrame(tick);
                                    };
                                    requestAnimationFrame(tick);
                                }
                            }" x-init="run({{ round($card['value']) }}, '{{ $card['prefix'] }}')">{{ $card['prefix'] }}{{ number_format($card['value'], 0) }}</span>
                        </div>
                        <div class="small mt-1">
                            @if($change === null)
                                <span class="text-muted">{{ __('Nothing earlier to compare') }}</span>
                            @else
                                <span class="fw-semibold text-{{ $change >= 0 ? 'success' : 'danger' }}"><i class="ti ti-arrow-{{ $change >= 0 ? 'up' : 'down' }}-right"></i> {{ $change >= 0 ? '+' : '−' }}{{ abs($change) }}%</span>
                                <span class="text-muted">{{ $card['versus'] }}</span>
                            @endif
                        </div>
                        <div class="small text-muted mt-1">{{ Str::ucfirst($card['note']) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        {{-- Revenue over time --}}
        <div class="col-lg-8">
            <div class="card shadow-sm h-100" style="animation-delay: 200ms">
                <div class="card-body">
                    @php $best = $trend->sortByDesc('revenue')->first(); @endphp
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <h5 class="mb-1">{{ $monthly ? __('Revenue by month') : __('Revenue by day') }}</h5>
                            <small class="text-muted">{{ $dates($from, $to) }}</small>
                        </div>
                        @if($hasSales)
                            <div class="d-flex flex-wrap gap-4">
                                <div><small class="text-muted d-block">{{ $monthly ? __('Best month') : __('Best day') }}</small><span class="fw-semibold">{{ $best['label'] }} · {{ $money($best['revenue']) }}</span></div>
                                <div><small class="text-muted d-block">{{ $monthly ? __('Average per month') : __('Average per day') }}</small><span class="fw-semibold">{{ $money($trend->avg('revenue')) }}</span></div>
                            </div>
                        @endif
                    </div>
                    @if(! $hasSales)
                        <div class="text-center text-muted py-5">
                            <i class="ti ti-chart-line fs-1 d-block mb-2"></i>{{ __('No sales in this period.') }}
                        </div>
                    @else
                        @php
                            $top = end($trendTicks);
                            $last = $trend->count() - 1;
                            $points = $trend->values()->map(fn ($point, $i) => [
                                'x' => $last > 0 ? round($i / $last * 100, 2) : 50,
                                'y' => round(100 - $point['revenue'] / $top * 100, 2),
                                'label' => $point['label'],
                                'money' => $money($point['revenue']),
                                'sales' => trans_choice(':count sale|:count sales', $point['count'], ['count' => number_format($point['count'])]),
                            ]);
                            $line = 'M'.$points->map(fn ($point) => $point['x'].','.$point['y'])->implode(' L');
                            // Evenly spaced, counted back from the newest point so that one is always named
                            $labelled = range($last, 0, -($last < 7 ? 1 : (int) ceil(($last + 1) / 6)));
                        @endphp
                        <div wire:key="trend-{{ $slice }}">
                            <div class="plot daily" tabindex="0" role="group"
                                 aria-label="{{ __('Revenue over time. Use the left and right arrow keys to read each point.') }}"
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
                                @foreach($trendTicks as $tick)
                                    <div class="plot-grid" style="bottom: {{ $tick / $top * 100 }}%"><span>{{ $compact($tick) }}</span></div>
                                @endforeach
                                <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                                    <path class="daily-area" d="{{ $line }} L{{ $points->last()['x'] }},100 L{{ $points->first()['x'] }},100 Z" />
                                    <path class="daily-line" d="{{ $line }}" />
                                </svg>
                                <span class="daily-dot end" style="left: {{ $points->last()['x'] }}%; top: {{ $points->last()['y'] }}%"></span>
                                <template x-if="point">
                                    <div>
                                        <span class="daily-cross" :style="`left: ${point.x}%`"></span>
                                        <span class="daily-dot" :style="`left: ${point.x}%; top: ${point.y}%`"></span>
                                        <div class="chart-tooltip" style="top: 8px" aria-live="polite" :style="point.x > 50 ? `right: calc(${100 - point.x}% + 12px)` : `left: calc(${point.x}% + 12px)`">
                                            <strong class="d-block fs-6" x-text="point.money"></strong>
                                            <span class="d-block" x-text="point.sales"></span>
                                            <span class="text-muted" x-text="point.label"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="daily-labels" aria-hidden="true">
                                @foreach($labelled as $i)
                                    <span style="left: {{ $points[$i]['x'] }}%">{{ $trend[$i]['short'] }}</span>
                                @endforeach
                            </div>
                        </div>
                        <details class="table-view mt-3" wire:ignore.self>
                            <summary>{{ __('Show as a table') }}</summary>
                            <div class="table-responsive mt-2" style="max-height: 320px;">
                                <table class="table table-sm mb-0">
                                    <thead><tr><th>{{ $monthly ? __('Month') : __('Day') }}</th><th class="text-end">{{ __('Sales') }}</th><th class="text-end">{{ __('Revenue') }}</th></tr></thead>
                                    <tbody>
                                        @foreach($trend->where('count', '>', 0) as $point)
                                            <tr wire:key="trend-row-{{ $slice }}-{{ $loop->index }}"><td>{{ $point['label'] }}</td><td class="text-end num">{{ number_format($point['count']) }}</td><td class="text-end num">{{ $money($point['revenue']) }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @endif
                </div>
            </div>
        </div>

        {{-- Collected and owed --}}
        <div class="col-lg-4">
            <div class="card shadow-sm h-100" style="animation-delay: 260ms">
                <div class="card-body d-flex flex-column">
                    <h5 class="mb-1">{{ __('Collected and owed') }}</h5>
                    <small class="text-muted d-block mb-4">{{ __('How much of these sales has been paid') }}</small>
                    @if($current['revenue'] <= 0)
                        <div class="text-center text-muted py-4 my-auto"><i class="ti ti-wallet-off fs-1 d-block mb-2"></i>{{ __('No sales in this period.') }}</div>
                    @else
                        @php
                            $parts = [
                                ['key' => 'collected', 'label' => __('Collected'), 'amount' => $collected, 'colour' => 'var(--series-profit)'],
                                ['key' => 'owed', 'label' => __('Still owed'), 'amount' => $owed, 'colour' => 'var(--series-expenses)'],
                            ];
                            $share = fn (float $amount) => round($amount / $current['revenue'] * 100, 1);
                        @endphp
                        <div class="split-bar mb-4" wire:key="split-{{ $slice }}" role="img" aria-label="{{ collect($parts)->map(fn ($part) => $part['label'].' '.$money($part['amount']).', '.$share($part['amount']).'%')->implode('; ') }}">
                            @foreach($parts as $part)
                                @if($part['amount'] > 0)
                                    <span title="{{ $part['label'] }}: {{ $money($part['amount']) }} ({{ $share($part['amount']) }}%)" style="flex: {{ $part['amount'] / $current['revenue'] }} 1 0; background: {{ $part['colour'] }}; {{ $share($part['amount']) < 18 ? 'padding: 0;' : '' }}">{{ $share($part['amount']) >= 18 ? $share($part['amount']).'%' : '' }}</span>
                                @endif
                            @endforeach
                        </div>
                        @foreach($parts as $part)
                            <div wire:key="part-{{ $part['key'] }}" class="d-flex justify-content-between align-items-center mb-3">
                                <span><span class="legend-swatch me-2" style="background: {{ $part['colour'] }}"></span>{{ $part['label'] }}</span>
                                <span class="num fw-semibold">{{ $money($part['amount']) }}</span>
                            </div>
                        @endforeach
                        <div class="border-top mt-auto pt-3">
                            <div class="small text-muted mb-2">{{ __('By channel') }}</div>
                            @foreach($byChannel as $channel)
                                <div wire:key="channel-{{ $channel->sale_type }}" class="d-flex justify-content-between small mb-1">
                                    <span>{{ match ($channel->sale_type) { 'in-store' => __('In store'), 'online' => __('Online'), default => Str::headline($channel->sale_type ?: __('Unknown')) } }} <span class="text-muted">({{ number_format($channel->orders) }})</span></span>
                                    <span class="num fw-semibold">{{ $money((float) $channel->revenue) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        {{-- Top items --}}
        <div class="col-lg-7">
            <div class="card shadow-sm h-100" style="animation-delay: 320ms">
                <div class="card-body">
                    <h5 class="mb-1">{{ __('Best sellers') }}</h5>
                    <small class="text-muted d-block mb-4">{{ __('Items that brought in the most money') }}</small>
                    @php $topRevenue = max(1, (float) $topItems->max('revenue')); @endphp
                    <div wire:key="items-{{ $slice }}">
                        @forelse($topItems as $row)
                            <div class="rank-row mb-3" wire:key="topitem-{{ $row->item_id }}" style="animation-delay: {{ $loop->index * 60 }}ms">
                                <div class="d-flex justify-content-between gap-3 mb-1">
                                    <span class="text-truncate"><span class="text-muted me-2 num">{{ $loop->iteration }}</span><span class="fw-medium">{{ $row->item?->name ?? __('Unknown item') }}</span> <small class="text-muted">· {{ __(':count sold', ['count' => number_format($row->qty, 0)]) }}</small></span>
                                    <span class="num fw-semibold">{{ $money((float) $row->revenue) }}</span>
                                </div>
                                <div class="rank-bar" style="width: {{ round(max(0, $row->revenue) / $topRevenue * 100, 1) }}%" aria-hidden="true"></div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-4"><i class="ti ti-package-off fs-1 d-block mb-2"></i>{{ __('No sales in this period.') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Busiest days --}}
        <div class="col-lg-5">
            <div class="card shadow-sm h-100" style="animation-delay: 380ms">
                <div class="card-body">
                    @php $busiest = $weekdays->sortByDesc('average')->first(); @endphp
                    <h5 class="mb-1">{{ __('Busiest days') }}</h5>
                    <small class="text-muted d-block mb-4">{{ $hasSales ? __(':day brings in the most, :amount on average', ['day' => $busiest['label'], 'amount' => $money($busiest['average'])]) : __('Average revenue for each day of the week') }}</small>
                    @if(! $hasSales)
                        <div class="text-center text-muted py-4"><i class="ti ti-calendar-off fs-1 d-block mb-2"></i>{{ __('No sales in this period.') }}</div>
                    @else
                        <div wire:key="week-{{ $slice }}">
                            <div class="plot">
                                @foreach($weekdayTicks as $tick)
                                    <div class="plot-grid" style="bottom: {{ $tick / end($weekdayTicks) * 100 }}%"><span>{{ $compact($tick) }}</span></div>
                                @endforeach
                                <div class="week">
                                    @foreach($weekdays as $day)
                                        @php $dayText = $day['average'] === null ? __('Not in this period yet') : $money($day['average']); @endphp
                                        <div class="week-day {{ $day['label'] === $busiest['label'] ? 'best' : '' }}" tabindex="0" role="img" aria-label="{{ $day['label'] }}: {{ $dayText }}" style="animation-delay: {{ $loop->index * 60 }}ms">
                                            <span class="bar" style="height: {{ round(($day['average'] ?? 0) / end($weekdayTicks) * 100, 2) }}%"></span>
                                            <span class="chart-tooltip"><strong class="d-block fs-6">{{ $dayText }}</strong><span class="text-muted">{{ $day['label'] }}</span></span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="week-labels" aria-hidden="true">
                                @foreach($weekdays as $day)<span>{{ $day['short'] }}</span>@endforeach
                            </div>
                        </div>
                        <details class="table-view mt-3" wire:ignore.self>
                            <summary>{{ __('Show as a table') }}</summary>
                            <table class="table table-sm mb-0 mt-2">
                                <thead><tr><th>{{ __('Day') }}</th><th class="text-end">{{ __('Average per day') }}</th></tr></thead>
                                <tbody>
                                    @foreach($weekdays as $day)
                                        <tr><td>{{ $day['label'] }}</td><td class="text-end num">{{ $day['average'] === null ? '–' : $money($day['average']) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </details>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Recent sales --}}
    <div class="card shadow-sm overflow-hidden mb-4" style="animation-delay: 440ms">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0">{{ __('Recent Sales') }}</h5>
            <a href="{{ route('owner.sales') }}" class="btn btn-sm btn-outline-secondary">{{ __('View all') }} <i class="ti ti-arrow-right"></i></a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">{{ __('Invoice') }}</th>
                        <th>{{ __('Customer') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th class="text-center">{{ __('Items') }}</th>
                        <th>{{ __('Payment') }}</th>
                        <th class="text-end pe-4">{{ __('Amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentSales as $sale)
                        <tr wire:key="sale-{{ $sale->id }}" style="animation-delay: {{ $loop->index * 40 }}ms">
                            <td class="ps-4 fw-medium">{{ $sale->invoice_number }}</td>
                            <td>
                                {{ $sale->customer?->name ?? __('Walk-in') }}
                                @if($businesses->count() > 1 && ! $selectedBusiness)<small class="d-block text-muted">{{ $sale->business?->name }}</small>@endif
                            </td>
                            <td class="text-nowrap">{{ $sale->sale_date?->translatedFormat('j M Y') }}</td>
                            <td class="text-center num">{{ $sale->items_count }}</td>
                            <td><span class="badge bg-{{ $sale->payment_status_badge_class }}-subtle text-{{ $sale->payment_status_badge_class }}-emphasis">{{ match ($sale->payment_status) { 'paid' => __('Paid'), 'unpaid' => __('Unpaid'), 'partial' => __('Partial'), default => __(ucfirst((string) $sale->payment_status)) } }}</span></td>
                            <td class="text-end pe-4 fw-semibold num">{{ $money((float) $sale->total_amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-5 text-muted"><i class="ti ti-receipt-off fs-1 d-block mb-2"></i>{{ __('No sales in this period.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    </div>
    @endif
</div>
