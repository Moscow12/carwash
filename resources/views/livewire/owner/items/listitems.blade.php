<div class="container-fluid py-4 items-page">
    <style>
        [x-cloak] { display: none !important; }
        .items-page .stat-card { cursor: pointer; transition: transform .12s, box-shadow .12s, border-color .12s; border: 2px solid transparent !important; }
        .items-page .stat-card:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .08) !important; }
        .items-page .stat-card.active { border-color: var(--ds-primary) !important; }
        .items-page .stat-icon { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .items-page .item-thumb { width: 44px; height: 44px; border-radius: 10px; object-fit: cover; flex-shrink: 0; }
        .items-page .item-thumb-placeholder { width: 44px; height: 44px; border-radius: 10px; background: var(--ds-tertiary-bg); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .items-page .table > :not(caption) > * > * { padding-top: .65rem; padding-bottom: .65rem; }
        .items-page .table thead th { white-space: nowrap; font-size: .8rem; text-transform: uppercase; letter-spacing: .02em; color: var(--ds-secondary-color); }
        /* Actions: labelled, the same width on every row, and pinned to the right edge while the table scrolls */
        .items-page .row-actions { display: inline-grid; grid-template-columns: repeat(3, minmax(88px, auto)); gap: .5rem; }
        .items-page .row-actions .btn { min-height: 38px; padding: 0 .75rem; display: inline-flex; align-items: center; justify-content: center; gap: .4rem; font-weight: 600; white-space: nowrap; }
        .items-page .row-actions .dropdown > .btn { width: 100%; }
        .items-page .row-actions .dropdown-item { padding-top: .6rem; padding-bottom: .6rem; }
        .items-page .item-name:hover { text-decoration: underline !important; }
        .items-page .is-inactive > td:not(.actions-cell) { opacity: .65; }
        @media (min-width: 1200px) {
            .items-page .items-table .actions-cell { position: sticky; right: 0; z-index: 1; background-color: var(--ds-card-bg, var(--ds-body-bg)); }
            .items-page .items-table thead .actions-cell { background-color: var(--ds-tertiary-bg); }
            .items-page .items-table .actions-cell:has(.show) { z-index: 3; } /* its open menu covers the rows below */
        }
        /* Less room: keep the name, price, stock and buttons; cost and margin stay in "View details" */
        @media (min-width: 1200px) { .items-page .items-table .name-cell { min-width: 230px; } }
        @media (max-width: 1599.98px) { .items-page .items-table .cost-col { display: none !important; } }
        @media (min-width: 1200px) and (max-width: 1399.98px) { .items-page .items-table .margin-col, .items-page .items-table .sn-col { display: none; } }
        /* Phones and tablets: every item is a card with its buttons underneath */
        @media (max-width: 1199.98px) {
            .items-page .items-table { display: block; }
            .items-page .items-table tbody { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 330px), 1fr)); gap: .75rem; padding-top: .75rem; }
            .items-page .items-table thead tr { display: flex; flex-wrap: wrap; gap: .25rem 1rem; }
            .items-page .items-table thead th { padding: .5rem 0; border: 0; background: transparent; }
            .items-page .items-table thead .no-sort { display: none; }
            .items-page .items-table tbody tr:not(.item-row) { display: block; grid-column: 1 / -1; }
            .items-page .items-table .item-row { display: grid; grid-template-columns: 1fr auto; gap: .5rem .75rem; align-items: center; padding: .9rem; border: 1px solid var(--ds-border-color); border-radius: 12px; }
            .items-page .items-table .item-row > td { padding: 0; border: 0; background: transparent; box-shadow: none; }
            .items-page .items-table .item-row > .wide-only { display: none; }
            .items-page .items-table .item-row > .name-cell, .items-page .items-table .item-row > .actions-cell { grid-column: 1 / -1; }
            .items-page .items-table .item-row > .price-cell { text-align: start !important; }
            .items-page .items-table tbody td[colspan] { display: block; }
            .items-page .row-actions { display: grid; grid-template-columns: repeat(3, 1fr); }
            .items-page .row-actions .btn { min-height: 44px; }
        }
        .items-page .filter-chip { border-radius: 999px; }
        .items-page .table-wrap { position: relative; }
        /* No display rule here: Livewire hides wire:loading elements and sets display:flex only while loading */
        .items-page .table-loading { position: absolute; inset: 0; background: rgba(var(--ds-body-bg-rgb), .6); align-items: flex-start; justify-content: center; padding-top: 4rem; z-index: 2; }
    </style>

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="mb-1">{{ __('Items') }}</h4>
            <p class="text-muted mb-0">{{ __('Your products and services, prices, margins and stock in one place') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @if($businesses->count() > 1)
                <div class="input-group" style="max-width: 260px;">
                    <span class="input-group-text"><i class="ti ti-building-store"></i></span>
                    <select wire:model.live="selectedBusiness" class="form-select" aria-label="{{ __('Business') }}">
                        @foreach($businesses as $business)
                            <option value="{{ $business->id }}" wire:key="business-option-{{ $business->id }}">{{ $business->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <x-print.button :title="$activeTab === 'stock' ? __('Stock Report') : __('Items & Services')" :business="$selectedBusiness" all class="btn btn-outline-secondary" :meta="[
                'Type' => $typeFilter === 'Service' ? __('Services') : ($typeFilter === 'product' ? __('Products') : __('All items')),
                'Category' => $categoryFilter ? ($categories->firstWhere('id', $categoryFilter)?->name) : null,
                'Unit' => $unitFilter ? ($units->firstWhere('id', $unitFilter)?->name) : null,
                'Status' => $statusFilter ? ucfirst($statusFilter) : null,
                'Stock' => $stockFilter === 'out' ? __('Out of stock') : ($stockFilter === 'low' ? __('Low stock') : null),
                'Search' => $search,
            ]" />
            <a href="{{ route('owner.uploaditems') }}" class="btn btn-outline-primary" title="{{ __('Import from CSV') }}">
                <i class="ti ti-file-upload"></i><span class="d-none d-sm-inline ms-1">{{ __('Import') }}</span>
            </a>
            <a href="{{ route('owner.itemregister') }}" class="btn btn-primary">
                <i class="ti ti-plus me-1"></i> {{ __('Add Item') }}
            </a>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check me-2"></i>{{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-x me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Summary cards double as quick filters --}}
    @php
        $statCards = [
            ['filter' => '', 'label' => __('All Items'), 'value' => $totalItems, 'icon' => 'ti-layout-grid', 'color' => 'primary', 'active' => $typeFilter === '' && $stockFilter === ''],
            ['filter' => 'product', 'label' => __('Products'), 'value' => $totalProducts, 'icon' => 'ti-package', 'color' => 'info', 'active' => $typeFilter === 'product' && $stockFilter === ''],
            ['filter' => 'Service', 'label' => __('Services'), 'value' => $totalServices, 'icon' => 'ti-tools', 'color' => 'success', 'active' => $typeFilter === 'Service'],
            ['filter' => 'low', 'label' => __('Low / Out of Stock'), 'value' => $lowStockCount, 'icon' => 'ti-alert-triangle', 'color' => $lowStockCount > 0 ? 'danger' : 'secondary', 'active' => $stockFilter === 'low'],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach($statCards as $card)
            <div class="col-6 col-lg-3" wire:key="stat-card-{{ $card['label'] }}">
                <div class="card shadow-sm h-100 stat-card {{ $card['active'] ? 'active' : '' }}"
                     role="button" tabindex="0"
                     wire:click="quickFilter('{{ $card['filter'] }}')"
                     wire:keydown.enter="quickFilter('{{ $card['filter'] }}')"
                     aria-pressed="{{ $card['active'] ? 'true' : 'false' }}"
                     title="{{ __('Show') }} {{ strtolower($card['label']) }}">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="stat-icon bg-{{ $card['color'] }}-subtle text-{{ $card['color'] }}"><i class="ti {{ $card['icon'] }} fs-4"></i></span>
                        <div class="min-w-0">
                            <div class="text-muted small text-truncate">{{ $card['label'] }}</div>
                            <div class="h4 mb-0">{{ number_format($card['value']) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm">
        {{-- Tabs --}}
        <div class="card-header bg-transparent border-bottom-0 pt-3 pb-0">
            <ul class="nav nav-pills gap-2">
                <li class="nav-item">
                    <button wire:click="setTab('products')" class="nav-link {{ $activeTab === 'products' ? 'active' : '' }}">
                        <i class="ti ti-list me-1"></i> {{ __('All Items') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button wire:click="setTab('stock')" class="nav-link {{ $activeTab === 'stock' ? 'active' : '' }}">
                        <i class="ti ti-chart-bar me-1"></i> {{ __('Stock Report') }}
                    </button>
                </li>
            </ul>
        </div>

        {{-- Toolbar --}}
        <div class="card-body pb-0">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-4">
                    <div class="input-group">
                        <span class="input-group-text bg-body"><i class="ti ti-search"></i></span>
                        <input type="search" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search by name, SKU or barcode...') }}" aria-label="{{ __('Search items') }}">
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-auto">
                    <div class="btn-group w-100" role="group" aria-label="{{ __('Item type') }}">
                        <button type="button" wire:click="$set('typeFilter', '')" class="btn btn-sm {{ $typeFilter === '' ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ __('All') }}</button>
                        <button type="button" wire:click="$set('typeFilter', 'product')" class="btn btn-sm {{ $typeFilter === 'product' ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ __('Products') }}</button>
                        <button type="button" wire:click="$set('typeFilter', 'Service')" class="btn btn-sm {{ $typeFilter === 'Service' ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ __('Services') }}</button>
                    </div>
                </div>
                <div class="col-6 col-sm-3 col-lg">
                    <select wire:model.live="categoryFilter" class="form-select form-select-sm" aria-label="{{ __('Category') }}">
                        <option value="">{{ __('All categories') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" wire:key="category-option-{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-sm-3 col-lg">
                    <select wire:model.live="unitFilter" class="form-select form-select-sm" aria-label="{{ __('Unit') }}">
                        <option value="">{{ __('All units') }}</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" wire:key="unit-option-{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-sm-3 col-lg">
                    <select wire:model.live="statusFilter" class="form-select form-select-sm" aria-label="{{ __('Status') }}">
                        <option value="">{{ __('Any status') }}</option>
                        <option value="active">{{ __('Active') }}</option>
                        <option value="inactive">{{ __('Inactive') }}</option>
                    </select>
                </div>
                <div class="col-6 col-sm-3 col-lg">
                    <select wire:model.live="stockFilter" class="form-select form-select-sm" aria-label="{{ __('Stock level') }}">
                        <option value="">{{ __('Any stock level') }}</option>
                        <option value="low">{{ __('Low stock (<') }} {{ \App\Livewire\Owner\Items\Listitems::LOW_STOCK_THRESHOLD }})</option>
                        <option value="out">{{ __('Out of stock') }}</option>
                    </select>
                </div>
            </div>

            {{-- Active filter chips --}}
            @php
                $activeFilters = array_filter([
                    'search' => $search !== '' ? (__('Search').': "').$search.'"' : null,
                    'typeFilter' => $typeFilter !== '' ? ($typeFilter === 'Service' ? __('Services') : __('Products')) : null,
                    'categoryFilter' => $categoryFilter !== '' ? (__('Category').': ').($categories->firstWhere('id', $categoryFilter)?->name ?? '-') : null,
                    'unitFilter' => $unitFilter !== '' ? (__('Unit').': ').($units->firstWhere('id', $unitFilter)?->name ?? '-') : null,
                    'statusFilter' => $statusFilter !== '' ? ucfirst($statusFilter) : null,
                    'stockFilter' => $stockFilter !== '' ? ($stockFilter === 'out' ? __('Out of stock') : __('Low stock')) : null,
                ]);
            @endphp
            @if(count($activeFilters) > 0)
                <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                    <small class="text-muted">{{ __('Filtered by') }}:</small>
                    @foreach($activeFilters as $property => $label)
                        <button type="button" wire:key="filter-chip-{{ $property }}" wire:click="$set('{{ $property }}', '')" class="btn btn-sm btn-light border filter-chip" title="{{ __('Remove filter') }}">
                            {{ $label }} <i class="ti ti-x ms-1"></i>
                        </button>
                    @endforeach
                    <button type="button" wire:click="clearFilters" class="btn btn-sm btn-link text-decoration-none">{{ __('Clear all') }}</button>
                </div>
            @endif
        </div>

        <div class="card-body table-wrap" data-print-area>
            <div class="table-loading" wire:loading.flex wire:target="search,typeFilter,categoryFilter,unitFilter,statusFilter,stockFilter,sortTable,setTab,quickFilter,clearFilters,selectedBusiness,perPage,gotoPage,nextPage,previousPage">
                <div class="spinner-border text-primary" role="status"><span class="visually-hidden">{{ __('Loading...') }}</span></div>
            </div>

            @if($activeTab === 'products')
                {{-- All Items --}}
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 items-table">
                        <thead>
                            <tr>
                                <th class="no-sort sn-col" style="width: 60px;">{{ __('S/N') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => __('Item')])
                                @include('livewire.owner.partials.sort-header', ['field' => 'cost_price', 'label' => __('Cost Price'), 'class' => 'text-end d-none d-lg-table-cell cost-col'])
                                @include('livewire.owner.partials.sort-header', ['field' => 'selling_price', 'label' => __('Selling Price'), 'class' => 'text-end'])
                                @include('livewire.owner.partials.sort-header', ['field' => 'profit_margin', 'label' => __('Profit Margin'), 'class' => 'text-end margin-col'])
                                <th class="text-end no-sort">{{ __('Stock') }}</th>
                                <th class="text-end no-sort actions-cell" data-print-exclude>{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $item)
                                @php
                                    $isService = $item->type === 'Service';
                                    $stock = $isService ? null : (float) ($stockData[$item->id] ?? 0);
                                    $unitLabel = $item->unit?->symbol ?? $item->unit?->name ?? '';
                                @endphp
                                <tr wire:key="item-row-{{ $item->id }}" class="item-row {{ $item->status === 'inactive' ? 'is-inactive' : '' }}">
                                    <td class="text-muted wide-only sn-col">{{ $items->firstItem() + $loop->index }}</td>
                                    <td class="name-cell">
                                        <div class="d-flex align-items-center gap-3">
                                            @if($item->image)
                                                <img src="{{ asset('storage/' . $item->image) }}" alt="" class="item-thumb" loading="lazy">
                                            @else
                                                <span class="item-thumb-placeholder"><i class="ti ti-{{ $isService ? 'tools' : 'package' }} text-muted"></i></span>
                                            @endif
                                            <div class="min-w-0">
                                                <button type="button" wire:click="viewItem('{{ $item->id }}')" class="btn btn-link p-0 fw-semibold text-body text-decoration-none text-start item-name" title="{{ __('View details') }}">{{ $item->name }}</button>
                                                @if($item->sku)
                                                    <span class="badge bg-body-tertiary text-body-secondary border ms-1" title="SKU">SKU {{ $item->sku }}</span>
                                                @endif
                                                <div class="small text-muted">
                                                    <span class="badge bg-{{ $isService ? 'success' : 'info' }}-subtle text-{{ $isService ? 'success' : 'info' }}-emphasis me-1">{{ $isService ? __('Service') : __('Product') }}</span>
                                                    {{ $item->category?->name ?? __('Uncategorised') }}
                                                    @if($item->status === 'inactive')
                                                        <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1">{{ __('Inactive') }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end d-none d-lg-table-cell text-muted cost-col">TZS {{ number_format($item->cost_price, 2) }}</td>
                                    <td class="text-end fw-semibold price-cell">TZS {{ number_format($item->selling_price, 2) }}</td>
                                    @include('livewire.owner.items.partials.margin-cell', ['item' => $item, 'class' => 'wide-only margin-col'])
                                    <td class="text-end">
                                        @if($isService)
                                            <span class="text-muted small">{{ __('N/A') }}</span>
                                        @elseif($stock <= 0)
                                            <span class="badge bg-danger-subtle text-danger-emphasis">{{ __('Out of stock') }}</span>
                                        @else
                                            <span class="badge bg-{{ $stock < \App\Livewire\Owner\Items\Listitems::LOW_STOCK_THRESHOLD ? 'warning' : 'success' }}-subtle text-{{ $stock < \App\Livewire\Owner\Items\Listitems::LOW_STOCK_THRESHOLD ? 'warning' : 'success' }}-emphasis">
                                                {{ rtrim(rtrim(number_format($stock, 2), '0'), '.') }} {{ $unitLabel }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-end actions-cell" data-print-exclude>
                                        <div class="row-actions">
                                            <a href="{{ route('owner.items.edit', ['itemId' => $item->id]) }}" class="btn btn-sm btn-primary" aria-label="{{ __('Edit') }} {{ $item->name }}">
                                                <i class="ti ti-pencil"></i> {{ __('Edit') }}
                                            </a>
                                            @if($isService)
                                                <button type="button" wire:click="viewItem('{{ $item->id }}')" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('View') }} {{ $item->name }}">
                                                    <i class="ti ti-eye"></i> {{ __('View') }}
                                                </button>
                                            @else
                                                <button type="button" wire:click="openStockModal('{{ $item->id }}')" class="btn btn-sm btn-outline-primary" title="{{ __('Adjust stock') }}" aria-label="{{ __('Adjust stock for') }} {{ $item->name }}">
                                                    <i class="ti ti-packages"></i> {{ __('Stock') }}
                                                </button>
                                            @endif
                                            <div class="dropdown">
                                                {{-- "fixed" keeps the menu from being cut off by the scrolling table --}}
                                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="{{ __('More actions for') }} {{ $item->name }}">
                                                    {{ __('More') }} <i class="ti ti-chevron-down"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                    <li>
                                                        <button class="dropdown-item" wire:click="viewItem('{{ $item->id }}')">
                                                            <i class="ti ti-eye me-2"></i> {{ __('View details') }}
                                                        </button>
                                                    </li>
                                                    <li>
                                                        <a href="{{ route('owner.history', ['itemId' => $item->id]) }}" class="dropdown-item">
                                                            <i class="ti ti-history me-2"></i> {{ __('Item history') }}
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <button class="dropdown-item" wire:click="toggleStatus('{{ $item->id }}')">
                                                            <i class="ti ti-toggle-{{ $item->status === 'active' ? 'right' : 'left' }} me-2"></i>
                                                            {{ $item->status === 'active' ? __('Deactivate') : __('Activate') }}
                                                        </button>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <button class="dropdown-item text-danger" wire:click="delete('{{ $item->id }}')" wire:confirm="{{ __('Delete :item? This cannot be undone.', ['item' => $item->name]) }}">
                                                            <i class="ti ti-trash me-2"></i> {{ __('Delete') }}
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        @include('livewire.owner.items.partials.empty-state', ['icon' => 'ti-package-off'])
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                {{-- Stock Report --}}
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 60px;">{{ __('S/N') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'name', 'label' => __('Item')])
                                <th class="text-end">{{ __('Current Stock') }}</th>
                                @include('livewire.owner.partials.sort-header', ['field' => 'stock_value_cost', 'label' => __('Stock Value (Cost)'), 'class' => 'text-end'])
                                @include('livewire.owner.partials.sort-header', ['field' => 'stock_value_sell', 'label' => __('Stock Value (Sell)'), 'class' => 'text-end'])
                                @include('livewire.owner.partials.sort-header', ['field' => 'profit_margin', 'label' => __('Profit Margin'), 'class' => 'text-end'])
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $item)
                                @php
                                    $isService = $item->type === 'Service';
                                    $stock = $isService ? 0 : ($stockData[$item->id] ?? 0);
                                    $stockValueCost = $isService ? 0 : ($stock * $item->cost_price);
                                    $stockValueSell = $isService ? 0 : ($stock * $item->selling_price);
                                @endphp
                                <tr wire:key="stock-row-{{ $item->id }}">
                                    <td class="text-muted">{{ $items->firstItem() + $loop->index }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $item->name }} @if($item->sku)<span class="badge bg-body-tertiary text-body-secondary border ms-1" title="SKU">SKU {{ $item->sku }}</span>@endif</div>
                                        <small class="text-muted">{{ $item->category?->name ?? __('Uncategorised') }} · {{ $item->unit?->name ?? '-' }}</small>
                                    </td>
                                    <td class="text-end">
                                        @if($isService)
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ __('Service') }}</span>
                                        @else
                                            <div class="fw-semibold {{ $stock <= 0 ? 'text-danger' : '' }}">{{ number_format($stock, 2) }}</div>
                                            @if($stock <= 0)
                                                <span class="badge bg-danger-subtle text-danger-emphasis">{{ __('Out of stock') }}</span>
                                            @elseif($stock < \App\Livewire\Owner\Items\Listitems::LOW_STOCK_THRESHOLD)
                                                <span class="badge bg-warning-subtle text-warning-emphasis">{{ __('Low stock') }}</span>
                                            @else
                                                <span class="badge bg-success-subtle text-success-emphasis">{{ __('In stock') }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($isService)
                                            <span class="text-muted small">{{ __('N/A') }}</span>
                                        @else
                                            TZS {{ number_format($stockValueCost, 2) }}
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold">
                                        @if($isService)
                                            <span class="text-muted small">{{ __('N/A') }}</span>
                                        @else
                                            TZS {{ number_format($stockValueSell, 2) }}
                                        @endif
                                    </td>
                                    {{-- Products show potential profit on stock held; services have no stock, so per-unit profit --}}
                                    @include('livewire.owner.items.partials.margin-cell', [
                                        'item' => $item,
                                        'profitAmount' => $isService ? null : $stockValueSell - $stockValueCost,
                                    ])
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        @include('livewire.owner.items.partials.empty-state', ['icon' => 'ti-chart-bar-off'])
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($items->count() > 0)
                            <tfoot class="table-dark">
                                @php
                                    $totalStockValueCost = 0;
                                    $totalStockValueSell = 0;
                                    foreach($items as $item) {
                                        if ($item->type !== 'Service') {
                                            $stock = $stockData[$item->id] ?? 0;
                                            $totalStockValueCost += $stock * $item->cost_price;
                                            $totalStockValueSell += $stock * $item->selling_price;
                                        }
                                    }
                                @endphp
                                <tr>
                                    <td colspan="3" class="text-end fw-bold">{{ __('Total Stock Value') }}:</td>
                                    <td class="text-end fw-bold">TZS {{ number_format($totalStockValueCost, 2) }}</td>
                                    <td class="text-end fw-bold">TZS {{ number_format($totalStockValueSell, 2) }}</td>
                                    @include('livewire.owner.items.partials.margin-cell', [
                                        'item' => null,
                                        'margin' => $totalStockValueSell > 0 ? ($totalStockValueSell - $totalStockValueCost) * 100 / $totalStockValueSell : null,
                                        'profitAmount' => $totalStockValueSell - $totalStockValueCost,
                                        'dark' => true,
                                    ])
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            @endif
        </div>

        {{-- Footer: page size + pagination --}}
        @if($items instanceof \Illuminate\Pagination\LengthAwarePaginator && $items->total() > 0)
            <div class="card-footer bg-transparent d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div class="d-flex align-items-center gap-2 text-muted small">
                    <span>{{ __('Show') }}</span>
                    <select wire:model.live="perPage" class="form-select form-select-sm" style="width: auto;" aria-label="{{ __('Items per page') }}">
                        @foreach([10, 25, 50, 100] as $size)
                            <option value="{{ $size }}">{{ $size }}</option>
                        @endforeach
                    </select>
                    <span>{{ __('per page') }} · {{ __(':first_item–:last_item of :count', ['first_item' => $items->firstItem(), 'last_item' => $items->lastItem(), 'count' => $items->total()]) }}</span>
                </div>
                @if($items->hasPages())
                    {{ $items->links() }}
                @endif
            </div>
        @endif
    </div>

    {{-- View Item Modal --}}
    @if($showViewModal && $viewingItem)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title"><i class="ti ti-eye me-2"></i>{{ __('Item Details') }}</h5>
                        <button type="button" class="btn-close" wire:click="closeViewModal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            @if($viewingItem->image)
                                <img src="{{ asset('storage/' . $viewingItem->image) }}" alt="" class="rounded-3" style="width: 88px; height: 88px; object-fit: cover;">
                            @else
                                <div class="bg-body-tertiary rounded-3 d-inline-flex align-items-center justify-content-center" style="width: 88px; height: 88px;">
                                    <i class="ti ti-photo fs-1 text-muted"></i>
                                </div>
                            @endif
                            <div>
                                <h5 class="mb-1">{{ $viewingItem->name }}</h5>
                                <span class="badge bg-{{ $viewingItem->type === 'Service' ? 'success' : 'info' }}-subtle text-{{ $viewingItem->type === 'Service' ? 'success' : 'info' }}-emphasis">{{ $viewingItem->type === 'Service' ? __('Service') : __('Product') }}</span>
                                <span class="badge bg-{{ $viewingItem->status === 'active' ? 'success' : 'secondary' }}">{{ __(ucfirst($viewingItem->status)) }}</span>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-4">
                                <div class="small text-muted">{{ __('Cost') }}</div>
                                <div class="fw-semibold">TZS {{ number_format($viewingItem->cost_price, 2) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted">{{ __('Selling') }}</div>
                                <div class="fw-bold text-primary">TZS {{ number_format($viewingItem->selling_price, 2) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted">{{ __('Margin') }}</div>
                                <div class="fw-semibold">
                                    {{ $viewingItem->selling_price > 0 ? number_format(($viewingItem->selling_price - $viewingItem->cost_price) * 100 / $viewingItem->selling_price, 1).'%' : '-' }}
                                </div>
                            </div>
                        </div>

                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted fw-normal">SKU</dt>
                            <dd class="col-7">{{ $viewingItem->sku ?? '-' }}</dd>
                            <dt class="col-5 text-muted fw-normal">{{ __('Barcode') }}</dt>
                            <dd class="col-7">{{ $viewingItem->barcode ?: '-' }}</dd>
                            <dt class="col-5 text-muted fw-normal">{{ __('Description') }}</dt>
                            <dd class="col-7">{{ $viewingItem->description ?: '-' }}</dd>
                            <dt class="col-5 text-muted fw-normal">{{ __('Category') }}</dt>
                            <dd class="col-7">{{ $viewingItem->category?->name ?? '-' }}</dd>
                            <dt class="col-5 text-muted fw-normal">{{ __('Unit') }}</dt>
                            <dd class="col-7">{{ $viewingItem->unit?->name ?? '-' }}</dd>
                            <dt class="col-5 text-muted fw-normal">{{ __('Market Price') }}</dt>
                            <dd class="col-7">{{ $viewingItem->market_price ? 'TZS ' . number_format($viewingItem->market_price, 2) : '-' }}</dd>
                            <dt class="col-5 text-muted fw-normal">{{ __('Commission') }}</dt>
                            <dd class="col-7 mb-0">
                                @if($viewingItem->commission)
                                    {{ $viewingItem->commission_type === 'percentage' ? $viewingItem->commission . '%' : 'TZS ' . number_format($viewingItem->commission, 2) }}
                                @else
                                    -
                                @endif
                            </dd>
                        </dl>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-light" wire:click="closeViewModal">{{ __('Close') }}</button>
                        <a href="{{ route('owner.items.edit', ['itemId' => $viewingItem->id]) }}" class="btn btn-primary">
                            <i class="ti ti-pencil me-1"></i> {{ __('Edit') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Stock Modal --}}
    @if($showStockModal && $stockItem)
        @php
            $currentStock = (float) $this->getCurrentStock($stockItem->id);
            $stockUnit = $stockItem->unit?->symbol ?? $stockItem->unit?->name ?? 'units';
        @endphp
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow"
                     x-data="{ type: @entangle('stockType'), qty: @entangle('stockQuantity'), current: {{ $currentStock }} }">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title"><i class="ti ti-packages me-2"></i>{{ __('Adjust Stock') }}</h5>
                        <button type="button" class="btn-close" wire:click="closeStockModal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="fw-semibold mb-3">{{ $stockItem->name }}</div>

                        <div class="btn-group w-100 mb-3" role="group" aria-label="{{ __('Stock movement') }}">
                            <button type="button" class="btn" :class="type === 'in' ? 'btn-success' : 'btn-outline-success'" @click="type = 'in'">
                                <i class="ti ti-plus me-1"></i> {{ __('Stock In') }}
                            </button>
                            <button type="button" class="btn" :class="type === 'out' ? 'btn-danger' : 'btn-outline-danger'" @click="type = 'out'">
                                <i class="ti ti-minus me-1"></i> {{ __('Stock Out') }}
                            </button>
                        </div>

                        <label class="form-label">{{ __('Quantity') }} <span class="text-danger">*</span></label>
                        <div class="input-group input-group-lg mb-1">
                            <input type="number" x-model.number="qty" x-init="$nextTick(() => $el.select())" wire:keydown.enter="saveStock"
                                   class="form-control @error('stockQuantity') is-invalid @enderror" placeholder="0" step="0.01" min="0" inputmode="decimal">
                            <span class="input-group-text">{{ $stockUnit }}</span>
                        </div>
                        @error('stockQuantity')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror

                        <div class="d-flex justify-content-between align-items-center bg-body-tertiary rounded-3 p-3 mt-3">
                            <div class="text-center">
                                <div class="small text-muted">{{ __('Current') }}</div>
                                <div class="fw-semibold">{{ rtrim(rtrim(number_format($currentStock, 2), '0'), '.') }}</div>
                            </div>
                            <i class="ti ti-arrow-right text-muted"></i>
                            <div class="text-center">
                                <div class="small text-muted">{{ __('After') }}</div>
                                <div class="fw-bold"
                                     x-text="(current + (type === 'in' ? 1 : -1) * (Number(qty) || 0)).toLocaleString(undefined, { maximumFractionDigits: 2 })"
                                     :class="(current + (type === 'in' ? 1 : -1) * (Number(qty) || 0)) < 0 ? 'text-danger' : 'text-success'"></div>
                            </div>
                        </div>
                        <small class="text-danger d-block mt-2" x-show="type === 'out' && (Number(qty) || 0) > current" x-cloak>
                            <i class="ti ti-alert-circle me-1"></i> {{ __('You can\'t remove more than the current stock.') }}
                        </small>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-light" wire:click="closeStockModal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-primary" wire:click="saveStock" wire:loading.attr="disabled" wire:target="saveStock"
                                :disabled="type === 'out' && (Number(qty) || 0) > current">
                            <span wire:loading.remove wire:target="saveStock"><i class="ti ti-device-floppy me-1"></i> {{ __('Save') }}</span>
                            <span wire:loading wire:target="saveStock"><span class="spinner-border spinner-border-sm me-1"></span> {{ __('Saving...') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
