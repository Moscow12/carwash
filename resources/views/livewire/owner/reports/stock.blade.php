<div class="owner-dashboard owner-report stock-report">
    @include('livewire.owner.partials.dashboard-styles')
    @include('livewire.owner.reports.partials.styles')
    <style>
        .stock-report .health > span { min-width: 6px; }
        .stock-report .list-line { animation: dash-rise .4s ease-out backwards; }
        .stock-report .list-line + .list-line { border-top: 1px dashed var(--ds-border-color); }
        .stock-report .breakdown .product { min-width: 170px; }
        .stock-report .tab-strip .count { margin-left: 6px; font-weight: 500; opacity: .7; font-variant-numeric: tabular-nums; }
    </style>

    @if(! $business_id)
        <h3 class="mb-4">{{ __('Stock Report') }}</h3>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="ti ti-building-store display-5 text-muted d-block mb-3"></i>
                <h5>{{ __('No business yet') }}</h5>
            </div>
        </div>
    @else
    @php
        $money = $format->money(...);
        $plain = $format->plain(...);
        $quantity = $format->quantity(...);
        $lasts = fn (?int $days) => $days === null ? '–' : ($days > 365 ? __('Over a year') : trans_choice(':count day|:count days', $days, ['count' => $days]));
        $states = [
            'enough' => ['label' => __('Enough'), 'tone' => 'success', 'colour' => 'var(--ds-success)', 'tab' => 'all'],
            'low' => ['label' => __('Running low'), 'tone' => 'warning', 'colour' => 'var(--ds-warning)', 'tab' => 'low'],
            'out' => ['label' => __('Out of stock'), 'tone' => 'danger', 'colour' => 'var(--ds-danger)', 'tab' => 'out'],
            'untracked' => ['label' => __('Not tracked'), 'tone' => 'secondary', 'colour' => 'var(--ds-secondary-color)', 'tab' => 'all'],
        ];
        $active = array_filter([
            'search' => trim((string) $search) !== '' ? '“'.trim($search).'”' : null,
            'category_id' => $category_id ? ($categories[$category_id] ?? __('Unknown')) : null,
            'unit_id' => $unit_id ? ($units[$unit_id] ?? __('Unknown')) : null,
        ]);
        $share = fn (float $amount) => $summary['cost'] > 0 ? round($amount / $summary['cost'] * 100, 1) : 0;
        // Changes with the filters, so the charts and numbers animate again for each new slice
        $slice = md5(json_encode([$business_id, $active]));
        $filters = 'business_id, search, category_id, unit_id, resetFilters';
    @endphp

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
        <div>
            <h3 class="mb-1">{{ __('Stock Report') }}</h3>
            <p class="text-muted mb-0">
                <i class="ti ti-clock me-1"></i>{{ __('Stock as it is now, :date', ['date' => now()->translatedFormat('j M Y')]) }}
                <span wire:loading wire:target="{{ $filters }}" class="spinner-border spinner-border-sm text-primary ms-2" role="status" aria-label="{{ __('Loading...') }}"></span>
            </p>
        </div>
        @if(count($businesses) > 1)
            <select wire:model.live="business_id" class="form-select w-auto" aria-label="{{ __('Business') }}">
                @foreach($businesses as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        @endif
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body py-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg">
                    <input type="search" class="form-control" placeholder="{{ __('Search by name, category or SKU...') }}" aria-label="{{ __('Search') }}" wire:model.live.debounce.300ms="search">
                </div>
                <div class="col-6 col-lg-3">
                    <select class="form-select" wire:model.live="category_id" aria-label="{{ __('Category') }}">
                        <option value="">{{ __('All Categories') }}</option>
                        @foreach($categories as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <select class="form-select" wire:model.live="unit_id" aria-label="{{ __('Unit') }}">
                        <option value="">{{ __('All Units') }}</option>
                        @foreach($units as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                @if($active)
                    <div class="col-12 col-lg-auto"><button type="button" class="btn btn-outline-secondary w-100" wire:click="resetFilters"><i class="ti ti-x me-1"></i>{{ __('Reset Filters') }}</button></div>
                @endif
            </div>
        </div>
    </div>

    <div wire:loading.class="opacity-50" wire:target="{{ $filters }}" style="transition: opacity .15s;">

    @if($belowZero > 0 || $withoutCost > 0)
        <div class="alert alert-warning" data-print-area wire:key="notes-{{ $slice }}">
            @if($belowZero > 0)
                <div><i class="ti ti-alert-triangle me-1"></i>{{ trans_choice(':count item has less than zero in stock and lowers the stock value. Count it to correct it.|:count items have less than zero in stock and lower the stock value. Count them to correct it.', $belowZero) }}</div>
            @endif
            @if($withoutCost > 0)
                <div><i class="ti ti-alert-triangle me-1"></i>{{ trans_choice(':count item in stock has no cost price, so its whole value counts as profit.|:count items in stock have no cost price, so their whole value counts as profit.', $withoutCost) }}</div>
            @endif
        </div>
    @endif

    {{-- Headline numbers --}}
    @php
        $cards = [
            ['key' => 'cost', 'label' => __('Stock value at cost'), 'icon' => 'ti-building-warehouse', 'tone' => 'primary', 'text' => $format->whole($summary['cost']), 'affixes' => $format->affixes(), 'note' => __('What you paid for it')],
            ['key' => 'sale', 'label' => __('Stock value at selling price'), 'icon' => 'ti-tag', 'tone' => 'info', 'text' => $format->whole($summary['sale']), 'affixes' => $format->affixes(), 'note' => __('What it brings in when all is sold')],
            ['key' => 'profit', 'label' => __('Potential profit'), 'icon' => 'ti-trending-up', 'tone' => 'success', 'text' => $format->whole($summary['profit']), 'affixes' => $format->affixes(), 'note' => __('Margin: :margin', ['margin' => $format->percent($summary['margin'])])],
            ['key' => 'stocked', 'label' => __('Items in stock'), 'icon' => 'ti-packages', 'tone' => 'warning', 'text' => number_format($summary['stocked']), 'affixes' => ['', ''], 'note' => __('of :count items', ['count' => number_format($summary['items'])])],
        ];
    @endphp
    <div data-print-area>{{-- printing copies the inside of an area, so the row needs its own element --}}
    <div class="row g-3 mb-4">
        @foreach($cards as $card)
            <div class="{{ $printing ? 'col-3' : 'col-6 col-xl-3' }}" wire:key="kpi-{{ $card['key'] }}">
                @include('livewire.owner.reports.partials.kpi-card', $card + ['value' => $summary[$card['key']], 'versus' => null])
            </div>
        @endforeach
    </div>
    </div>

    @if($summary['items'] === 0)
        <div class="card shadow-sm" wire:key="empty-{{ $slice }}">
            <div class="card-body text-center py-5">
                <i class="ti ti-package-off display-5 text-muted d-block mb-3"></i>
                <h5>{{ __('No stock data found for the selected filters.') }}</h5>
                @if($active)
                    <button type="button" class="btn btn-outline-primary mt-2" wire:click="resetFilters">{{ __('Reset Filters') }}</button>
                @endif
            </div>
        </div>
    @else
    <div class="row g-3 mb-4">
        {{-- Stock health --}}
        <div class="col-md-6 col-xl-4">
            <div class="card shadow-sm h-100" style="animation-delay: 200ms">
                <div class="card-body">
                    <h5 class="mb-1">{{ __('Stock health') }}</h5>
                    <small class="text-muted d-block mb-4">{{ __('Low means :quantity or fewer left, or less than :days days of sales', ['quantity' => \App\Support\StockReport::LOW_QUANTITY, 'days' => \App\Support\StockReport::LOW_DAYS]) }}</small>
                    <div class="split-bar health mb-4" wire:key="health-{{ $slice }}" aria-hidden="true">
                        @foreach($states as $key => $state)
                            @if($health->get($key, 0) > 0)
                                <span style="flex: {{ $health[$key] }} 1 0; padding: 0; background: {{ $state['colour'] }}"></span>
                            @endif
                        @endforeach
                    </div>
                    @foreach($states as $key => $state)
                        @continue($key === 'untracked' && ! $health->get($key))
                        @php $clickable = in_array($key, ['low', 'out'], true); @endphp
                        <{{ $clickable ? 'button type=button' : 'div' }} class="option-row py-2 mb-2" wire:key="health-{{ $key }}" @if($clickable) wire:click="setTab('{{ $state['tab'] }}')" onclick="document.getElementById('stock-table').scrollIntoView({behavior: 'smooth'})" aria-pressed="{{ $tab === $state['tab'] ? 'true' : 'false' }}" @endif @if($key === 'untracked') title="{{ __('Selling these items does not take from the stock') }}" @endif>
                            <span class="legend-swatch flex-shrink-0" style="background: {{ $state['colour'] }}"></span>
                            <span class="flex-grow-1 fw-medium">{{ $state['label'] }}</span>
                            <span class="num fw-semibold">{{ number_format($health->get($key, 0)) }}</span>
                            @if($clickable)<i class="ti ti-chevron-right text-muted"></i>@endif
                        </{{ $clickable ? 'button' : 'div' }}>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Where the money is --}}
        @foreach([
            ['key' => 'categories', 'title' => __('Money by category'), 'rows' => $topCategories, 'colour' => 'var(--series-purchases)'],
            ['key' => 'items', 'title' => __('Money by item'), 'rows' => $topItems, 'colour' => 'var(--series-revenue)'],
        ] as $list)
            <div class="col-md-6 col-xl-4" wire:key="top-{{ $list['key'] }}">
                <div class="card shadow-sm h-100" style="animation-delay: {{ 260 + $loop->index * 60 }}ms">
                    <div class="card-body">
                        <h5 class="mb-1">{{ $list['title'] }}</h5>
                        <small class="text-muted d-block mb-4">{{ __('Where most of your stock money sits, at cost') }}</small>
                        @php $most = max(1, (float) $list['rows']->max('cost')); @endphp
                        <div wire:key="top-{{ $list['key'] }}-{{ $slice }}">
                            @forelse($list['rows'] as $row)
                                <div class="rank-row mb-3" wire:key="top-{{ $list['key'] }}-{{ $row['id'] }}" style="animation-delay: {{ $loop->index * 60 }}ms">
                                    <div class="d-flex justify-content-between gap-3 mb-1">
                                        <span class="text-truncate fw-medium" title="{{ $row['name'] }}">{{ $row['name'] }}</span>
                                        <span class="num"><span class="fw-semibold">{{ $format->whole($row['cost']) }}</span> <small class="text-muted">{{ $share($row['cost']) }}%</small></span>
                                    </div>
                                    <div class="rank-bar" style="width: {{ round($row['cost'] / $most * 100, 1) }}%; background: {{ $list['colour'] }}" aria-hidden="true"></div>
                                </div>
                            @empty
                                <p class="text-muted mb-0">{{ __('Nothing in stock.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        {{-- Buy these first --}}
        <div class="{{ $expiring->isEmpty() ? 'col-md-6' : 'col-md-6 col-xl-4' }}">
            <div class="card shadow-sm h-100" style="animation-delay: 380ms">
                <div class="card-body">
                    <h5 class="mb-1"><i class="ti ti-shopping-cart-plus text-warning me-1"></i>{{ __('Buy these first') }}</h5>
                    <small class="text-muted d-block mb-3">{{ __('Sold in the last :days days and nearly gone', ['days' => \App\Support\StockReport::PACE_DAYS]) }}</small>
                    @forelse($toBuy as $row)
                        <div class="list-line d-flex justify-content-between align-items-center gap-3 py-2" wire:key="buy-{{ $row['id'] }}" style="animation-delay: {{ $loop->index * 50 }}ms">
                            <span class="text-truncate"><span class="fw-medium" title="{{ $row['name'] }}">{{ $row['name'] }}</span><small class="text-muted d-block">{{ __(':count sold', ['count' => $quantity($row['recent'])]) }}</small></span>
                            <span class="text-end text-nowrap"><span class="fw-semibold num text-{{ $row['status'] === 'out' ? 'danger' : 'warning-emphasis' }}">{{ $row['status'] === 'out' ? __('Out of stock') : __(':count left', ['count' => $quantity($row['stock'])]) }}</span>
                                @if($row['days_left'] !== null)<small class="text-muted d-block">{{ __('lasts :time', ['time' => $lasts($row['days_left'])]) }}</small>@endif</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0"><i class="ti ti-circle-check text-success me-1"></i>{{ __('Everything that sells is well stocked.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Standing still --}}
        <div class="{{ $expiring->isEmpty() ? 'col-md-6' : 'col-md-6 col-xl-4' }}">
            <div class="card shadow-sm h-100" style="animation-delay: 440ms">
                <div class="card-body">
                    <h5 class="mb-1"><i class="ti ti-zzz text-info me-1"></i>{{ __('Not selling') }}</h5>
                    <small class="text-muted d-block mb-3">{{ $counts['idle'] > 0 ? __(':amount is tied up in items without a sale for :days days', ['amount' => $format->whole($idleCost), 'days' => \App\Support\StockReport::IDLE_DAYS]) : __('In stock, without a sale for :days days', ['days' => \App\Support\StockReport::IDLE_DAYS]) }}</small>
                    @forelse($idle as $row)
                        <div class="list-line d-flex justify-content-between align-items-center gap-3 py-2" wire:key="idle-{{ $row['id'] }}" style="animation-delay: {{ $loop->index * 50 }}ms">
                            <span class="text-truncate"><span class="fw-medium" title="{{ $row['name'] }}">{{ $row['name'] }}</span><small class="text-muted d-block">{{ $row['last_sale'] ? __('Last sold :date', ['date' => $row['last_sale']->translatedFormat('j M Y')]) : __('Never sold') }}</small></span>
                            <span class="text-end text-nowrap"><span class="fw-semibold num">{{ $format->whole($row['cost']) }}</span><small class="text-muted d-block">{{ __(':count left', ['count' => $quantity($row['stock'])]) }}</small></span>
                        </div>
                    @empty
                        <p class="text-muted mb-0"><i class="ti ti-circle-check text-success me-1"></i>{{ __('No stock is standing still.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Batches near their expiry date; only for items tracked by batch --}}
        @if($expiring->isNotEmpty())
            <div class="col-md-6 col-xl-4">
                <div class="card shadow-sm h-100" style="animation-delay: 500ms">
                    <div class="card-body d-flex flex-column">
                        <h5 class="mb-1"><i class="ti ti-calendar-exclamation text-danger me-1"></i>{{ __('Expiring soon') }}</h5>
                        <small class="text-muted d-block mb-3">{{ trans_choice(':count batch expires within 90 days or has expired|:count batches expire within 90 days or have expired', $expiring->count()) }}</small>
                        @foreach($expiring->take(5) as $batch)
                            <div class="list-line d-flex justify-content-between align-items-center gap-3 py-2" wire:key="batch-{{ $batch->id }}" style="animation-delay: {{ $loop->index * 50 }}ms">
                                <span class="text-truncate"><span class="fw-medium" title="{{ $batch->item?->name }}">{{ $batch->item?->name ?? __('Unknown') }}</span><small class="text-muted d-block">{{ $batch->batch_no }} · {{ __(':count left', ['count' => $quantity((float) $batch->quantity)]) }}</small></span>
                                <span class="text-end text-nowrap"><span class="fw-semibold num text-{{ $batch->days_left < 0 ? 'danger' : ($batch->days_left <= 30 ? 'warning-emphasis' : 'body') }}">{{ $batch->days_left < 0 ? __('Expired') : trans_choice(':count day|:count days', $batch->days_left, ['count' => $batch->days_left]) }}</span><small class="text-muted d-block">{{ $batch->expiry_date->translatedFormat('j M Y') }}</small></span>
                            </div>
                        @endforeach
                        @if($canOpenBatches)
                            <a class="small mt-auto pt-2" href="{{ route('owner.batches', ['business' => $business_id]) }}">{{ __('See all') }} <i class="ti ti-arrow-right"></i></a>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- The items --}}
    <div class="card shadow-sm" id="stock-table" style="animation-delay: 540ms; scroll-margin-top: 80px;">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <h5 class="mb-0">{{ __('Stock in detail') }}</h5>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <select class="form-select form-select-sm w-auto" wire:model.live="perPage" aria-label="{{ __('Rows per page') }}">
                        @foreach([10, 25, 50, 100] as $size)
                            <option value="{{ $size }}">{{ $size }}</option>
                        @endforeach
                    </select>
                    <x-print.button :title="__('Stock Report')" :business="$business_id" all :meta="[
                        'Date' => now()->translatedFormat('j M Y H:i'),
                        'View' => $tabs[$tab]['label'],
                        'Filters' => implode(' · ', $active),
                    ]" />
                </div>
            </div>

            <div class="tab-strip mb-3" role="tablist" aria-label="{{ __('View') }}">
                @foreach($tabs as $key => $item)
                    <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')" wire:key="tab-{{ $key }}">
                        <i class="ti {{ $item['icon'] }} me-1"></i>{{ $item['label'] }}<span class="count">{{ number_format($counts[$key]) }}</span>
                    </button>
                @endforeach
            </div>

            <div wire:loading.class="opacity-50" wire:target="setTab, sortTable, perPage, gotoPage, nextPage, previousPage" style="transition: opacity .15s;" data-print-area>
                @if($printing)
                    <h4 class="mb-2">{{ $tabs[$tab]['label'] }}</h4>
                @endif
                @if($rows->isEmpty())
                    <div class="text-center text-muted py-5"><i class="ti ti-circle-check text-success fs-1 d-block mb-2"></i>{{ __('No items in this list.') }}</div>
                @else
                <div class="table-responsive" wire:key="table-{{ $tab }}-{{ $slice }}">
                    <table class="table table-hover align-middle mb-0 breakdown">
                        @if($tab === 'category')
                            <thead>
                                <tr>
                                    <th style="width: 48px;">#</th>
                                    @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => __('Category')])
                                    @foreach(['items' => __('Items'), 'low' => __('Running low'), 'out' => __('Out of stock'), 'cost' => __('Cost value'), 'sale' => __('Selling value'), 'profit' => __('Profit')] as $field => $label)
                                        @include('livewire.owner.partials.sort-header', ['class' => 'text-end'])
                                    @endforeach
                                    <th class="d-none d-lg-table-cell" style="width: 14%" data-print-exclude></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $row)
                                    <tr wire:key="category-{{ $row['id'] }}" style="animation-delay: {{ min($loop->index, 14) * 25 }}ms">
                                        <td class="text-muted">{{ $rows->firstItem() + $loop->index }}</td>
                                        <td class="fw-medium">{{ $row['name'] }}</td>
                                        <td class="text-end num">{{ number_format($row['items']) }}</td>
                                        <td class="text-end num {{ $row['low'] > 0 ? '' : 'text-muted' }}">{{ $row['low'] ?: '–' }}</td>
                                        <td class="text-end num {{ $row['out'] > 0 ? 'text-danger' : 'text-muted' }}">{{ $row['out'] ?: '–' }}</td>
                                        <td class="text-end num">{{ $plain($row['cost']) }}</td>
                                        <td class="text-end num">{{ $plain($row['sale']) }}</td>
                                        <td class="text-end num fw-semibold {{ $row['profit'] < 0 ? 'text-danger' : '' }}">{{ $plain($row['profit']) }}</td>
                                        <td class="d-none d-lg-table-cell" data-print-exclude>
                                            <div class="d-flex align-items-center gap-2" aria-hidden="true"><div class="meter flex-grow-1"><span style="width: {{ min(100, max(0, $share($row['cost']))) }}%; background: var(--series-purchases)"></span></div><small class="text-muted num">{{ $share($row['cost']) }}%</small></div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td></td>
                                    <td>{{ __('Total') }}</td>
                                    <td class="text-end num">{{ number_format($tableTotals['items']) }}</td>
                                    <td class="text-end num">{{ number_format($counts['low']) }}</td>
                                    <td class="text-end num">{{ number_format($counts['out']) }}</td>
                                    <td class="text-end num">{{ $plain($tableTotals['cost']) }}</td>
                                    <td class="text-end num">{{ $plain($tableTotals['sale']) }}</td>
                                    <td class="text-end num">{{ $plain($tableTotals['profit']) }}</td>
                                    <td class="d-none d-lg-table-cell" data-print-exclude></td>
                                </tr>
                            </tfoot>
                        @else
                            <thead>
                                <tr>
                                    <th style="width: 48px;">#</th>
                                    @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => __('Product')])
                                    @foreach(['stock' => __('In stock'), 'days_left' => __('Lasts'), 'recent' => __('Sold'), 'cost_price' => __('Cost'), 'price' => __('Price'), 'cost' => __('Cost value'), 'sale' => __('Selling value'), 'profit' => __('Profit')] as $field => $label)
                                        @include('livewire.owner.partials.sort-header', ['class' => 'text-end'])
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $row)
                                    @php $state = $states[$row['status']]; @endphp
                                    <tr wire:key="item-{{ $row['id'] }}" style="animation-delay: {{ min($loop->index, 14) * 25 }}ms">
                                        <td class="text-muted">{{ $rows->firstItem() + $loop->index }}</td>
                                        <td class="product">
                                            <span class="fw-medium">{{ $row['name'] }}</span>
                                            <small class="text-muted d-block">@if($row['sku'])#{{ $row['sku'] }} · @endif{{ $row['category'] ?? __('Uncategorized') }}</small>
                                        </td>
                                        <td class="text-end">
                                            <span class="num fw-semibold {{ $row['stock'] < 0 ? 'text-danger' : '' }}">{{ $quantity($row['stock']) }}</span> <small class="text-muted">{{ $row['unit'] }}</small>
                                            <span class="d-block"><span class="badge bg-{{ $state['tone'] }}-subtle text-{{ $state['tone'] }}-emphasis">{{ $state['label'] }}</span></span>
                                        </td>
                                        <td class="text-end text-nowrap {{ $row['days_left'] === null ? 'text-muted' : '' }}">{{ $lasts($row['days_left']) }}</td>
                                        <td class="text-end num">{{ $quantity($row['recent']) }}<small class="text-muted d-block">{{ __(':count in all', ['count' => $quantity($row['sold'])]) }}</small></td>
                                        <td class="text-end num">{{ $plain($row['cost_price']) }}</td>
                                        <td class="text-end num {{ $row['below_cost'] ? 'text-danger fw-semibold' : '' }}">{{ $plain($row['price']) }}</td>
                                        <td class="text-end num">{{ $plain($row['cost']) }}</td>
                                        <td class="text-end num">{{ $plain($row['sale']) }}</td>
                                        <td class="text-end num fw-semibold {{ $row['profit'] < 0 ? 'text-danger' : '' }}">{{ $plain($row['profit']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td></td>
                                    <td colspan="6">{{ __('Total') }}</td>
                                    <td class="text-end num">{{ $plain($tableTotals['cost']) }}</td>
                                    <td class="text-end num">{{ $plain($tableTotals['sale']) }}</td>
                                    <td class="text-end num">{{ $plain($tableTotals['profit']) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
                <small class="text-muted d-block mt-2">
                    {{ __('Amounts in :currency.', ['currency' => $format->currency()]) }}
                    @if($tab !== 'category'){{ __('Sold and Lasts are worked out from the last :days days.', ['days' => \App\Support\StockReport::PACE_DAYS]) }}@endif
                </small>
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
