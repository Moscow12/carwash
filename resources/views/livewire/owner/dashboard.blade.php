<div class="owner-dashboard owner-report">
    @include('livewire.owner.partials.dashboard-styles')
    @include('livewire.owner.reports.partials.styles')

    @if (session()->has('error'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Header --}}
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? __('Good morning') : ($hour < 17 ? __('Good afternoon') : __('Good evening'));
        $firstName = Str::of(auth()->user()->name)->explode(' ')->first();
        $money = $format->whole(...);
        $compact = $format->compact(...);
        $dates = $format->dates(...);
        $isLoss = $current['profit'] < 0;
        $periodText = $date_filter === 'custom' ? $dates($from, $to) : $periods[$date_filter].' ('.$dates($from, $to).')';
        // Changes with the period, so the charts and numbers animate again
        $slice = md5($from->toDateString().$to->toDateString());
        $filters = 'date_filter, start_date, end_date, openMonth';
    @endphp
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <h3 class="mb-1">{{ $greeting }}, {{ $firstName }}</h3>
            <p class="text-muted mb-0">
                {{ trans_choice(':count business location|:count business locations', $businessCount) }} · {{ __('results for') }} <strong>{{ $periodText }}</strong>
                <span wire:loading wire:target="{{ $filters }}" class="spinner-border spinner-border-sm text-primary ms-2" role="status" aria-label="{{ __('Loading...') }}"></span>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <select wire:model.live="date_filter" class="form-select w-auto" aria-label="{{ __('Period') }}">
                @foreach($periods as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            @if($date_filter === 'custom')
                <input type="date" wire:model.live.debounce.500ms="start_date" class="form-control w-auto" aria-label="{{ __('Start Date') }}">
                <input type="date" wire:model.live.debounce.500ms="end_date" class="form-control w-auto" aria-label="{{ __('End Date') }}">
            @endif
            <a href="{{ route('owner.businesses') }}" class="btn btn-outline-primary">
                <i class="ti ti-building-store me-1"></i> {{ __('My Businesses') }}
            </a>
        </div>
    </div>

    @if($businessCount === 0)
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="ti ti-building-store display-5 text-muted d-block mb-3"></i>
                <h5>{{ __('No business yet') }}</h5>
                <p class="text-muted">{{ __('Create your first business to start tracking revenue, expenses and profit.') }}</p>
                <a href="{{ route('owner.mybusiness') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i> {{ __('Add a business') }}</a>
            </div>
        </div>
    @else

    <div wire:loading.class="opacity-50" wire:target="{{ $filters }}" style="transition: opacity .15s;">

    {{-- New rental owners see their next setup step here; others find it under Rentals --}}
    @php $rentalSetup = auth()->user()->role === 'owner' ? \App\Support\RentalSetup::unfinishedFor(auth()->user()) : null; @endphp
    @if($rentalSetup && auth()->user()->isRentalOnly())
        <x-rental.setup-steps :setup="$rentalSetup" :locale="auth()->user()->preferredLanguage()" />
    @endif

    {{-- KPI cards --}}
    @php
        $kpiCards = [
            ['key' => 'revenue', 'label' => __('Revenue'), 'icon' => 'ti-trending-up', 'tone' => 'primary', 'value' => $current['revenue'], 'goodWhenUp' => true,
             'note' => __('Sales and payments received')],
            ['key' => 'expenses', 'label' => __('Expenses'), 'icon' => 'ti-receipt-2', 'tone' => 'warning', 'value' => $current['expenses'], 'goodWhenUp' => false,
             'note' => __('Bills, wages and running costs')],
            ['key' => 'purchases', 'label' => __('Purchases'), 'icon' => 'ti-shopping-bag', 'tone' => 'info', 'value' => $current['purchases'], 'goodWhenUp' => false,
             'note' => __('Approved and received stock orders')],
            ['key' => 'profit', 'label' => __('Net Profit'), 'icon' => 'ti-coin', 'tone' => $current['profit'] < 0 ? 'danger' : 'success', 'value' => $current['profit'], 'goodWhenUp' => true,
             'note' => $current['profit'] < 0 ? __('Costs were higher than revenue') : ($current['margin'] !== null ? __(':percent% of revenue kept', ['percent' => $current['margin']]) : __('Revenue minus expenses and purchases'))],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach($kpiCards as $card)
            @php $change = $changes[$card['key']]; @endphp
            <div class="col-6 col-xl-3" wire:key="kpi-{{ $card['key'] }}">
                @include('livewire.owner.reports.partials.kpi-card', $card + [
                    'text' => $money($card['value']), 'affixes' => $format->affixes(), 'change' => $change, 'good' => ($change >= 0) === $card['goodWhenUp'],
                    'versus' => __('vs :dates', ['dates' => $dates($previousFrom, $previousTo)]),
                ])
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
                            <h5 class="mb-1">{{ __('Money in and out') }}</h5>
                            <small class="text-muted">{{ __('Last 6 months · click a month to open it') }}</small>
                        </div>
                        <div class="d-flex flex-wrap gap-3 small" aria-label="{{ __('Legend') }}">
                            @foreach(['revenue' => __('Revenue'), 'expenses' => __('Expenses'), 'purchases' => __('Purchases')] as $measure => $measureLabel)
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
                                        wire:click="openMonth('{{ $point['key'] }}')"
                                        class="trend-month {{ $point['selected'] ? 'selected' : '' }}"
                                        style="animation-delay: {{ $loop->index * 70 }}ms"
                                        aria-label="{{ __(':long: revenue :revenue, expenses :expenses, purchases :purchases, profit :profit', ['long' => $point['long'], 'revenue' => $money($point['revenue']), 'expenses' => $money($point['expenses']), 'purchases' => $money($point['purchases']), 'profit' => $money($point['profit'])]) }}">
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
                                        @foreach(['revenue' => __('Revenue'), 'expenses' => __('Expenses'), 'purchases' => __('Purchases')] as $measure => $measureLabel)
                                            <span class="d-flex justify-content-between gap-3"><span class="text-muted"><span class="line-key me-1" style="background: var(--series-{{ $measure }})"></span>{{ $measureLabel }}</span><strong class="num">{{ $money($point[$measure]) }}</strong></span>
                                        @endforeach
                                        <span class="d-flex justify-content-between gap-3 border-top mt-1 pt-1"><span class="text-muted">{{ $point['profit'] < 0 ? __('Loss') : __('Profit') }}</span><strong class="num">{{ $money($point['profit']) }}</strong></span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="trend-labels mt-2 position-relative">
                        <span class="row-title small text-muted">{{ __('Profit') }}</span>
                        @foreach($trend as $point)
                            <div wire:key="trend-label-{{ $point['key'] }}">
                                <div class="small {{ $point['selected'] ? 'fw-bold' : 'text-muted' }}">{{ $point['label'] }}</div>
                                <div class="small num {{ $point['profit'] < 0 ? 'text-danger fw-semibold' : ($point['profit'] > 0 ? 'fw-semibold' : 'text-muted') }}">
                                    {{ $point['profit'] == 0 ? '–' : ($point['profit'] < 0 ? '−' : '+').$compact(abs($point['profit'])) }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <details class="table-view mt-3" wire:ignore.self>
                        <summary>{{ __('Show as a table') }}</summary>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>{{ __('Month') }}</th><th class="text-end">{{ __('Revenue') }}</th><th class="text-end">{{ __('Expenses') }}</th><th class="text-end">{{ __('Purchases') }}</th><th class="text-end">{{ __('Profit') }}</th></tr></thead>
                                <tbody>
                                    @foreach($trend as $point)
                                        <tr wire:key="trend-row-{{ $point['key'] }}"><td>{{ $point['long'] }}</td><td class="text-end num">{{ $money($point['revenue']) }}</td><td class="text-end num">{{ $money($point['expenses']) }}</td><td class="text-end num">{{ $money($point['purchases']) }}</td><td class="text-end num">{{ $money($point['profit']) }}</td></tr>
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
                        // In a loss the costs are the bigger total, so the parts still add up to 100%
                        $whole = max($current['revenue'], $current['costs']);
                        $parts = collect([
                            ['key' => 'expenses', 'label' => __('Expenses'), 'amount' => $current['expenses']],
                            ['key' => 'purchases', 'label' => __('Purchases'), 'amount' => $current['purchases']],
                            ['key' => 'profit', 'label' => __('Profit kept'), 'amount' => max(0, $current['profit'])],
                        ])->reject(fn ($part) => $isLoss && $part['key'] === 'profit')
                            ->map(fn ($part) => $part + ['share' => $whole > 0 ? round($part['amount'] / $whole * 100, 1) : 0]);
                    @endphp
                    <h5 class="mb-1">{{ __('Where the money went') }}</h5>
                    <small class="text-muted d-block mb-4">{{ ($isLoss ? __('Share of costs') : __('Share of revenue')).' · '.$dates($from, $to) }}</small>
                    @if($whole <= 0)
                        <div class="text-center text-muted py-4 my-auto">
                            <i class="ti ti-chart-bar-off fs-1 d-block mb-2"></i>
                            {{ __('Nothing recorded in this period.') }}
                        </div>
                    @else
                        <div class="split-bar mb-4" wire:key="split-{{ $slice }}" role="img" aria-label="{{ $parts->map(fn ($part) => $part['label'].' '.$money($part['amount']).', '.$part['share'].'%')->implode('; ') }}">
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
                                <span class="text-danger fw-semibold"><i class="ti ti-alert-triangle me-1"></i>{{ __('Loss in this period') }}</span>
                                <span class="fs-4 fw-bold text-danger num">{{ $money($current['profit']) }}</span>
                            @else
                                <span class="text-muted">{{ __('Profit margin') }}</span>
                                <span class="fs-4 fw-bold">{{ $current['margin'] !== null ? $current['margin'].'%' : '–' }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Revenue per hour, day or month, depending on the length of the period --}}
    <div class="card shadow-sm mb-4" style="animation-delay: 320ms">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div>
                    <h5 class="mb-1">{{ $oneDay ? __('Revenue by hour') : __('Revenue over time') }}</h5>
                    <small class="text-muted">{{ $dates($from, $to) }}</small>
                </div>
                @if($current['revenue'] > 0)
                    @php $best = $series->sortByDesc('revenue')->first(); @endphp
                    <div class="d-flex flex-wrap gap-4">
                        <div><small class="text-muted d-block">{{ __('Best') }}</small><span class="fw-semibold">{{ $best['label'] }} · {{ $money($best['revenue']) }}</span></div>
                        @unless($oneDay)
                            <div><small class="text-muted d-block">{{ __('Average per day') }}</small><span class="fw-semibold">{{ $money($current['revenue'] / max(1, $days)) }}</span></div>
                        @endunless
                    </div>
                @endif
            </div>
            @if($current['revenue'] <= 0 || $series->isEmpty())
                <div class="text-center text-muted py-4">
                    <i class="ti ti-chart-line fs-1 d-block mb-2"></i>
                    {{ __('No revenue in this period.') }}
                    @if(in_array($date_filter, ['today', 'yesterday', 'this_week'], true))
                        <div class="mt-3"><button type="button" class="btn btn-sm btn-outline-primary" wire:click="$set('date_filter', 'this_month')">{{ __('This Month') }}</button></div>
                    @endif
                </div>
            @else
                @include('livewire.owner.reports.partials.line-chart', [
                    'trend' => $series,
                    'ticks' => $seriesTicks,
                    'label' => __('Revenue over time. Use the left and right arrow keys to read each point.'),
                    'series' => ['revenue' => ['label' => __('Revenue'), 'colour' => 'var(--series-revenue)', 'area' => true]],
                ])
                <details class="table-view mt-2" wire:ignore.self>
                    <summary>{{ __('Show as a table') }}</summary>
                    <div class="table-responsive mt-2">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>{{ $oneDay ? __('Time') : __('Date') }}</th><th class="text-end">{{ __('Revenue') }}</th></tr></thead>
                            <tbody>
                                @foreach($series->where('revenue', '>', 0) as $point)
                                    <tr wire:key="series-row-{{ $slice }}-{{ $loop->index }}"><td>{{ $point['label'] }}</td><td class="text-end num">{{ $money($point['revenue']) }}</td></tr>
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
                <h5 class="mb-1">{{ __('Business locations') }}</h5>
                <small class="text-muted">{{ __(':active of :count with activity', ['active' => $activeLocations, 'count' => $businessCount]) }} · {{ $dates($from, $to) }}</small>
            </div>
            <a href="{{ route('owner.reports.profitandloss', array_filter(['date_filter' => $date_filter, 'start_date' => $start_date, 'end_date' => $end_date])) }}" class="btn btn-sm btn-outline-secondary">
                <i class="ti ti-scale me-1"></i> {{ __('Profit & Loss report') }}
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width: 50px;">{{ __('S/N') }}</th>
                        <th>{{ __('Location') }}</th>
                        <th class="text-end">{{ __('Revenue') }}</th>
                        <th class="text-end">{{ __('Expenses') }}</th>
                        <th class="text-end">{{ __('Purchases') }}</th>
                        <th class="text-end pe-4">{{ __('Net Profit') }}</th>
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
                                            {{ $location['type'] ? Str::of($location['type'])->replace('_', ' ')->title() : __('Business') }}
                                            @if($location['address']) · {{ Str::limit($location['address'], 30) }}@endif
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="num fw-semibold">{{ $money($location['revenue']) }}</div>
                                <div class="d-flex align-items-center justify-content-end gap-2" title="{{ __(':revenue_share% of all revenue', ['revenue_share' => $revenueShare]) }}">
                                    <div class="meter" style="width: 70px;"><span style="width: {{ $revenueShare }}%; background: var(--series-revenue);"></span></div>
                                    <small class="text-muted num" style="width: 32px;">{{ $revenueShare }}%</small>
                                </div>
                            </td>
                            <td class="text-end num {{ $location['expenses'] > 0 ? '' : 'text-muted' }}">{{ $money($location['expenses']) }}</td>
                            <td class="text-end num {{ $location['purchases'] > 0 ? '' : 'text-muted' }}">{{ $money($location['purchases']) }}</td>
                            <td class="text-end pe-4">
                                <div class="num fw-bold {{ $location['profit'] < 0 ? 'text-danger' : ($location['profit'] > 0 ? 'text-success' : 'text-muted') }}">
                                    {{ $money($location['profit']) }}
                                </div>
                                <small class="text-muted">{{ $location['margin'] !== null ? __(':percent% margin', ['percent' => $location['margin']]) : __('No revenue') }}</small>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr class="fw-bold">
                        <td class="ps-4"></td>
                        <td>{{ __('All locations') }}</td>
                        <td class="text-end num">{{ $money($current['revenue']) }}</td>
                        <td class="text-end num">{{ $money($current['expenses']) }}</td>
                        <td class="text-end num">{{ $money($current['purchases']) }}</td>
                        <td class="text-end pe-4 num {{ $current['profit'] < 0 ? 'text-danger' : 'text-success' }}">{{ $money($current['profit']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    </div>
    @endif
</div>
