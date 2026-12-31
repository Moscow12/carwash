<div class="owner-dashboard owner-report">
    @include('livewire.owner.partials.dashboard-styles')
    @include('livewire.owner.reports.partials.styles')

    @if(! $business_id)
        <h3 class="mb-4">{{ __('Sales') }}</h3>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="ti ti-building-store display-5 text-muted d-block mb-3"></i>
                <h5>{{ __('No business yet') }}</h5>
            </div>
        </div>
    @else
    @php
        $money = $format->money(...);
        $dates = $format->dates(...);
        $oneDay = $from->isSameDay($to);
        $filtered = $filters['search'] || $filters['sale_status'] || $filters['payment_status'];
        // Changes with the filters, so the charts and numbers animate again
        $slice = md5(json_encode($filters));
        $loading = 'business_id, date_filter, start_date, end_date, search, sale_status, payment_status, filterPayment, resetFilters';
        $statuses = [
            'paid' => ['label' => __('Paid'), 'tone' => 'success'],
            'partial' => ['label' => __('Partial'), 'tone' => 'warning'],
            'unpaid' => ['label' => __('Unpaid'), 'tone' => 'danger'],
        ];
        $saleStatuses = [
            'completed' => ['label' => __('Completed'), 'tone' => 'success'],
            'pending' => ['label' => __('Pending'), 'tone' => 'warning'],
            'canceled' => ['label' => __('Canceled'), 'tone' => 'secondary'],
        ];
    @endphp

    {{-- Header and period --}}
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
        <div>
            <h3 class="mb-1">{{ __('Sales') }}</h3>
            <p class="text-muted mb-0">
                <i class="ti ti-calendar-event me-1"></i>{{ $dates($from, $to) }}
                <span wire:loading wire:target="{{ $loading }}" class="spinner-border spinner-border-sm text-primary ms-2" role="status" aria-label="{{ __('Loading...') }}"></span>
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if(count($businesses) > 1)
                <select wire:model.live="business_id" class="form-select w-auto" aria-label="{{ __('Business') }}">
                    <option value="all">{{ __('All Businesses') }}</option>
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
            <a href="{{ route('owner.posscreen') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i>{{ __('New Sale (POS)') }}</a>
        </div>
    </div>

    {{-- Flash messages --}}
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check me-2"></i>{{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div wire:loading.class="opacity-50" wire:target="{{ $loading }}" style="transition: opacity .15s;">

    {{-- Headline numbers --}}
    @php
        $versus = __('vs :dates', ['dates' => $dates($previousFrom, $previousTo)]);
        $cards = [
            ['key' => 'total', 'label' => __('Total Sales'), 'icon' => 'ti-cash', 'tone' => 'primary', 'note' => __('Without canceled sales')],
            ['key' => 'count', 'label' => __('Number of sales'), 'icon' => 'ti-receipt', 'tone' => 'info', 'note' => __('Average sale').': '.$money($totals['count'] > 0 ? $totals['total'] / $totals['count'] : 0)],
            ['key' => 'paid', 'label' => __('Paid Amount'), 'icon' => 'ti-circle-check', 'tone' => 'success', 'note' => __('Collected from customers')],
            ['key' => 'unpaid', 'label' => __('Unpaid Amount'), 'icon' => 'ti-clock', 'tone' => 'danger', 'note' => __('Customers still have to pay this')],
        ];
        if ($filters['sale_status'] === 'canceled') {
            $cards[0]['note'] = __('Canceled');
        }
    @endphp
    <div class="row g-3 mb-3">
        @foreach($cards as $card)
            <div class="col-6 col-xl-3" wire:key="kpi-{{ $card['key'] }}">
                @include('livewire.owner.reports.partials.kpi-card', $card + [
                    'value' => $totals[$card['key']],
                    'text' => $card['key'] === 'count' ? number_format($totals['count']) : $format->whole($totals[$card['key']]),
                    'affixes' => $card['key'] === 'count' ? ['', ''] : $format->affixes(),
                    'change' => $changes[$card['key']],
                    'good' => ($changes[$card['key']] >= 0) === ($card['key'] !== 'unpaid'),
                ])
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        {{-- Sales over time --}}
        <div class="col-xl-8">
            <div class="card shadow-sm h-100" style="animation-delay: 240ms">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                        <div>
                            <h5 class="mb-1">{{ $oneDay ? __('Sales by hour') : __('Sales over time') }}</h5>
                            <small class="text-muted">{{ $dates($from, $to) }}</small>
                        </div>
                        @if($totals['total'] > 0)
                            @php $best = $trend->sortByDesc('sales')->first(); @endphp
                            <div><small class="text-muted d-block">{{ __('Best') }}</small><span class="fw-semibold">{{ $best['label'] }} · {{ $money($best['sales']) }}</span></div>
                        @endif
                    </div>
                    @if($totals['total'] > 0)
                        @include('livewire.owner.reports.partials.line-chart', [
                            'label' => __('Sales over time. Use the left and right arrow keys to read each point.'),
                            'series' => ['sales' => ['label' => __('Sales'), 'colour' => 'var(--series-revenue)', 'area' => true]],
                        ])
                    @else
                        <div class="text-center text-muted py-5"><i class="ti ti-chart-line fs-1 d-block mb-2"></i>{{ __('No sales in this period.') }}</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- How far the sales are paid; a status filters the list --}}
        <div class="col-xl-4">
            <div class="card shadow-sm h-100" style="animation-delay: 300ms">
                <div class="card-body">
                    @php $allPayments = $payments->sum('total'); @endphp
                    <h5 class="mb-1">{{ __('Payment Status') }}</h5>
                    <small class="text-muted d-block mb-4">{{ __('Click a status to see only those sales') }}</small>
                    <div class="d-flex mb-3" style="height: 20px; gap: 2px;" aria-hidden="true">
                        @if($allPayments > 0)
                            @foreach($statuses as $key => $status)
                                @if($payments[$key]['total'] > 0)
                                    <span class="rounded-1 bg-{{ $status['tone'] }}" style="width: {{ round($payments[$key]['total'] / $allPayments * 100, 2) }}%; min-width: 3px;"></span>
                                @endif
                            @endforeach
                        @else
                            <span class="rounded-1 w-100" style="background: var(--ds-secondary-bg)"></span>
                        @endif
                    </div>
                    <div class="d-grid gap-2">
                        @foreach($statuses as $key => $status)
                            <button type="button" class="option-row" wire:key="payment-{{ $key }}" wire:click="filterPayment('{{ $key }}')" aria-pressed="{{ $payment_status === $key ? 'true' : 'false' }}">
                                <span class="rounded-1 flex-shrink-0 bg-{{ $status['tone'] }}" style="width: 10px; height: 10px;"></span>
                                <span class="flex-grow-1">
                                    <span class="d-block fw-medium">{{ $status['label'] }}</span>
                                    <small class="text-muted">{{ trans_choice(':count sale|:count sales', $payments[$key]['count'], ['count' => number_format($payments[$key]['count'])]) }}</small>
                                </span>
                                <span class="text-end">
                                    <span class="d-block num fw-semibold">{{ $money($payments[$key]['total']) }}</span>
                                    @if($payments[$key]['unpaid'] > 0 && $key === 'partial')
                                        <small class="text-danger">{{ __(':amount left to pay', ['amount' => $money($payments[$key]['unpaid'])]) }}</small>
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- The sales themselves --}}
    <div class="card shadow-sm" style="animation-delay: 360ms">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h5 class="mb-1">{{ __('All sales') }}</h5>
                    <small class="text-muted">{{ __('Amounts in :currency.', ['currency' => $format->currency()]) }}</small>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <input type="search" wire:model.live.debounce.300ms="search" class="form-control form-control-sm w-auto" style="min-width: 240px;" maxlength="100" placeholder="{{ __('Customer, phone, plate or invoice') }}" aria-label="{{ __('Search') }}">
                    <select wire:model.live="sale_status" class="form-select form-select-sm w-auto" aria-label="{{ __('Sale Status') }}">
                        <option value="">{{ __('All Status') }}</option>
                        @foreach($saleStatuses as $key => $status)
                            <option value="{{ $key }}">{{ $status['label'] }}</option>
                        @endforeach
                    </select>
                    <select class="form-select form-select-sm w-auto" wire:model.live="perPage" aria-label="{{ __('Rows per page') }}">
                        @foreach([10, 25, 50, 100] as $size)
                            <option value="{{ $size }}">{{ $size }}</option>
                        @endforeach
                    </select>
                    <a href="{{ route('owner.sales.print', array_filter($filters)) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary" title="{{ __('Opens a printable report of all sales matching these filters') }}">
                        <i class="ti ti-printer me-1"></i>{{ __('Print report') }}
                    </a>
                </div>
            </div>

            @if($filtered || $canceled > 0)
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3 small">
                    @if($filters['search'])
                        <button type="button" class="btn btn-sm btn-light rounded-pill" wire:key="chip-search" wire:click="$set('search', '')" title="{{ __('Remove') }}">“{{ $filters['search'] }}” <i class="ti ti-x ms-1"></i></button>
                    @endif
                    @if($filters['sale_status'])
                        <button type="button" class="btn btn-sm btn-light rounded-pill" wire:key="chip-sale" wire:click="$set('sale_status', '')" title="{{ __('Remove') }}">{{ $saleStatuses[$filters['sale_status']]['label'] }} <i class="ti ti-x ms-1"></i></button>
                    @endif
                    @if($filters['payment_status'])
                        <button type="button" class="btn btn-sm btn-light rounded-pill" wire:key="chip-payment" wire:click="$set('payment_status', '')" title="{{ __('Remove') }}">{{ $statuses[$filters['payment_status']]['label'] }} <i class="ti ti-x ms-1"></i></button>
                    @endif
                    @if($filtered)
                        <button type="button" class="btn btn-sm btn-link" wire:click="resetFilters">{{ __('Reset Filters') }}</button>
                    @endif
                    @if($canceled > 0)
                        <span class="text-muted">{{ trans_choice(':count canceled sale is not counted in the totals.|:count canceled sales are not counted in the totals.', $canceled) }}
                            <button type="button" class="btn btn-sm btn-link p-0 align-baseline" wire:click="$set('sale_status', 'canceled')">{{ __('Show') }}</button></span>
                    @endif
                </div>
            @endif

            <div wire:loading.class="opacity-50" wire:target="sortTable, perPage, gotoPage, nextPage, previousPage" style="transition: opacity .15s;">
                @if($rows->isEmpty())
                    <div class="text-center text-muted py-5"><i class="ti ti-receipt-off fs-1 d-block mb-2"></i>{{ __('No sales found for the selected filters') }}</div>
                @else
                <div class="table-responsive" wire:key="table-{{ $slice }}">
                    <table class="table table-hover align-middle mb-0 breakdown">
                        <thead>
                            <tr>
                                <th style="width: 48px;">#</th>
                                <th>{{ __('Invoice') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'date', 'label' => __('Date')])
                                <th>{{ __('Customer') }}</th>
                                <th>{{ __('Items') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'total', 'label' => __('Total'), 'class' => 'text-end'])
                                <th class="text-end">{{ __('Paid') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'unpaid', 'label' => __('Unpaid'), 'class' => 'text-end'])
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $sale)
                                @php
                                    $isCanceled = $sale->sale_status === 'canceled';
                                    $paid = min((float) $sale->total_amount, (float) $sale->payments_sum_amount); // without change given back
                                    $unpaid = (float) $sale->total_amount - $paid;
                                    $product = $sale->items->first()?->item?->name;
                                @endphp
                                <tr wire:key="sale-{{ $sale->id }}" class="{{ $isCanceled ? 'text-muted' : '' }}" style="animation-delay: {{ min($loop->index, 14) * 25 }}ms">
                                    <td class="text-muted">{{ $rows->firstItem() + $loop->index }}</td>
                                    <td class="text-nowrap">
                                        <button type="button" class="btn btn-link p-0 fw-medium" wire:click="viewSale('{{ $sale->id }}')" title="{{ __('View Details') }}">{{ $sale->invoice_number }}</button>
                                        @if($business_id === 'all')<small class="d-block text-muted">{{ $businesses[$sale->business_id] ?? '' }}</small>@endif
                                    </td>
                                    <td class="text-nowrap">{{ $sale->sale_date?->translatedFormat('j M Y') ?? '–' }} <small class="d-block text-muted">{{ $sale->sale_date?->format('H:i') }}</small></td>
                                    <td>
                                        @if($sale->customer)
                                            <span class="fw-medium">{{ $sale->customer->name }}</span>
                                            <small class="d-block text-muted text-nowrap">{{ $sale->customer->phone }}</small>
                                        @else
                                            <span class="text-muted">{{ __('Walk-in') }}</span>
                                        @endif
                                    </td>
                                    <td title="{{ $product }}">{{ \Illuminate\Support\Str::limit($product ?? __('Unknown'), 28) }}@if($sale->items_count > 1) <small class="text-muted text-nowrap">{{ __('+:count more', ['count' => $sale->items_count - 1]) }}</small>@endif</td>
                                    <td class="text-end num fw-semibold {{ $isCanceled ? 'text-decoration-line-through' : '' }}">{{ $format->plain((float) $sale->total_amount) }}</td>
                                    <td class="text-end num">{{ $format->plain($paid) }}</td>
                                    <td class="text-end num {{ $unpaid > 0 && ! $isCanceled ? 'text-danger fw-semibold' : 'text-muted' }}">{{ $unpaid > 0 && ! $isCanceled ? $format->plain($unpaid) : '–' }}</td>
                                    <td>
                                        {{-- Only what stands out: a completed sale needs no extra badge --}}
                                        @if($sale->sale_status !== 'completed')
                                            <span class="badge bg-{{ $sale->sale_status_badge_class }}-subtle text-{{ $sale->sale_status_badge_class }}">{{ __(ucfirst($sale->sale_status)) }}</span>
                                        @endif
                                        @unless($isCanceled)
                                            <span class="badge bg-{{ $sale->payment_status_badge_class }}-subtle text-{{ $sale->payment_status_badge_class }}">{{ __(ucfirst($sale->payment_status)) }}</span>
                                        @endunless
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            @if(! $isCanceled && in_array($sale->payment_status, ['unpaid', 'partial'], true))
                                                <button type="button" wire:click="openAddPaymentModal('{{ $sale->id }}')" class="btn btn-outline-success" title="{{ __('Add Payment') }}" aria-label="{{ __('Add Payment') }}"><i class="ti ti-cash"></i></button>
                                            @endif
                                            <button type="button" wire:click="viewSale('{{ $sale->id }}')" class="btn btn-outline-secondary" title="{{ __('View Details') }}" aria-label="{{ __('View Details') }}"><i class="ti ti-eye"></i></button>
                                            <button type="button" wire:click="showReceipt('{{ $sale->id }}')" class="btn btn-outline-secondary" title="{{ __('Print Receipt') }}" aria-label="{{ __('Print Receipt') }}"><i class="ti ti-printer"></i></button>
                                            @unless($isCanceled)
                                                <button type="button" wire:click="cancelSale('{{ $sale->id }}')" wire:confirm="{{ __('Are you sure you want to cancel this sale?') }}" class="btn btn-outline-danger" title="{{ __('Cancel Sale') }}" aria-label="{{ __('Cancel Sale') }}"><i class="ti ti-x"></i></button>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5">{{ __('Total') }} ({{ trans_choice(':count sale|:count sales', $totals['count'], ['count' => number_format($totals['count'])]) }})</td>
                                <td class="text-end num">{{ $format->plain($totals['total']) }}</td>
                                <td class="text-end num">{{ $format->plain($totals['paid']) }}</td>
                                <td class="text-end num {{ $totals['unpaid'] > 0 ? 'text-danger' : '' }}">{{ $format->plain($totals['unpaid']) }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                @if($rows->hasPages())
                    <div class="mt-3">{{ $rows->links() }}</div>
                @endif
                @endif
            </div>
        </div>
    </div>

    </div>

    <!-- Sale Details Modal -->
    @if($showDetailsModal && $selectedSale)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-receipt me-2"></i>
                            {{ __('Sale Details') }} - {{ $selectedSale['invoice_number'] ?? (__('INV').'-') . strtoupper(substr($selectedSale['id'], 0, 8)) }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeDetailsModal"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Sale Info -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>{{ __('Date') }}:</strong> {{ \Carbon\Carbon::parse($selectedSale['sale_date'])->translatedFormat('M d, Y H:i') }}</p>
                                <p class="mb-1"><strong>{{ __('Type') }}:</strong> {{ __(ucfirst($selectedSale['sale_type'] ?? '-')) }}</p>
                                <p class="mb-1"><strong>{{ __('Customer') }}:</strong> {{ $selectedSale['customer']['name'] ?? __('Walk-in Customer') }}</p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <p class="mb-1">
                                    <strong>{{ __('Sale Status') }}:</strong>
                                    <span class="badge bg-{{ $selectedSale['sale_status'] === 'completed' ? 'success' : ($selectedSale['sale_status'] === 'pending' ? 'warning' : 'danger') }}">
                                        {{ __(ucfirst($selectedSale['sale_status'])) }}
                                    </span>
                                </p>
                                <p class="mb-1">
                                    <strong>{{ __('Payment') }}:</strong>
                                    <span class="badge bg-{{ $selectedSale['payment_status'] === 'paid' ? 'success' : ($selectedSale['payment_status'] === 'partial' ? 'warning' : 'danger') }}">
                                        {{ __(ucfirst($selectedSale['payment_status'])) }}
                                    </span>
                                </p>
                            </div>
                        </div>

                        <!-- Payment Summary Cards -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="card bg-primary text-white border-0">
                                    <div class="card-body py-2">
                                        <div class="small opacity-75">{{ __('Total Amount') }}</div>
                                        <div class="fs-5 fw-bold">TZS {{ number_format($selectedSale['total_amount'], 2) }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-success text-white border-0">
                                    <div class="card-body py-2">
                                        <div class="small opacity-75">{{ __('Paid Amount') }}</div>
                                        <div class="fs-5 fw-bold">TZS {{ number_format($selectedSalePaidAmount, 2) }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-{{ $selectedSaleUnpaidAmount > 0 ? 'danger' : 'secondary' }} text-white border-0">
                                    <div class="card-body py-2">
                                        <div class="small opacity-75">{{ __('Unpaid Amount') }}</div>
                                        <div class="fs-5 fw-bold">TZS {{ number_format($selectedSaleUnpaidAmount, 2) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Items Table -->
                        <h6 class="mb-3"><i class="ti ti-package me-1"></i> {{ __('Items') }}</h6>
                        <div class="table-responsive mb-4">
                            <table class="table table-sm table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 50px;">{{ __('S/N') }}</th>
                                        <th>{{ __('Item') }}</th>
                                        <th>{{ __('Plate Number') }}</th>
                                        <th class="text-center">{{ __('Qty') }}</th>
                                        <th class="text-end">{{ __('Price') }}</th>
                                        <th class="text-end">{{ __('Discount') }}</th>
                                        <th class="text-end">{{ __('Total') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($selectedSaleItems as $item)
                                        <tr wire:key="sale-detail-item-{{ $loop->index }}">
                                            <td class="text-muted">{{ $loop->iteration }}</td>
                                            <td>{{ $item['item']['name'] ?? '-' }}@include('livewire.owner.partials.batch-lines', ['dispensed' => $item['dispensed'] ?? []])</td>
                                            <td>{{ $item['plate_number'] ?? '-' }}</td>
                                            <td class="text-center">{{ (float) $item['quantity'] }}</td>
                                            <td class="text-end">TZS {{ number_format($item['price']) }}</td>
                                            <td class="text-end">TZS {{ number_format($item['discount'] ?? 0) }}</td>
                                            <td class="text-end fw-bold">TZS {{ number_format(($item['price'] * $item['quantity']) - ($item['discount'] ?? 0)) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="6" class="text-end fw-bold">{{ __('Total Amount') }}:</td>
                                        <td class="text-end fw-bold text-primary">TZS {{ number_format($selectedSale['total_amount']) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- Payment History -->
                        <h6 class="mb-3"><i class="ti ti-cash me-1"></i> {{ __('Payment History') }}</h6>
                        @if(count($selectedSalePayments) > 0)
                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>{{ __('Date') }}</th>
                                            <th>{{ __('Payment Method') }}</th>
                                            <th class="text-end">{{ __('Amount') }}</th>
                                            <th>{{ __('Note') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($selectedSalePayments as $payment)
                                            <tr>
                                                <td>{{ \Carbon\Carbon::parse($payment['payment_date'])->translatedFormat('M d, Y') }}</td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        {{ $payment['payment_method']['name'] ?? __('N/A') }}
                                                    </span>
                                                </td>
                                                <td class="text-end text-success fw-bold">TZS {{ number_format($payment['amount'], 2) }}</td>
                                                <td>{{ $payment['notes'] ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <td colspan="2" class="text-end fw-bold">{{ __('Total Paid') }}:</td>
                                            <td class="text-end fw-bold text-success">TZS {{ number_format($selectedSalePaidAmount, 2) }}</td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-warning mb-3">
                                <i class="ti ti-alert-circle me-2"></i>
                                {{ __('No payments recorded yet.') }}
                            </div>
                        @endif

                        @if($selectedSale['notes'])
                            <div class="mt-3">
                                <strong>{{ __('Notes') }}:</strong>
                                <p class="text-muted mb-0">{{ $selectedSale['notes'] }}</p>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        @if($selectedSaleUnpaidAmount > 0 && $selectedSale['sale_status'] !== 'canceled')
                            <button type="button" class="btn btn-success" wire:click="openAddPaymentModal('{{ $selectedSale['id'] }}')">
                                <i class="ti ti-cash me-1"></i> {{ __('Add Payment') }}
                            </button>
                        @endif
                        <button type="button" class="btn btn-secondary" wire:click="closeDetailsModal">{{ __('Close') }}</button>
                        <a href="{{ route('owner.sales.invoice', $selectedSale['id']) }}" target="_blank" rel="noopener" class="btn btn-primary">
                            <i class="ti ti-printer me-1"></i> {{ __('Print Invoice') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Add Payment Modal -->
    @if($showPaymentModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.6); z-index: 1060;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title">
                            <i class="ti ti-cash me-2"></i> {{ __('Add Payment') }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="closePaymentModal"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Payment Rows -->
                        <div class="payment-rows mb-3">
                            @foreach($paymentRows as $index => $row)
                            <div class="card mb-2 border" wire:key="add-payment-row-{{ $index }}">
                                <div class="card-body p-3">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-5">
                                            <label class="form-label small mb-1">{{ __('Amount') }} <span class="text-danger">*</span></label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text">TSh</span>
                                                <input type="number"
                                                       wire:model.live="paymentRows.{{ $index }}.amount"
                                                       class="form-control text-end"
                                                       placeholder="0.00"
                                                       min="0"
                                                       step="0.01"
                                                       inputmode="decimal">
                                            </div>
                                        </div>
                                        <div class="col-5">
                                            <label class="form-label small mb-1">{{ __('Method') }} <span class="text-danger">*</span></label>
                                            <select wire:model="paymentRows.{{ $index }}.payment_method_id" class="form-select form-select-sm">
                                                <option value="">{{ __('Select') }}</option>
                                                @foreach($availablePaymentMethods as $method)
                                                    <option value="{{ $method['id'] }}">{{ $method['name'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-2">
                                            @if(count($paymentRows) > 1)
                                            <button wire:click="removePaymentRow({{ $index }})"
                                                    class="btn btn-outline-danger btn-sm w-100"
                                                    title="{{ __('Remove') }}">
                                                <i class="ti ti-x"></i>
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <input type="text"
                                               wire:model="paymentRows.{{ $index }}.note"
                                               class="form-control form-control-sm"
                                               placeholder="{{ __('Note (optional)') }}">
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <!-- Add Row Button -->
                        <button wire:click="addPaymentRow" class="btn btn-outline-primary w-100 mb-3">
                            <i class="ti ti-plus me-1"></i> {{ __('Add Another Payment') }}
                        </button>

                        <!-- Payment Total -->
                        <div class="card bg-light">
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between">
                                    <span>{{ __('Payment Total') }}:</span>
                                    <span class="fw-bold text-success">TZS {{ number_format($this->paymentTotal, 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closePaymentModal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-success" wire:click="processPayment" {{ $this->paymentTotal <= 0 ? 'disabled' : '' }}>
                            <span wire:loading.remove wire:target="processPayment">
                                <i class="ti ti-check me-1"></i> {{ __('Save Payment') }}
                            </span>
                            <span wire:loading wire:target="processPayment">
                                <span class="spinner-border spinner-border-sm me-1"></span> {{ __('Processing...') }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Receipt Modal for Thermal Printer -->
    @if($showReceiptModal && $receiptSale)
    <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5); z-index: 1100;">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 py-2">
                    <h6 class="modal-title"><i class="ti ti-receipt me-2"></i> {{ __('Receipt') }}</h6>
                    <button type="button" class="btn-close" wire:click="closeReceiptModal"></button>
                </div>
                <div class="modal-body p-0">
                    <!-- Receipt Preview -->
                    <div id="receiptContent" class="receipt-thermal">
                        <!-- Header with Logo -->
                        <div class="receipt-header">
                            @php
                                $showLogo = ($receiptBusinessSettings['show_logo_on_receipt'] ?? false) && ($receiptBusinessInfo['logo'] ?? false);
                                $logoUrl = $receiptBusinessInfo['logo'] ?? null;
                            @endphp
                            @if($showLogo && $logoUrl)
                                <img src="{{ asset('storage/' . $logoUrl) }}" alt="{{ __('Logo') }}" class="receipt-logo" style="max-width: 120px; max-height: 60px; margin-bottom: 5px;">
                            @endif
                            <div class="shop-name">{{ $receiptBusinessSettings['business_name'] ?? $receiptBusinessInfo['name'] ?? __('SHOP NAME') }}</div>
                            <div class="shop-address">{{ $receiptBusinessSettings['business_address'] ?? $receiptBusinessInfo['address'] ?? '' }}</div>
                            <div class="shop-contact">
                                @if($receiptBusinessSettings['business_phone'] ?? $receiptBusinessInfo['phone'] ?? false)
                                    {{ __('Mobile') }}: {{ $receiptBusinessSettings['business_phone'] ?? $receiptBusinessInfo['phone'] }}
                                @endif
                            </div>
                        </div>

                        <!-- Custom Receipt Header -->
                        @if($receiptBusinessSettings['receipt_header'] ?? false)
                        <div class="receipt-custom-header">
                            {!! nl2br(e($receiptBusinessSettings['receipt_header'])) !!}
                        </div>
                        @endif

                        <div class="receipt-divider">================================</div>

                        <!-- Invoice Info -->
                        <div class="receipt-info">
                            <div class="receipt-row">
                                <span>{{ __('Invoice') }}:</span>
                                <span>{{ __('INV') }}-{{ strtoupper(substr($receiptSale['id'], 0, 8)) }}</span>
                            </div>
                            <div class="receipt-row">
                                <span>{{ __('Date') }}:</span>
                                <span>{{ \Carbon\Carbon::parse($receiptSale['sale_date'])->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="receipt-row">
                                <span>{{ __('Customer') }}:</span>
                                <span>{{ $receiptSale['customer']['name'] ?? __('Walk-In') }}</span>
                            </div>
                            <div class="receipt-row">
                                <span>{{ __('Served by') }}:</span>
                                <span>{{ $receiptSale['user']['name'] ?? __('N/A') }}</span>
                            </div>
                        </div>

                        <div class="receipt-divider">================================</div>

                        <!-- Items Header -->
                        <div class="receipt-items-header">
                            <span class="item-name">{{ __('ITEM') }}</span>
                            <span class="item-qty">{{ __('QTY') }}</span>
                            <span class="item-price">{{ __('PRICE') }}</span>
                            <span class="item-total">{{ __('TOTAL') }}</span>
                        </div>
                        <div class="receipt-divider-thin">--------------------------------</div>

                        <!-- Items -->
                        <div class="receipt-items">
                            @foreach($receiptSaleItems as $item)
                            @php
                                $itemQty = $item['quantity'] ?? 1;
                                $itemPrice = (float) ($item['price'] ?? 0);
                                $itemTotal = $itemPrice * $itemQty;
                            @endphp
                            <div class="receipt-item">
                                <div class="item-name-full">{{ $item['item']['name'] ?? __('Item') }}@include('livewire.owner.partials.batch-lines', ['dispensed' => $item['dispensed'] ?? []])</div>
                                <div class="item-details">
                                    <span class="item-qty">{{ (float) $itemQty }}</span>
                                    <span class="item-price">{{ number_format($itemPrice, 0) }}</span>
                                    <span class="item-total">{{ number_format($itemTotal, 0) }}</span>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <div class="receipt-divider">================================</div>

                        <!-- Totals -->
                        <div class="receipt-totals">
                            @php
                                $subtotal = collect($receiptSaleItems)->sum(function($item) {
                                    $qty = $item['quantity'] ?? 1;
                                    $price = (float) ($item['price'] ?? 0);
                                    return $price * $qty;
                                });
                                $discount = (float) ($receiptSale['discount_amount'] ?? 0);
                                $totalPaid = collect($receiptSalePayments)->sum('amount');
                            @endphp
                            <div class="receipt-row">
                                <span>{{ __('Subtotal') }}:</span>
                                <span>TZS {{ number_format($subtotal, 0) }}</span>
                            </div>
                            @if($discount > 0)
                            <div class="receipt-row">
                                <span>{{ __('Discount') }}:</span>
                                <span>-TZS {{ number_format($discount, 0) }}</span>
                            </div>
                            @endif
                            <div class="receipt-row receipt-total">
                                <span>{{ __('TOTAL') }}:</span>
                                <span>TZS {{ number_format($receiptSale['total_amount'], 0) }}</span>
                            </div>
                        </div>

                        <!-- Payments -->
                        @if(count($receiptSalePayments) > 0)
                        <div class="receipt-divider-thin">--------------------------------</div>
                        <div class="receipt-payments">
                            @foreach($receiptSalePayments as $payment)
                            <div class="receipt-row">
                                <span>{{ $payment['payment_method']['name'] ?? __('Payment') }}:</span>
                                <span>TZS {{ number_format($payment['amount'], 0) }}</span>
                            </div>
                            @endforeach
                        </div>
                        @endif

                        @php
                            $balance = (float) $receiptSale['total_amount'] - $totalPaid;
                        @endphp
                        @if($balance > 0)
                        <div class="receipt-row receipt-balance">
                            <span>{{ __('BALANCE') }}:</span>
                            <span>TZS {{ number_format($balance, 0) }}</span>
                        </div>
                        @elseif($totalPaid > $receiptSale['total_amount'])
                        <div class="receipt-row receipt-change">
                            <span>{{ __('CHANGE') }}:</span>
                            <span>TZS {{ number_format($totalPaid - $receiptSale['total_amount'], 0) }}</span>
                        </div>
                        @endif

                        <div class="receipt-divider">================================</div>

                        <!-- Footer -->
                        <div class="receipt-footer">
                            @if($receiptBusinessSettings['receipt_footer'] ?? false)
                                <div class="custom-footer">{!! nl2br(e($receiptBusinessSettings['receipt_footer'])) !!}</div>
                            @else
                                <div>{{ __('Thank you for your business!') }}</div>
                                <div class="small">{{ __('Please visit again') }}</div>
                            @endif
                            <div class="receipt-powered-by">{{ __('Powered by Tech Scales Co. Ltd') }}</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 py-2">
                    <button type="button" class="btn btn-secondary btn-sm" wire:click="closeReceiptModal">
                        <i class="ti ti-x me-1"></i> {{ __('Close') }}
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="printThermalReceipt()">
                        <i class="ti ti-printer me-1"></i> {{ __('Print') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    @endif

    <!-- Receipt Styles -->
    <style>
        .receipt-thermal {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            width: 280px;
            max-width: 100%;
            margin: 0 auto;
            padding: 10px;
            background: #fff;
            line-height: 1.3;
        }
        .receipt-header {
            text-align: center;
            margin-bottom: 5px;
        }
        .receipt-logo {
            max-width: 120px;
            max-height: 60px;
            margin-bottom: 5px;
        }
        .receipt-header .shop-name {
            font-weight: bold;
            font-size: 14px;
            text-transform: uppercase;
        }
        .receipt-header .shop-address,
        .receipt-header .shop-contact {
            font-size: 11px;
        }
        .receipt-custom-header {
            text-align: center;
            font-size: 10px;
            margin: 5px 0;
            font-style: italic;
        }
        .receipt-divider {
            text-align: center;
            letter-spacing: -1px;
            margin: 5px 0;
        }
        .receipt-divider-thin {
            text-align: center;
            letter-spacing: -1px;
            margin: 3px 0;
            opacity: 0.6;
        }
        .receipt-info .receipt-row {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
        }
        .receipt-items-header {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            font-size: 10px;
        }
        .receipt-items-header .item-name { flex: 2; }
        .receipt-items-header .item-qty { flex: 0.5; text-align: right; }
        .receipt-items-header .item-price { flex: 1; text-align: right; }
        .receipt-items-header .item-total { flex: 1; text-align: right; }
        .receipt-item {
            margin-bottom: 3px;
        }
        .receipt-item .item-name-full {
            font-size: 11px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .receipt-item .item-details {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            font-size: 11px;
        }
        .receipt-item .item-details .item-qty { width: 30px; text-align: right; }
        .receipt-item .item-details .item-price { width: 60px; text-align: right; }
        .receipt-item .item-details .item-total { width: 70px; text-align: right; }
        .receipt-totals .receipt-row,
        .receipt-payments .receipt-row {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
        }
        .receipt-total {
            font-weight: bold;
            font-size: 13px !important;
        }
        .receipt-balance {
            font-weight: bold;
            color: #dc3545;
        }
        .receipt-change {
            font-weight: bold;
            color: #198754;
        }
        .receipt-footer {
            text-align: center;
            margin-top: 10px;
            font-size: 11px;
        }
        .receipt-powered-by {
            margin-top: 8px;
            padding-top: 4px;
            border-top: 1px dashed #000;
            font-size: 9px;
            text-align: center;
            color: #555;
        }
        @media print {
            body * { visibility: hidden; }
            #printableReceipt, #printableReceipt * { visibility: visible; }
            #printableReceipt {
                position: absolute;
                left: 0;
                top: 0;
                width: 80mm;
            }
        }
    </style>

    <script>
        function printThermalReceipt() {
            var content = document.getElementById('receiptContent').innerHTML;
            var printWindow = window.open('', '_blank', 'width=320,height=600');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Receipt</title>
                    <style>
                        @page { size: 80mm auto; margin: 0; }
                        * { margin: 0; padding: 0; box-sizing: border-box; }
                        html, body { width: 100%; height: 100%; }
                        body {
                            font-family: 'Courier New', Courier, monospace;
                            font-size: 12px;
                            background: #fff;
                            display: flex;
                            justify-content: center;
                            line-height: 1.3;
                        }
                        .receipt-wrapper {
                            width: 80mm;
                            padding: 5mm;
                        }
                        .receipt-header { text-align: center; margin-bottom: 5px; }
                        .receipt-logo { max-width: 120px; max-height: 60px; margin-bottom: 5px; }
                        .receipt-header .shop-name { font-weight: bold; font-size: 14px; text-transform: uppercase; }
                        .receipt-header .shop-address, .receipt-header .shop-contact { font-size: 11px; }
                        .receipt-custom-header { text-align: center; font-size: 10px; margin: 5px 0; font-style: italic; }
                        .receipt-divider { text-align: center; letter-spacing: -1px; margin: 5px 0; }
                        .receipt-divider-thin { text-align: center; letter-spacing: -1px; margin: 3px 0; opacity: 0.6; }
                        .receipt-info .receipt-row { display: flex; justify-content: space-between; font-size: 11px; }
                        .receipt-items-header { display: flex; justify-content: space-between; font-weight: bold; font-size: 10px; }
                        .receipt-items-header .item-name { flex: 2; }
                        .receipt-items-header .item-qty { flex: 0.5; text-align: right; }
                        .receipt-items-header .item-price { flex: 1; text-align: right; }
                        .receipt-items-header .item-total { flex: 1; text-align: right; }
                        .receipt-item { margin-bottom: 3px; }
                        .receipt-item .item-name-full { font-size: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                        .receipt-item .item-details { display: flex; justify-content: flex-end; gap: 10px; font-size: 11px; }
                        .receipt-item .item-details .item-qty { width: 30px; text-align: right; }
                        .receipt-item .item-details .item-price { width: 60px; text-align: right; }
                        .receipt-item .item-details .item-total { width: 70px; text-align: right; }
                        .receipt-totals .receipt-row, .receipt-payments .receipt-row { display: flex; justify-content: space-between; font-size: 11px; }
                        .receipt-total { font-weight: bold; font-size: 13px !important; }
                        .receipt-balance { font-weight: bold; }
                        .receipt-change { font-weight: bold; }
                        .receipt-footer { text-align: center; margin-top: 10px; font-size: 11px; }
                        .receipt-powered-by { margin-top: 8px; padding-top: 4px; border-top: 1px dashed #000; font-size: 9px; text-align: center; color: #555; }
                    </style>
                <\/head>
                <body>
                    <div class="receipt-wrapper">
                        ${content}
                    </div>
                    <script>
                        window.onload = function() {
                            window.print();
                            setTimeout(function() { window.close(); }, 500);
                        };
                    <\/script>
                <\/body>
                <\/html>
            `);
            printWindow.document.close();
        }

    </script>
</div>
