<div>
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h4 class="mb-0">{{ __('Staff Commissions Report') }}</h4>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <!-- Location Selector -->
            <div class="dropdown">
                <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="ti ti-map-pin me-1"></i>
                    @php
                        $selectedBusiness = collect($businesses)->firstWhere('id', $business_id);
                    @endphp
                    {{ $selectedBusiness['name'] ?? __('Select Location') }}
                </button>
                <ul class="dropdown-menu">
                    @foreach($businesses as $business)
                        <li>
                            <a class="dropdown-item {{ $business_id == $business['id'] ? 'active' : '' }}"
                               href="#" wire:click.prevent="$set('business_id', '{{ $business['id'] }}')">
                                {{ $business['name'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <button class="btn btn-outline-secondary" wire:click="toggleFilters">
                <i class="ti ti-filter me-1"></i> {{ __('Filters') }}
            </button>

            <x-print.button :title="__('Staff Commissions')" :business="$business_id" all class="btn btn-outline-primary" :meta="[
                'Period' => \Carbon\Carbon::parse($start_date)->translatedFormat('d M Y').' – '.\Carbon\Carbon::parse($end_date)->translatedFormat('d M Y'),
                'Staff' => $staff_id ? data_get(collect($staffList)->firstWhere('id', $staff_id), 'name') : __('All staff'),
            ]" />
        </div>
    </div>

    <!-- Filters Section -->
    @if($showFilters)
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <!-- Staff Filter -->
                <div class="col-md-3">
                    <x-forms.select2
                        name="staff_id"
                        :label="__('Staff')"
                        :options="collect($staffList)->pluck('name', 'id')"
                        wire:model.live="staff_id"
                        :placeholder="__('All Staff')"
                        wrapper="false"
                    />
                </div>

                <!-- Date Filter Presets -->
                <div class="col-md-3">
                    <x-forms.select2
                        name="date_filter"
                        :label="__('Period')"
                        :options="[
                            'day' => __('Today'),
                            'week' => __('This Week'),
                            'month' => __('This Month'),
                            'year' => __('This Year'),
                            'custom' => __('Custom Range'),
                        ]"
                        wire:model.live="date_filter"
                        :placeholder="__('Select Period')"
                        wrapper="false"
                    />
                </div>

                <!-- Date Range (shown when custom) -->
                @if($date_filter === 'custom')
                <div class="col-md-3">
                    <label class="form-label">{{ __('Start Date') }}:</label>
                    <input type="date" class="form-control" wire:model.live="start_date">
                </div>

                <div class="col-md-3">
                    <label class="form-label">{{ __('End Date') }}:</label>
                    <input type="date" class="form-control" wire:model.live="end_date">
                </div>
                @else
                <div class="col-md-6">
                    <label class="form-label">{{ __('Date Range') }}:</label>
                    <div class="form-control bg-light">
                        {{ \Carbon\Carbon::parse($start_date)->translatedFormat('M d, Y') }} - {{ \Carbon\Carbon::parse($end_date)->translatedFormat('M d, Y') }}
                    </div>
                </div>
                @endif
            </div>

            <div class="mt-3">
                <button class="btn btn-secondary btn-sm" wire:click="resetFilters">
                    <i class="ti ti-refresh me-1"></i> {{ __('Reset Filters') }}
                </button>
            </div>
        </div>
    </div>
    @endif

    <!-- Summary Cards -->
    <div class="row mb-4" data-print-area>
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <i class="ti ti-users fs-1 opacity-50"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1">{{ __('Total Staff') }}</h6>
                            <h4 class="mb-0">{{ $summary['total_staff'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <i class="ti ti-car-wash fs-1 opacity-50"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1">{{ __('Total Services') }}</h6>
                            <h4 class="mb-0">{{ number_format($summary['total_services']) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <i class="ti ti-cash fs-1 opacity-50"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1">{{ __('Total Revenue') }}</h6>
                            <h4 class="mb-0">TSh {{ number_format($summary['total_amount'], 0) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <i class="ti ti-percentage fs-1 opacity-50"></i>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1">{{ __('Total Commission') }}</h6>
                            <h4 class="mb-0">TSh {{ number_format($summary['total_commission'], 0) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Staff Performance Table -->
    <div class="card mb-4" data-print-area>
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="ti ti-chart-bar me-2"></i>{{ __('Staff Performance Summary') }}</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">{{ __('S/N') }}</th>
                            <th>{{ __('Staff') }}</th>
                            <th>{{ __('Position') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-center">{{ __('Commission Setting') }}</th>
                            <th class="text-end">{{ __('Services') }}</th>
                            <th class="text-end">{{ __('Revenue Generated') }}</th>
                            <th class="text-end">{{ __('Commission Earned') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($staffPerformance as $staff)
                        <tr wire:key="staff-performance-{{ $staff['id'] ?? $loop->index }}">
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar avatar-sm bg-primary-subtle text-primary rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                        <i class="ti ti-user"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold">{{ $staff['name'] }}</div>
                                        @if($staff['phone'])
                                            <small class="text-muted">{{ $staff['phone'] }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>{{ $staff['position'] ?? '-' }}</td>
                            <td class="text-center">
                                <span class="badge bg-{{ $staff['status'] === 'active' ? 'success' : 'secondary' }}-subtle text-{{ $staff['status'] === 'active' ? 'success' : 'secondary' }}">
                                    {{ __(ucfirst($staff['status'])) }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($staff['commission_type'] === 'percentage')
                                    <span class="badge bg-info-subtle text-info">
                                        <i class="ti ti-percentage me-1"></i>{{ number_format($staff['commission_rate'], 1) }}%
                                    </span>
                                @elseif($staff['commission_type'] === 'fixed')
                                    <span class="badge bg-primary-subtle text-primary">
                                        <i class="ti ti-cash me-1"></i>{{ __('TSh :commission_rate/service', ['commission_rate' => number_format($staff['commission_rate'], 0)]) }}
                                    </span>
                                @else
                                    <span class="text-muted">{{ __('Not set') }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <span class="badge bg-secondary">{{ number_format($staff['services_count']) }}</span>
                            </td>
                            <td class="text-end fw-semibold text-success">
                                TSh {{ number_format($staff['total_amount'], 0) }}
                            </td>
                            <td class="text-end fw-bold text-warning">
                                TSh {{ number_format($staff['calculated_commission'], 0) }}
                                @if($staff['recorded_commission'] > 0 && $staff['recorded_commission'] != $staff['calculated_commission'])
                                    <br><small class="text-muted">({{ __('Recorded') }}: TSh {{ number_format($staff['recorded_commission'], 0) }})</small>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="ti ti-users-off display-4 d-block mb-3 opacity-50"></i>
                                <h5>{{ __('No staff found') }}</h5>
                                <p class="mb-0">{{ __('Add staff members to see their commission report') }}</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($staffPerformance->count() > 0)
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="5" class="text-end">{{ __('Totals') }}:</td>
                            <td class="text-end">{{ number_format($summary['total_services']) }}</td>
                            <td class="text-end text-success">TSh {{ number_format($summary['total_amount'], 0) }}</td>
                            <td class="text-end text-warning">TSh {{ number_format($summary['total_commission'], 0) }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    <!-- Detailed Transactions -->
    @if($detailedData && $detailedData->count() > 0)
    <div class="card" data-print-area>
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="ti ti-list-details me-2"></i>{{ __('Detailed Transactions') }}</h5>
            <div class="d-flex align-items-center gap-2">
                <label class="mb-0">{{ __('Show') }}</label>
                <select class="form-select form-select-sm" style="width: auto;" wire:model.live="perPage">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <label class="mb-0">{{ __('entries') }}</label>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">{{ __('S/N') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Staff') }}</th>
                            <th>{{ __('Service/Item') }}</th>
                            <th>{{ __('Plate No.') }}</th>
                            <th class="text-end">{{ __('Price') }}</th>
                            <th class="text-end">{{ __('Qty') }}</th>
                            <th class="text-end">{{ __('Commission') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($detailedData as $item)
                        <tr wire:key="commission-line-{{ $item->id }}">
                            <td class="text-muted">{{ $detailedData->firstItem() + $loop->index }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->date)->translatedFormat('M d, Y H:i') }}</td>
                            <td>{{ $item->staff_name }}</td>
                            <td>
                                {{ $item->item_name }}
                                <span class="badge bg-{{ $item->item_type === 'Service' ? 'info' : 'secondary' }}-subtle text-{{ $item->item_type === 'Service' ? 'info' : 'secondary' }} ms-1">
                                    {{ __($item->item_type) }}
                                </span>
                            </td>
                            <td>{{ $item->plate_number ?? '-' }}</td>
                            <td class="text-end">TSh {{ number_format($item->price, 0) }}</td>
                            <td class="text-end">{{ number_format($item->quantity ?? 1) }}</td>
                            <td class="text-end fw-semibold text-warning">
                                TSh {{ number_format($item->commission ?? 0, 0) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($detailedData->hasPages())
        <div class="card-footer bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <div class="text-muted">
                    {{ __('Showing :first_item to :last_item of :count entries', ['first_item' => $detailedData->firstItem() ?? 0, 'last_item' => $detailedData->lastItem() ?? 0, 'count' => $detailedData->total()]) }}
                </div>
                {{ $detailedData->links() }}
            </div>
        </div>
        @endif
    </div>
    @endif

    <!-- Loading Indicator -->
    <div wire:loading.delay wire:loading.class="opacity-100" class="opacity-0 position-fixed top-0 end-0 m-3 p-2 bg-primary text-white rounded shadow" style="z-index: 1050; transition: opacity 0.2s;">
        <div class="d-flex align-items-center gap-2">
            <div class="spinner-border spinner-border-sm" role="status"></div>
            <span>{{ __('Loading...') }}</span>
        </div>
    </div>
</div>
