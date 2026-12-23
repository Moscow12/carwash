<div class="owner-dashboard rental-dashboard">
    @include('livewire.owner.partials.dashboard-styles')
    <style>
        /* Checked for colour-blind separation on light and dark cards */
        .rental-dashboard { --rent-collected: #2a78d6; --rent-owed: #eb6834; --unit-occupied: #2a78d6; --unit-vacant: #1baf7a; --unit-reserved: #eda100; --unit-maintenance: #e87ba4; }
        :root[data-bs-theme="dark"] .rental-dashboard { --rent-collected: #3987e5; --rent-owed: #d95926; --unit-occupied: #3987e5; --unit-vacant: #199e70; --unit-reserved: #c98500; --unit-maintenance: #d55181; }

        .rental-dashboard .trend, .rental-dashboard .trend-labels { grid-template-columns: repeat(12, 1fr); }
        .rental-dashboard .trend-bar { width: min(26px, 62%); display: flex; flex-direction: column; justify-content: flex-end; gap: 2px; }
        .rental-dashboard .trend-bar > span:first-child { border-radius: 4px 4px 0 0; }
        .rental-dashboard .trend-month:nth-child(n+4) .chart-tooltip { left: calc(100% - 6px); right: auto; }
        .rental-dashboard .trend-month:nth-child(n+7) .chart-tooltip { left: auto; right: calc(100% - 6px); }

        /* Rings: the circle is 100 units around, so lengths are percentages */
        .rental-dashboard .ring { position: relative; width: 176px; margin: 0 auto; }
        .rental-dashboard .ring svg { display: block; width: 100%; transform: rotate(-90deg); overflow: visible; }
        .rental-dashboard .ring circle { fill: none; stroke-width: 4; }
        .rental-dashboard .ring .track { stroke: var(--ds-border-color); }
        .rental-dashboard .ring .arc { transition: stroke-dasharray .6s, stroke-width .15s, opacity .15s; animation: ring-draw 1s cubic-bezier(.2, .8, .2, 1) backwards; }
        .rental-dashboard .ring .arc.on { stroke-width: 5; }
        .rental-dashboard .ring .arc.off { opacity: .35; }
        .rental-dashboard .ring-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; pointer-events: none; }
        .rental-dashboard .unit-row { padding: 6px 8px; border-radius: 8px; transition: background-color .15s; }
        .rental-dashboard .unit-row.on { background: var(--ds-secondary-bg); }
        .rental-dashboard .alert-icon { animation: alert-nudge 2.4s ease-in-out 1s 2; }

        @media (max-width: 575.98px) { .rental-dashboard .trend-labels > div:nth-child(odd) { visibility: hidden; } }
        @keyframes ring-draw { from { stroke-dasharray: 0 100; } }
        @keyframes alert-nudge { 0%, 20%, 100% { transform: none; } 5% { transform: rotate(-10deg); } 10% { transform: rotate(10deg); } 15% { transform: rotate(-6deg); } }
    </style>
    @php
        $money = fn (float $amount) => 'TZS '.number_format($amount, 0);
        $compact = fn (float $amount) => match (true) {
            $amount >= 1_000_000_000 => round($amount / 1_000_000_000, 1).'B',
            $amount >= 1_000_000 => round($amount / 1_000_000, 1).'M',
            $amount >= 10_000 => round($amount / 1_000, 1).'K',
            default => number_format($amount, $amount == floor($amount) ? 0 : 1),
        };
    @endphp

    {{-- Header --}}
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <h3 class="mb-1">{{ __('Rental Dashboard') }}</h3>
            <p class="text-muted mb-0">{{ now()->translatedFormat('l, F j, Y') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @if($businesses->isNotEmpty())
                <select wire:model.live="selectedBusiness" class="form-select" style="width: 220px;" aria-label="{{ __('Rental business') }}">
                    <option value="">{{ __('Choose business...') }}</option>
                    @foreach($businesses as $business)
                        <option value="{{ $business->id }}" wire:key="rental-business-{{ $business->id }}">{{ $business->name }}</option>
                    @endforeach
                </select>
            @endif
            <a href="{{ route('owner.rental.agreements') }}" class="btn btn-outline-primary"><i class="ti ti-file-plus me-1"></i>{{ __('New Agreement') }}</a>
            <a href="{{ route('owner.rental.rent-payments') }}" class="btn btn-primary"><i class="ti ti-cash me-1"></i>{{ __('Record Payment') }}</a>
        </div>
    </div>

    @if($businesses->isEmpty())
        <div class="alert alert-warning">
            <i class="ti ti-alert-triangle me-2"></i>
            {{ __('No rental businesses yet. Create one with type') }} <strong>rental</strong> {{ __('under') }}
            <a href="{{ route('owner.businesses') }}" class="alert-link">{{ __('My Businesses') }}</a> {{ __('first.') }}
        </div>
    @elseif(! $selectedBusiness)
        <div class="card"><div class="card-body text-center text-muted py-5"><i class="ti ti-building fs-1 d-block mb-2"></i>{{ __('Choose a business to see its rentals.') }}</div></div>
    @endif

    @if($selectedBusiness)
    {{-- The key redraws the charts, with their animation, when another business is chosen --}}
    <div wire:key="rental-{{ $selectedBusiness }}" wire:loading.class="opacity-50" wire:target="selectedBusiness" style="transition: opacity .15s;">

    {{-- Setup steps --}}
    <x-rental.setup-steps :setup="$selectedBusiness ? new \App\Support\RentalSetup($selectedBusiness) : null" />

    {{-- Things to act on --}}
    @php
        $alertCards = collect([
            ['count' => $alerts['overdue_rent'], 'text' => trans_choice('tenant still to pay for :month|tenants still to pay for :month', $alerts['overdue_rent'], ['month' => now()->translatedFormat('F')]), 'icon' => 'ti-alert-circle', 'tone' => 'danger', 'route' => 'owner.rental.rent-payments'],
            ['count' => $alerts['expired'], 'text' => trans_choice('expired lease|expired leases', $alerts['expired']), 'icon' => 'ti-file-x', 'tone' => 'danger', 'route' => 'owner.rental.agreements'],
            ['count' => $alerts['expiring_soon'], 'text' => trans_choice('lease ending within 30 days|leases ending within 30 days', $alerts['expiring_soon']), 'icon' => 'ti-calendar-exclamation', 'tone' => 'warning', 'route' => 'owner.rental.agreements'],
            ['count' => $alerts['unpaid_bills'], 'text' => trans_choice('unpaid utility bill|unpaid utility bills', $alerts['unpaid_bills']), 'icon' => 'ti-bolt', 'tone' => 'warning', 'route' => 'owner.rental.utility-bills'],
            ['count' => $alerts['open_tickets'], 'text' => trans_choice('open maintenance ticket|open maintenance tickets', $alerts['open_tickets']), 'icon' => 'ti-tool', 'tone' => 'warning', 'route' => 'owner.rental.maintenance'],
            ['count' => $alerts['units_in_maintenance'], 'text' => trans_choice('unit out of service|units out of service', $alerts['units_in_maintenance']), 'icon' => 'ti-home-cog', 'tone' => 'info', 'route' => 'owner.rental.units'],
        ])->where('count', '>', 0);
    @endphp
    @if($alertCards->isNotEmpty())
        <div class="row g-3 mb-4">
            @foreach($alertCards as $alert)
                <div class="col-sm-6 col-xl-3" wire:key="alert-{{ $alert['icon'] }}">
                    <a href="{{ route($alert['route']) }}" class="card kpi-card h-100 text-decoration-none" style="animation-delay: {{ $loop->index * 50 }}ms">
                        <div class="card-body d-flex align-items-center gap-3 py-3">
                            <span class="kpi-icon alert-icon bg-{{ $alert['tone'] }}-subtle text-{{ $alert['tone'] }}"><i class="ti {{ $alert['icon'] }} fs-4"></i></span>
                            <span><strong class="fs-5">{{ number_format($alert['count']) }}</strong> <span class="small text-muted">{{ $alert['text'] }}</span></span>
                            <i class="ti ti-chevron-right text-muted ms-auto"></i>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Key figures --}}
    <div class="row g-3 mb-4">
        @foreach([
            ['label' => __('Properties'), 'value' => number_format($kpis['properties']), 'note' => trans_choice(':count landlord|:count landlords', $kpis['landlords']), 'icon' => 'ti-building', 'tone' => 'primary'],
            ['label' => __('Rental Units'), 'value' => number_format($kpis['units']), 'note' => trans_choice(':count running lease|:count running leases', $kpis['running_leases']), 'icon' => 'ti-home-2', 'tone' => 'info'],
            ['label' => __('Occupancy'), 'value' => $kpis['occupancy_pct'].'%', 'note' => __(':occupied of :total units', ['occupied' => $occupancy['occupied'], 'total' => $occupancy['total']]), 'icon' => 'ti-percentage', 'tone' => 'success'],
            ['label' => __('Rent per month'), 'value' => $money($kpis['monthly_rent']), 'note' => __('from running leases'), 'icon' => 'ti-cash', 'tone' => 'primary'],
        ] as $card)
            <div class="col-6 col-xl-3" wire:key="rental-kpi-{{ $loop->index }}">
                <div class="card kpi-card shadow-sm h-100" style="animation-delay: {{ 100 + $loop->index * 60 }}ms">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="text-muted small fw-medium">{{ $card['label'] }}</span>
                            <span class="kpi-icon bg-{{ $card['tone'] }}-subtle text-{{ $card['tone'] }}"><i class="ti {{ $card['icon'] }} fs-4"></i></span>
                        </div>
                        <div class="kpi-value">{{ $card['value'] }}</div>
                        <div class="small text-muted mt-1">{{ $card['note'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        {{-- Rent, last 12 months --}}
        <div class="col-xl-8">
            <div class="card shadow-sm h-100" style="animation-delay: 240ms">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
                        <div>
                            <h5 class="mb-1">{{ __('Rent collected and still owed') }}</h5>
                            <small class="text-muted">{{ __('Last 12 months, by the month the rent was due') }}</small>
                        </div>
                        <div class="d-flex flex-wrap gap-4 small" aria-label="{{ __('Legend') }}">
                            @foreach(['collected' => __('Collected'), 'owed' => __('Still owed')] as $measure => $measureLabel)
                                <div><span class="legend-swatch me-1" style="background: var(--rent-{{ $measure }})"></span>{{ $measureLabel }}<strong class="d-block num">{{ $money($trend->sum($measure)) }}</strong></div>
                            @endforeach
                        </div>
                    </div>

                    @if($trend->sum('due') <= 0)
                        <div class="text-center text-muted py-5"><i class="ti ti-chart-bar-off fs-1 d-block mb-2"></i>{{ __('No rent was due in the last 12 months.') }}</div>
                    @else
                        @php $trendTop = end($trendTicks); @endphp
                        <div class="plot">
                            @foreach($trendTicks as $tick)
                                <div class="plot-grid" style="bottom: {{ $tick / $trendTop * 100 }}%"><span>{{ $compact($tick) }}</span></div>
                            @endforeach
                            <div class="trend">
                                @foreach($trend as $point)
                                    <div wire:key="rent-{{ $point['key'] }}" class="trend-month {{ $loop->last ? 'selected' : '' }}" tabindex="0" role="img" style="animation-delay: {{ 250 + $loop->index * 45 }}ms"
                                         aria-label="{{ $point['long'] }}: {{ __('Rent due') }} {{ $money($point['due']) }}, {{ __('Collected') }} {{ $money($point['collected']) }}, {{ __('Still owed') }} {{ $money($point['owed']) }}">
                                        <span class="trend-bar" style="height: {{ round($point['due'] / $trendTop * 100, 2) }}%">
                                            @foreach(['owed', 'collected'] as $measure)
                                                @if($point[$measure] > 0)<span style="flex: {{ $point[$measure] }} 1 0; background: var(--rent-{{ $measure }})"></span>@endif
                                            @endforeach
                                        </span>
                                        <span class="chart-tooltip">
                                            <span class="d-block text-muted mb-1">{{ $point['long'] }}</span>
                                            @if($point['due'] > 0)
                                                @foreach(['collected' => __('Collected'), 'owed' => __('Still owed')] as $measure => $measureLabel)
                                                    <span class="d-flex justify-content-between gap-3"><span class="text-muted"><span class="line-key me-1" style="background: var(--rent-{{ $measure }})"></span>{{ $measureLabel }}</span><strong class="num">{{ $money($point[$measure]) }}</strong></span>
                                                @endforeach
                                                <span class="d-flex justify-content-between gap-3 border-top mt-1 pt-1"><span class="text-muted">{{ __('Rent due') }}</span><strong class="num">{{ $money($point['due']) }}</strong></span>
                                                <span class="d-block text-muted mt-1">{{ trans_choice(':paid of :count tenant paid in full|:paid of :count tenants paid in full', $point['tenants'], ['paid' => $point['tenants'] - $point['owing']]) }}</span>
                                            @else
                                                <span class="d-block">{{ __('No rent due') }}</span>
                                            @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="trend-labels mt-2" aria-hidden="true">
                            @foreach($trend as $point)
                                <div wire:key="rent-label-{{ $point['key'] }}" class="small {{ $loop->last ? 'fw-bold' : 'text-muted' }}">{{ $point['label'] }}</div>
                            @endforeach
                        </div>
                        <details class="table-view mt-3" wire:ignore.self>
                            <summary>{{ __('Show as a table') }}</summary>
                            <div class="table-responsive mt-2">
                                <table class="table table-sm mb-0">
                                    <thead><tr><th>{{ __('Month') }}</th><th class="text-end">{{ __('Rent due') }}</th><th class="text-end">{{ __('Collected') }}</th><th class="text-end">{{ __('Still owed') }}</th></tr></thead>
                                    <tbody>
                                        @foreach($trend as $point)
                                            <tr wire:key="rent-row-{{ $point['key'] }}"><td>{{ $point['long'] }}</td><td class="text-end num">{{ $money($point['due']) }}</td><td class="text-end num">{{ $money($point['collected']) }}</td><td class="text-end num">{{ $money($point['owed']) }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @endif
                </div>
            </div>
        </div>

        {{-- This month --}}
        <div class="col-md-6 col-xl-4">
            <div class="card shadow-sm h-100" style="animation-delay: 300ms">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div><h5 class="mb-1">{{ __('Rent for :month', ['month' => now()->translatedFormat('F')]) }}</h5><small class="text-muted">{{ __('How much is in so far') }}</small></div>
                        <a href="{{ route('owner.rental.rent-payments') }}" class="small text-decoration-none">{{ __('View all') }} <i class="ti ti-arrow-right"></i></a>
                    </div>
                    <div class="ring mb-3" role="img" aria-label="{{ $cashflow['rent_expected'] > 0 ? $cashflow['rent_collection_pct'].'% '.__('collected') : __('No rent due this month') }}">
                        <svg viewBox="0 0 36 36" aria-hidden="true">
                            <circle class="track" cx="18" cy="18" r="15.9155" />
                            @if($cashflow['rent_collected'] > 0)
                                <circle class="arc" cx="18" cy="18" r="15.9155" stroke="var(--rent-collected)" stroke-dasharray="{{ $cashflow['rent_collection_pct'] }} 100" style="animation-delay: 350ms" />
                            @endif
                        </svg>
                        <div class="ring-center">
                            @if($cashflow['rent_expected'] > 0)
                                <span class="fs-2 fw-bold lh-1">{{ $cashflow['rent_collection_pct'] }}%</span><small class="text-muted mt-1">{{ __('collected') }}</small>
                            @else
                                <small class="text-muted">{{ __('No rent due') }}<br>{{ __('this month') }}</small>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex flex-column gap-2 small mt-auto">
                        @foreach([
                            [__('Rent due'), $cashflow['rent_expected'], false],
                            [__('Rent collected'), $cashflow['rent_collected'], false],
                            [__('Rent still owed'), $cashflow['rent_owed'], true],
                            [__('Utility bills paid this month'), $cashflow['util_collected'], false],
                            [__('All unpaid utility bills'), $cashflow['outstanding_utils'], true],
                        ] as [$rowLabel, $amount, $isDebt])
                            <div class="d-flex justify-content-between gap-2 {{ $loop->index === 3 ? 'border-top pt-2' : '' }}"><span class="text-muted">{{ $rowLabel }}</span><span class="num fw-semibold {{ $isDebt && $amount > 0 ? 'text-danger' : '' }}">{{ $money($amount) }}</span></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Units by status --}}
        <div class="col-md-6 col-xl-4">
            <div class="card shadow-sm h-100" style="animation-delay: 360ms">
                <div class="card-body">
                    <h5 class="mb-1">{{ __('Units by status') }}</h5>
                    <small class="text-muted d-block mb-3">{{ __('Vacant units are ready to rent out') }}</small>
                    @if($occupancy['total'] === 0)
                        <div class="text-center text-muted py-5"><i class="ti ti-home-off fs-1 d-block mb-2"></i>{{ __('No units yet.') }} <a href="{{ route('owner.rental.units') }}">{{ __('Add some') }}</a>.</div>
                    @else
                        @php
                            $unitStatuses = collect(['occupied' => __('Occupied'), 'vacant' => __('Vacant'), 'reserved' => __('Reserved'), 'maintenance' => __('In maintenance')]);
                            $gap = $unitStatuses->keys()->filter(fn ($status) => $occupancy[$status] > 0)->count() > 1 ? 1 : 0;
                            $offset = 0;
                        @endphp
                        <div x-data="{ on: null }">
                            <div class="ring mb-3" role="img" aria-label="{{ $unitStatuses->map(fn ($name, $status) => $name.' '.$occupancy[$status])->implode(', ') }}">
                                <svg viewBox="0 0 36 36" aria-hidden="true">
                                    @foreach($unitStatuses as $status => $name)
                                        @php $share = $occupancy[$status] / $occupancy['total'] * 100; @endphp
                                        @if($share > 0)
                                            <circle class="arc" cx="18" cy="18" r="15.9155" stroke="var(--unit-{{ $status }})" stroke-dasharray="{{ round(max(.5, $share - $gap), 2) }} 100" stroke-dashoffset="{{ round(-$offset, 2) }}" style="animation-delay: {{ 400 + $loop->index * 120 }}ms"
                                                    x-on:mouseenter="on = '{{ $status }}'" x-on:mouseleave="on = null" :class="{ on: on === '{{ $status }}', off: on && on !== '{{ $status }}' }" />
                                        @endif
                                        @php $offset += $share; @endphp
                                    @endforeach
                                </svg>
                                <div class="ring-center">
                                    <span x-show="! on"><span class="fs-2 fw-bold lh-1 d-block">{{ $occupancy['total'] }}</span><small class="text-muted">{{ trans_choice('unit|units', $occupancy['total']) }}</small></span>
                                    @foreach($unitStatuses as $status => $name)
                                        <span x-show="on === '{{ $status }}'" x-cloak><span class="fs-2 fw-bold lh-1 d-block">{{ round($occupancy[$status] / $occupancy['total'] * 100) }}%</span><small class="text-muted">{{ $name }}</small></span>
                                    @endforeach
                                </div>
                            </div>
                            @foreach($unitStatuses as $status => $name)
                                <div class="unit-row d-flex justify-content-between small" x-on:mouseenter="on = '{{ $status }}'" x-on:mouseleave="on = null" :class="{ on: on === '{{ $status }}' }">
                                    <span><span class="legend-swatch me-2" style="background: var(--unit-{{ $status }})"></span>{{ $name }}</span><strong class="num">{{ $occupancy[$status] }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Occupancy per property --}}
        <div class="col-xl-8">
            <div class="card shadow-sm h-100" style="animation-delay: 420ms">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div><h5 class="mb-1">{{ __('Occupancy by property') }}</h5><small class="text-muted">{{ trans_choice('Your property|Your :count largest properties', max(1, $topProperties->count())) }}</small></div>
                        <a href="{{ route('owner.rental.properties') }}" class="small text-decoration-none">{{ __('Manage') }} <i class="ti ti-arrow-right"></i></a>
                    </div>
                    @forelse($topProperties as $property)
                        @php $occupiedShare = $property->units_count > 0 ? round($property->occupied_count / $property->units_count * 100) : 0; @endphp
                        <div class="mb-4" wire:key="property-{{ $property->id }}">
                            <div class="d-flex justify-content-between align-items-end gap-3 mb-2">
                                <div><span class="fw-semibold">{{ $property->property_name }}</span> <small class="text-muted">{{ __(ucfirst($property->property_type)) }}</small></div>
                                <div class="text-end num"><strong>{{ $occupiedShare }}%</strong> <small class="text-muted">{{ trans_choice(':occupied of :count unit|:occupied of :count units', $property->units_count, ['occupied' => $property->occupied_count]) }}</small></div>
                            </div>
                            <div class="meter" style="height: 12px;"><span style="width: {{ $occupiedShare }}%; background: var(--unit-occupied); animation-delay: {{ 450 + $loop->index * 90 }}ms"></span></div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-5"><i class="ti ti-building fs-1 d-block mb-2"></i>{{ __('No properties yet.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Recent payments + Open tickets --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0"><i class="ti ti-receipt text-success me-2"></i>{{ __('Recent Payments') }}</h6>
                        <a href="{{ route('owner.rental.rent-payments') }}" class="small text-decoration-none">{{ __('View all') }} <i class="ti ti-arrow-right"></i></a>
                    </div>

                    @forelse($recentPayments as $p)
                    <div class="d-flex justify-content-between align-items-start py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <div>
                            <div class="fw-medium small">{{ $p->agreement?->customer?->name ?? '—' }}</div>
                            <small class="text-muted">{{ __('Unit') }} {{ $p->agreement?->unit?->unit_number ?? '—' }} · {{ $p->payment_date?->translatedFormat('M d, Y') }}</small>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold small text-success">TZS {{ number_format($p->amount_paid, 0) }}</div>
                            <small class="text-muted">{{ __('for') }} {{ $p->payment_for_month?->translatedFormat('M Y') }}</small>
                        </div>
                    </div>
                    @empty
                    <div class="text-center text-muted small py-4">
                        <i class="ti ti-receipt-off fs-2 d-block mb-1"></i>
                        {{ __('No payments yet.') }}
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0"><i class="ti ti-tool text-warning me-2"></i>{{ __('Open Tickets') }}</h6>
                        <a href="{{ route('owner.rental.maintenance') }}" class="small text-decoration-none">{{ __('View all') }} <i class="ti ti-arrow-right"></i></a>
                    </div>

                    @forelse($openTickets as $t)
                    @php
                        $statusColor = $t->status === 'open' ? 'danger' : 'warning';
                    @endphp
                    <div class="d-flex justify-content-between align-items-start py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <div class="flex-grow-1 me-2">
                            <div class="fw-medium small">{{ __(ucwords(str_replace('_',' ',$t->maintenance_type))) }}</div>
                            <small class="text-muted">{{ $t->agreement?->customer?->name }} · {{ __('Unit') }} {{ $t->agreement?->unit?->unit_number }}</small>
                            @if($t->description)
                                <div class="small text-muted text-truncate" style="max-width:280px;">{{ $t->description }}</div>
                            @endif
                        </div>
                        <div class="text-end">
                            <span class="badge bg-{{ $statusColor }}-subtle text-{{ $statusColor }}">{{ __(ucwords(str_replace('_',' ',$t->status))) }}</span>
                            <div><small class="text-muted">{{ $t->assignee?->name ?? __('Unassigned') }}</small></div>
                        </div>
                    </div>
                    @empty
                    <div class="text-center text-muted small py-4">
                        <i class="ti ti-circle-check fs-2 d-block mb-1"></i>
                        {{ __('No open tickets.') }}
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Expiring / expired agreements --}}
    @if($expiringAgreements->isNotEmpty())
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0"><i class="ti ti-calendar-exclamation text-warning me-2"></i>{{ __('Expiring & Expired Leases') }}</h6>
                <a href="{{ route('owner.rental.agreements') }}" class="small text-decoration-none">{{ __('Manage') }} <i class="ti ti-arrow-right"></i></a>
            </div>

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="text-muted small">
                        <tr>
                            <th>{{ __('Tenant') }}</th>
                            <th>{{ __('Unit') }}</th>
                            <th>{{ __('End date') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($expiringAgreements as $row)
                        @php
                            $a = $row['agreement'];
                            $days = $row['days'];
                            if ($row['is_expired']) {
                                $badge = 'danger';
                                $label = $days === null || $days >= 0 ? __('Expired') : __(':days days overdue', ['days' => abs($days)]);
                            } else {
                                $badge = $days !== null && $days <= 7 ? 'danger' : 'warning';
                                $label = $days === 0 ? __('Ends today') : __('in :days days', ['days' => $days]);
                            }
                        @endphp
                        <tr wire:key="exp-{{ $a->id }}">
                            <td>
                                <div class="fw-medium small">{{ $a->customer?->name ?? '—' }}</div>
                                <small class="text-muted">{{ $a->customer?->phone }}</small>
                            </td>
                            <td>
                                <small>{{ $a->unit?->property?->property_name }}</small><br>
                                <small class="text-muted">{{ __('Unit') }} {{ $a->unit?->unit_number ?? '—' }}</small>
                            </td>
                            <td><small>{{ $a->end_date?->translatedFormat('M d, Y') ?? '—' }}</small></td>
                            <td>
                                <span class="badge bg-{{ $badge }}-subtle text-{{ $badge }}">
                                    {{ $row['is_expired'] ? __('Expired') : __('Expiring') }}
                                </span>
                                <div><small class="text-muted">{{ $label }}</small></div>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('owner.rental.agreements') }}" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-refresh me-1"></i>{{ __('Renew') }}
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    {{-- Quick actions --}}
    <div class="row g-3">
        <div class="col-md-3 col-6">
            <a href="{{ route('owner.rental.landlords') }}" class="card kpi-card shadow-sm text-decoration-none h-100">
                <div class="card-body text-center py-3">
                    <i class="ti ti-users text-primary fs-2 d-block mb-1"></i>
                    <small class="fw-medium">{{ __('Landlords') }}</small>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="{{ route('owner.rental.properties') }}" class="card kpi-card shadow-sm text-decoration-none h-100">
                <div class="card-body text-center py-3">
                    <i class="ti ti-building text-primary fs-2 d-block mb-1"></i>
                    <small class="fw-medium">{{ __('Properties') }}</small>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="{{ route('owner.rental.units') }}" class="card kpi-card shadow-sm text-decoration-none h-100">
                <div class="card-body text-center py-3">
                    <i class="ti ti-home-2 text-info fs-2 d-block mb-1"></i>
                    <small class="fw-medium">{{ __('Units') }}</small>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="{{ route('owner.rental.agreements') }}" class="card kpi-card shadow-sm text-decoration-none h-100">
                <div class="card-body text-center py-3">
                    <i class="ti ti-file-text text-success fs-2 d-block mb-1"></i>
                    <small class="fw-medium">{{ __('Agreements') }}</small>
                </div>
            </a>
        </div>
    </div>

    </div>
    @endif
</div>
