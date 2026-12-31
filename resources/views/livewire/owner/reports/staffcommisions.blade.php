<div class="owner-dashboard owner-report commission-report">
    @include('livewire.owner.partials.dashboard-styles')
    @include('livewire.owner.reports.partials.styles')

    @if(! $business_id)
        <h3 class="mb-4">{{ __('Staff Commissions Report') }}</h3>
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
        $hasSales = $totals['services'] > 0;
        $share = fn (float $amount) => $totals['commission'] > 0 ? round($amount / $totals['commission'] * 100, 1) : 0;
        $staffName = $staff_id ? $staffList[$staff_id] : null;
        // How a staff member is paid, in words
        $paidBy = fn (array $row) => match (true) {
            $row['rate'] !== null && $row['percentage'] => __(':rate% of sales', ['rate' => $quantity($row['rate'])]),
            $row['rate'] !== null => __(':amount per item sold', ['amount' => $money($row['rate'])]),
            $row['pay'] === 'salary' => __('Salary'),
            $row['pay'] === 'hourly' => __('Hourly Rate'),
            default => __('Product commission'),
        };
        // Changes with the filters, so the charts and numbers animate again for each new slice
        $slice = md5(json_encode([$business_id, $from->toDateString(), $to->toDateString(), $staff_id]));
        $filters = 'business_id, date_filter, start_date, end_date, staff_id, showStaff';
    @endphp

    {{-- Header, period and staff member --}}
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
        <div>
            <h3 class="mb-1">{{ __('Staff Commissions Report') }}</h3>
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
            <select wire:model.live="staff_id" class="form-select w-auto" aria-label="{{ __('Staff') }}">
                <option value="">{{ __('All staff') }}</option>
                @foreach($staffList as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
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

    @if($staffName)
        <div class="mb-3">
            <button type="button" class="btn btn-sm btn-light rounded-pill" wire:click="$set('staff_id', '')" title="{{ __('Remove') }}">{{ $staffName }} <i class="ti ti-x ms-1"></i></button>
        </div>
    @endif

    <div wire:loading.class="opacity-50" wire:target="{{ $filters }}" style="transition: opacity .15s;">

    @if($withoutStaff > 0 || $tooHigh->isNotEmpty())
        <div class="alert alert-warning" data-print-area wire:key="notes-{{ $slice }}">
            @if($tooHigh->isNotEmpty())
                <div><i class="ti ti-alert-triangle me-1"></i>{{ __('The commission rate is above 100% for: :names. Correct it on the staff page.', ['names' => $tooHigh->implode(', ')]) }}</div>
            @endif
            @if($withoutStaff > 0)
                <div><i class="ti ti-alert-triangle me-1"></i>{{ trans_choice(':count item was sold without naming a staff member, so nobody earns on it.|:count items were sold without naming a staff member, so nobody earns on them.', $withoutStaff) }}</div>
            @endif
        </div>
    @endif

    {{-- Headline numbers --}}
    @php
        $versus = __('vs :dates', ['dates' => $dates($previousFrom, $previousTo)]);
        $cards = [
            ['key' => 'commission', 'label' => __('Commission earned'), 'icon' => 'ti-coins', 'tone' => 'primary', 'text' => $format->whole($totals['commission']), 'affixes' => $format->affixes(), 'note' => __(':share of what they sold', ['share' => $format->percent($totals['share'])])],
            ['key' => 'amount', 'label' => __('Sold by staff'), 'icon' => 'ti-cash', 'tone' => 'success', 'text' => $format->whole($totals['amount']), 'affixes' => $format->affixes(), 'note' => __('After discounts')],
            ['key' => 'services', 'label' => __('Items and services sold'), 'icon' => 'ti-package', 'tone' => 'info', 'text' => number_format($totals['services']), 'affixes' => ['', ''], 'note' => __('Lines on completed sales')],
            ['key' => 'sellers', 'label' => __('Staff who sold'), 'icon' => 'ti-users', 'tone' => 'warning', 'text' => number_format($totals['sellers']), 'affixes' => ['', ''], 'note' => __('of :count staff', ['count' => number_format($staffCount)])],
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
        <div class="card shadow-sm mb-4" wire:key="empty-{{ $slice }}">
            <div class="card-body text-center py-5">
                <i class="ti ti-coin-off display-5 text-muted d-block mb-3"></i>
                <h5>{{ $staffCount === 0 ? __('No staff found') : __('No staff sales in this period.') }}</h5>
                <p class="text-muted mb-3">{{ $staffCount === 0 ? __('Add staff members to see their commission report') : __('Commission counts when a staff member is chosen on the sale.') }}</p>
                @if($staffCount > 0 && $date_filter !== 'this_year')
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
                    @php $best = $trend->sortByDesc('commission')->first(); @endphp
                    <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
                        <div>
                            <h5 class="mb-1">{{ __('Commission over time') }}</h5>
                            <small class="text-muted">{{ $dates($from, $to) }}</small>
                        </div>
                        @if($best && $best['commission'] > 0)
                            <div class="text-sm-end"><small class="text-muted d-block">{{ __('Best') }}</small><span class="fw-semibold">{{ $best['label'] }} · {{ $format->whole($best['commission']) }}</span></div>
                        @endif
                    </div>
                    @if($trend->isNotEmpty())
                        @include('livewire.owner.reports.partials.line-chart', [
                            'label' => __('Commission over time. Use the left and right arrow keys to read each point.'),
                            'series' => ['commission' => ['label' => __('Commission'), 'colour' => 'var(--series-revenue)', 'area' => true]],
                        ])
                    @endif
                </div>
            </div>
        </div>

        {{-- What it is based on --}}
        <div class="col-xl-4">
            <div class="card shadow-sm h-100" style="animation-delay: 260ms">
                <div class="card-body">
                    <h5 class="mb-1">{{ __('How it is earned') }}</h5>
                    <small class="text-muted d-block mb-4">{{ __('Staff paid by commission earn their own rate, or the commission of the product when they have none. Salaried and hourly staff earn no commission.') }}</small>
                    @php
                        $parts = [
                            'own_rate' => ['label' => __('Own rate'), 'colour' => 'var(--series-purchases)'],
                            'product' => ['label' => __('Product commission'), 'colour' => 'var(--series-profit)'],
                        ];
                    @endphp
                    @if($totals['commission'] > 0)
                        <div class="split-bar mb-4" wire:key="split-{{ $slice }}" aria-hidden="true">
                            @foreach($parts as $key => $part)
                                @if($totals[$key] > 0)
                                    <span style="flex: {{ $share($totals[$key]) }} 1 0; background: {{ $part['colour'] }}; {{ $share($totals[$key]) < 18 ? 'padding: 0;' : '' }}">{{ $share($totals[$key]) >= 18 ? $share($totals[$key]).'%' : '' }}</span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    @foreach($parts as $key => $part)
                        <div class="d-flex align-items-center gap-2 py-2" wire:key="part-{{ $key }}">
                            <span class="legend-swatch flex-shrink-0" style="background: {{ $part['colour'] }}"></span>
                            <span class="flex-grow-1">{{ $part['label'] }} <small class="text-muted">{{ $share($totals[$key]) }}%</small></span>
                            <span class="num fw-semibold">{{ $money($totals[$key]) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Who and what earned most --}}
        @foreach([
            ['key' => 'staff', 'title' => __('Top earners'), 'rows' => $topStaff, 'colour' => 'var(--series-revenue)'],
            ['key' => 'product', 'title' => __('Products that earn the most commission'), 'rows' => $topProducts, 'colour' => 'var(--series-purchases)'],
        ] as $list)
            <div class="col-md-6" wire:key="top-{{ $list['key'] }}">
                <div class="card shadow-sm h-100" style="animation-delay: {{ 320 + $loop->index * 60 }}ms">
                    <div class="card-body">
                        <h5 class="mb-4">{{ $list['title'] }}</h5>
                        @php $most = max(1, (float) $list['rows']->max('commission')); @endphp
                        <div wire:key="top-{{ $list['key'] }}-{{ $slice }}">
                            @forelse($list['rows'] as $row)
                                <div class="rank-row mb-3" wire:key="top-{{ $list['key'] }}-{{ $row['key'] }}" style="animation-delay: {{ $loop->index * 60 }}ms">
                                    <div class="d-flex justify-content-between gap-3 mb-1">
                                        <span class="text-truncate"><span class="text-muted me-2 num">{{ $loop->iteration }}</span><span class="fw-medium">{{ $row['name'] }}</span></span>
                                        <span class="num fw-semibold">{{ $format->whole($row['commission']) }}</span>
                                    </div>
                                    <div class="rank-bar" style="width: {{ round($row['commission'] / $most * 100, 1) }}%; background: {{ $list['colour'] }}" aria-hidden="true"></div>
                                    <small class="text-muted">{{ __('from :amount in sales', ['amount' => $format->whole($row['amount'])]) }}</small>
                                </div>
                            @empty
                                <p class="text-muted mb-0">{{ __('No commission in this period.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @endif

    @if($staffCount > 0)
    <div class="card shadow-sm" style="animation-delay: 440ms">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <h5 class="mb-0">{{ __('Commission in detail') }}</h5>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <select class="form-select form-select-sm w-auto" wire:model.live="perPage" aria-label="{{ __('Rows per page') }}">
                        @foreach([10, 25, 50, 100] as $size)
                            <option value="{{ $size }}">{{ $size }}</option>
                        @endforeach
                    </select>
                    <x-print.button :title="__('Staff Commissions')" :business="$business_id" all :meta="[
                        'Period' => $periods[$date_filter].' ('.$dates($from, $to).')',
                        'View' => $tabs[$tab]['label'],
                        'Staff' => $staffName ?? __('All staff'),
                    ]" />
                </div>
            </div>

            <div class="tab-strip mb-3" role="tablist" aria-label="{{ __('View') }}">
                @foreach($tabs as $key => $item)
                    <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')" wire:key="tab-{{ $key }}">
                        <i class="ti {{ $item['icon'] }} me-1"></i>{{ $item['label'] }}
                    </button>
                @endforeach
            </div>

            <div wire:loading.class="opacity-50" wire:target="setTab, sortTable, perPage, gotoPage, nextPage, previousPage" style="transition: opacity .15s;" data-print-area>
                @if($printing)
                    <h4 class="mb-2">{{ $tabs[$tab]['label'] }}</h4>
                @endif
                @if($rows->isEmpty())
                    <p class="text-center text-muted py-4 mb-0">{{ __('No staff sales in this period.') }}</p>
                @else
                <div class="table-responsive" wire:key="table-{{ $tab }}-{{ $slice }}">
                    <table class="table table-hover align-middle mb-0 breakdown">
                        @if($tab === 'detailed')
                            <thead>
                                <tr>
                                    <th style="width: 48px;">#</th>
                                    @include('livewire.owner.partials.sort-header', ['field' => 'date', 'label' => __('Date')])
                                    @include('livewire.owner.partials.sort-header', ['field' => 'staff', 'label' => __('Staff')])
                                    @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => __('Product')])
                                    <th>{{ __('Plate No.') }}</th>
                                    <th class="text-end">{{ __('Quantity') }}</th>
                                    @include('livewire.owner.partials.sort-header', ['field' => 'amount', 'label' => __('Sales'), 'class' => 'text-end'])
                                    @include('livewire.owner.partials.sort-header', ['field' => 'commission', 'label' => __('Commission'), 'class' => 'text-end'])
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $row)
                                    @php $soldAt = \Illuminate\Support\Carbon::parse($row->sale_date); @endphp
                                    <tr wire:key="line-{{ $row->id }}" style="animation-delay: {{ min($loop->index, 14) * 25 }}ms">
                                        <td class="text-muted">{{ $rows->firstItem() + $loop->index }}</td>
                                        <td class="text-nowrap">{{ $soldAt->translatedFormat('j M Y') }} <small class="text-muted">{{ $soldAt->format('H:i') }}</small></td>
                                        <td>{{ $row->staff_name }}</td>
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
                                        <td>{{ $row->plate_number ?: '–' }}</td>
                                        <td class="text-end num">{{ $quantity((float) $row->quantity) }}</td>
                                        <td class="text-end num">{{ $money((float) $row->amount) }}</td>
                                        <td class="text-end num fw-semibold">{{ $money((float) $row->commission) }}<small class="text-muted fw-normal d-block">{{ ['rate' => __('Own rate'), 'product' => __('Product commission'), 'none' => __('Not paid by commission')][$row->basis] }}</small></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td></td>
                                    <td colspan="5">{{ __('Total') }}</td>
                                    <td class="text-end num">{{ $money($totals['amount']) }}</td>
                                    <td class="text-end num">{{ $money($totals['commission']) }}</td>
                                </tr>
                            </tfoot>
                        @else
                            <thead>
                                <tr>
                                    <th style="width: 48px;">#</th>
                                    @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => $tabs[$tab]['column']])
                                    @if($tab === 'staff')<th>{{ __('Paid by') }}</th>@endif
                                    @foreach(['services' => __('Items sold'), 'amount' => __('Sales'), 'commission' => __('Commission'), 'share' => __('% of sales')] as $field => $label)
                                        @include('livewire.owner.partials.sort-header', ['class' => 'text-end'])
                                    @endforeach
                                    <th class="d-none d-lg-table-cell" style="width: 14%" data-print-exclude></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $row)
                                    <tr wire:key="group-{{ $tab }}-{{ $row['key'] }}" style="animation-delay: {{ min($loop->index, 14) * 25 }}ms">
                                        <td class="text-muted">{{ $rows->firstItem() + $loop->index }}</td>
                                        <td>
                                            @if($tab === 'staff')
                                                @if($row['services'] > 0 && ! $row['removed'] && ! $staff_id)
                                                    <button type="button" class="btn btn-link p-0 fw-medium text-start" data-print-text wire:click="showStaff('{{ $row['key'] }}')" title="{{ __('Show the sales of :name', ['name' => $row['name']]) }}">{{ $row['name'] }}</button>
                                                @else
                                                    <span class="fw-medium">{{ $row['name'] }}</span>
                                                @endif
                                                @if($row['removed'] || ! $row['active'])<span class="badge bg-secondary-subtle text-secondary-emphasis">{{ $row['removed'] ? __('Removed') : __('Inactive') }}</span>@endif
                                                @if($row['position'])<small class="text-muted d-block text-truncate" style="max-width: 240px" title="{{ $row['position'] }}">{{ $row['position'] }}</small>@endif
                                            @elseif($tab === 'date')
                                                {{ \Illuminate\Support\Carbon::parse($row['name'])->translatedFormat('D, j M Y') }}
                                            @else
                                                {{ $row['name'] }}@if($row['sku']) <small class="text-muted">#{{ $row['sku'] }}</small>@endif
                                            @endif
                                        </td>
                                        @if($tab === 'staff')<td>{{ $paidBy($row) }}</td>@endif
                                        <td class="text-end num {{ $row['services'] ? '' : 'text-muted' }}">{{ number_format($row['services']) }}</td>
                                        <td class="text-end num">{{ $money($row['amount']) }}</td>
                                        <td class="text-end num fw-semibold">{{ $money($row['commission']) }}</td>
                                        <td class="text-end num text-muted">{{ $format->percent($row['share']) }}</td>
                                        <td class="d-none d-lg-table-cell" data-print-exclude>
                                            <div class="d-flex align-items-center gap-2" aria-hidden="true"><div class="meter flex-grow-1"><span style="width: {{ min(100, max(0, $share($row['commission']))) }}%; background: var(--series-revenue)"></span></div><small class="text-muted num">{{ $share($row['commission']) }}%</small></div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td></td>
                                    <td colspan="{{ $tab === 'staff' ? 2 : 1 }}">{{ __('Total') }}</td>
                                    <td class="text-end num">{{ number_format($totals['services']) }}</td>
                                    <td class="text-end num">{{ $money($totals['amount']) }}</td>
                                    <td class="text-end num">{{ $money($totals['commission']) }}</td>
                                    <td class="text-end num">{{ $format->percent($totals['share']) }}</td>
                                    <td class="d-none d-lg-table-cell" data-print-exclude></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
                <small class="text-muted d-block mt-2">{{ __('Fixed amounts count for each unit sold. Rates are the present ones: changing a staff rate also changes earlier periods.') }}</small>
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
