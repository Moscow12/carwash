<div class="pos-container" x-data="{ view: 'products' }" :data-view="view">
    <style>
        .pos-container {
            --pos-surface: var(--ds-body-bg);
            --pos-muted: var(--ds-tertiary-bg);
            --pos-border: var(--ds-border-color);
            --pos-cart-width: 400px;
            display: flex;
            flex-direction: column;
            background: var(--pos-muted);
            border: 1px solid var(--pos-border);
            border-radius: 16px;
            box-shadow: 0 8px 28px rgba(var(--ds-black-rgb, 0, 0, 0), .06);
            overflow: clip;
        }

        @media (min-width: 992px) {
            .pos-container { height: calc(100dvh - 130px); min-height: 560px; }
            .product-grid { overflow-y: auto; flex: 1; }
        }

        /* Header */
        .pos-header {
            background: var(--pos-surface);
            border-bottom: 1px solid var(--pos-border);
            padding: 10px 16px;
        }

        .pos-header .store-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* Layout */
        .pos-main {
            display: flex;
            flex: 1;
            min-height: 0;
        }

        .pos-products {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .pos-cart {
            width: var(--pos-cart-width);
            flex-shrink: 0;
            background: var(--pos-surface);
            border-left: 1px solid var(--pos-border);
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        /* Mobile tabs */
        .pos-tabs {
            display: none;
            background: var(--pos-surface);
            border-bottom: 1px solid var(--pos-border);
            padding: 6px;
            gap: 6px;
        }

        .pos-tabs button {
            flex: 1;
            border: 0;
            border-radius: 10px;
            padding: 10px;
            font-weight: 600;
            background: transparent;
            color: var(--ds-secondary-color);
        }

        .pos-tabs button.active {
            background: var(--ds-primary-bg-subtle);
            color: var(--ds-primary-text-emphasis);
        }

        .pos-mobile-bar {
            display: none;
        }

        @media (max-width: 991.98px) {
            .pos-tabs { display: flex; }
            .pos-cart {
                width: 100%;
                border-left: 0;
            }
            .pos-cart .cart-footer {
                position: sticky;
                bottom: 0;
                z-index: 5;
                box-shadow: 0 -6px 16px rgba(0, 0, 0, .06);
            }
            .pos-container[data-view="products"] .pos-cart { display: none; }
            .pos-container[data-view="cart"] .pos-products { display: none; }
            .pos-container[data-view="products"] .pos-mobile-bar { display: block; }
            .pos-products { padding-bottom: 84px; }
        }

        .pos-mobile-bar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            padding: 10px 12px calc(10px + env(safe-area-inset-bottom));
            background: var(--pos-surface);
            border-top: 1px solid var(--pos-border);
            z-index: 1030;
        }

        /* Category chips */
        .category-chips {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 2px;
            scrollbar-width: none;
        }

        .category-chips::-webkit-scrollbar { display: none; }

        .category-chips .btn {
            white-space: nowrap;
            border-radius: 999px;
            flex-shrink: 0;
        }

        /* Product grid */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 12px;
            padding: 16px;
            align-content: start;
        }

        @media (max-width: 575.98px) {
            .product-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; padding: 12px; }
        }

        .product-card {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: stretch; /* Chrome defaults buttons to flex-start */
            gap: 6px;
            width: 100%;
            text-align: left;
            background: var(--pos-surface);
            border: 1px solid var(--pos-border);
            border-radius: 14px;
            padding: 10px;
            color: inherit;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .04);
            transition: border-color .18s, box-shadow .18s, transform .18s;
            animation: pos-rise .3s ease-out backwards;
            -webkit-tap-highlight-color: transparent;
        }

        .product-card:focus-visible { outline: 3px solid rgba(var(--ds-primary-rgb), .35); outline-offset: 2px; }
        .product-card.in-cart { border-color: var(--ds-primary); box-shadow: 0 0 0 1px var(--ds-primary); }

        /* Touch screens keep :hover after a tap, so only lift cards for a real pointer */
        @media (hover: hover) {
            .product-card:hover { border-color: var(--ds-primary); transform: translateY(-3px); }
            .product-card:not(.in-cart):hover { box-shadow: 0 8px 20px rgba(var(--ds-primary-rgb), .16); }
            .product-card:hover .product-thumb img,
            .product-card:hover .product-thumb > .ti { transform: scale(1.08); }
            .product-card:hover .product-add { background: var(--ds-primary); color: #fff; }
        }

        .product-card:active { transform: scale(.96); }

        .product-add {
            width: 28px;
            height: 28px;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: var(--ds-primary-bg-subtle);
            color: var(--ds-primary-text-emphasis);
            transition: background-color .18s, color .18s;
        }

        .product-thumb {
            aspect-ratio: 4 / 3;
            border-radius: 10px;
            background: var(--ds-info-bg-subtle);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .product-thumb.is-service { background: var(--ds-primary-bg-subtle); }
        .product-thumb.has-image { background: var(--pos-muted); }
        .product-thumb.has-image > .ti { display: none; }
        .product-thumb img,
        .product-thumb > .ti { transition: transform .25s; }

        .product-thumb img { width: 100%; height: 100%; object-fit: cover; }

        .product-name {
            font-weight: 600;
            font-size: .875rem;
            line-height: 1.25;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.5em;
        }

        .product-qty-badge {
            position: absolute;
            top: 6px;
            right: 6px;
            min-width: 26px;
            height: 26px;
            border-radius: 13px;
            padding: 0 7px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .8rem;
            font-weight: 700;
            background: var(--ds-primary);
            color: #fff;
            box-shadow: 0 2px 6px rgba(0, 0, 0, .2);
            z-index: 1;
            animation: pos-pop .25s ease-out;
        }

        /* Cart */
        .cart-items {
            flex: 1;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .cart-line {
            padding: 12px 16px;
            border-bottom: 1px solid var(--pos-border);
            animation: pos-slide .25s ease-out;
        }

        .qty-stepper {
            display: inline-flex;
            align-items: center;
            border: 1px solid var(--pos-border);
            border-radius: 10px;
            overflow: hidden;
        }

        .qty-stepper button {
            width: 38px;
            height: 38px;
            border: 0;
            background: var(--pos-muted);
            color: inherit;
            transition: background-color .15s, color .15s;
        }

        .qty-stepper button:hover { background: var(--ds-primary-bg-subtle); color: var(--ds-primary-text-emphasis); }

        .qty-stepper input {
            width: 48px;
            height: 38px;
            border: 0;
            text-align: center;
            font-weight: 600;
            background: transparent;
            color: inherit;
            -moz-appearance: textfield;
        }

        .qty-stepper input::-webkit-outer-spin-button,
        .qty-stepper input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

        .qty-parts { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
        .qty-parts button { min-height: 34px; padding: 4px 12px; border: 1px solid var(--pos-border); border-radius: 8px; background: transparent; color: inherit; font-size: .8125rem; font-weight: 600; }
        .qty-parts button:hover, .qty-parts button.active { background: var(--ds-primary-bg-subtle); border-color: var(--ds-primary); color: var(--ds-primary-text-emphasis); }

        .price-btn { padding: 2px 6px; margin-left: -6px; border: 0; border-radius: 6px; background: transparent; color: var(--ds-secondary-color); font-size: .8125rem; min-height: 28px; }
        .price-btn:hover, .price-btn:focus-visible { background: var(--ds-primary-bg-subtle); color: var(--ds-primary-text-emphasis); }
        .price-editor { border-radius: 10px; background: var(--pos-muted); padding: 10px; animation: pos-fade .15s ease-out; }

        .cart-footer {
            border-top: 1px solid var(--pos-border);
            padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
            background: var(--pos-surface);
        }

        .pay-btn {
            min-height: 52px;
            font-weight: 600;
            border-radius: 12px;
            transition: transform .12s, box-shadow .18s, background-color .15s, color .15s;
        }

        .pay-btn:not(:disabled):active { transform: scale(.97); }
        .pay-btn.btn-success:not(:disabled) { box-shadow: 0 6px 16px rgba(var(--ds-success-rgb), .28); }

        .pos-field {
            border-radius: 12px;
            padding: 10px 12px;
            min-height: 60px;
            background: var(--pos-muted);
            border: 1px solid var(--pos-border);
            transition: border-color .15s, box-shadow .15s;
        }

        .pos-field:focus-within { border-color: var(--ds-primary); box-shadow: 0 0 0 3px rgba(var(--ds-primary-rgb), .14); }

        .served-by { background: var(--ds-primary-bg-subtle); }

        .pos-field .avatar-initials {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--ds-primary);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            flex-shrink: 0;
        }

        .customer-field .avatar-initials {
            background: var(--ds-secondary-bg);
            color: var(--ds-secondary-color);
        }

        .pos-field .field-action {
            width: 36px;
            height: 36px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            flex-shrink: 0;
        }

        /* Customer search */
        .customer-search { position: relative; }
        .customer-search-input {
            width: 100%;
            border: 0;
            padding: 0;
            background: transparent;
            font-weight: 600;
            font-size: .875rem;
            color: inherit;
            outline: none;
            min-height: 24px;
        }
        .customer-search-input::placeholder { color: var(--ds-secondary-color); font-weight: 500; }
        .customer-results {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            right: 0;
            z-index: 1050;
            background: var(--pos-surface);
            border: 1px solid var(--pos-border);
            border-radius: 12px;
            max-height: 320px;
            overflow-y: auto;
        }
        .customer-result {
            display: flex;
            align-items: center;
            gap: .75rem;
            width: 100%;
            padding: .6rem .9rem;
            border: 0;
            border-bottom: 1px solid var(--pos-border);
            background: transparent;
            color: inherit;
            text-align: left;
        }
        .customer-result:last-child { border-bottom: 0; }
        .customer-result:hover, .customer-result:focus { background: var(--ds-primary-bg-subtle); outline: none; }
        .customer-field.has-balance { background: var(--ds-danger-bg-subtle); }
        .customer-field.has-balance .avatar-initials { background: var(--ds-danger); color: #fff; }

        .date-field.is-backdated { background: var(--ds-warning-bg-subtle); border-color: var(--ds-warning); }
        .date-field.is-backdated .avatar-initials { background: var(--ds-warning); color: #000; }

        .pos-container .pos-field .form-select {
            border: 0;
            background-color: transparent;
            color: var(--ds-body-color);
            font-weight: 600;
            padding-left: 0;
            min-height: auto;
            box-shadow: none !important;
        }

        .pos-toast {
            position: fixed;
            top: 70px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1090;
            width: min(92vw, 480px);
        }

        .cart-empty-icon {
            width: 88px;
            height: 88px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px dashed var(--pos-border);
            border-radius: 50%;
            background: var(--pos-muted);
            color: var(--ds-secondary-color);
        }

        .cart-total { display: inline-block; animation: pos-bump .25s ease-out; }

        /* Thin bar along the top of the products while the page is working */
        .pos-progress { position: relative; height: 0; z-index: 2; }
        .pos-progress span {
            position: absolute;
            inset: 0 0 auto;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--ds-primary), transparent);
            background-size: 40% 100%;
            background-repeat: no-repeat;
            animation: pos-progress 1s linear infinite;
        }

        .pos-container .modal { animation: pos-fade .18s ease-out; }
        .pos-container .modal-content { overflow: hidden; animation: pos-pop-in .22s ease-out; }

        @keyframes pos-rise { from { opacity: 0; transform: translateY(10px); } }
        @keyframes pos-slide { from { opacity: 0; transform: translateX(16px); } }
        @keyframes pos-pop { from { transform: scale(.4); } 70% { transform: scale(1.15); } }
        @keyframes pos-bump { 40% { transform: scale(1.08); } }
        @keyframes pos-fade { from { opacity: 0; } }
        @keyframes pos-pop-in { from { opacity: 0; transform: translateY(12px) scale(.97); } }
        @keyframes pos-progress { from { background-position: -70% 0; } to { background-position: 170% 0; } }

        @media (prefers-reduced-motion: reduce) {
            .pos-container *:not(.spinner-border) { animation: none !important; transition: none !important; }
        }

        /* Touch-friendly inputs; 16px avoids iOS zoom */
        .pos-container .form-control,
        .pos-container .form-select { min-height: 44px; }

        @media (max-width: 575.98px) {
            .pos-container .form-control,
            .pos-container .form-select { font-size: 16px; }
        }
    </style>

    {{-- Header --}}
    <div class="pos-header">
        <div class="d-flex justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="store-icon bg-primary-subtle text-primary"><i class="ti ti-building-store fs-4"></i></span>
                <div class="min-w-0">
                    @if(count($ownerBusinesses) > 1)
                        <select wire:model.live="selectedBusiness" class="form-select form-select-sm fw-semibold border-0 ps-0 bg-transparent shadow-none" style="min-height: auto;" aria-label="{{ __('Business') }}">
                            @foreach($ownerBusinesses as $id => $name)
                                <option value="{{ $id }}" wire:key="pos-business-{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    @else
                        <div class="fw-semibold text-truncate">{{ $ownerBusinesses[$selectedBusiness] ?? __('No business') }}</div>
                    @endif
                    <small class="text-muted d-none d-sm-block">{{ now()->translatedFormat('D, M d Y · H:i') }}</small>
                </div>
            </div>
            <div class="d-flex gap-2 align-items-center">
                <button wire:click="openRecentModal" class="btn btn-sm btn-outline-secondary" title="{{ __('Recent sales') }}">
                    <i class="ti ti-history"></i><span class="d-none d-md-inline ms-1">{{ __('Recent') }}</span>
                </button>
                <a href="{{ route('owner.dashboard') }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Back to dashboard') }}">
                    <i class="ti ti-arrow-left"></i><span class="d-none d-md-inline ms-1">{{ __('Back') }}</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if (session()->has('message'))
        <div class="pos-toast" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition>
            <div class="alert alert-success shadow d-flex align-items-center mb-0 py-2" role="alert">
                <i class="ti ti-circle-check me-2 fs-5"></i>
                <div class="flex-grow-1">{{ session('message') }}</div>
                <button type="button" class="btn-close ms-2" @click="show = false"></button>
            </div>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="pos-toast" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition>
            <div class="alert alert-danger shadow d-flex align-items-center mb-0 py-2" role="alert">
                <i class="ti ti-alert-circle me-2 fs-5"></i>
                <div class="flex-grow-1">{{ session('error') }}</div>
                <button type="button" class="btn-close ms-2" @click="show = false"></button>
            </div>
        </div>
    @endif

    {{-- Mobile Tabs --}}
    <div class="pos-tabs">
        <button type="button" :class="{ 'active': view === 'products' }" @click="view = 'products'">
            <i class="ti ti-layout-grid me-1"></i> {{ __('Products') }}
        </button>
        <button type="button" :class="{ 'active': view === 'cart' }" @click="view = 'cart'">
            <i class="ti ti-shopping-cart me-1"></i> {{ __('Cart') }}
            @if($cartItemsCount > 0)
                <span class="badge rounded-pill bg-danger ms-1">{{ $cartItemsCount }}</span>
            @endif
        </button>
    </div>

    <div class="pos-main">
        {{-- Products --}}
        <section class="pos-products">
            <div class="p-3 pb-2 bg-body border-bottom">
                <div class="input-group mb-2">
                    <span class="input-group-text bg-body"><i class="ti ti-search"></i></span>
                    <input type="search" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search products or services...') }}" aria-label="{{ __('Search products') }}">
                    <button wire:click="openScanner" class="btn btn-primary" type="button" title="{{ __('Scan barcode') }}">
                        <i class="ti ti-scan"></i><span class="d-none d-sm-inline ms-1">{{ __('Scan') }}</span>
                    </button>
                </div>
                @if(count($availableCategories) > 0)
                    <div class="category-chips">
                        <button type="button" wire:click="$set('selectedCategory', '')" class="btn btn-sm {{ $selectedCategory === '' ? 'btn-primary' : 'btn-outline-secondary' }}">
                            {{ __('All') }}
                        </button>
                        @foreach($availableCategories as $categoryId => $categoryName)
                            <button type="button" wire:key="category-chip-{{ $categoryId }}" wire:click="$set('selectedCategory', '{{ $categoryId }}')" class="btn btn-sm {{ $selectedCategory === $categoryId ? 'btn-primary' : 'btn-outline-secondary' }}">
                                {{ $categoryName }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            @php
                $cartQuantities = collect($cart)->groupBy('id')->map(fn ($lines) => round($lines->sum('quantity'), 3));
            @endphp
            <div class="pos-progress" aria-hidden="true">
                <span wire:loading.delay wire:target="search,selectedCategory,selectedBusiness,addToCart"></span>
            </div>
            <div class="product-grid" wire:loading.class="opacity-75" wire:target="search,selectedCategory">
                @forelse($availableItems as $item)
                    @php $inCartQuantity = $cartQuantities[$item['id']] ?? 0; @endphp
                    <button type="button"
                            wire:key="product-{{ $item['id'] }}"
                            wire:click="addToCart('{{ $item['id'] }}')"
                            class="product-card {{ $inCartQuantity > 0 ? 'in-cart' : '' }}"
                            style="animation-delay: {{ min($loop->index, 14) * 20 }}ms"
                            title="{{ $item['name'] }}">
                        @if($inCartQuantity > 0)
                            <span class="product-qty-badge" wire:key="product-qty-{{ $item['id'] }}-{{ $inCartQuantity }}">{{ $inCartQuantity + 0 }}</span>
                        @endif
                        <div class="product-thumb {{ $item['type'] === 'Service' ? 'is-service' : '' }} {{ !empty($item['image']) ? 'has-image' : '' }}">
                            @if(!empty($item['image']))
                                <img src="{{ asset('storage/' . $item['image']) }}" alt="" loading="lazy" onerror="this.parentElement.classList.remove('has-image'); this.remove()">
                            @endif
                            <i class="ti ti-{{ $item['type'] === 'Service' ? 'car-garage text-primary' : 'package text-info' }} fs-1"></i>
                        </div>
                        <div class="product-name">{{ $item['name'] }}</div>
                        @if($item['track_batch'] ?? false)
                            @php $shelf = $this->sellableBatches->get($item['id'], collect()); @endphp
                            @if($shelf->isEmpty())
                                <small class="text-danger d-block">{{ __('No unexpired stock') }}</small>
                            @else
                                <small class="d-block {{ $shelf->min('days_left') <= 30 ? 'text-danger' : 'text-muted' }}">{{ (float) $shelf->sum('quantity') }} · {{ __('Exp') }} {{ $shelf->min('expiry_date')->format('d/m/Y') }}</small>
                            @endif
                        @endif
                        <div class="d-flex justify-content-between align-items-center gap-1">
                            <span class="fw-bold text-primary small">TZS {{ number_format($item['selling_price'], 0) }}</span>
                            <span class="d-inline-flex align-items-center gap-1">
                                @if($item['require_plate_number'] === 'yes')
                                    <i class="ti ti-car text-muted" title="{{ __('Requires plate number') }}"></i>
                                @endif
                                <span class="product-add" aria-hidden="true"><i class="ti ti-plus"></i></span>
                            </span>
                        </div>
                    </button>
                @empty
                    <div class="text-center py-5 text-muted" style="grid-column: 1 / -1;">
                        <i class="ti ti-package-off fs-1 d-block mb-2"></i>
                        {{ $search || $selectedCategory ? __('No products match your filters.') : __('No products available for this business.') }}
                        @if($search || $selectedCategory)
                            <div class="mt-2">
                                <button type="button" wire:click="clearFilters" class="btn btn-sm btn-outline-primary">{{ __('Clear filters') }}</button>
                            </div>
                        @endif
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Cart --}}
        <aside class="pos-cart">
            <div class="p-3 border-bottom d-flex flex-column gap-2">
                {{-- Sale date --}}
                @if($saleDate)
                    <div class="pos-field date-field is-backdated d-flex align-items-center gap-2" wire:key="sale-date-past">
                        <span class="avatar-initials"><i class="ti ti-calendar-event"></i></span>
                        <div class="flex-grow-1 min-w-0">
                            <small class="d-block lh-1 mb-1">{{ __('Recording a past sale') }}</small>
                            <input type="date" wire:model.live="saleDate" min="2000-01-01" max="{{ today()->toDateString() }}" class="customer-search-input" aria-label="{{ __('Sale date') }}">
                        </div>
                        <button type="button" wire:click="useToday" class="btn btn-sm btn-link text-decoration-none" title="{{ __('Switch back to today') }}">
                            <i class="ti ti-arrow-back-up"></i> {{ __('Today') }}
                        </button>
                    </div>
                @else
                    <div class="pos-field date-field d-flex align-items-center gap-2" wire:key="sale-date-today">
                        <span class="avatar-initials"><i class="ti ti-calendar-event"></i></span>
                        <div class="flex-grow-1 min-w-0">
                            <small class="text-muted d-block lh-1 mb-1">{{ __('Sale date') }}</small>
                            <div class="fw-semibold small">{{ __('Today') }}</div>
                        </div>
                        <button type="button" wire:click="backdateSale" class="btn btn-sm btn-outline-secondary">{{ __('Past date') }}</button>
                    </div>
                @endif

                {{-- Served by --}}
                @php
                    $staffName = $availableStaffs[$selectedStaff] ?? null;
                    $staffInitials = $staffName ? collect(explode(' ', $staffName))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') : '?';
                @endphp
                <div class="pos-field served-by d-flex align-items-center gap-2 {{ $staffName ? '' : 'border border-danger' }}">
                    <span class="avatar-initials {{ $staffName ? '' : 'bg-danger' }}">{{ $staffInitials }}</span>
                    <div class="flex-grow-1 min-w-0">
                        <small class="text-muted d-block lh-1">{{ __('Served by') }}</small>
                        {{-- Keyed by business: a reused select keeps showing the previous option, not the staff the sale is recorded under --}}
                        <select wire:key="served-by-{{ $selectedBusiness }}" wire:model.live="selectedStaff" class="form-select form-select-sm" aria-label="{{ __('Served by') }}">
                            @if(!$staffName)
                                <option value="">{{ __('Select staff member') }}</option>
                            @endif
                            @foreach($availableStaffs as $staffId => $name)
                                <option value="{{ $staffId }}" wire:key="staff-option-{{ $staffId }}">
                                    {{ $name }}{{ $staffId === $defaultStaffId ? (' ('.__('You').')') : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if($defaultStaffId && $selectedStaff !== $defaultStaffId)
                        <button type="button" wire:click="$set('selectedStaff', '{{ $defaultStaffId }}')" class="btn btn-sm btn-link text-decoration-none" title="{{ __('Switch back to yourself') }}">
                            <i class="ti ti-arrow-back-up"></i> {{ __('Me') }}
                        </button>
                    @endif
                </div>

                {{-- Customer --}}
                @php $customer = $this->selectedCustomer; @endphp
                @if($customer)
                    <div class="pos-field customer-field d-flex align-items-center gap-2 {{ $customer['balance'] > 0 ? 'has-balance' : '' }}">
                        <span class="avatar-initials">{{ collect(explode(' ', $customer['name']))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate lh-sm">{{ $customer['name'] }}</div>
                            <small class="d-block text-truncate">
                                @if($customer['balance'] > 0)
                                    <span class="text-danger fw-semibold"><i class="ti ti-alert-circle"></i> {{ __('Owes TZS') }} {{ number_format($customer['balance'], 0) }}</span>
                                    <span class="text-muted">· {{ trans_choice(':count unpaid invoice|:count unpaid invoices', $customer['invoices']) }}</span>
                                @else
                                    <span class="text-success"><i class="ti ti-circle-check"></i> {{ __('No pending balance') }}</span>
                                    @if($customer['phone'])<span class="text-muted">· {{ $customer['phone'] }}</span>@endif
                                @endif
                            </small>
                        </div>
                        <button type="button" wire:click="clearCustomer" class="btn btn-sm btn-outline-secondary field-action" title="{{ __('Change to walk-in customer') }}" aria-label="{{ __('Remove customer') }}">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                @else
                    <div class="pos-field customer-field customer-search d-flex align-items-center gap-2"
                         x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                        <span class="avatar-initials"><i class="ti ti-user"></i></span>
                        <div class="flex-grow-1 min-w-0">
                            <small class="text-muted d-block lh-1">{{ __('Customer') }}</small>
                            <input type="search"
                                   wire:model.live.debounce.250ms="customerSearch"
                                   wire:keydown.enter.prevent="selectFirstCustomer"
                                   x-on:focus="open = true" x-on:input="open = true"
                                   class="customer-search-input" placeholder="{{ __('Walk-in · search name or phone') }}"
                                   autocomplete="off" aria-label="{{ __('Search customer by name or phone') }}">
                        </div>
                        <span wire:loading wire:target="customerSearch" class="spinner-border spinner-border-sm text-primary"></span>
                        <button type="button" wire:click="openCustomerModal" class="btn btn-sm btn-outline-primary field-action" title="{{ __('Add new customer') }}" aria-label="{{ __('Add new customer') }}">
                            <i class="ti ti-user-plus"></i>
                        </button>

                        @if(trim($customerSearch) !== '')
                            <div class="customer-results shadow" x-show="open" x-transition.opacity>
                                @forelse($this->customerResults as $result)
                                    <button type="button" wire:key="customer-result-{{ $result['id'] }}" wire:click="selectCustomer('{{ $result['id'] }}')" class="customer-result">
                                        <span class="min-w-0">
                                            <span class="d-block fw-semibold text-truncate">{{ $result['name'] }}</span>
                                            <small class="text-muted">{{ $result['phone'] ?: __('No phone') }}</small>
                                        </span>
                                        @if($result['balance'] > 0)
                                            <span class="badge bg-danger-subtle text-danger-emphasis ms-auto">{{ __('Owes TZS') }} {{ number_format($result['balance'], 0) }}</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success-emphasis ms-auto">{{ __('No balance') }}</span>
                                        @endif
                                    </button>
                                @empty
                                    <div class="p-3 text-center small text-muted">
                                        {{ __('No customer matches "') }}{{ $customerSearch }}".
                                        <button type="button" wire:click="openCustomerModal" class="btn btn-sm btn-primary d-block mx-auto mt-2">
                                            <i class="ti ti-user-plus me-1"></i> {{ __('Add ":customer_search" as new customer', ['customer_search' => Str::limit($customerSearch, 20)]) }}
                                        </button>
                                    </div>
                                @endforelse
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Cart lines --}}
            <div class="cart-items">
                @forelse($cart as $key => $item)
                    <div class="cart-line" wire:key="cart-line-{{ $key }}">
                        <div class="d-flex justify-content-between gap-2">
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate">{{ $item['name'] }}</div>
                                <button type="button" class="price-btn" wire:click="editPrice('{{ $key }}')" title="{{ __('Change price') }}">
                                    @if($item['price'] < $item['list_price'])<del class="me-1">{{ number_format($item['list_price'], 0) }}</del>@endif
                                    @if($item['sold_in_parts'] ?? false)
                                        TZS {{ number_format($item['price'], 0) }} / {{ $item['unit'] }}
                                    @else
                                        {{ __('TZS :price each', ['price' => number_format($item['price'], 0)]) }}
                                    @endif
                                    <i class="ti ti-pencil ms-1"></i>
                                </button>
                                @if($item['price'] != $item['list_price'])
                                    <span class="badge {{ $item['price'] < $item['list_price'] ? 'bg-warning-subtle text-warning-emphasis' : 'bg-info-subtle text-info-emphasis' }}">{{ $item['price'] < $item['list_price'] ? '−' : '+' }}{{ number_format(abs($item['price'] - $item['list_price']), 0) }}</span>
                                @endif
                                @if($item['plate_number'])
                                    <span class="badge bg-primary-subtle text-primary ms-1"><i class="ti ti-car"></i> {{ $item['plate_number'] }}</span>
                                @endif
                            </div>
                            <button wire:click="removeFromCart('{{ $key }}')" class="btn btn-sm btn-link text-danger p-0 align-self-start" title="{{ __('Remove') }} {{ $item['name'] }}">
                                <i class="ti ti-trash fs-5"></i>
                            </button>
                        </div>
                        @if($item['track_batch'] ?? false)
                            <div class="mt-2" wire:key="batch-{{ $key }}">
                                <select class="form-select form-select-sm" aria-label="{{ __('Batch to dispense') }}" wire:key="batch-select-{{ $key }}-{{ $item['batch_id'] ?? 'auto' }}" wire:change="selectBatch('{{ $key }}', $event.target.value)">
                                    <option value="">{{ __('Choose batch automatically') }}</option>
                                    @foreach($this->sellableBatches->get($item['id'], collect()) as $batch)
                                        <option value="{{ $batch->id }}" @selected(($item['batch_id'] ?? null) === $batch->id)>{{ $batch->batch_no }} · {{ __('Exp') }} {{ $batch->expiry_date->format('d/m/Y') }} · {{ __(':quantity left', ['quantity' => (float) $batch->quantity]) }}</option>
                                    @endforeach
                                </select>
                                @foreach($this->batchPlan($item) as $part)
                                    <small class="d-block mt-1 {{ $part['batch']->days_left <= 30 ? 'text-danger' : 'text-muted' }}"><i class="ti ti-pill me-1"></i>{{ $part['quantity'] }} × {{ __('Batch') }} {{ $part['batch']->batch_no }} · {{ __('Exp') }} {{ $part['batch']->expiry_date->format('d/m/Y') }}</small>
                                @endforeach
                            </div>
                        @endif
                        @if($editingPrice === (string) $key)
                            <form class="price-editor mt-2" wire:key="price-editor-{{ $key }}" wire:submit="savePrice" x-on:keydown.escape.stop="$wire.cancelPrice()">
                                <label class="form-label small mb-1" for="new-price">{{ __('Price for one, on this sale only') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text">TZS</span>
                                    <input id="new-price" type="number" step="any" min="0" inputmode="decimal" wire:model="newPrice" x-init="setTimeout(() => { $el.focus({ preventScroll: true }); $el.select(); $el.closest('.price-editor').scrollIntoView({ block: 'center' }) }, 50)" class="form-control @error('newPrice') is-invalid @enderror">
                                    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                                </div>
                                @error('newPrice')<small class="text-danger d-block mt-1">{{ $message }}</small>@enderror
                                <div class="d-flex justify-content-between mt-1">
                                    <button type="button" wire:click="resetPrice('{{ $key }}')" class="btn btn-sm btn-link p-0 text-decoration-none">{{ __('Use normal price (:price)', ['price' => number_format($item['list_price'], 0)]) }}</button>
                                    <button type="button" wire:click="cancelPrice" class="btn btn-sm btn-link p-0 text-decoration-none text-muted">{{ __('Cancel') }}</button>
                                </div>
                            </form>
                        @endif
                        @if($item['sold_in_parts'] ?? false)
                            <div class="qty-parts" role="group" aria-label="{{ __('Quantity') }}">
                                @foreach([0.25, 0.5, 1] as $part)
                                    <button type="button" wire:key="part-{{ $key }}-{{ $part }}" wire:click="updateQuantity('{{ $key }}', {{ $part }})" class="{{ (float) $item['quantity'] === (float) $part ? 'active' : '' }}">{{ $part }} {{ $item['unit'] }}</button>
                                @endforeach
                            </div>
                        @endif
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <div class="qty-stepper">
                                <button type="button" wire:click="decrementQuantity('{{ $key }}')" aria-label="{{ __('Decrease quantity') }}"><i class="ti ti-minus"></i></button>
                                <input type="number" wire:key="qty-{{ $key }}-{{ $item['quantity'] }}" @if($item['sold_in_parts'] ?? false) min="0" step="any" inputmode="decimal" @else min="1" inputmode="numeric" @endif value="{{ $item['quantity'] }}" x-on:change="$wire.updateQuantity('{{ $key }}', $el.value).then(quantity => { if (quantity) $el.value = quantity })" aria-label="{{ __('Quantity') }}">
                                <button type="button" wire:click="incrementQuantity('{{ $key }}')" aria-label="{{ __('Increase quantity') }}"><i class="ti ti-plus"></i></button>
                            </div>
                            <span class="fw-bold">TZS {{ number_format($item['price'] * $item['quantity'], 0) }}</span>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-5 px-3">
                        <div class="cart-empty-icon"><i class="ti ti-shopping-cart fs-1"></i></div>
                        <div class="fw-semibold">{{ __('Cart is empty') }}</div>
                        <small><span class="d-none d-lg-inline">{{ __('Click') }}</span><span class="d-lg-none">{{ __('Tap') }}</span> {{ __('a product to add it.') }}</small>
                        <div class="d-lg-none mt-3">
                            <button type="button" class="btn btn-outline-primary btn-sm" @click="view = 'products'">
                                <i class="ti ti-layout-grid me-1"></i> {{ __('Browse products') }}
                            </button>
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- Totals & payment --}}
            <div class="cart-footer">
                <div class="d-flex justify-content-between small text-muted mb-1">
                    <span>{{ trans_choice(':count item|:count items', $cartItemsCount) }}</span>
                    <span>{{ __('Subtotal TZS') }} {{ number_format($cartSubtotal, 0) }}</span>
                </div>
                @if($cartSubtotal > $cartTotal)
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">{{ __('Discount') }}</span>
                        <span class="text-danger">- TZS {{ number_format($cartSubtotal - $cartTotal, 0) }}</span>
                    </div>
                @endif
                @if(!empty($cart) && $this->maxDiscountPercent() > 0)
                    @if($showDiscount)
                        <div class="price-editor mb-2" wire:key="sale-discount">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small" for="sale-discount">{{ __('Discount on the whole sale') }}</label>
                                <button type="button" wire:click="removeDiscount" class="btn btn-sm btn-link text-danger p-0 text-decoration-none">{{ __('Remove') }}</button>
                            </div>
                            <div class="input-group">
                                <select wire:model.live="discountType" class="form-select flex-grow-0 w-auto" aria-label="{{ __('Discount type') }}">
                                    <option value="amount">TZS</option>
                                    <option value="percent">%</option>
                                </select>
                                <input id="sale-discount" type="number" step="any" min="0" inputmode="decimal" wire:model.live.debounce.300ms="discountValue" x-init="$nextTick(() => $el.focus())" class="form-control" placeholder="0">
                            </div>
                            @if($discountLimited)
                                <small class="text-danger d-block mt-1">{{ __('Limited to TZS :amount. The most this sale can be discounted is :percent%.', ['amount' => number_format($cartDiscount, 0), 'percent' => $this->maxDiscountPercent() + 0]) }}</small>
                            @endif
                        </div>
                    @else
                        <button type="button" wire:click="$set('showDiscount', true)" wire:key="add-discount" class="btn btn-sm btn-link p-0 mb-1 text-decoration-none"><i class="ti ti-discount-2 me-1"></i>{{ $cartDiscount > 0 ? __('Change discount') : __('Add discount') }}</button>
                    @endif
                @endif
                <div class="d-flex justify-content-between align-items-baseline mb-3">
                    <span class="fw-semibold">{{ __('Total') }}</span>
                    <span class="cart-total fs-3 fw-bold text-primary" wire:key="cart-total-{{ $cartTotal }}">TZS {{ number_format($cartTotal, 0) }}</span>
                </div>

                <button wire:click="quickCashOut" wire:loading.attr="disabled" class="btn btn-success pay-btn w-100 mb-2" @disabled(empty($cart))>
                    <span wire:loading.remove wire:target="quickCashOut"><i class="ti ti-cash me-1"></i> {{ __('Pay Cash') }} · TZS {{ number_format($cartTotal, 0) }}</span>
                    <span wire:loading wire:target="quickCashOut"><span class="spinner-border spinner-border-sm me-1"></span> {{ __('Processing...') }}</span>
                </button>
                <div class="d-grid gap-2" style="grid-template-columns: repeat(3, 1fr);">
                    <button wire:click="openPaymentModal('card')" class="btn btn-outline-primary pay-btn" @disabled(empty($cart))>
                        <i class="ti ti-credit-card d-block fs-5"></i><small>{{ __('Card') }}</small>
                    </button>
                    <button wire:click="openPaymentModal('multiple')" class="btn btn-outline-primary pay-btn" @disabled(empty($cart))>
                        <i class="ti ti-arrows-split-2 d-block fs-5"></i><small>{{ __('Split') }}</small>
                    </button>
                    <button wire:click="openPaymentModal('credit')" class="btn btn-outline-primary pay-btn" @disabled(empty($cart))>
                        <i class="ti ti-file-invoice d-block fs-5"></i><small>{{ __('Credit') }}</small>
                    </button>
                </div>
                @if(!empty($cart))
                    <button wire:click="clearCart" wire:confirm="{{ __('Remove all items from the cart?') }}" class="btn btn-link text-danger w-100 mt-1 text-decoration-none">
                        <i class="ti ti-trash me-1"></i> {{ __('Clear cart') }}
                    </button>
                @endif
            </div>
        </aside>
    </div>

    {{-- Mobile bottom bar (products view) --}}
    <div class="pos-mobile-bar d-lg-none">
        <button type="button" class="btn btn-primary w-100 pay-btn d-flex justify-content-between align-items-center px-3" @click="view = 'cart'" @disabled(empty($cart))>
            <span>
                <i class="ti ti-shopping-cart me-1"></i>
                {{ __('View cart') }}
                @if($cartItemsCount > 0)
                    <span class="badge rounded-pill bg-light text-primary ms-1">{{ $cartItemsCount }}</span>
                @endif
            </span>
            <span class="fw-bold">TZS {{ number_format($cartTotal, 0) }}</span>
        </button>
    </div>

    {{-- Add Customer Modal --}}
    @if($showCustomerModal)
    <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="ti ti-user-plus me-2"></i> {{ __('Add Customer') }}</h5>
                    <button type="button" class="btn-close" wire:click="closeCustomerModal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">{{ __('Name') }} <span class="text-danger">*</span></label>
                        <input type="text" wire:model="newCustomerName" class="form-control" placeholder="{{ __('Customer name') }}">
                        @error('newCustomerName') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Phone') }} <span class="text-danger">*</span></label>
                        <input type="tel" wire:model="newCustomerPhone" class="form-control" placeholder="{{ __('Phone number') }}">
                        @error('newCustomerPhone') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Email') }}</label>
                        <input type="email" wire:model="newCustomerEmail" class="form-control" placeholder="{{ __('Email (optional)') }}">
                    </div>
                    <div class="d-flex gap-2">
                        <button wire:click="closeCustomerModal" class="btn btn-light flex-fill">{{ __('Cancel') }}</button>
                        <button wire:click="saveCustomer" class="btn btn-primary flex-fill">
                            <i class="ti ti-check me-1"></i> {{ __('Save') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Plate Number Modal --}}
    @if($showPlateModal)
    <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="ti ti-car me-2"></i> {{ __('Enter Plate Number') }}</h5>
                    <button type="button" class="btn-close" wire:click="closePlateModal"></button>
                </div>
                <div class="modal-body">
                    @if($currentItemForPlate)
                    <div class="text-center mb-3">
                        <span class="badge bg-primary fs-6 px-3 py-2">{{ $currentItemForPlate['name'] }}</span>
                    </div>
                    @endif
                    <div class="mb-3">
                        <input type="text" wire:model="plateNumber" wire:keydown.enter="addItemWithPlate" x-init="$nextTick(() => $el.focus())" class="form-control form-control-lg text-center text-uppercase" placeholder="{{ __('T 123 ABC') }}" style="font-size: 24px; letter-spacing: 2px;" autocomplete="off">
                    </div>
                    <div class="d-flex gap-2">
                        <button wire:click="closePlateModal" class="btn btn-light flex-fill py-3">{{ __('Cancel') }}</button>
                        <button wire:click="addItemWithPlate" class="btn btn-primary flex-fill py-3">
                            <i class="ti ti-check me-1"></i> {{ __('Add to Cart') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Payment Modal - Multiple Payment Support --}}
    @if($showPaymentModal)
    <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title">
                        <i class="ti ti-cash-banknote me-2"></i> {{ __('Payment') }}
                        @if($saleDate)
                            <span class="badge bg-warning text-dark ms-2"><i class="ti ti-calendar-event"></i> {{ $saleDate }}</span>
                        @endif
                    </h5>
                    <button type="button" class="btn-close" wire:click="closePaymentModal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="row g-0">
                        {{-- Left Section: Payment Rows --}}
                        <div class="col-md-8 p-3 border-end">
                            @if($paymentType === 'credit')
                            {{-- Credit Sale Info --}}
                            @php $creditCustomer = $this->selectedCustomer; @endphp
                            @if(! $creditCustomer)
                                <div class="alert alert-warning mb-3">
                                    <i class="ti ti-user-exclamation me-2"></i>
                                    {{ __('Select a customer first. A credit sale has to be recorded against someone so they can pay it later.') }}
                                    <button type="button" wire:click="closePaymentModal" class="btn btn-sm btn-warning d-block mt-2">{{ __('Choose customer') }}</button>
                                </div>
                            @else
                                <div class="alert alert-info mb-3">
                                    <i class="ti ti-info-circle me-2"></i>
                                    {{ __('This sale will be recorded as') }} <strong>{{ __('unpaid') }}</strong> {{ __('for') }} <strong>{{ $creditCustomer['name'] }}</strong>. {{ __('They can pay later.') }}
                                </div>
                                <div class="row g-2 mb-3 text-center">
                                    <div class="col-4">
                                        <div class="small text-muted">{{ __('Owes now') }}</div>
                                        <div class="fw-semibold">TZS {{ number_format($creditCustomer['balance'], 0) }}</div>
                                    </div>
                                    <div class="col-4">
                                        <div class="small text-muted">{{ __('This sale') }}</div>
                                        <div class="fw-semibold">+ TZS {{ number_format($cartTotal, 0) }}</div>
                                    </div>
                                    <div class="col-4">
                                        <div class="small text-muted">{{ __('New balance') }}</div>
                                        <div class="fw-bold text-danger">TZS {{ number_format($creditCustomer['balance'] + $cartTotal, 0) }}</div>
                                    </div>
                                </div>
                            @endif
                            @else
                            {{-- Payment Rows --}}
                            <div class="payment-rows mb-3">
                                @foreach($paymentRows as $index => $row)
                                <div class="card mb-2 border" wire:key="payment-row-{{ $index }}">
                                    <div class="card-body p-3">
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-4">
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
                                            <div class="col-md-4">
                                                <label class="form-label small mb-1">{{ __('Payment Method') }} <span class="text-danger">*</span></label>
                                                <x-forms.select2
                                                    name="paymentRows.{{ $index }}.payment_method_id"
                                                    :options="$availablePaymentMethods"
                                                    wire:model.live="paymentRows.{{ $index }}.payment_method_id"
                                                    :placeholder="__('Select Method')"
                                                    wrapper="false"
                                                    class="form-select-sm"
                                                />
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small mb-1">{{ __('Note') }}</label>
                                                <input type="text"
                                                       wire:model="paymentRows.{{ $index }}.note"
                                                       class="form-control form-control-sm"
                                                       placeholder="{{ __('Note...') }}">
                                            </div>
                                            <div class="col-md-1">
                                                @if(count($paymentRows) > 1)
                                                <button wire:click="removePaymentRow({{ $index }})"
                                                        class="btn btn-outline-danger btn-sm w-100"
                                                        title="{{ __('Remove') }}">
                                                    <i class="ti ti-x"></i>
                                                </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>

                            {{-- Add Payment Row Button --}}
                            <button wire:click="addPaymentRow" class="btn btn-primary w-100 mb-3">
                                <i class="ti ti-plus me-1"></i> {{ __('Add Payment Row') }}
                            </button>
                            @endif

                            {{-- Notes Section --}}
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small">{{ __('Sell note') }}:</label>
                                    <textarea wire:model="sellNote" class="form-control form-control-sm" rows="2" placeholder="{{ __('Sell note') }}"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small">{{ __('Staff note') }}:</label>
                                    <textarea wire:model="staffNote" class="form-control form-control-sm" rows="2" placeholder="{{ __('Staff note') }}"></textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Right Section: Summary --}}
                        <div class="col-md-4 bg-body-tertiary p-3 d-flex flex-column order-first order-md-last">
                            <div class="flex-grow-1">
                                <div class="mb-3">
                                    <div class="text-muted small">{{ __('Total Items') }}:</div>
                                    <div class="fs-4 fw-bold">{{ number_format($cartItemsCount, 2) }}</div>
                                </div>

                                <div class="mb-3">
                                    <div class="text-muted small">{{ __('Total Payable') }}:</div>
                                    <div class="fs-5 fw-bold">TSh {{ number_format($cartTotal, 2) }}</div>
                                </div>

                                @if($paymentType !== 'credit')
                                <div class="mb-3">
                                    <div class="text-muted small">{{ __('Total Paying') }}:</div>
                                    <div class="fs-5 fw-bold">TSh {{ number_format($this->totalPaying, 2) }}</div>
                                </div>

                                <div class="mb-3">
                                    <div class="text-muted small">{{ __('Change Return') }}:</div>
                                    <div class="fs-5 fw-bold text-success">TSh {{ number_format($this->changeReturn, 2) }}</div>
                                </div>

                                <div class="mb-3 pb-3 border-bottom">
                                    <div class="text-muted small">{{ __('Balance') }}:</div>
                                    <div class="fs-5 fw-bold {{ $this->balanceDue > 0 ? 'text-danger' : '' }}">
                                        TSh {{ number_format($this->balanceDue, 2) }}
                                    </div>
                                </div>
                                @endif
                            </div>

                            {{-- Action Buttons --}}
                            <div class="d-flex gap-2 mt-auto">
                                <button wire:click="closePaymentModal" class="btn btn-light flex-fill">
                                    {{ __('Close') }}
                                </button>
                                <button wire:click="processSale"
                                        class="btn btn-primary flex-fill"
                                        {{ ($paymentType !== 'credit' && $this->totalPaying <= 0) || ($paymentType === 'credit' && ! $this->selectedCustomer) ? 'disabled' : '' }}>
                                    <span wire:loading.remove wire:target="processSale">
                                        <i class="ti ti-check me-1"></i> {{ __('Finalize Payment') }}
                                    </span>
                                    <span wire:loading wire:target="processSale">
                                        <span class="spinner-border spinner-border-sm me-1"></span> {{ __('Processing...') }}
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Recent Sales Modal --}}
    @if($showRecentModal)
    <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="ti ti-history me-2"></i> {{ __('Recent Transactions') }}</h5>
                    <button type="button" class="btn-close" wire:click="closeRecentModal"></button>
                </div>
                <div class="modal-body p-0" style="max-height: 60vh; overflow-y: auto;">
                    {{-- Mobile Card View --}}
                    <div class="d-md-none">
                        @forelse($recentSales as $sale)
                        <div class="p-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <span class="fw-bold">{{ __('INV') }}-{{ strtoupper(substr($sale['id'], 0, 8)) }}</span>
                                    <br>
                                    <small class="text-muted">{{ $sale['customer']['name'] ?? __('Walk-In') }}</small>
                                </div>
                                <span class="badge bg-{{ $sale['payment_status'] === 'paid' ? 'success' : ($sale['payment_status'] === 'partial' ? 'warning' : 'danger') }}">
                                    {{ __(ucfirst($sale['payment_status'])) }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">{{ \Carbon\Carbon::parse($sale['sale_date'])->translatedFormat('M d, H:i') }}</small>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold text-primary">TZS {{ number_format($sale['total_amount'], 0) }}</span>
                                    <button wire:click="showReceipt('{{ $sale['id'] }}')" class="btn btn-sm btn-outline-primary" title="{{ __('Print Receipt') }}">
                                        <i class="ti ti-printer"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-5 text-muted">{{ __('No recent sales') }}</div>
                        @endforelse
                    </div>

                    {{-- Desktop Table View --}}
                    <div class="d-none d-md-block table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Invoice') }}</th>
                                    <th>{{ __('Customer') }}</th>
                                    <th class="text-end">{{ __('Amount') }}</th>
                                    <th class="text-center">{{ __('Status') }}</th>
                                    <th class="text-center">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentSales as $sale)
                                <tr>
                                    <td>
                                        <div class="small">{{ \Carbon\Carbon::parse($sale['sale_date'])->translatedFormat('M d, Y') }}</div>
                                        <small class="text-muted">{{ \Carbon\Carbon::parse($sale['sale_date'])->format('h:i A') }}</small>
                                    </td>
                                    <td>
                                        <span class="fw-medium">{{ __('INV') }}-{{ strtoupper(substr($sale['id'], 0, 8)) }}</span>
                                    </td>
                                    <td>{{ $sale['customer']['name'] ?? __('Walk-In') }}</td>
                                    <td class="text-end fw-bold">TZS {{ number_format($sale['total_amount'], 0) }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-{{ $sale['payment_status'] === 'paid' ? 'success' : ($sale['payment_status'] === 'partial' ? 'warning' : 'danger') }}">
                                            {{ __(ucfirst($sale['payment_status'])) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button wire:click="showReceipt('{{ $sale['id'] }}')" class="btn btn-sm btn-outline-primary" title="{{ __('Print Receipt') }}">
                                            <i class="ti ti-printer"></i>
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">{{ __('No recent sales') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button wire:click="closeRecentModal" class="btn btn-light">{{ __('Close') }}</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Receipt Modal for Thermal Printer --}}
    @if($showReceiptModal && $lastSale)
    <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5); z-index: 1100;">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 py-2">
                    <h6 class="modal-title"><i class="ti ti-receipt me-2"></i> {{ __('Receipt') }}</h6>
                    <button type="button" class="btn-close" wire:click="closeReceiptModal"></button>
                </div>
                <div class="modal-body p-0">
                    {{-- Receipt Preview --}}
                    <div id="receiptContent" class="receipt-thermal">
                        {{-- Header with Logo --}}
                        <div class="receipt-header">
                            @php
                                $showLogo = ($businessSettings['show_logo_on_receipt'] ?? false) && ($businessInfo['logo'] ?? false);
                                $logoUrl = $businessInfo['logo'] ?? null;
                            @endphp
                            @if($showLogo && $logoUrl)
                                <img src="{{ asset('storage/' . $logoUrl) }}" alt="{{ __('Logo') }}" class="receipt-logo" style="max-width: 120px; max-height: 60px; margin-bottom: 5px;">
                            @endif
                            <div class="shop-name">{{ $businessSettings['business_name'] ?? $businessInfo['name'] ?? __('SHOP NAME') }}</div>
                            <div class="shop-address">{{ $businessSettings['business_address'] ?? $businessInfo['address'] ?? '' }}</div>
                            <div class="shop-contact">
                                @if($businessSettings['business_phone'] ?? $businessInfo['phone'] ?? false)
                                    {{ __('Mobile') }}: {{ $businessSettings['business_phone'] ?? $businessInfo['phone'] }}
                                @endif
                            </div>
                        </div>

                        {{-- Custom Receipt Header --}}
                        @if($businessSettings['receipt_header'] ?? false)
                        <div class="receipt-custom-header">
                            {!! nl2br(e($businessSettings['receipt_header'])) !!}
                        </div>
                        @endif

                        <div class="receipt-divider">=================================</div>

                        <div class="receipt-title">{{ __('Invoice') }}</div>

                        <div class="receipt-divider">---------------------------------</div>

                        {{-- Invoice Info --}}
                        <div class="receipt-info">
                            <div class="info-row">
                                <span>{{ __('Invoice No.') }}</span>
                                <span>{{ $lastSale['invoice_number'] ?? (__('INV').'-') . strtoupper(substr($lastSale['id'], 0, 8)) }}</span>
                            </div>
                            <div class="info-row">
                                <span>{{ __('Date') }}</span>
                                <span>{{ \Carbon\Carbon::parse($lastSale['sale_date'])->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="info-row">
                                <span>{{ __('Customer') }}</span>
                                <span>{{ $lastSale['customer']['name'] ?? __('Walk-In Customer') }}</span>
                            </div>
                            @if($lastSale['customer']['phone'] ?? false)
                            <div class="info-row">
                                <span>{{ __('Mobile') }}</span>
                                <span>{{ $lastSale['customer']['phone'] }}</span>
                            </div>
                            @endif
                        </div>

                        <div class="receipt-divider">=================================</div>

                        {{-- Items Table --}}
                        <table class="receipt-items">
                            <thead>
                                <tr>
                                    <th class="text-left">{{ __('Product') }}</th>
                                    <th class="text-center">{{ __('Qty') }}</th>
                                    <th class="text-right">{{ __('Price') }}</th>
                                    <th class="text-right">{{ __('Total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lastSaleItems as $item)
                                <tr>
                                    <td class="text-left">
                                        {{ Str::limit($item['item']['name'] ?? '-', 15) }}
                                        @if($item['plate_number'])
                                            <br><small>{{ $item['plate_number'] }}</small>
                                        @endif
                                        @include('livewire.owner.partials.batch-lines', ['dispensed' => $item['dispensed'] ?? []])
                                    </td>
                                    <td class="text-center">{{ (float) $item['quantity'] }}@if($item['item']['unit']['allow_decimal'] ?? false) {{ $item['item']['unit']['symbol'] ?: $item['item']['unit']['name'] }}@endif</td>
                                    <td class="text-right">{{ number_format($item['price'], 0) }}</td>
                                    <td class="text-right">{{ number_format($item['price'] * $item['quantity'], 0) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="receipt-divider">---------------------------------</div>

                        {{-- Payments --}}
                        @if(count($lastSalePayments) > 0)
                        <div class="receipt-payments">
                            @foreach($lastSalePayments as $payment)
                            <div class="payment-row">
                                <span>{{ $payment['payment_method']['name'] ?? __('Payment') }}</span>
                                <span>TSh {{ number_format($payment['amount'], 2) }}</span>
                                <span>{{ \Carbon\Carbon::parse($payment['payment_date'])->format('d/m/Y') }}</span>
                            </div>
                            @endforeach
                            <div class="payment-row total-paid">
                                <span>{{ __('Total Paid') }}</span>
                                <span>TSh {{ number_format(collect($lastSalePayments)->sum('amount'), 2) }}</span>
                            </div>
                        </div>
                        <div class="receipt-divider">---------------------------------</div>
                        @endif

                        {{-- Totals --}}
                        <div class="receipt-totals">
                            <div class="total-row">
                                <span>{{ __('Subtotal') }}:</span>
                                <span>TSh {{ number_format(collect($lastSaleItems)->sum(fn ($item) => $item['price'] * $item['quantity']), 2) }}</span>
                            </div>
                            @if(($lastSale['discount_amount'] ?? 0) > 0)
                            <div class="total-row">
                                <span>{{ __('Discount') }}:</span>
                                <span>-TSh {{ number_format($lastSale['discount_amount'], 2) }}</span>
                            </div>
                            @endif
                            <div class="total-row grand-total">
                                <span>{{ __('Total') }}:</span>
                                <span>TSh {{ number_format($lastSale['total_amount'], 2) }}</span>
                            </div>
                            @php
                                $totalPaid = collect($lastSalePayments)->sum('amount');
                                $balance = (float)$lastSale['total_amount'] - $totalPaid;
                            @endphp
                            @if($balance > 0)
                            <div class="total-row balance-due">
                                <span>{{ __('Balance Due') }}:</span>
                                <span>TSh {{ number_format($balance, 2) }}</span>
                            </div>
                            @elseif($totalPaid > (float)$lastSale['total_amount'])
                            <div class="total-row change">
                                <span>{{ __('Change') }}:</span>
                                <span>TSh {{ number_format($totalPaid - (float)$lastSale['total_amount'], 2) }}</span>
                            </div>
                            @endif
                        </div>

                        <div class="receipt-divider">=================================</div>

                        {{-- Footer --}}
                        <div class="receipt-footer">
                            @if($businessSettings['receipt_footer'] ?? false)
                                <div class="custom-footer">{!! nl2br(e($businessSettings['receipt_footer'])) !!}</div>
                            @else
                                <div class="thank-you">{{ __('Thank you for your business!') }}</div>
                                <div class="visit-again">{{ __('Please visit again') }}</div>
                            @endif
                            <div class="receipt-powered-by">{{ __('Powered by Tech Scales Co. Ltd') }}</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 py-2">
                    <button wire:click="closeReceiptModal" class="btn btn-sm btn-secondary">
                        <i class="ti ti-x me-1"></i> {{ __('Close') }}
                    </button>
                    <button onclick="printThermalReceipt()" class="btn btn-sm btn-primary">
                        <i class="ti ti-printer me-1"></i> {{ __('Print') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Barcode Scanner Modal --}}
    @if($showScannerModal)
    <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.9); z-index: 1100;">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow bg-dark">
                <div class="modal-header border-0 pb-2 bg-dark text-white">
                    <h5 class="modal-title"><i class="ti ti-scan me-2"></i> {{ __('Scan Barcode') }}</h5>
                    <button type="button" class="btn-close btn-close-white" wire:click="closeScanner"></button>
                </div>
                <div class="modal-body p-2 bg-dark">
                    {{-- Camera preview --}}
                    <div class="scanner-container position-relative">
                        <video id="scanner-preview" class="w-100 rounded" style="max-height: 400px; background: #000;" autoplay playsinline></video>

                        {{-- Scanning overlay --}}
                        <div class="scanner-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center">
                            <div class="scanner-frame" style="width: 80%; height: 200px; border: 3px solid #0d6efd; border-radius: 10px; box-shadow: 0 0 0 9999px rgba(0,0,0,0.5);"></div>
                        </div>

                        {{-- Loading indicator --}}
                        <div id="scanner-loading" class="position-absolute top-50 start-50 translate-middle text-center text-white">
                            <div class="spinner-border text-primary mb-2" role="status"></div>
                            <div>{{ __('Starting camera...') }}</div>
                        </div>

                        {{-- Status Messages --}}
                        <div id="scanner-status" class="position-absolute bottom-0 start-0 end-0 text-center py-2 bg-dark bg-opacity-75 text-white" style="display: none;"></div>
                    </div>

                    {{-- Instructions --}}
                    <div class="text-center text-white mt-3">
                        <i class="ti ti-info-circle me-1"></i>
                        <small>{{ __('Position the barcode within the frame') }}</small>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-dark">
                    <button wire:click="closeScanner" class="btn btn-light w-100">
                        <i class="ti ti-x me-1"></i> {{ __('Close Scanner') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Thermal Receipt Print Styles --}}
    <style>
        /* Receipt Thermal Styles */
        .receipt-thermal {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            line-height: 1.4;
            padding: 10px;
            background: #fff;
            max-width: 280px;
            margin: 0 auto;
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
            font-size: 16px;
            font-weight: bold;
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
            font-size: 10px;
            letter-spacing: -1px;
            margin: 5px 0;
        }

        .receipt-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
        }

        .receipt-info {
            margin: 5px 0;
        }

        .receipt-info .info-row {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
        }

        .receipt-items {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        .receipt-items th {
            border-bottom: 1px dashed #000;
            padding: 3px 2px;
            font-weight: bold;
        }

        .receipt-items td {
            padding: 3px 2px;
            vertical-align: top;
        }

        .receipt-items small {
            font-size: 9px;
            color: #666;
        }

        .receipt-payments {
            margin: 5px 0;
        }

        .receipt-payments .payment-row {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            gap: 5px;
        }

        .receipt-payments .total-paid {
            font-weight: bold;
            border-top: 1px dashed #000;
            padding-top: 3px;
            margin-top: 3px;
        }

        .receipt-totals {
            margin: 5px 0;
        }

        .receipt-totals .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
        }

        .receipt-totals .grand-total {
            font-weight: bold;
            font-size: 14px;
            border-top: 1px solid #000;
            padding-top: 3px;
            margin-top: 3px;
        }

        .receipt-totals .balance-due {
            color: #c00;
            font-weight: bold;
        }

        .receipt-totals .change {
            color: #080;
        }

        .receipt-footer {
            text-align: center;
            margin-top: 10px;
            font-size: 10px;
        }

        .receipt-footer .thank-you {
            font-weight: bold;
            font-size: 12px;
        }

        .receipt-footer .custom-footer {
            font-size: 11px;
        }

        .receipt-footer .visit-again {
            font-size: 10px;
        }

        .receipt-powered-by {
            margin-top: 8px;
            padding-top: 4px;
            border-top: 1px dashed #000;
            font-size: 9px;
            text-align: center;
            color: #555;
        }

        /* Print Styles */
        @media print {
            body * {
                visibility: hidden;
            }

            #receiptContent,
            #receiptContent * {
                visibility: visible;
            }

            #receiptContent {
                position: absolute;
                left: 0;
                top: 0;
                width: 80mm;
                padding: 2mm;
                margin: 0;
                font-size: 10pt;
            }

            .receipt-thermal {
                max-width: 80mm;
                padding: 0;
            }

            .receipt-header .shop-name {
                font-size: 14pt;
            }

            .receipt-divider {
                font-size: 8pt;
            }

            .receipt-title {
                font-size: 12pt;
            }

            .receipt-items,
            .receipt-info .info-row,
            .receipt-payments .payment-row,
            .receipt-totals .total-row {
                font-size: 9pt;
            }

            .receipt-totals .grand-total {
                font-size: 11pt;
            }

            .receipt-footer {
                font-size: 8pt;
            }

            .modal,
            .modal-dialog,
            .modal-content,
            .modal-header,
            .modal-footer {
                position: static;
                width: auto;
                padding: 0;
                margin: 0;
                border: none;
                background: none;
                box-shadow: none;
            }

            .btn-close,
            .modal-footer {
                display: none !important;
            }

            @page {
                size: 80mm auto;
                margin: 0;
            }
        }
    </style>

    <script>
        // Print thermal receipt
        function printThermalReceipt() {
            const receiptContent = document.getElementById('receiptContent');
            if (!receiptContent) return;

            // Create a new window for printing
            const printWindow = window.open('', '_blank', 'width=300,height=600');

            // Get the receipt styles
            const styles = `
                <style>
                    * {
                        margin: 0;
                        padding: 0;
                        box-sizing: border-box;
                    }
                    html, body {
                        width: 100%;
                        height: 100%;
                    }
                    body {
                        font-family: 'Courier New', Courier, monospace;
                        font-size: 12px;
                        line-height: 1.4;
                        background: #fff;
                        display: flex;
                        justify-content: center;
                    }
                    .receipt-wrapper {
                        width: 80mm;
                        padding: 2mm;
                    }
                    .receipt-header { text-align: center; margin-bottom: 5px; }
                    .receipt-logo { max-width: 120px; max-height: 60px; margin-bottom: 5px; }
                    .receipt-header .shop-name { font-size: 16px; font-weight: bold; text-transform: uppercase; }
                    .receipt-header .shop-address, .receipt-header .shop-contact { font-size: 11px; }
                    .receipt-custom-header { text-align: center; font-size: 10px; margin: 5px 0; font-style: italic; }
                    .receipt-divider { text-align: center; font-size: 10px; letter-spacing: -1px; margin: 5px 0; }
                    .receipt-title { text-align: center; font-size: 14px; font-weight: bold; }
                    .receipt-info { margin: 5px 0; }
                    .receipt-info .info-row { display: flex; justify-content: space-between; font-size: 11px; }
                    .receipt-items { width: 100%; border-collapse: collapse; font-size: 11px; }
                    .receipt-items th { border-bottom: 1px dashed #000; padding: 3px 2px; font-weight: bold; }
                    .receipt-items td { padding: 3px 2px; vertical-align: top; }
                    .receipt-items small { font-size: 9px; color: #666; }
                    .receipt-payments { margin: 5px 0; }
                    .receipt-payments .payment-row { display: flex; justify-content: space-between; font-size: 11px; gap: 5px; }
                    .receipt-payments .total-paid { font-weight: bold; border-top: 1px dashed #000; padding-top: 3px; margin-top: 3px; }
                    .receipt-totals { margin: 5px 0; }
                    .receipt-totals .total-row { display: flex; justify-content: space-between; font-size: 12px; }
                    .receipt-totals .grand-total { font-weight: bold; font-size: 14px; border-top: 1px solid #000; padding-top: 3px; margin-top: 3px; }
                    .receipt-totals .balance-due { color: #c00; font-weight: bold; }
                    .receipt-totals .change { color: #080; }
                    .receipt-footer { text-align: center; margin-top: 10px; font-size: 10px; }
                    .receipt-footer .thank-you { font-weight: bold; font-size: 12px; }
                    .receipt-footer .custom-footer { font-size: 11px; }
                    .receipt-powered-by { margin-top: 8px; padding-top: 4px; border-top: 1px dashed #000; font-size: 9px; text-align: center; color: #555; }
                    .text-left { text-align: left; }
                    .text-center { text-align: center; }
                    .text-right { text-align: right; }
                    @page { size: 80mm auto; margin: 0; }
                    @media print {
                        body { width: 80mm; }
                    }
                </style>
            `;

            // Build the print document
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Receipt</title>
                    ${styles}
                <\/head>
                <body>
                    <div class="receipt-wrapper">
                        ${receiptContent.innerHTML}
                    </div>
                <\/body>
                <\/html>
            `);

            printWindow.document.close();

            // Wait for content to load, then print
            printWindow.onload = function() {
                printWindow.focus();
                printWindow.print();
                // Close after print dialog closes (with small delay)
                setTimeout(() => {
                    printWindow.close();
                }, 500);
            };
        }
    </script>

    {{-- ZXing Barcode Scanner Library --}}
    <script src="https://unpkg.com/@zxing/library@latest/umd/index.min.js"></script>

    <script>
        let codeReader = null;
        let scannerStream = null;

        // Initialize scanner when Livewire is loaded
        document.addEventListener('livewire:initialized', () => {
            // Listen for start-scanner event
            Livewire.on('start-scanner', () => {
                startBarcodeScanner();
            });

            // Listen for stop-scanner event
            Livewire.on('stop-scanner', () => {
                stopBarcodeScanner();
            });
        });

        async function startBarcodeScanner() {
            const preview = document.getElementById('scanner-preview');
            const loading = document.getElementById('scanner-loading');
            const statusEl = document.getElementById('scanner-status');

            if (!preview) return;

            try {
                // Show loading
                if (loading) loading.style.display = 'block';
                if (statusEl) {
                    statusEl.style.display = 'block';
                    statusEl.className = 'position-absolute bottom-0 start-0 end-0 text-center py-2 bg-dark bg-opacity-75 text-info';
                    statusEl.innerHTML = '<i class="ti ti-camera me-1"></i> Initializing camera...';
                }

                // Initialize code reader
                codeReader = new ZXing.BrowserMultiFormatReader();

                // Get video devices
                const videoInputDevices = await codeReader.listVideoInputDevices();

                if (videoInputDevices.length === 0) {
                    throw new Error('No camera found');
                }

                // Prefer back camera on mobile
                let selectedDeviceId = videoInputDevices[0]?.deviceId;
                const backCamera = videoInputDevices.find(device =>
                    device.label.toLowerCase().includes('back') ||
                    device.label.toLowerCase().includes('rear') ||
                    device.label.toLowerCase().includes('environment')
                );
                if (backCamera) {
                    selectedDeviceId = backCamera.deviceId;
                }

                // Hide loading, show ready status
                if (loading) loading.style.display = 'none';
                if (statusEl) {
                    statusEl.className = 'position-absolute bottom-0 start-0 end-0 text-center py-2 bg-dark bg-opacity-75 text-success';
                    statusEl.innerHTML = '<i class="ti ti-camera-check me-1"></i> Camera ready - Point at barcode';
                }

                // Start decoding
                codeReader.decodeFromVideoDevice(selectedDeviceId, 'scanner-preview', (result, err) => {
                    if (result) {
                        // Barcode detected
                        const code = result.getText();
                        console.log('Barcode scanned:', code);

                        // Show success message
                        if (statusEl) {
                            statusEl.className = 'position-absolute bottom-0 start-0 end-0 text-center py-2 bg-success text-white';
                            statusEl.innerHTML = '<i class="ti ti-check me-1"></i> Barcode captured: ' + code;
                        }

                        // Vibration feedback if supported
                        if (navigator.vibrate) {
                            navigator.vibrate(200);
                        }

                        // Play beep sound
                        playBeep();

                        // Dispatch to Livewire after short delay to show success message
                        setTimeout(() => {
                            Livewire.dispatch('barcode-scanned', { code: code });
                        }, 800);
                    }

                    if (err && err.name !== 'NotFoundException') {
                        console.error('Scanner error:', err);
                    }
                });

            } catch (err) {
                console.error('Failed to start scanner:', err);
                if (loading) loading.style.display = 'none';
                if (statusEl) {
                    statusEl.style.display = 'block';
                    statusEl.className = 'position-absolute bottom-0 start-0 end-0 text-center py-2 bg-danger text-white';
                    statusEl.innerHTML = '<i class="ti ti-camera-off me-1"></i> Camera not available. Please grant camera permissions.';
                }

                // Show alert as well for critical error
                setTimeout(() => {
                    alert(@js(__('Failed to access camera. Please grant camera permissions and try again.')));
                    Livewire.dispatch('stop-scanner');
                }, 2000);
            }
        }

        function stopBarcodeScanner() {
            if (codeReader) {
                codeReader.reset();
                codeReader = null;
            }

            // Stop all video streams
            const preview = document.getElementById('scanner-preview');
            if (preview && preview.srcObject) {
                const tracks = preview.srcObject.getTracks();
                tracks.forEach(track => track.stop());
                preview.srcObject = null;
            }
        }

        // Play beep sound on successful scan
        function playBeep() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();

            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);

            oscillator.frequency.value = 800;
            oscillator.type = 'sine';
            gainNode.gain.value = 0.3;

            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.1);
        }

        // Cleanup on page unload
        window.addEventListener('beforeunload', () => {
            stopBarcodeScanner();
        });
    </script>
</div>
