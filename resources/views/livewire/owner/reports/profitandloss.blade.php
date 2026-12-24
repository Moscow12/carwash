<div>
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h4 class="mb-0">{{ __('Profit / Loss Report') }}</h4>
        <div class="d-flex gap-2 flex-wrap">
            <!-- Location Selector -->
            <div class="dropdown">
                <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-map-marker-alt me-1"></i>
                    @php
                        $selectedBusiness = collect($businesses)->firstWhere('id', $business_id);
                    @endphp
                    {{ $selectedBusiness['name'] ?? __('Select Location') }}
                </button>
                <ul class="dropdown-menu">
                    @foreach($businesses as $business)
                        <li>
                            <a class="dropdown-item {{ $business_id == $business['id'] ? 'active' : '' }}"
                               href="#" wire:click.prevent="$set('business_id', '{{ $business['id'] }}')" wire:loading.attr="disabled">
                                {{ $business['name'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- Date Filter -->
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-calendar me-1"></i> {{ __('Filter by date') }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item {{ $date_filter == 'today' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'today')">{{ __('Today') }}</a></li>
                    <li><a class="dropdown-item {{ $date_filter == 'yesterday' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'yesterday')">{{ __('Yesterday') }}</a></li>
                    <li><a class="dropdown-item {{ $date_filter == 'last_7_days' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'last_7_days')">{{ __('Last 7 Days') }}</a></li>
                    <li><a class="dropdown-item {{ $date_filter == 'last_30_days' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'last_30_days')">{{ __('Last 30 Days') }}</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item {{ $date_filter == 'this_month' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'this_month')">{{ __('This Month') }}</a></li>
                    <li><a class="dropdown-item {{ $date_filter == 'last_month' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'last_month')">{{ __('Last Month') }}</a></li>
                    <li><a class="dropdown-item {{ $date_filter == 'this_month_last_year' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'this_month_last_year')">{{ __('This month last year') }}</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item {{ $date_filter == 'this_year' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'this_year')">{{ __('This Year') }}</a></li>
                    <li><a class="dropdown-item {{ $date_filter == 'last_year' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'last_year')">{{ __('Last Year') }}</a></li>
                    <li><a class="dropdown-item {{ $date_filter == 'current_fy' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'current_fy')">{{ __('Current financial year') }}</a></li>
                    <li><a class="dropdown-item {{ $date_filter == 'last_fy' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'last_fy')">{{ __('Last financial year') }}</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item {{ $date_filter == 'custom' ? 'active' : '' }}" href="#" wire:click.prevent="$set('date_filter', 'custom')">{{ __('Custom Range') }}</a></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Custom Date Range -->
    @if($date_filter == 'custom')
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('Start Date') }}</label>
                    <input type="date" class="form-control" wire:model.live="start_date">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('End Date') }}</label>
                    <input type="date" class="form-control" wire:model.live="end_date">
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Current Filter Badge -->
    <div class="mb-3">
        <span class="badge bg-info fs-6">
            <i class="fas fa-filter me-1"></i> {{ $this->dateFilterLabel }}
        </span>
    </div>

    <!-- Two Column Report Section -->
    <div class="row mb-4" data-print-area>
        <!-- Left Column -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td>
                                    <strong>{{ __('Opening Stock') }}</strong>
                                    <br><small class="text-muted">({{ __('By purchase price') }}):</small>
                                </td>
                                <td class="text-end">TSh {{ number_format($openingStockPurchase, 2) }}</td>
                            </tr>
                            <tr>
                                <td>
                                    <strong>{{ __('Opening Stock') }}</strong>
                                    <br><small class="text-muted">({{ __('By sale price') }}):</small>
                                </td>
                                <td class="text-end">TSh {{ number_format($openingStockSale, 2) }}</td>
                            </tr>
                            <tr>
                                <td>
                                    <strong>{{ __('Total purchase') }}:</strong>
                                    <br><small class="text-muted">({{ __('Exc. tax, Discount') }})</small>
                                </td>
                                <td class="text-end text-primary">TSh {{ number_format($totalPurchase, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Total Stock Adjustment') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalStockAdjustment, 2) }}</td>
                            </tr>
                            <tr class="table-warning">
                                <td><strong>{{ __('Total Expense') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalExpense, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Total purchase shipping charge') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalPurchaseShipping, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Purchase additional expenses') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($purchaseAdditionalExpenses, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Total transfer shipping charge') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalTransferShipping, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Total Sell discount') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalSellDiscount, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Total customer reward') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalCustomerReward, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Total Sell Return') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalSellReturn, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td>
                                    <strong>{{ __('Closing stock') }}</strong>
                                    <br><small class="text-muted">({{ __('By purchase price') }}):</small>
                                </td>
                                <td class="text-end text-primary">TSh {{ number_format($closingStockPurchase, 2) }}</td>
                            </tr>
                            <tr>
                                <td>
                                    <strong>{{ __('Closing stock') }}</strong>
                                    <br><small class="text-muted">({{ __('By sale price') }}):</small>
                                </td>
                                <td class="text-end text-primary">TSh {{ number_format($closingStockSale, 2) }}</td>
                            </tr>
                            <tr>
                                <td>
                                    <strong>{{ __('Total Sales') }}:</strong>
                                    <br><small class="text-muted">({{ __('Exc. tax, Discount') }})</small>
                                </td>
                                <td class="text-end text-primary">TSh {{ number_format($totalSales, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Total sell shipping charge') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalSellShipping, 2) }}</td>
                            </tr>
                            <tr class="table-warning">
                                <td><strong>{{ __('Sell additional expenses') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($sellAdditionalExpenses, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Total Stock Recovered') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalStockRecovered, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Total Purchase Return') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalPurchaseReturn, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Total Purchase discount') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalPurchaseDiscount, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('Total sell round off') }}:</strong></td>
                                <td class="text-end">TSh {{ number_format($totalSellRoundOff, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Profit Summary Section -->
    <div class="card mb-4 border-0 bg-light" data-print-area>
        <div class="card-body">
            <div class="mb-4">
                <h3 class="text-secondary">
                    {{ __('Gross Profit') }}: <span class="{{ $grossProfit >= 0 ? 'text-success' : 'text-danger' }}">TSh {{ number_format($grossProfit, 2) }}</span>
                </h3>
                <small class="text-muted">({{ __('Total sell price - Total purchase price') }})</small>
            </div>

            <div>
                <h3 class="text-secondary">
                    {{ __('Net Profit') }}: <span class="{{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">TSh {{ number_format($netProfit, 2) }}</span>
                </h3>
                <small class="text-success d-block">
                    {{ __('Gross Profit + (Total sell shipping charge + Sell additional expenses + Total Stock Recovered + Total Purchase discount + Total sell round off)') }}
                </small>
                <small class="text-danger d-block">
                    - ({{ __('Total Stock Adjustment + Total Expense + Total purchase shipping charge + Total transfer shipping charge + Purchase additional expenses + Total Sell discount + Total customer reward') }})
                </small>
            </div>
        </div>
    </div>

    <!-- Profit Breakdown Tabs -->
    <div class="card" data-print-area>
        <div class="card-header bg-white border-bottom-0" data-print-exclude>
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link {{ $activeTab == 'products' ? 'active' : '' }}"
                                wire:click="setTab('products')">
                            <i class="fas fa-cubes me-1"></i> {{ __('Profit by products') }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link {{ $activeTab == 'categories' ? 'active' : '' }}"
                                wire:click="setTab('categories')">
                            <i class="fas fa-tags me-1"></i> {{ __('Profit by categories') }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link {{ $activeTab == 'customers' ? 'active' : '' }}"
                                wire:click="setTab('customers')">
                            <i class="fas fa-users me-1"></i> {{ __('Profit by customer') }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link {{ $activeTab == 'date' ? 'active' : '' }}"
                                wire:click="setTab('date')">
                            <i class="fas fa-calendar-alt me-1"></i> {{ __('Profit by date') }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link {{ $activeTab == 'day' ? 'active' : '' }}"
                                wire:click="setTab('day')">
                            <i class="fas fa-calendar-week me-1"></i> {{ __('Profit by day') }}
                        </button>
                    </li>
                </ul>
                @php
                    $breakdownLabels = ['products' => __('By product'), 'categories' => __('By category'), 'customers' => __('By customer'), 'date' => __('By date'), 'day' => __('By day of week')];
                @endphp
                <x-print.button :title="__('Profit & Loss')" :business="$business_id" :meta="[
                    'Period' => $this->dateFilterLabel.($date_filter === 'custom' && $start_date ? ' ('.\Carbon\Carbon::parse($start_date)->translatedFormat('d M Y').' – '.\Carbon\Carbon::parse($end_date ?: now())->translatedFormat('d M Y').')' : ''),
                    'Breakdown' => $breakdownLabels[$activeTab] ?? null,
                ]" />
            </div>
        </div>
        <div class="card-body">
            <div class="tab-content">
                <!-- Products Tab -->
                @if($activeTab == 'products')
                <div class="table-responsive">
                    <table class="table table-hover" id="productsTable">
                        <thead>
                            <tr>
                                <th style="width: 60px;">{{ __('S/N') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => __('Product')])
                                @include('livewire.owner.partials.sort-header', ['field' => 'gross_profit', 'label' => __('Gross Profit'), 'class' => 'text-end'])
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($this->sortedRows($profitByProducts) as $product)
                            <tr wire:key="profit-product-{{ $loop->index }}-{{ $product['name'] }}">
                                <td class="text-muted">{{ $loop->iteration }}</td>
                                <td>{{ $product['name'] }} @if($product['code'] != '-')<small class="text-muted">({{ $product['code'] }})</small>@endif</td>
                                <td class="text-end {{ $product['gross_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    TSh {{ number_format($product['gross_profit'], 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">{{ __('No data available') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @endif

                <!-- Categories Tab -->
                @if($activeTab == 'categories')
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th style="width: 60px;">{{ __('S/N') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => __('Category')])
                                @include('livewire.owner.partials.sort-header', ['field' => 'gross_profit', 'label' => __('Gross Profit'), 'class' => 'text-end'])
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($this->sortedRows($profitByCategories) as $category)
                            <tr wire:key="profit-category-{{ $loop->index }}-{{ $category['name'] }}">
                                <td class="text-muted">{{ $loop->iteration }}</td>
                                <td>{{ $category['name'] }}</td>
                                <td class="text-end {{ $category['gross_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    TSh {{ number_format($category['gross_profit'], 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">{{ __('No data available') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @endif

                <!-- Customers Tab -->
                @if($activeTab == 'customers')
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th style="width: 60px;">{{ __('S/N') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => __('Customer')])
                                <th class="text-end">{{ __('Total Sales') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'gross_profit', 'label' => __('Gross Profit'), 'class' => 'text-end'])
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($this->sortedRows($profitByCustomers) as $customer)
                            <tr wire:key="profit-customer-{{ $loop->index }}-{{ $customer['name'] }}">
                                <td class="text-muted">{{ $loop->iteration }}</td>
                                <td>{{ $customer['name'] }}</td>
                                <td class="text-end">TSh {{ number_format($customer['total_sales'], 2) }}</td>
                                <td class="text-end {{ $customer['gross_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    TSh {{ number_format($customer['gross_profit'], 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">{{ __('No data available') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @endif

                <!-- Date Tab -->
                @if($activeTab == 'date')
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th style="width: 60px;">{{ __('S/N') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => __('Date')])
                                <th class="text-end">{{ __('Total Sales') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'gross_profit', 'label' => __('Gross Profit'), 'class' => 'text-end'])
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($this->sortedRows($profitByDate, 'date') as $dateRecord)
                            <tr wire:key="profit-date-{{ $dateRecord['date'] }}">
                                <td class="text-muted">{{ $loop->iteration }}</td>
                                <td>{{ $dateRecord['formatted_date'] }}</td>
                                <td class="text-end">TSh {{ number_format($dateRecord['total_sales'], 2) }}</td>
                                <td class="text-end {{ $dateRecord['gross_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    TSh {{ number_format($dateRecord['gross_profit'], 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">{{ __('No data available') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @endif

                <!-- Day Tab -->
                @if($activeTab == 'day')
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th style="width: 60px;">{{ __('S/N') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => __('Day')])
                                <th class="text-end">{{ __('Total Sales') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'gross_profit', 'label' => __('Gross Profit'), 'class' => 'text-end'])
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($this->sortedRows($profitByDay, 'day') as $dayRecord)
                            <tr wire:key="profit-day-{{ $dayRecord['day'] }}">
                                <td class="text-muted">{{ $loop->iteration }}</td>
                                <td>{{ __($dayRecord['day']) }}</td>
                                <td class="text-end">TSh {{ number_format($dayRecord['total_sales'], 2) }}</td>
                                <td class="text-end {{ $dayRecord['gross_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    TSh {{ number_format($dayRecord['gross_profit'], 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">{{ __('No data available') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Loading Indicator - Non-blocking -->
    <div wire:loading.delay wire:loading.class="opacity-100" class="opacity-0 position-fixed top-0 end-0 m-3 p-2 bg-primary text-white rounded shadow" style="z-index: 1050; transition: opacity 0.2s;">
        <div class="d-flex align-items-center gap-2">
            <div class="spinner-border spinner-border-sm" role="status"></div>
            <span>{{ __('Loading...') }}</span>
        </div>
    </div>
</div>
