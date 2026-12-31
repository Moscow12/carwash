<div class="owner-dashboard profit-report">
    @include('livewire.owner.partials.dashboard-styles')
    <style>
        .profit-report .kpi-card.net { border-width: 2px !important; }
        .profit-report .kpi-card.net.gain { border-color: var(--series-profit) !important; }
        .profit-report .kpi-card.net.loss { border-color: var(--ds-danger) !important; }
        .profit-report .kpi-value { white-space: normal; font-variant-numeric: tabular-nums; }

        /* Statement: each amount with a bar on one scale */
        .profit-report .statement td { padding: .6rem .5rem; vertical-align: middle; border-color: var(--ds-border-color); }
        .profit-report .statement .sum td { font-weight: 700; }
        .profit-report .statement .net td { font-size: 1.1rem; border-top-width: 2px; }
        .profit-report .statement .detail td { padding-top: .25rem; padding-bottom: .25rem; border: 0; font-size: .85rem; color: var(--ds-secondary-color); }
        .profit-report .step-bar { height: 10px; border-radius: 4px; min-width: 2px; animation: dash-widen .8s cubic-bezier(.2, .8, .2, 1) backwards; }

        .profit-report .line-sales { fill: none; stroke: var(--series-revenue); }
        .profit-report .line-profit { fill: none; stroke: var(--series-profit); }
        .profit-report .line-sales, .profit-report .line-profit { stroke-width: 2.5; stroke-linejoin: round; stroke-linecap: round; vector-effect: non-scaling-stroke; }
        .profit-report .plot-grid.zero { border-top-color: var(--ds-secondary-color); }

        .profit-report .tab-strip { display: flex; gap: 4px; padding: 4px; border-radius: 12px; background: var(--ds-secondary-bg); overflow-x: auto; }
        .profit-report .tab-strip button { min-height: 38px; padding: 0 14px; border: 0; border-radius: 9px; background: transparent; font-size: .875rem; font-weight: 600; white-space: nowrap; color: var(--ds-secondary-color); transition: background-color .18s, color .18s, box-shadow .18s; }
        .profit-report .tab-strip button:hover { color: var(--ds-body-color); }
        .profit-report .tab-strip button[aria-selected="true"] { background: var(--chart-surface); color: var(--ds-body-color); box-shadow: 0 1px 4px rgba(0, 0, 0, .16); }
        .profit-report .tab-strip button:focus-visible { outline: 2px solid var(--ds-primary); }
        .profit-report .breakdown tbody tr { animation: dash-fade .35s ease-out backwards; }
        .profit-report .breakdown tfoot td { font-weight: 700; border-top: 2px solid var(--ds-border-color); }
    </style>

    @if(! $business_id)
        <h3 class="mb-4">{{ __('Profit / Loss Report') }}</h3>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="ti ti-building-store display-5 text-muted d-block mb-3"></i>
                <h5>{{ __('No business yet') }}</h5>
            </div>
        </div>
    @else
    @php
        $money = fn (float $amount) => ($amount < 0 ? '−' : '').$settings->money(abs($amount));
        $whole = fn (float $amount) => ($amount < 0 ? '−' : '').\App\Models\CarwashSetting::formatMoney(abs($amount), (string) $settings->currency_symbol, (string) $settings->currency_position, 0, (string) $settings->thousand_separator, (string) $settings->decimal_separator);
        $compact = fn (float $amount) => ($amount < 0 ? '−' : '').match (true) {
            abs($amount) >= 1_000_000_000 => round(abs($amount) / 1_000_000_000, 1).'B',
            abs($amount) >= 1_000_000 => round(abs($amount) / 1_000_000, 1).'M',
            abs($amount) >= 10_000 => round(abs($amount) / 1_000, 1).'K',
            default => number_format(abs($amount), abs($amount) == floor(abs($amount)) ? 0 : 1),
        };
        $quantity = fn (float $amount) => rtrim(rtrim(number_format($amount, 3), '0'), '.');
        $percent = fn (?float $margin) => $margin === null ? '–' : $margin.'%';
        $dates = fn ($start, $end) => $start->isSameDay($end) ? $start->translatedFormat('j M Y') : $start->translatedFormat($start->year === $end->year ? 'j M' : 'j M Y').' – '.$end->translatedFormat('j M Y');
        // Changes with the filters, so the charts and numbers animate again for each new slice
        $slice = $business_id.'-'.$from->toDateString().'-'.$to->toDateString();
        $periodText = $periods[$date_filter].' ('.$dates($from, $to).')';
        $hasSales = $totals['orders'] > 0;
        $filters = 'business_id, date_filter, start_date, end_date';
    @endphp

    {{-- Header and filters --}}
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <h3 class="mb-1">{{ __('Profit / Loss Report') }}</h3>
            <p class="text-muted mb-0">
                <i class="ti ti-calendar-event me-1"></i>{{ $dates($from, $to) }}
                <span wire:loading wire:target="{{ $filters }}" class="spinner-border spinner-border-sm text-primary ms-2" role="status" aria-label="{{ __('Loading...') }}"></span>
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if(count($businesses) > 1)
                <select wire:model.live="business_id" class="form-select w-auto" aria-label="{{ __('Business') }}">
                    @foreach($businesses as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            @endif
            <select wire:model.live="date_filter" class="form-select w-auto" aria-label="{{ __('Period') }}">
                @foreach($periods as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            @if($date_filter === 'custom')
                <input type="date" wire:model.live.debounce.500ms="start_date" class="form-control w-auto" aria-label="{{ __('Start Date') }}">
                <input type="date" wire:model.live.debounce.500ms="end_date" class="form-control w-auto" aria-label="{{ __('End Date') }}">
            @endif
        </div>
    </div>

    <div wire:loading.class="opacity-50" wire:target="{{ $filters }}" style="transition: opacity .15s;">

    {{-- What the figures leave out --}}
    @if($unexplained['count'] > 0 || $withoutCost > 0)
        <div class="alert alert-warning" data-print-area wire:key="notes-{{ $slice }}">
            @if($unexplained['count'] > 0)
                <div><i class="ti ti-alert-triangle me-1"></i>{{ trans_choice(':count sale does not match its product lines, for example because a product was deleted. The difference of :amount is not in this report.|:count sales do not match their product lines, for example because a product was deleted. The difference of :amount is not in this report.', $unexplained['count'], ['amount' => $money($unexplained['amount'])]) }}</div>
            @endif
            @if($withoutCost > 0)
                <div><i class="ti ti-alert-triangle me-1"></i>{{ trans_choice(':count product sold has no cost price, so its profit is shown too high.|:count products sold have no cost price, so their profit is shown too high.', $withoutCost) }}</div>
            @endif
        </div>
    @endif

    {{-- Headline numbers --}}
    @php
        $versus = __('vs :dates', ['dates' => $dates($previousFrom, $previousTo)]);
        $cards = [
            ['key' => 'sales', 'label' => __('Total Sales'), 'icon' => 'ti-shopping-cart', 'tone' => 'primary', 'note' => trans_choice(':count sale|:count sales', $totals['orders'], ['count' => number_format($totals['orders'])])],
            ['key' => 'profit', 'label' => __('Gross Profit'), 'icon' => 'ti-trending-up', 'tone' => 'success', 'note' => __('Margin').': '.$percent($totals['margin'])],
            ['key' => 'expenses', 'label' => __('Expenses'), 'icon' => 'ti-receipt', 'tone' => 'warning', 'note' => $expenses->first()['name'] ?? __('No expenses in this period.')],
            ['key' => 'net', 'label' => __('Net Profit'), 'icon' => $current['net'] >= 0 ? 'ti-mood-smile' : 'ti-mood-sad', 'tone' => $current['net'] >= 0 ? 'success' : 'danger', 'note' => $current['net'] >= 0 ? __('You made a profit') : __('You made a loss')],
        ];
        [$prefix, $suffix] = $settings->currency_position === 'after' ? ['', ' '.$settings->currency_symbol] : [$settings->currency_symbol.' ', ''];
    @endphp
    <div class="row g-3 mb-4">
        @foreach($cards as $card)
            @php
                $value = $current[$card['key']];
                $change = $changes[$card['key']];
                $good = $card['key'] === 'expenses' ? $change <= 0 : $change >= 0;
            @endphp
            <div class="col-6 col-xl-3" wire:key="kpi-{{ $card['key'] }}">
                <div class="card kpi-card shadow-sm h-100 {{ $card['key'] === 'net' ? 'net '.($value >= 0 ? 'gain' : 'loss') : '' }}" style="animation-delay: {{ $loop->index * 60 }}ms">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="text-muted small fw-medium">{{ $card['label'] }}</span>
                            <span class="kpi-icon bg-{{ $card['tone'] }}-subtle text-{{ $card['tone'] }}"><i class="ti {{ $card['icon'] }} fs-4"></i></span>
                        </div>
                        <div class="kpi-value {{ $value < 0 ? 'text-danger' : '' }}" wire:key="kpi-value-{{ $card['key'] }}-{{ $slice }}-{{ round($value) }}">
                            <span class="visually-hidden">{{ $whole($value) }}</span>
                            <span aria-hidden="true" x-data="{
                                run(end, prefix, suffix) {
                                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                    const el = this.$root, final = el.textContent, start = performance.now();
                                    const tick = (now) => {
                                        const progress = Math.min(1, Math.max(0, (now - start) / 800));
                                        const shown = Math.round(Math.abs(end) * (1 - (1 - progress) ** 3)).toLocaleString('en-US');
                                        el.textContent = progress < 1 ? (end < 0 ? '−' : '') + prefix + shown + suffix : final;
                                        if (progress < 1) requestAnimationFrame(tick);
                                    };
                                    requestAnimationFrame(tick);
                                }
                            }" x-init="run({{ round($value) }}, @js($prefix), @js($suffix))">{{ $whole($value) }}</span>
                        </div>
                        <div class="small mt-1">
                            @if($change === null)
                                <span class="text-muted">{{ __('Nothing earlier to compare') }}</span>
                            @else
                                <span class="fw-semibold text-{{ $good ? 'success' : 'danger' }}"><i class="ti ti-arrow-{{ $change >= 0 ? 'up' : 'down' }}-right"></i> {{ $change >= 0 ? '+' : '−' }}{{ abs($change) }}%</span>
                                <span class="text-muted">{{ $versus }}</span>
                            @endif
                        </div>
                        <div class="small text-muted mt-1">{{ $card['note'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        {{-- How the net profit is worked out --}}
        <div class="col-xl-6">
            <div class="card shadow-sm h-100" style="animation-delay: 200ms">
                <div class="card-body" data-print-area>
                    @php
                        $full = $totals['sales'] + $totals['discount'];
                        $scale = max($full, abs($totals['profit']), $current['expenses'], abs($current['net']), 1);
                        $steps = [
                            ['label' => __('Sales before discounts'), 'amount' => $full, 'colour' => 'var(--series-revenue)', 'class' => ''],
                            ['label' => __('Discounts'), 'amount' => -$totals['discount'], 'colour' => 'var(--ds-gray-400)', 'class' => ''],
                            ['label' => __('Total Sales'), 'amount' => $totals['sales'], 'colour' => 'var(--series-revenue)', 'class' => 'sum'],
                            ['label' => __('Cost of goods sold'), 'amount' => -$totals['cost'], 'colour' => 'var(--series-purchases)', 'class' => ''],
                            ['label' => __('Gross Profit'), 'amount' => $totals['profit'], 'colour' => 'var(--series-profit)', 'class' => 'sum'],
                            ['label' => __('Expenses'), 'amount' => -$current['expenses'], 'colour' => 'var(--series-expenses)', 'class' => '', 'details' => $expenses],
                            ['label' => __('Net Profit'), 'amount' => $current['net'], 'colour' => $current['net'] >= 0 ? 'var(--series-profit)' : 'var(--ds-danger)', 'class' => 'sum net'],
                        ];
                    @endphp
                    <h5 class="mb-1">{{ __('How your profit is worked out') }}</h5>
                    <small class="text-muted d-block mb-3">{{ __('Without tax. Costs use the present cost price of each product.') }}</small>
                    <table class="table statement mb-0" wire:key="statement-{{ $slice }}">
                        <tbody>
                            @foreach($steps as $step)
                                <tr class="{{ $step['class'] }} {{ $step['class'] ? 'fw-bold' : '' }}">
                                    <td>{{ $step['label'] }}</td>
                                    <td class="d-none d-sm-table-cell" style="width: 32%" data-print-exclude>
                                        <div class="step-bar" style="width: {{ round(abs($step['amount']) / $scale * 100, 1) }}%; background: {{ $step['colour'] }}; animation-delay: {{ $loop->index * 80 }}ms"></div>
                                    </td>
                                    <td class="text-end num {{ str_contains($step['class'], 'net') ? ($step['amount'] >= 0 ? 'text-success' : 'text-danger') : '' }}">{{ $money($step['amount'] ?: 0) }}</td>
                                </tr>
                                @foreach($step['details'] ?? [] as $detail)
                                    <tr class="detail">
                                        <td class="ps-4">{{ $detail['name'] }}</td>
                                        <td class="d-none d-sm-table-cell" data-print-exclude></td>
                                        <td class="text-end num">{{ $money($detail['amount']) }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Over time --}}
        <div class="col-xl-6">
            <div class="card shadow-sm h-100" style="animation-delay: 260ms">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-4">
                        <div>
                            <h5 class="mb-1">{{ __('Sales and profit over time') }}</h5>
                            <small class="text-muted">{{ $dates($from, $to) }}</small>
                        </div>
                        <div class="d-flex gap-3 small">
                            <span><span class="line-key me-1" style="background: var(--series-revenue)"></span>{{ __('Sales') }}</span>
                            <span><span class="line-key me-1" style="background: var(--series-profit)"></span>{{ __('Gross Profit') }}</span>
                        </div>
                    </div>
                    @if(! $hasSales || $trend->isEmpty())
                        <div class="text-center text-muted py-5"><i class="ti ti-chart-line fs-1 d-block mb-2"></i>{{ __('No sales in this period.') }}</div>
                    @else
                        @php
                            $bottom = $ticks[0];
                            $height = end($ticks) - $bottom;
                            $last = $trend->count() - 1;
                            $y = fn (float $amount) => round(100 - ($amount - $bottom) / $height * 100, 2);
                            $points = $trend->map(fn ($point, $i) => [
                                'x' => $last > 0 ? round($i / $last * 100, 2) : 50,
                                'sales' => $y($point['sales']), 'profit' => $y($point['profit']), 'label' => $point['label'],
                                'salesText' => $money($point['sales']), 'profitText' => $money($point['profit']),
                            ]);
                            $path = fn (string $series) => 'M'.$points->map(fn ($point) => $point['x'].','.$point[$series])->implode(' L');
                            $labelled = range($last, 0, -($last < 6 ? 1 : (int) ceil(($last + 1) / 5)));
                        @endphp
                        <div wire:key="trend-{{ $slice }}">
                            <div class="plot daily" tabindex="0" role="group"
                                 aria-label="{{ __('Sales and profit over time. Use the left and right arrow keys to read each point.') }}"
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
                                    <div class="plot-grid {{ $tick == 0 && $bottom < 0 ? 'zero' : '' }}" style="bottom: {{ ($tick - $bottom) / $height * 100 }}%"><span>{{ $compact($tick) }}</span></div>
                                @endforeach
                                <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                                    <path class="daily-area" d="{{ $path('sales') }} L{{ $points->last()['x'] }},{{ $y(0) }} L{{ $points->first()['x'] }},{{ $y(0) }} Z" />
                                    <path class="line-sales" d="{{ $path('sales') }}" />
                                    <path class="line-profit" d="{{ $path('profit') }}" />
                                </svg>
                                <span class="daily-dot end" style="left: {{ $points->last()['x'] }}%; top: {{ $points->last()['sales'] }}%"></span>
                                <span class="daily-dot end" style="left: {{ $points->last()['x'] }}%; top: {{ $points->last()['profit'] }}%; background: var(--series-profit)"></span>
                                <template x-if="point">
                                    <div>
                                        <span class="daily-cross" :style="`left: ${point.x}%`"></span>
                                        <div class="chart-tooltip" style="top: 8px" aria-live="polite" :style="point.x > 50 ? `right: calc(${100 - point.x}% + 12px)` : `left: calc(${point.x}% + 12px)`">
                                            <strong class="d-block mb-1" x-text="point.label"></strong>
                                            <span class="d-flex justify-content-between gap-3"><span>{{ __('Sales') }}</span><span class="num" x-text="point.salesText"></span></span>
                                            <span class="d-flex justify-content-between gap-3"><span>{{ __('Gross Profit') }}</span><span class="num" x-text="point.profitText"></span></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="daily-labels" aria-hidden="true">
                                @foreach($labelled as $i)
                                    <span class="text-nowrap" style="left: {{ $points[$i]['x'] }}%">{{ $trend[$i]['short'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Stock: for information, it does not change the profit --}}
                    <div class="mt-4 pt-3 border-top" data-print-area>
                        <h6 class="mb-2">{{ __('Stock and purchases') }}</h6>
                        <table class="table table-sm mb-1">
                            <thead><tr><th></th><th class="text-end">{{ __('At cost price') }}</th><th class="text-end">{{ __('At selling price') }}</th></tr></thead>
                            <tbody>
                                <tr><td>{{ __('Opening Stock') }}</td><td class="text-end num">{{ $money($stock['opening']['cost']) }}</td><td class="text-end num">{{ $money($stock['opening']['sale']) }}</td></tr>
                                <tr><td>{{ __('Purchases received') }}</td><td class="text-end num">{{ $money($purchases) }}</td><td></td></tr>
                                <tr><td>{{ __('Stock lost or written off') }}</td><td class="text-end num">{{ $money($stockLosses) }}</td><td></td></tr>
                                <tr><td>{{ __('Closing stock') }}</td><td class="text-end num">{{ $money($stock['closing']['cost']) }}</td><td class="text-end num">{{ $money($stock['closing']['sale']) }}</td></tr>
                            </tbody>
                        </table>
                        <small class="text-muted">{{ __('For information only: these amounts are not part of the profit above.') }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Where the profit comes from --}}
    <div class="card shadow-sm" style="animation-delay: 320ms">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <h5 class="mb-0">{{ __('Where your profit comes from') }}</h5>
                <div class="d-flex flex-wrap gap-2">
                    <span x-data x-on:click.capture="$wire.printEverything = false">
                        <x-print.button :title="__('Profit & Loss')" :business="$business_id" :meta="['Period' => $periodText, 'Breakdown' => $tabs[$activeTab]['label']]" all />
                    </span>
                    <span x-data x-on:click.capture="$wire.printEverything = true">
                        <x-print.button :title="__('Profit & Loss')" :business="$business_id" :meta="['Period' => $periodText, 'Breakdown' => __('All breakdowns')]" label="Print all breakdowns" all />
                    </span>
                </div>
            </div>

            <div class="tab-strip mb-3" role="tablist" aria-label="{{ __('Breakdown') }}">
                @foreach($tabs as $key => $tab)
                    <button type="button" role="tab" aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')" wire:key="tab-{{ $key }}">
                        <i class="ti {{ $tab['icon'] }} me-1"></i>{{ $tab['label'] }}
                    </button>
                @endforeach
            </div>

            <div wire:loading.class="opacity-50" wire:target="setTab, sortTable, showAll" style="transition: opacity .15s;" data-print-area>
                @foreach($breakdowns as $tab => $rows)
                    @php
                        $sum = \App\Support\ProfitReport::sum($rows);
                        $most = max(1, (float) $rows->max(fn ($row) => abs($row['profit'])));
                        $visible = $printing || $showAll ? $rows : $rows->take(\App\Livewire\Owner\Reports\Profitandloss::ROWS);
                    @endphp
                    <div class="{{ $loop->last ? '' : 'mb-4' }}" wire:key="breakdown-{{ $tab }}-{{ $slice }}">
                        @if($printing)
                            <h4 class="mb-2">{{ $tabs[$tab]['label'] }}</h4>
                        @endif
                        @if($rows->isEmpty())
                            <div class="text-center text-muted py-5"><i class="ti ti-chart-bar-off fs-1 d-block mb-2"></i>{{ __('No sales in this period.') }}</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 breakdown">
                                    <thead>
                                        <tr>
                                            <th style="width: 48px;">#</th>
                                            @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => $tabs[$tab]['column']])
                                            @include('livewire.owner.partials.sort-header', ['field' => 'quantity', 'label' => __('Quantity'), 'class' => 'text-end'])
                                            @include('livewire.owner.partials.sort-header', ['field' => 'sales', 'label' => __('Sales'), 'class' => 'text-end'])
                                            @include('livewire.owner.partials.sort-header', ['field' => 'cost', 'label' => __('Cost'), 'class' => 'text-end'])
                                            @include('livewire.owner.partials.sort-header', ['field' => 'profit', 'label' => __('Gross Profit'), 'class' => 'text-end'])
                                            <th class="d-none d-lg-table-cell" style="width: 14%" data-print-exclude></th>
                                            @include('livewire.owner.partials.sort-header', ['field' => 'margin', 'label' => __('Margin'), 'class' => 'text-end'])
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($visible as $row)
                                            <tr wire:key="row-{{ $tab }}-{{ $row['key'] }}" style="animation-delay: {{ min($loop->index, 14) * 25 }}ms">
                                                <td class="text-muted">{{ $loop->iteration }}</td>
                                                <td>{{ $row['name'] }} @if($row['hint'])<small class="text-muted">{{ $row['hint'] }}</small>@endif</td>
                                                <td class="text-end num">{{ $quantity($row['quantity']) }}</td>
                                                <td class="text-end num">{{ $money($row['sales']) }}</td>
                                                <td class="text-end num">{{ $money($row['cost']) }}</td>
                                                <td class="text-end num fw-semibold {{ $row['profit'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $money($row['profit']) }}</td>
                                                <td class="d-none d-lg-table-cell" data-print-exclude>
                                                    <div class="meter" aria-hidden="true"><span style="width: {{ round(abs($row['profit']) / $most * 100, 1) }}%; background: {{ $row['profit'] >= 0 ? 'var(--series-profit)' : 'var(--ds-danger)' }}"></span></div>
                                                </td>
                                                <td class="text-end num">{{ $percent($row['margin']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td></td>
                                            <td>{{ __('Total') }}</td>
                                            <td class="text-end num">{{ $quantity($sum['quantity']) }}</td>
                                            <td class="text-end num">{{ $money($sum['sales']) }}</td>
                                            <td class="text-end num">{{ $money($sum['cost']) }}</td>
                                            <td class="text-end num {{ $sum['profit'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $money($sum['profit']) }}</td>
                                            <td class="d-none d-lg-table-cell" data-print-exclude></td>
                                            <td class="text-end num">{{ $percent($sum['margin']) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            @if($rows->count() > $visible->count())
                                <div class="text-center mt-3" data-print-exclude>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="$set('showAll', true)">{{ __('Show all :count', ['count' => number_format($rows->count())]) }}</button>
                                </div>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    </div>
    @endif
</div>
