<div class="owner-dashboard owner-report sales-report">
    @include('livewire.owner.partials.dashboard-styles')
    @include('livewire.owner.reports.partials.styles')
    <style>
        /* Ranked bars on one scale */
        .sales-report .rank-row { animation: dash-rise .4s ease-out backwards; }
        .sales-report .rank-bar { height: 10px; border-radius: 0 4px 4px 0; min-width: 2px; animation: dash-widen .8s cubic-bezier(.2, .8, .2, 1) backwards; animation-delay: inherit; }

        /* One column per weekday, the best one in full colour */
        .sales-report .week { position: absolute; inset: 0; display: grid; grid-template-columns: repeat(7, 1fr); }
        .sales-report .week-day { position: relative; display: flex; align-items: flex-end; justify-content: center; border-radius: 8px 8px 0 0; }
        .sales-report .week-day:hover { background: rgba(var(--ds-primary-rgb), .08); }
        .sales-report .week-day:focus-visible { outline: 2px solid var(--ds-primary); outline-offset: -2px; }
        .sales-report .week-day > .bar { width: min(24px, 60%); border-radius: 4px 4px 0 0; background: var(--series-revenue); opacity: .45; animation: dash-grow .7s cubic-bezier(.2, .8, .2, 1) backwards; animation-delay: inherit; }
        .sales-report .week-day.best > .bar, .sales-report .week-day:hover > .bar { opacity: 1; }
        .sales-report .week-day .chart-tooltip { display: none; min-width: 0; bottom: calc(100% - 40px); left: 50%; transform: translateX(-50%); }
        .sales-report .week-day:first-child .chart-tooltip { left: 0; transform: none; }
        .sales-report .week-day:nth-child(n+5) .chart-tooltip { left: auto; right: 0; transform: none; }
        .sales-report .week-day:hover .chart-tooltip, .sales-report .week-day:focus-visible .chart-tooltip { display: block; }
        .sales-report .week-labels { display: grid; grid-template-columns: repeat(7, 1fr); margin: 8px 0 0 var(--axis-width); text-align: center; font-size: .75rem; color: var(--ds-secondary-color); }

        /* Cash and credit: a click shows only those sales */
        .sales-report .pay-option { width: 100%; display: flex; align-items: center; gap: 12px; padding: 12px; border: 1px solid var(--ds-border-color); border-radius: 12px; background: transparent; color: inherit; text-align: left; transition: background-color .18s, border-color .18s, transform .18s; }
        .sales-report .pay-option:hover { background: rgba(var(--ds-primary-rgb), .06); transform: translateY(-1px); }
        .sales-report .pay-option[aria-pressed="true"] { border-color: var(--ds-primary); background: rgba(var(--ds-primary-rgb), .08); }
        .sales-report .filter-panel { animation: dash-rise .25s ease-out; }
    </style>

    @if(! $business_id)
        <h3 class="mb-4">{{ __('Sales Report') }}</h3>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="ti ti-building-store display-5 text-muted d-block mb-3"></i>
                <h5>{{ __('No business yet') }}</h5>
            </div>
        </div>
    @else
    @php
        $money = $format->money(...);
        $quantity = $format->quantity(...);
        $dates = $format->dates(...);
        $hasSales = $totals['orders'] > 0;
        $share = fn (float $amount) => $totals['amount'] > 0 ? round($amount / $totals['amount'] * 100, 1) : 0;
        $payments = ['cash' => __('Cash'), 'credit' => __('Credit')];
        // What the list is narrowed down to: property => text
        $active = array_filter([
            'search' => trim((string) $search) !== '' ? '“'.trim($search).'”' : null,
            'customer_id' => $customer_id ? ($customers[$customer_id] ?? __('Unknown')) : null,
            'category_id' => $category_id ? ($categories[$category_id] ?? __('Unknown')) : null,
            'payment_method' => $payments[$payment_method] ?? null,
            'start_time' => $start_time ? __('From :time', ['time' => $start_time]) : null,
            'end_time' => $end_time ? __('Until :time', ['time' => $end_time]) : null,
        ]);
        // Changes with the filters, so the charts and numbers animate again for each new slice
        $slice = md5(json_encode([$business_id, $from->toDateString(), $to->toDateString(), $active]));
        $filters = 'business_id, date_filter, start_date, end_date, search, customer_id, category_id, payment_method, start_time, end_time, resetFilters';
    @endphp

    {{-- Header and period --}}
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
        <div>
            <h3 class="mb-1">{{ __('Sales Report') }}</h3>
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
            <button type="button" class="btn {{ $showFilters ? 'btn-primary' : 'btn-outline-primary' }}" wire:click="$toggle('showFilters')" aria-expanded="{{ $showFilters ? 'true' : 'false' }}">
                <i class="ti ti-filter me-1"></i>{{ __('Filters') }}
                @if($active)<span class="badge bg-danger ms-1">{{ count($active) }}</span>@endif
            </button>
        </div>
    </div>

    @if($showFilters)
        <div class="card shadow-sm mb-3 filter-panel" wire:key="filter-panel">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6 col-xl-3">
                        <label class="form-label" for="report-search">{{ __('Search Product') }}</label>
                        <input type="search" id="report-search" class="form-control" placeholder="{{ __('Enter Product name / SKU / Scan bar code') }}" wire:model.live.debounce.300ms="search">
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <label class="form-label" for="report-customer">{{ __('Customer') }}</label>
                        <select id="report-customer" class="form-select" wire:model.live="customer_id">
                            <option value="">{{ __('All Customers') }}</option>
                            @foreach($customers as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-2">
                        <label class="form-label" for="report-category">{{ __('Category') }}</label>
                        <select id="report-category" class="form-select" wire:model.live="category_id">
                            <option value="">{{ __('All Categories') }}</option>
                            @foreach($categories as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3 col-xl-2">
                        <label class="form-label" for="report-start-time">{{ __('Start Time') }}</label>
                        <input type="time" id="report-start-time" class="form-control" wire:model.live.debounce.500ms="start_time">
                    </div>
                    <div class="col-6 col-md-3 col-xl-2">
                        <label class="form-label" for="report-end-time">{{ __('End Time') }}</label>
                        <input type="time" id="report-end-time" class="form-control" wire:model.live.debounce.500ms="end_time">
                    </div>
                </div>
                <small class="text-muted d-block mt-2">{{ __('The start time counts on the first day, the end time on the last day.') }}</small>
            </div>
        </div>
    @endif

    @if($active)
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            @foreach($active as $property => $text)
                <button type="button" class="btn btn-sm btn-light rounded-pill" wire:key="chip-{{ $property }}" wire:click="$set('{{ $property }}', '')" title="{{ __('Remove') }}">{{ $text }} <i class="ti ti-x ms-1"></i></button>
            @endforeach
            <button type="button" class="btn btn-sm btn-link" wire:click="resetFilters">{{ __('Reset Filters') }}</button>
        </div>
    @endif

    <div wire:loading.class="opacity-50" wire:target="{{ $filters }}" style="transition: opacity .15s;">

    @if($unexplained['count'] > 0)
        <div class="alert alert-warning" data-print-area wire:key="notes-{{ $slice }}">
            <i class="ti ti-alert-triangle me-1"></i>{{ trans_choice(':count sale does not match its product lines, for example because a product was deleted. The difference of :amount is not in this report.|:count sales do not match their product lines, for example because a product was deleted. The difference of :amount is not in this report.', $unexplained['count'], ['amount' => $money($unexplained['amount'])]) }}
        </div>
    @endif

    {{-- Headline numbers --}}
    @php
        $versus = __('vs :dates', ['dates' => $dates($previousFrom, $previousTo)]);
        $plain = ['', ''];
        $cards = [
            ['key' => 'amount', 'label' => __('Total Sales'), 'icon' => 'ti-cash', 'tone' => 'primary', 'text' => $format->whole($totals['amount']), 'affixes' => $format->affixes(), 'note' => __('Discounts').': '.$money($totals['discount'])],
            ['key' => 'orders', 'label' => __('Number of sales'), 'icon' => 'ti-receipt', 'tone' => 'info', 'text' => number_format($totals['orders']), 'affixes' => $plain, 'note' => __('Completed sales')],
            ['key' => 'quantity', 'label' => __('Total Quantity'), 'icon' => 'ti-package', 'tone' => 'warning', 'text' => $quantity($totals['quantity']), 'affixes' => $plain, 'note' => __('Items and services sold')],
            ['key' => 'average', 'label' => __('Average sale'), 'icon' => 'ti-basket', 'tone' => 'success', 'text' => $format->whole($totals['average']), 'affixes' => $format->affixes(), 'note' => __('What a customer spends each time')],
        ];
    @endphp
    <div data-print-area>{{-- printing copies the inside of an area, so the row needs its own element --}}
    <div class="row g-3 mb-4">
        @foreach($cards as $card)
            <div class="{{ $printing ? 'col-3' : 'col-6 col-xl-3' }}" wire:key="kpi-{{ $card['key'] }}">
                @include('livewire.owner.reports.partials.kpi-card', $card + ['value' => $totals[$card['key']], 'change' => $changes[$card['key']], 'good' => $changes[$card['key']] >= 0])
            </div>
        @endforeach
    </div>
    </div>

    @if(! $hasSales)
        <div class="card shadow-sm" wire:key="empty-{{ $slice }}">
            <div class="card-body text-center py-5">
                <i class="ti ti-shopping-cart-off display-5 text-muted d-block mb-3"></i>
                <h5>{{ $active ? __('No sales data found for the selected filters.') : __('No sales in this period.') }}</h5>
                <p class="text-muted mb-3">{{ __('Try a longer period or fewer filters.') }}</p>
                @if($active)
                    <button type="button" class="btn btn-outline-primary" wire:click="resetFilters">{{ __('Reset Filters') }}</button>
                @elseif($date_filter !== 'this_year')
                    <button type="button" class="btn btn-outline-primary" wire:click="$set('date_filter', 'this_year')">{{ __('This Year') }}</button>
                @endif
            </div>
        </div>
    @else
    <div class="row g-3 mb-4">
        {{-- Over time --}}
        <div class="col-xl-8">
            <div class="card shadow-sm h-100" style="animation-delay: 200ms">
                <div class="card-body">
                    @php $best = $trend->sortByDesc('sales')->first(); @endphp
                    <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
                        <div>
                            <h5 class="mb-1">{{ __('Sales over time') }}</h5>
                            <small class="text-muted">{{ $dates($from, $to) }}</small>
                        </div>
                        @if($best)
                            <div class="text-sm-end"><small class="text-muted d-block">{{ __('Best') }}</small><span class="fw-semibold">{{ $best['label'] }} · {{ $format->whole($best['sales']) }}</span></div>
                        @endif
                    </div>
                    @if($trend->isNotEmpty())
                        @include('livewire.owner.reports.partials.line-chart', [
                            'label' => __('Sales over time. Use the left and right arrow keys to read each point.'),
                            'series' => ['sales' => ['label' => __('Sales'), 'colour' => 'var(--series-revenue)', 'area' => true]],
                        ])
                    @endif
                </div>
            </div>
        </div>

        {{-- Cash and credit --}}
        <div class="col-xl-4">
            <div class="card shadow-sm h-100" style="animation-delay: 260ms">
                <div class="card-body">
                    <h5 class="mb-1">{{ __('Cash and credit') }}</h5>
                    <small class="text-muted d-block mb-4">{{ __('Click one to see only those sales') }}</small>
                    @php
                        $parts = [
                            'cash' => ['amount' => $totals['cash'], 'colour' => 'var(--series-profit)', 'icon' => 'ti-cash'],
                            'credit' => ['amount' => $totals['credit'], 'colour' => 'var(--series-expenses)', 'icon' => 'ti-file-invoice'],
                        ];
                    @endphp
                    <div class="split-bar mb-4" wire:key="split-{{ $slice }}" role="img" aria-label="{{ __('Cash :cash_share%, credit :credit_share%', ['cash_share' => $share($totals['cash']), 'credit_share' => $share($totals['credit'])]) }}">
                        @foreach($parts as $part)
                            @if($part['amount'] > 0)
                                <span style="flex: {{ $share($part['amount']) }} 1 0; background: {{ $part['colour'] }}; {{ $share($part['amount']) < 18 ? 'padding: 0;' : '' }}">{{ $share($part['amount']) >= 18 ? $share($part['amount']).'%' : '' }}</span>
                            @endif
                        @endforeach
                    </div>
                    @foreach($parts as $key => $part)
                        <button type="button" class="pay-option mb-2" aria-pressed="{{ $payment_method === $key ? 'true' : 'false' }}" wire:click="$set('payment_method', '{{ $payment_method === $key ? '' : $key }}')" wire:key="pay-{{ $key }}">
                            <span class="legend-swatch flex-shrink-0" style="background: {{ $part['colour'] }}"></span>
                            <span class="flex-grow-1"><span class="fw-medium"><i class="ti {{ $part['icon'] }} me-1"></i>{{ $payments[$key] }}</span><small class="text-muted d-block">{{ $share($part['amount']) }}%</small></span>
                            <span class="num fw-semibold">{{ $money($part['amount']) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Best products and categories --}}
        @foreach([
            ['title' => __('Best sellers'), 'tab' => 'grouped', 'rows' => $topProducts, 'colour' => 'var(--series-revenue)', 'empty' => __('Unknown')],
            ['title' => __('Best categories'), 'tab' => 'category', 'rows' => $topCategories, 'colour' => 'var(--series-purchases)', 'empty' => __('Uncategorized')],
        ] as $list)
            <div class="col-md-6 col-xl-4" wire:key="top-{{ $list['tab'] }}">
                <div class="card shadow-sm h-100" style="animation-delay: {{ 320 + $loop->index * 60 }}ms">
                    <div class="card-body d-flex flex-column">
                        <h5 class="mb-4">{{ $list['title'] }}</h5>
                        @php $most = max(1, (float) $list['rows']->max('amount')); @endphp
                        <div wire:key="top-{{ $list['tab'] }}-{{ $slice }}">
                            @foreach($list['rows'] as $row)
                                <div class="rank-row mb-3" wire:key="top-{{ $list['tab'] }}-{{ $row->group_key ?? 'none' }}" style="animation-delay: {{ $loop->index * 60 }}ms">
                                    <div class="d-flex justify-content-between gap-3 mb-1">
                                        <span class="text-truncate"><span class="text-muted me-2 num">{{ $loop->iteration }}</span><span class="fw-medium">{{ $row->name ?? $list['empty'] }}</span></span>
                                        <span class="num fw-semibold">{{ $format->whole((float) $row->amount) }}</span>
                                    </div>
                                    <div class="rank-bar" style="width: {{ round(max(0, $row->amount) / $most * 100, 1) }}%; background: {{ $list['colour'] }}" aria-hidden="true"></div>
                                    <small class="text-muted">{{ __(':count sold', ['count' => $quantity((float) $row->quantity)]) }} · {{ $share((float) $row->amount) }}%</small>
                                </div>
                            @endforeach
                        </div>
                        <a href="#sales-table" class="small mt-auto" wire:click="setTab('{{ $list['tab'] }}')">{{ __('See all') }} <i class="ti ti-arrow-down"></i></a>
                    </div>
                </div>
            </div>
        @endforeach

        {{-- Days of the week --}}
        <div class="col-xl-4">
            <div class="card shadow-sm h-100" style="animation-delay: 440ms">
                <div class="card-body">
                    @php $busiest = $weekdays->sortByDesc('amount')->first(); @endphp
                    <h5 class="mb-1">{{ __('Days of the week') }}</h5>
                    <small class="text-muted d-block mb-4">{{ __(':day brought in the most', ['day' => $busiest['label']]) }}</small>
                    <div wire:key="week-{{ $slice }}">
                        <div class="plot">
                            @foreach($weekdayTicks as $tick)
                                <div class="plot-grid" style="bottom: {{ $tick / end($weekdayTicks) * 100 }}%"><span>{{ $format->compact($tick) }}</span></div>
                            @endforeach
                            <div class="week">
                                @foreach($weekdays as $day)
                                    <div class="week-day {{ $day['label'] === $busiest['label'] ? 'best' : '' }}" tabindex="0" role="img" aria-label="{{ $day['label'] }}: {{ $money($day['amount']) }}" style="animation-delay: {{ $loop->index * 60 }}ms">
                                        <span class="bar" style="height: {{ round(max(0, $day['amount']) / end($weekdayTicks) * 100, 2) }}%"></span>
                                        <span class="chart-tooltip" aria-hidden="true"><strong class="d-block">{{ $money($day['amount']) }}</strong>{{ $day['label'] }} · {{ trans_choice(':count sale|:count sales', $day['orders'], ['count' => number_format($day['orders'])]) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="week-labels" aria-hidden="true">
                            @foreach($weekdays as $day)<span>{{ $day['short'] }}</span>@endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- The sales themselves --}}
    <div class="card shadow-sm" id="sales-table" style="animation-delay: 500ms; scroll-margin-top: 80px;">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <h5 class="mb-0">{{ __('Sales in detail') }}</h5>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <select class="form-select form-select-sm w-auto" wire:model.live="perPage" aria-label="{{ __('Rows per page') }}">
                        @foreach([10, 25, 50, 100] as $size)
                            <option value="{{ $size }}">{{ $size }}</option>
                        @endforeach
                    </select>
                    <x-print.button :title="__('Sales Report')" :business="$business_id" all :meta="[
                        'Period' => $periods[$date_filter].' ('.$dates($from, $to).')',
                        'View' => $tabs[$activeTab]['label'],
                        'Filters' => implode(' · ', $active),
                    ]" />
                </div>
            </div>

            <div class="tab-strip mb-3" role="tablist" aria-label="{{ __('View') }}">
                @foreach($tabs as $key => $tab)
                    <button type="button" role="tab" aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')" wire:key="tab-{{ $key }}">
                        <i class="ti {{ $tab['icon'] }} me-1"></i>{{ $tab['label'] }}
                    </button>
                @endforeach
            </div>

            <div wire:loading.class="opacity-50" wire:target="setTab, sortTable, perPage, gotoPage, nextPage, previousPage" style="transition: opacity .15s;" data-print-area>
                @if($printing)
                    <h4 class="mb-2">{{ $tabs[$activeTab]['label'] }}</h4>
                @endif
                <div class="table-responsive" wire:key="table-{{ $activeTab }}-{{ $slice }}">
                    <table class="table table-hover align-middle mb-0 breakdown">
                        @if($activeTab === 'detailed')
                            <thead>
                                <tr>
                                    <th style="width: 48px;">#</th>
                                    @include('livewire.owner.partials.sort-header', ['field' => 'date', 'label' => __('Date')])
                                    @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => __('Product')])
                                    <th>{{ __('Customer') }}</th>
                                    @include('livewire.owner.partials.sort-header', ['field' => 'quantity', 'label' => __('Quantity'), 'class' => 'text-end'])
                                    <th class="text-end">{{ __('Unit Price') }}</th>
                                    <th class="text-end">{{ __('Discount') }}</th>
                                    @include('livewire.owner.partials.sort-header', ['field' => 'amount', 'label' => __('Total'), 'class' => 'text-end'])
                                    <th>{{ __('Payment') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $row)
                                    @php $payment = $this->paymentIndicator($row->payment_type, $row->payment_status); @endphp
                                    <tr wire:key="line-{{ $row->id }}" style="animation-delay: {{ min($loop->index, 14) * 25 }}ms">
                                        <td class="text-muted">{{ $rows->firstItem() + $loop->index }}</td>
                                        <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($row->sale_date)->translatedFormat('j M Y') }} <small class="text-muted">{{ \Illuminate\Support\Carbon::parse($row->sale_date)->format('H:i') }}</small></td>
                                        <td>
                                            <span class="fw-medium">{{ $row->product_name ?? __('Unknown') }}</span>
                                            <small class="d-block text-nowrap">
                                                @if($canOpenInvoice)
                                                    <a href="{{ route('owner.sales.invoice', $row->sale_id) }}" target="_blank" rel="noopener" title="{{ __('Open invoice') }}">{{ $this->invoiceNumber($row->sale_id) }}</a>
                                                @else
                                                    <span class="text-muted">{{ $this->invoiceNumber($row->sale_id) }}</span>
                                                @endif
                                            </small>
                                        </td>
                                        <td>{{ $row->customer_name ?? __('Walk-in Customer') }}</td>
                                        <td class="text-end num">{{ $quantity((float) $row->quantity) }}</td>
                                        <td class="text-end num">{{ $money((float) $row->price) }}</td>
                                        <td class="text-end num {{ $row->discount > 0 ? '' : 'text-muted' }}">{{ $row->discount > 0 ? $money((float) $row->discount) : '–' }}</td>
                                        <td class="text-end num fw-semibold">{{ $money((float) $row->amount) }}</td>
                                        <td>
                                            <span class="badge bg-{{ $payment['color'] }}-subtle text-{{ $payment['color'] }}-emphasis">{{ $payment['label'] }}</span>
                                            @if($payment['status'])<small class="text-{{ $payment['status_color'] }} fw-medium">{{ $payment['status'] }}</small>@endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td></td>
                                    <td colspan="3">{{ __('Total') }}</td>
                                    <td class="text-end num">{{ $quantity($totals['quantity']) }}</td>
                                    <td></td>
                                    <td class="text-end num">{{ $money($totals['discount']) }}</td>
                                    <td class="text-end num">{{ $money($totals['amount']) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @else
                            <thead>
                                <tr>
                                    <th style="width: 48px;">#</th>
                                    @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => $tabs[$activeTab]['column']])
                                    @include('livewire.owner.partials.sort-header', ['field' => 'orders', 'label' => __('Sales'), 'class' => 'text-end'])
                                    @include('livewire.owner.partials.sort-header', ['field' => 'quantity', 'label' => __('Quantity'), 'class' => 'text-end'])
                                    @include('livewire.owner.partials.sort-header', ['field' => 'discount', 'label' => __('Discount'), 'class' => 'text-end'])
                                    @include('livewire.owner.partials.sort-header', ['field' => 'cash', 'label' => __('Cash'), 'class' => 'text-end'])
                                    @include('livewire.owner.partials.sort-header', ['field' => 'credit', 'label' => __('Credit'), 'class' => 'text-end'])
                                    @include('livewire.owner.partials.sort-header', ['field' => 'amount', 'label' => __('Total'), 'class' => 'text-end'])
                                    <th class="d-none d-lg-table-cell" style="width: 14%" data-print-exclude></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $row)
                                    <tr wire:key="group-{{ $activeTab }}-{{ $row->group_key ?? 'none' }}" style="animation-delay: {{ min($loop->index, 14) * 25 }}ms">
                                        <td class="text-muted">{{ $rows->firstItem() + $loop->index }}</td>
                                        <td>
                                            {{ $activeTab === 'date' ? \Illuminate\Support\Carbon::parse($row->name)->translatedFormat('D, j M Y') : ($row->name ?? ['category' => __('Uncategorized'), 'customer' => __('Walk-in Customer')][$activeTab] ?? __('Unknown')) }}
                                            @if($row->sku ?? null)<small class="text-muted">#{{ $row->sku }}</small>@endif
                                        </td>
                                        <td class="text-end num">{{ number_format($row->orders) }}</td>
                                        <td class="text-end num">{{ $quantity((float) $row->quantity) }}</td>
                                        <td class="text-end num">{{ $money((float) $row->discount) }}</td>
                                        <td class="text-end num">{{ $money((float) $row->cash) }}</td>
                                        <td class="text-end num">{{ $money((float) $row->credit) }}</td>
                                        <td class="text-end num fw-semibold">{{ $money((float) $row->amount) }}</td>
                                        <td class="d-none d-lg-table-cell" data-print-exclude>
                                            <div class="d-flex align-items-center gap-2" aria-hidden="true"><div class="meter flex-grow-1"><span style="width: {{ min(100, max(0, $share((float) $row->amount))) }}%; background: var(--series-revenue)"></span></div><small class="text-muted num">{{ $share((float) $row->amount) }}%</small></div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td></td>
                                    <td>{{ __('Total') }}</td>
                                    <td class="text-end num">{{ number_format($totals['orders']) }}</td>
                                    <td class="text-end num">{{ $quantity($totals['quantity']) }}</td>
                                    <td class="text-end num">{{ $money($totals['discount']) }}</td>
                                    <td class="text-end num">{{ $money($totals['cash']) }}</td>
                                    <td class="text-end num">{{ $money($totals['credit']) }}</td>
                                    <td class="text-end num">{{ $money($totals['amount']) }}</td>
                                    <td class="d-none d-lg-table-cell" data-print-exclude></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
                @if(in_array($activeTab, ['grouped', 'category'], true))
                    <small class="text-muted d-block mt-2">{{ __('One sale can hold several products, so the numbers of sales can add up to more than the total.') }}</small>
                @endif
                @if($rows->hasPages())
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3" data-print-exclude>
                        <small class="text-muted">{{ __('Showing :first_item to :last_item of :count entries', ['first_item' => $rows->firstItem() ?? 0, 'last_item' => $rows->lastItem() ?? 0, 'count' => $rows->total()]) }}. {{ __('The total row covers all pages.') }}</small>
                        {{ $rows->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
    @endif
    </div>
    @endif
</div>
