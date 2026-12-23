<div class="owner-dashboard">
    <style>
        /* Chart colours: one fixed colour per measure, checked for colour-blind separation on light and dark cards */
        .owner-dashboard {
            --series-revenue: #2a78d6;
            --series-expenses: #eb6834;
            --series-purchases: #4a3aa7;
            --series-profit: #00a76f;
            --chart-surface: var(--ds-card-bg, var(--ds-body-bg));
            --axis-width: 48px;
        }
        @media (prefers-color-scheme: dark) {
            :root:where(:not([data-bs-theme="light"])) .owner-dashboard { --series-revenue: #3987e5; --series-expenses: #d95926; --series-purchases: #9085e9; --series-profit: #199e70; }
        }
        :root[data-bs-theme="dark"] .owner-dashboard { --series-revenue: #3987e5; --series-expenses: #d95926; --series-purchases: #9085e9; --series-profit: #199e70; }

        .owner-dashboard .card { border: 1px solid var(--ds-border-color) !important; border-radius: 16px; animation: dash-rise .4s ease-out backwards; }
        .owner-dashboard .kpi-card { transition: transform .18s, box-shadow .18s; }
        @media (hover: hover) { .owner-dashboard .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(0, 0, 0, .08) !important; } }
        .owner-dashboard .kpi-icon { width: 40px; height: 40px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .owner-dashboard .kpi-value { font-size: clamp(1rem, .8rem + 1vw, 1.65rem); white-space: nowrap; font-weight: 700; line-height: 1.2; }
        .owner-dashboard .num { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .owner-dashboard .legend-swatch { width: 10px; height: 10px; border-radius: 3px; display: inline-block; }

        /* Mini columns on the KPI cards: past months quiet, selected month in colour */
        .owner-dashboard .spark { display: flex; align-items: flex-end; gap: 3px; height: 34px; }
        .owner-dashboard .spark span { width: 8px; min-height: 2px; border-radius: 3px 3px 0 0; background: var(--ds-gray-300); animation: dash-grow .6s cubic-bezier(.2, .8, .2, 1) backwards; }
        .owner-dashboard .spark span:last-child { background: var(--spark-color); }

        /* Shared plot frame: axis values on the left, hairline grid behind the marks */
        .owner-dashboard .plot { position: relative; height: 230px; margin-left: var(--axis-width); }
        .owner-dashboard .plot-grid { position: absolute; left: 0; right: 0; border-top: 1px solid var(--ds-border-color); }
        .owner-dashboard .plot-grid > span { position: absolute; right: 100%; top: -.6em; padding-right: 8px; font-size: .72rem; line-height: 1.2; color: var(--ds-secondary-color); white-space: nowrap; font-variant-numeric: tabular-nums; }
        .owner-dashboard .chart-tooltip { position: absolute; z-index: 5; min-width: 190px; width: max-content; white-space: nowrap; padding: 10px 12px; border-radius: 10px; background: var(--chart-surface); border: 1px solid var(--ds-border-color); box-shadow: 0 8px 24px rgba(0, 0, 0, .16); font-size: .8rem; text-align: left; color: var(--ds-body-color); pointer-events: none; }
        .owner-dashboard .line-key { width: 12px; height: 3px; border-radius: 2px; display: inline-block; vertical-align: middle; }

        /* Monthly columns */
        .owner-dashboard .trend { position: absolute; inset: 0; display: grid; grid-template-columns: repeat(6, 1fr); }
        .owner-dashboard .trend-month { position: relative; height: 100%; display: flex; align-items: flex-end; justify-content: center; gap: 2px; border-radius: 8px 8px 0 0; padding: 0; background: transparent; border: 0; transition: background-color .15s; }
        .owner-dashboard .trend-month.selected { background: rgba(var(--ds-primary-rgb), .08); }
        .owner-dashboard .trend-month:hover { background: rgba(var(--ds-primary-rgb), .13); }
        .owner-dashboard .trend-month:focus-visible { outline: 2px solid var(--ds-primary); outline-offset: -2px; }
        .owner-dashboard .trend-bar { width: min(24px, 34%); transition: height .5s cubic-bezier(.2, .8, .2, 1); animation: dash-grow .7s cubic-bezier(.2, .8, .2, 1) backwards; animation-delay: inherit; }
        .owner-dashboard .trend-bar.revenue { background: var(--series-revenue); border-radius: 4px 4px 0 0; }
        .owner-dashboard .trend-bar.costs { display: flex; flex-direction: column; justify-content: flex-end; gap: 2px; }
        .owner-dashboard .trend-bar.costs > span:first-child { border-radius: 4px 4px 0 0; }
        .owner-dashboard .trend-month .chart-tooltip { display: none; top: 8px; left: calc(100% - 6px); }
        .owner-dashboard .trend-month:nth-child(n+4) .chart-tooltip { left: auto; right: calc(100% - 6px); }
        .owner-dashboard .trend-month:hover .chart-tooltip, .owner-dashboard .trend-month:focus-visible .chart-tooltip { display: block; animation: dash-fade .15s ease-out; }
        .owner-dashboard .trend-labels { display: grid; grid-template-columns: repeat(6, 1fr); margin-left: var(--axis-width); text-align: center; }
        .owner-dashboard .trend-labels .row-title { position: absolute; right: 100%; bottom: 0; padding-right: 8px; }

        /* Daily curve */
        .owner-dashboard .daily { cursor: crosshair; touch-action: pan-y; border-radius: 6px; }
        .owner-dashboard .daily:focus-visible { outline: 2px solid var(--ds-primary); outline-offset: 4px; }
        .owner-dashboard .daily svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; animation: dash-reveal 1.1s ease-out; }
        .owner-dashboard .daily-line { fill: none; stroke: var(--series-revenue); stroke-width: 2; stroke-linejoin: round; stroke-linecap: round; vector-effect: non-scaling-stroke; }
        .owner-dashboard .daily-area { fill: var(--series-revenue); opacity: .1; }
        .owner-dashboard .daily-dot { position: absolute; width: 12px; height: 12px; margin: -6px 0 0 -6px; border-radius: 50%; background: var(--series-revenue); border: 2px solid var(--chart-surface); pointer-events: none; }
        .owner-dashboard .daily-dot.end { animation: dash-fade .3s 1s backwards; }
        .owner-dashboard .daily-cross { position: absolute; top: 0; bottom: 0; width: 1px; background: var(--ds-secondary-color); pointer-events: none; }
        .owner-dashboard .daily-labels { position: relative; height: 1.4em; margin: 8px 0 0 var(--axis-width); }
        .owner-dashboard .daily-labels span { position: absolute; transform: translateX(-50%); font-size: .75rem; color: var(--ds-secondary-color); }

        /* Where the money went */
        .owner-dashboard .split-bar { display: flex; gap: 2px; height: 28px; animation: dash-reveal .9s ease-out; }
        .owner-dashboard .split-bar > span { min-width: 3px; border-radius: 4px; display: flex; align-items: center; padding-left: 8px; font-size: .75rem; font-weight: 600; color: #fff; transition: flex-grow .5s; }
        :root[data-bs-theme="dark"] .owner-dashboard .split-bar > span { color: #0b0b0b; }

        .owner-dashboard .meter { height: 8px; border-radius: 999px; background: var(--ds-secondary-bg); overflow: hidden; }
        .owner-dashboard .meter > span { display: block; height: 100%; border-radius: 999px; transition: width .5s; animation: dash-widen .8s ease-out backwards; }
        .owner-dashboard .location-icon { width: 38px; height: 38px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .owner-dashboard .table thead th { font-size: .75rem; text-transform: uppercase; letter-spacing: .03em; color: var(--ds-secondary-color); white-space: nowrap; }
        .owner-dashboard .table-view summary { cursor: pointer; font-size: .8rem; color: var(--ds-secondary-color); width: fit-content; }

        @media (max-width: 575.98px) {
            .owner-dashboard { --axis-width: 40px; }
            .owner-dashboard .plot { height: 190px; }
            .owner-dashboard .chart-tooltip { min-width: 160px; padding: 8px 10px; }
        }

        @keyframes dash-rise { from { opacity: 0; transform: translateY(12px); } }
        @keyframes dash-grow { from { height: 0; } }
        @keyframes dash-widen { from { width: 0; } }
        @keyframes dash-fade { from { opacity: 0; } }
        @keyframes dash-reveal { from { clip-path: inset(-20px 100% -20px -20px); } to { clip-path: inset(-20px -20px -20px -20px); } }

        @media (prefers-reduced-motion: reduce) {
            .owner-dashboard, .owner-dashboard * { animation: none !important; transition: none !important; }
        }
    </style>

    @if (session()->has('error'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Header --}}
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $firstName = Str::of(auth()->user()->name)->explode(' ')->first();
        $money = fn (float $amount) => 'TZS '.number_format($amount, 0);
        $signed = fn (float $amount) => ($amount < 0 ? '−' : '').$money(abs($amount));
        // Short form for axes and small labels: 7,500 · 74K · 1.2M
        $compact = fn (float $amount) => match (true) {
            abs($amount) >= 1_000_000_000 => round($amount / 1_000_000_000, 1).'B',
            abs($amount) >= 1_000_000 => round($amount / 1_000_000, 1).'M',
            abs($amount) >= 10_000 => round($amount / 1_000, 1).'K',
            default => number_format($amount, $amount == floor($amount) ? 0 : 1),
        };
    @endphp
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <h3 class="mb-1">{{ $greeting }}, {{ $firstName }}</h3>
            <p class="text-muted mb-0">
                {{ $businessCount }} business {{ Str::plural('location', $businessCount) }} · results for <strong>{{ $selected->format('F Y') }}</strong>{{ $isCurrentMonth ? ' so far' : '' }}
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <div class="btn-group" role="group" aria-label="Choose month">
                <button type="button" wire:click="previousMonth" class="btn btn-outline-secondary" title="Previous month" aria-label="Previous month">
                    <i class="ti ti-chevron-left"></i>
                </button>
                <input type="month" wire:model.live="month" max="{{ now()->format('Y-m') }}" class="form-control rounded-0 border-secondary-subtle text-center fw-semibold" style="width: 170px;" aria-label="Month">
                <button type="button" wire:click="nextMonth" class="btn btn-outline-secondary" title="Next month" aria-label="Next month" @disabled($isCurrentMonth)>
                    <i class="ti ti-chevron-right"></i>
                </button>
            </div>
            @unless($isCurrentMonth)
                <button type="button" wire:click="thisMonth" class="btn btn-link text-decoration-none">This month</button>
            @endunless
            <a href="{{ route('owner.businesses') }}" class="btn btn-outline-primary">
                <i class="ti ti-building-store me-1"></i> My Businesses
            </a>
        </div>
    </div>

    @if($businessCount === 0)
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="ti ti-building-store display-5 text-muted d-block mb-3"></i>
                <h5>No business yet</h5>
                <p class="text-muted">Create your first business to start tracking revenue, expenses and profit.</p>
                <a href="{{ route('owner.mybusiness') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i> Add a business</a>
            </div>
        </div>
    @else

    <div wire:loading.class="opacity-50" wire:target="previousMonth,nextMonth,thisMonth,month" style="transition: opacity .15s;">

    {{-- KPI cards --}}
    @php
        $kpiCards = [
            ['key' => 'revenue', 'label' => 'Revenue', 'icon' => 'ti-trending-up', 'tone' => 'primary', 'value' => $current['revenue'], 'goodWhenUp' => true,
             'note' => 'Sales and payments received'],
            ['key' => 'expenses', 'label' => 'Expenses', 'icon' => 'ti-receipt-2', 'tone' => 'warning', 'value' => $current['expenses'], 'goodWhenUp' => false,
             'note' => 'Bills, wages and running costs'],
            ['key' => 'purchases', 'label' => 'Purchases', 'icon' => 'ti-shopping-bag', 'tone' => 'info', 'value' => $current['purchases'], 'goodWhenUp' => false,
             'note' => 'Approved and received stock orders'],
            ['key' => 'profit', 'label' => 'Net Profit', 'icon' => 'ti-coin', 'tone' => $current['profit'] < 0 ? 'danger' : 'success', 'value' => $current['profit'], 'goodWhenUp' => true,
             'note' => $current['profit'] < 0 ? 'Costs were higher than revenue' : ($current['margin'] !== null ? $current['margin'].'% of revenue kept' : 'Revenue minus expenses and purchases')],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach($kpiCards as $card)
            @php
                $change = $changes[$card['key']];
                $isGood = $change === null ? null : (($change >= 0) === $card['goodWhenUp']);
            @endphp
            <div class="col-6 col-xl-3" wire:key="kpi-{{ $card['key'] }}">
                <div class="card kpi-card shadow-sm h-100" style="animation-delay: {{ $loop->index * 60 }}ms">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="text-muted small fw-medium">{{ $card['label'] }}</span>
                            <span class="kpi-icon bg-{{ $card['tone'] }}-subtle text-{{ $card['tone'] }}"><i class="ti {{ $card['icon'] }} fs-4"></i></span>
                        </div>
                        <div class="kpi-value {{ $card['key'] === 'profit' && $card['value'] < 0 ? 'text-danger' : '' }}">
                            {{ $card['value'] < 0 ? '−' : '' }}{{ $money(abs($card['value'])) }}
                        </div>
                        <div class="small mt-1">
                            @if($change === null)
                                <span class="text-muted">No data for {{ $selected->copy()->subMonth()->format('M') }} to compare</span>
                            @else
                                <span class="fw-semibold text-{{ $isGood ? 'success' : 'danger' }}">
                                    <i class="ti ti-arrow-{{ $change >= 0 ? 'up' : 'down' }}-right"></i>
                                    {{ $change >= 0 ? '+' : '' }}{{ $change }}%
                                </span>
                                <span class="text-muted">vs {{ $selected->copy()->subMonth()->format('M') }}</span>
                            @endif
                        </div>
                        <div class="d-flex align-items-end justify-content-between gap-2 mt-2">
                            <div class="small text-muted">{{ $card['note'] }}</div>
                            @php $sparkMax = max(1, $trend->max(fn ($point) => abs($point[$card['key']]))); @endphp
                            <div class="spark flex-shrink-0 d-none d-sm-flex" aria-hidden="true" title="Last 6 months" style="--spark-color: {{ $card['key'] === 'profit' && $card['value'] < 0 ? 'var(--ds-danger)' : 'var(--series-'.$card['key'].')' }}">
                                @foreach($trend as $point)
                                    <span wire:key="spark-{{ $card['key'] }}-{{ $point['key'] }}" style="height: {{ round(max(0, $point[$card['key']]) / $sparkMax * 100, 1) }}%; animation-delay: {{ $loop->index * 50 }}ms"></span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        {{-- Trend --}}
        <div class="col-lg-8">
            <div class="card shadow-sm h-100" style="animation-delay: 200ms">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
                        <div>
                            <h5 class="mb-1">Money in and out</h5>
                            <small class="text-muted">Last 6 months · click a month to open it</small>
                        </div>
                        <div class="d-flex flex-wrap gap-3 small" aria-label="Legend">
                            @foreach(['revenue' => 'Revenue', 'expenses' => 'Expenses', 'purchases' => 'Purchases'] as $measure => $measureLabel)
                                <span><span class="legend-swatch me-1" style="background: var(--series-{{ $measure }})"></span>{{ $measureLabel }}</span>
                            @endforeach
                        </div>
                    </div>

                    @php $trendTop = end($trendTicks); @endphp
                    <div class="plot">
                        @foreach($trendTicks as $tick)
                            <div class="plot-grid" style="bottom: {{ $tick / $trendTop * 100 }}%">
                                @if($tick == 0 || $trend->max('revenue') > 0 || $trend->max('costs') > 0)<span>{{ $compact($tick) }}</span>@endif
                            </div>
                        @endforeach
                        <div class="trend">
                            @foreach($trend as $point)
                                <button type="button"
                                        wire:key="trend-{{ $point['key'] }}"
                                        wire:click="$set('month', '{{ $point['key'] }}')"
                                        class="trend-month {{ $point['key'] === $selected->format('Y-m') ? 'selected' : '' }}"
                                        style="animation-delay: {{ $loop->index * 70 }}ms"
                                        aria-label="{{ $point['long'] }}: revenue {{ $money($point['revenue']) }}, expenses {{ $money($point['expenses']) }}, purchases {{ $money($point['purchases']) }}, profit {{ $signed($point['profit']) }}">
                                    <span class="trend-bar revenue" style="height: {{ round($point['revenue'] / $trendTop * 100, 2) }}%"></span>
                                    <span class="trend-bar costs" style="height: {{ round($point['costs'] / $trendTop * 100, 2) }}%">
                                        @foreach(['purchases', 'expenses'] as $measure)
                                            @if($point[$measure] > 0)
                                                <span style="flex: {{ $point[$measure] }} 1 0; background: var(--series-{{ $measure }})"></span>
                                            @endif
                                        @endforeach
                                    </span>
                                    <span class="chart-tooltip">
                                        <span class="d-block text-muted mb-1">{{ $point['long'] }}</span>
                                        @foreach(['revenue' => 'Revenue', 'expenses' => 'Expenses', 'purchases' => 'Purchases'] as $measure => $measureLabel)
                                            <span class="d-flex justify-content-between gap-3"><span class="text-muted"><span class="line-key me-1" style="background: var(--series-{{ $measure }})"></span>{{ $measureLabel }}</span><strong class="num">{{ $money($point[$measure]) }}</strong></span>
                                        @endforeach
                                        <span class="d-flex justify-content-between gap-3 border-top mt-1 pt-1"><span class="text-muted">{{ $point['profit'] < 0 ? 'Loss' : 'Profit' }}</span><strong class="num">{{ $signed($point['profit']) }}</strong></span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="trend-labels mt-2 position-relative">
                        <span class="row-title small text-muted">Profit</span>
                        @foreach($trend as $point)
                            <div wire:key="trend-label-{{ $point['key'] }}">
                                <div class="small {{ $point['key'] === $selected->format('Y-m') ? 'fw-bold' : 'text-muted' }}">{{ $point['label'] }}</div>
                                <div class="small num {{ $point['profit'] < 0 ? 'text-danger fw-semibold' : ($point['profit'] > 0 ? 'fw-semibold' : 'text-muted') }}">
                                    {{ $point['profit'] == 0 ? '–' : ($point['profit'] < 0 ? '−' : '+').$compact(abs($point['profit'])) }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <details class="table-view mt-3" wire:ignore.self>
                        <summary>Show as a table</summary>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Month</th><th class="text-end">Revenue</th><th class="text-end">Expenses</th><th class="text-end">Purchases</th><th class="text-end">Profit</th></tr></thead>
                                <tbody>
                                    @foreach($trend as $point)
                                        <tr wire:key="trend-row-{{ $point['key'] }}"><td>{{ $point['long'] }}</td><td class="text-end num">{{ $money($point['revenue']) }}</td><td class="text-end num">{{ $money($point['expenses']) }}</td><td class="text-end num">{{ $money($point['purchases']) }}</td><td class="text-end num">{{ $signed($point['profit']) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>
            </div>
        </div>

        {{-- Where the money went --}}
        <div class="col-lg-4">
            <div class="card shadow-sm h-100" style="animation-delay: 260ms">
                <div class="card-body d-flex flex-column">
                    @php
                        $isLoss = $current['profit'] < 0;
                        // In a loss month the costs are the bigger total, so the parts still add up to 100%
                        $whole = max($current['revenue'], $current['costs']);
                        $parts = collect([
                            ['key' => 'expenses', 'label' => 'Expenses', 'amount' => $current['expenses']],
                            ['key' => 'purchases', 'label' => 'Purchases', 'amount' => $current['purchases']],
                            ['key' => 'profit', 'label' => 'Profit kept', 'amount' => max(0, $current['profit'])],
                        ])->reject(fn ($part) => $isLoss && $part['key'] === 'profit')
                            ->map(fn ($part) => $part + ['share' => $whole > 0 ? round($part['amount'] / $whole * 100, 1) : 0]);
                    @endphp
                    <h5 class="mb-1">Where the money went</h5>
                    <small class="text-muted d-block mb-4">{{ $isLoss ? 'Share of costs' : 'Share of revenue' }} in {{ $selected->format('F') }}</small>
                    @if($whole <= 0)
                        <div class="text-center text-muted py-4 my-auto">
                            <i class="ti ti-chart-bar-off fs-1 d-block mb-2"></i>
                            Nothing recorded in {{ $selected->format('F') }} yet.
                        </div>
                    @else
                        <div class="split-bar mb-4" wire:key="split-{{ $selected->format('Y-m') }}" role="img" aria-label="{{ $parts->map(fn ($part) => $part['label'].' '.$money($part['amount']).', '.$part['share'].'%')->implode('; ') }}">
                            @foreach($parts as $part)
                                @if($part['amount'] > 0)
                                    <span title="{{ $part['label'] }}: {{ $money($part['amount']) }} ({{ $part['share'] }}%)" style="flex: {{ $part['share'] }} 1 0; background: var(--series-{{ $part['key'] }}); {{ $part['share'] < 18 ? 'padding: 0;' : '' }}">{{ $part['share'] >= 18 ? round($part['share']).'%' : '' }}</span>
                                @endif
                            @endforeach
                        </div>
                        <div class="d-flex flex-column gap-3 mb-3">
                            @foreach($parts as $part)
                                <div wire:key="part-{{ $part['key'] }}" class="d-flex justify-content-between align-items-center">
                                    <span><span class="legend-swatch me-2" style="background: var(--series-{{ $part['key'] }})"></span>{{ $part['label'] }}</span>
                                    <span class="num fw-semibold">{{ $money($part['amount']) }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="border-top mt-auto pt-3 d-flex justify-content-between align-items-center gap-2">
                            @if($isLoss)
                                <span class="text-danger fw-semibold"><i class="ti ti-alert-triangle me-1"></i>Loss this month</span>
                                <span class="fs-4 fw-bold text-danger num">{{ $signed($current['profit']) }}</span>
                            @else
                                <span class="text-muted">Profit margin</span>
                                <span class="fs-4 fw-bold">{{ $current['margin'] !== null ? $current['margin'].'%' : '–' }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Daily revenue --}}
    @php
        $dailyTop = end($dailyTicks);
        $daysInMonth = $selected->daysInMonth;
        $dailyPoints = $daily->map(fn ($point) => $point + [
            'x' => round(($point['day'] - 1) / ($daysInMonth - 1) * 100, 2),
            'y' => round(100 - $point['revenue'] / $dailyTop * 100, 2),
            'money' => $money($point['revenue']),
        ])->values();
        $bestDay = $daily->sortByDesc('revenue')->first();
        $linePath = 'M'.$dailyPoints->map(fn ($point) => $point['x'].','.$point['y'])->implode(' L');
    @endphp
    <div class="card shadow-sm mb-4" style="animation-delay: 320ms">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div>
                    <h5 class="mb-1">Revenue by day</h5>
                    <small class="text-muted">{{ $selected->format('F Y') }}{{ $isCurrentMonth ? ' up to today' : '' }}</small>
                </div>
                @if($current['revenue'] > 0)
                    <div class="d-flex gap-4">
                        <div><small class="text-muted d-block">Best day</small><span class="fw-semibold">{{ $bestDay['label'] }} · {{ $money($bestDay['revenue']) }}</span></div>
                        <div><small class="text-muted d-block">Average per day</small><span class="fw-semibold">{{ $money($daily->avg('revenue')) }}</span></div>
                    </div>
                @endif
            </div>
            @if($current['revenue'] <= 0)
                <div class="text-center text-muted py-4">
                    <i class="ti ti-chart-line fs-1 d-block mb-2"></i>
                    No revenue recorded in {{ $selected->format('F') }} yet.
                </div>
            @else
                <div wire:key="daily-{{ $selected->format('Y-m') }}">
                    <div class="plot daily" tabindex="0" role="group"
                         aria-label="Revenue by day. Use the left and right arrow keys to read each day."
                         x-data="{
                            points: @js($dailyPoints),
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
                        @foreach($dailyTicks as $tick)
                            <div class="plot-grid" style="bottom: {{ $tick / $dailyTop * 100 }}%"><span>{{ $compact($tick) }}</span></div>
                        @endforeach
                        <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                            <path class="daily-area" d="{{ $linePath }} L{{ $dailyPoints->last()['x'] }},100 L0,100 Z" />
                            <path class="daily-line" d="{{ $linePath }}" />
                        </svg>
                        <span class="daily-dot end" style="left: {{ $dailyPoints->last()['x'] }}%; top: {{ $dailyPoints->last()['y'] }}%"></span>
                        <template x-if="point">
                            <div>
                                <span class="daily-cross" :style="`left: ${point.x}%`"></span>
                                <span class="daily-dot" :style="`left: ${point.x}%; top: ${point.y}%`"></span>
                                <div class="chart-tooltip" style="top: 8px" aria-live="polite" :style="point.x > 50 ? `right: calc(${100 - point.x}% + 12px)` : `left: calc(${point.x}% + 12px)`">
                                    <strong class="d-block fs-6" x-text="point.money"></strong>
                                    <span class="text-muted" x-text="point.label"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="daily-labels" aria-hidden="true">
                        @foreach([1, 8, 15, 22, $daysInMonth] as $day)
                            <span style="left: {{ ($day - 1) / ($daysInMonth - 1) * 100 }}%">{{ $day }}</span>
                        @endforeach
                    </div>
                </div>
                <details class="table-view mt-2" wire:ignore.self>
                    <summary>Show days with revenue as a table</summary>
                    <div class="table-responsive mt-2">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Day</th><th class="text-end">Revenue</th></tr></thead>
                            <tbody>
                                @foreach($daily->where('revenue', '>', 0) as $point)
                                    <tr wire:key="daily-row-{{ $selected->format('Y-m') }}-{{ $point['day'] }}"><td>{{ $point['label'] }}</td><td class="text-end num">{{ $money($point['revenue']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endif
        </div>
    </div>

    {{-- Business locations --}}
    <div class="card shadow-sm overflow-hidden" style="animation-delay: 380ms">
        <div class="card-header bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <div>
                <h5 class="mb-1">Business locations</h5>
                <small class="text-muted">{{ $activeLocations }} of {{ $businessCount }} active in {{ $selected->format('F') }}</small>
            </div>
            <a href="{{ route('owner.reports.profitandloss') }}" class="btn btn-sm btn-outline-secondary">
                <i class="ti ti-scale me-1"></i> Profit & Loss report
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width: 50px;">S/N</th>
                        <th>Location</th>
                        <th class="text-end">Revenue</th>
                        <th class="text-end">Expenses</th>
                        <th class="text-end">Purchases</th>
                        <th class="text-end pe-4">Net Profit</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($locations as $location)
                        @php $revenueShare = $current['revenue'] > 0 ? round($location['revenue'] / $current['revenue'] * 100) : 0; @endphp
                        <tr wire:key="location-{{ $location['id'] }}">
                            <td class="ps-4 text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="location-icon bg-primary-subtle text-primary"><i class="ti ti-building-store"></i></span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold">{{ $location['name'] }}</div>
                                        <small class="text-muted">
                                            {{ $location['type'] ? Str::of($location['type'])->replace('_', ' ')->title() : 'Business' }}
                                            @if($location['address']) · {{ Str::limit($location['address'], 30) }}@endif
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="num fw-semibold">{{ $money($location['revenue']) }}</div>
                                <div class="d-flex align-items-center justify-content-end gap-2" title="{{ $revenueShare }}% of all revenue">
                                    <div class="meter" style="width: 70px;"><span style="width: {{ $revenueShare }}%; background: var(--series-revenue);"></span></div>
                                    <small class="text-muted num" style="width: 32px;">{{ $revenueShare }}%</small>
                                </div>
                            </td>
                            <td class="text-end num {{ $location['expenses'] > 0 ? '' : 'text-muted' }}">{{ $money($location['expenses']) }}</td>
                            <td class="text-end num {{ $location['purchases'] > 0 ? '' : 'text-muted' }}">{{ $money($location['purchases']) }}</td>
                            <td class="text-end pe-4">
                                <div class="num fw-bold {{ $location['profit'] < 0 ? 'text-danger' : ($location['profit'] > 0 ? 'text-success' : 'text-muted') }}">
                                    {{ $location['profit'] < 0 ? '−' : '' }}{{ $money(abs($location['profit'])) }}
                                </div>
                                <small class="text-muted">{{ $location['margin'] !== null ? $location['margin'].'% margin' : 'No revenue' }}</small>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr class="fw-bold">
                        <td class="ps-4"></td>
                        <td>All locations</td>
                        <td class="text-end num">{{ $money($current['revenue']) }}</td>
                        <td class="text-end num">{{ $money($current['expenses']) }}</td>
                        <td class="text-end num">{{ $money($current['purchases']) }}</td>
                        <td class="text-end pe-4 num {{ $current['profit'] < 0 ? 'text-danger' : 'text-success' }}">{{ $current['profit'] < 0 ? '−' : '' }}{{ $money(abs($current['profit'])) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    </div>
    @endif
</div>
