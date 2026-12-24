<div>
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h4 class="mb-0">{{ __('Stock Report') }}</h4>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <!-- Location Selector -->
            <div class="dropdown">
                <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-map-marker-alt me-1"></i>
                    @if($business_id && isset($businesses[$business_id]))
                        {{ $businesses[$business_id] }}
                    @else
                        {{ __('Select Location') }}
                    @endif
                </button>
                <ul class="dropdown-menu">
                    @foreach($businesses as $id => $name)
                        <li>
                            <a class="dropdown-item {{ $business_id == $id ? 'active' : '' }}"
                               href="#" wire:click.prevent="$set('business_id', '{{ $id }}')">
                                {{ is_array($name) ? ($name['name'] ?? $name) : $name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <button class="btn btn-outline-secondary" wire:click="toggleFilters">
                <i class="fas fa-filter me-1"></i> {{ __('Filters') }}
            </button>
        </div>
    </div>

    <!-- Filters Section -->
    @if($showFilters)
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <!-- Category -->
                <div class="col-md-3">
                    <x-forms.select2
                        name="category_id"
                        :label="__('Category')"
                        :options="$categories"
                        wire:model.live="category_id"
                        :placeholder="__('All Categories')"
                        wrapper="false"
                    />
                </div>

                <!-- Unit -->
                <div class="col-md-3">
                    <x-forms.select2
                        name="unit_id"
                        :label="__('Unit')"
                        :options="$units"
                        wire:model.live="unit_id"
                        :placeholder="__('All Units')"
                        wrapper="false"
                    />
                </div>

                <!-- Search -->
                <div class="col-md-4">
                    <label class="form-label">{{ __('Search') }}:</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" placeholder="{{ __('Search by name or SKU...') }}"
                               wire:model.live.debounce.300ms="search">
                    </div>
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-secondary w-100" wire:click="resetFilters">
                        <i class="fas fa-undo me-1"></i> {{ __('Reset') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Summary Cards -->
    <div class="row mb-4" data-print-area>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <small class="text-muted d-block mb-1">{{ __('Closing stock (By purchase price)') }}</small>
                    <h4 class="text-primary mb-0">TSh {{ number_format($closingStockPurchase, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <small class="text-muted d-block mb-1">{{ __('Closing stock (By sale price)') }}</small>
                    <h4 class="text-success mb-0">TSh {{ number_format($closingStockSale, 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <small class="text-muted d-block mb-1">{{ __('Potential profit') }}</small>
                    <h4 class="{{ $potentialProfit >= 0 ? 'text-success' : 'text-danger' }} mb-0">
                        TSh {{ number_format($potentialProfit, 2) }}
                    </h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <small class="text-muted d-block mb-1">{{ __('Profit Margin %') }}</small>
                    <h4 class="{{ $profitMarginPercent >= 0 ? 'text-success' : 'text-danger' }} mb-0">
                        {{ number_format($profitMarginPercent, 2) }}%
                    </h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Stock Table -->
    <div class="card" data-print-area>
        <div class="card-header bg-white" data-print-exclude>
            <div class="d-flex justify-content-between align-items-center flex-wrap">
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

                <x-print.button :title="__('Stock Report')" :business="$business_id" all :meta="[
                    'Category' => $category_id ? ($categories[$category_id] ?? null) : __('All'),
                    'Unit' => $unit_id ? ($units[$unit_id] ?? null) : __('All'),
                    'Search' => $search,
                ]" />
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>SKU</th>
                            <th>{{ __('Product Name') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th class="text-end">{{ __('Selling Price') }}</th>
                            <th class="text-end">{{ __('Cost Price') }}</th>
                            <th class="text-end">{{ __('Current Stock') }}</th>
                            <th class="text-end">{{ __('Stock Value (Cost)') }}</th>
                            <th class="text-end">{{ __('Stock Value (Sale)') }}</th>
                            <th class="text-end">{{ __('Potential Profit') }}</th>
                            <th class="text-end">{{ __('Total Sold') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stockData as $item)
                        @php
                            $stock = isset($stockBalances[$item->id])
                                ? (float) $stockBalances[$item->id]->current_balance
                                : 0;
                            $costPrice = (float) ($item->cost_price ?? 0);
                            $sellingPrice = (float) ($item->selling_price ?? 0);
                            $stockValueCost = $stock * $costPrice;
                            $stockValueSale = $stock * $sellingPrice;
                            $itemProfit = $stockValueSale - $stockValueCost;
                            $totalSold = $this->getTotalUnitsSold($item->id);
                        @endphp
                        <tr wire:key="stock-item-{{ $item->id }}">
                            <td class="text-muted">{{ $stockData->firstItem() + $loop->index }}</td>
                            <td><span class="badge bg-secondary">{{ $item->sku ?? '-' }}</span></td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->category->name ?? '-' }}</td>
                            <td class="text-end">{{ number_format($sellingPrice, 2) }}</td>
                            <td class="text-end">{{ number_format($costPrice, 2) }}</td>
                            <td class="text-end">
                                <span class="{{ $stock <= 0 ? 'text-danger' : ($stock <= 10 ? 'text-warning' : 'text-success') }}">
                                    {{ number_format($stock, 2) }} {{ $item->unit->name ?? __('Pc(s)') }}
                                </span>
                            </td>
                            <td class="text-end">{{ number_format($stockValueCost, 2) }}</td>
                            <td class="text-end">{{ number_format($stockValueSale, 2) }}</td>
                            <td class="text-end {{ $itemProfit >= 0 ? 'text-success' : 'text-danger' }} fw-bold">
                                {{ number_format($itemProfit, 2) }}
                            </td>
                            <td class="text-end">{{ __(':total_sold Pc(s)', ['total_sold' => number_format($totalSold, 2)]) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">
                                <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                {{ __('No stock data found for the selected filters.') }}
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($stockData->count() > 0)
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="7" class="text-end">{{ __('Totals') }}:</td>
                            <td class="text-end">{{ number_format($closingStockPurchase, 2) }}</td>
                            <td class="text-end">{{ number_format($closingStockSale, 2) }}</td>
                            <td class="text-end {{ $potentialProfit >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($potentialProfit, 2) }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>

            @if($stockData->hasPages())
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted">
                    {{ __('Showing :first_item to :last_item of :count entries', ['first_item' => $stockData->firstItem() ?? 0, 'last_item' => $stockData->lastItem() ?? 0, 'count' => $stockData->total()]) }}
                </div>
                {{ $stockData->links() }}
            </div>
            @endif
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
