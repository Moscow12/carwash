<div class="item-form-page">
    <style>
        /* The theme's variables start with --ds-, not Bootstrap's usual --bs- */
        .item-form-page { --price-cost: #2a78d6; --price-commission: #eb6834; --price-profit: #1baf7a; --price-loss: #dc3c3d; }
        .item-form-page .type-option { cursor: pointer; border: 2px solid var(--ds-border-color); border-radius: 14px; transition: border-color .12s, background-color .12s; }
        .item-form-page .type-option:hover { border-color: var(--ds-primary-border-subtle); }
        .item-form-page .type-option.selected { border-color: var(--ds-primary); background: var(--ds-primary-bg-subtle); }
        .item-form-page .type-option:focus-within { box-shadow: 0 0 0 3px rgba(0, 167, 111, .25); }
        .item-form-page .type-icon { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .item-form-page .step { width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; background: var(--ds-primary); color: #fff; font-weight: 700; font-size: .85rem; }
        .item-form-page .form-label { font-weight: 600; }
        .item-form-page .form-control, .item-form-page .form-select { color: var(--ds-emphasis-color); }
        .item-form-page .form-control::placeholder { color: var(--ds-secondary-color); font-weight: 400; opacity: .6; }
        .item-form-page .price-input { font-size: 1.25rem; font-weight: 700; }
        .item-form-page .price-bar { display: flex; gap: 2px; height: 20px; }
        .item-form-page .price-bar > span { border-radius: 4px; min-width: 4px; transition: width .25s; }
        .item-form-page .dot { width: 10px; height: 10px; border-radius: 3px; display: inline-block; flex-shrink: 0; }
        .item-form-page .option-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .85rem 1rem; border: 1px solid var(--ds-border-color); border-radius: 12px; cursor: pointer; }
        .item-form-page .option-row .form-check-input { cursor: pointer; width: 2.4em; height: 1.3em; margin: 0; flex-shrink: 0; }
        .item-form-page .image-drop { border: 2px dashed var(--ds-border-color); border-radius: 14px; aspect-ratio: 4 / 3; cursor: pointer; overflow: hidden; transition: border-color .12s, background-color .12s; }
        .item-form-page .image-drop:hover, .item-form-page .image-drop:focus-within, .item-form-page .image-drop.dragging { border-color: var(--ds-primary); background: var(--ds-primary-bg-subtle); }
        .item-form-page .image-drop img { width: 100%; height: 100%; object-fit: cover; }
        .item-form-page .save-bar { position: fixed; left: 0; right: 0; bottom: 0; z-index: 1020; padding: .75rem 1rem; background: var(--ds-body-bg); border-top: 1px solid var(--ds-border-color); }
        @media (min-width: 992px) { .item-form-page .sticky-aside { position: sticky; top: 90px; } }
        @media (max-width: 991.98px) { .item-form-page { padding-bottom: 90px; } }
        [x-cloak] { display: none !important; }
    </style>

    {{-- Flash Messages --}}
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

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="mb-1">{{ $editMode ? __('Edit Item') : __('Add Item') }}</h3>
            <p class="text-muted mb-0">{{ __('Fields marked') }} <span class="text-danger">*</span> {{ __('are required. Everything else can be added later.') }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('owner.uploaditems') }}" class="btn btn-outline-primary">
                <i class="ti ti-file-upload me-1"></i> {{ __('Import CSV') }}
            </a>
            <a href="{{ route('owner.list-items') }}" class="btn btn-outline-secondary">
                <i class="ti ti-arrow-left me-1"></i> {{ __('Back to Items') }}
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger py-2" wire:key="item-errors-{{ md5($errors->toJson()) }}"
             x-init="setTimeout(() => document.querySelector('.item-form-page .is-invalid')?.focus(), 100)">
            <i class="ti ti-alert-circle me-1"></i> {{ trans_choice('Please fix the highlighted field below.|Please fix the highlighted fields below.', $errors->count()) }}
        </div>
    @endif

    <form wire:submit="save"
          data-currency="{{ $currency }}"
          x-data="{
              more: false,
              number(value) { return Number(value) || 0; },
              filled(value) { return value !== null && value !== undefined && String(value).trim() !== ''; },
              get cost() { return this.number($wire.cost_price); },
              get sell() { return this.number($wire.selling_price); },
              get commission() { const c = this.number($wire.commission); return $wire.commission_type === 'percentage' ? this.sell * c / 100 : c; },
              get profit() { return this.sell - this.cost - this.commission; },
              get margin() { return this.sell > 0 ? this.profit * 100 / this.sell : null; },
              get priced() { return this.filled($wire.cost_price) && this.sell > 0; },
              share(part) { const whole = Math.max(this.sell, this.cost + this.commission); return (whole > 0 ? part * 100 / whole : 0) + '%'; },
              money(value) { return this.$root.dataset.currency + ' ' + this.number(value).toLocaleString('en-US', { maximumFractionDigits: 2 }); },
              markup(percent) { $wire.selling_price = String(Math.round(this.cost * (100 + percent)) / 100); },
              get required() { return [
                  @if($ownerBusinesses->count() > 1) { id: 'itemBusiness', label: @js(__('Business')), done: this.filled($wire.business_id) }, @endif
                  @if($this->asksForBatch()) { id: 'itemBatch', label: @js(__('Batch')), done: this.filled($wire.track_batch) }, @endif
                  { id: 'itemName', label: @js(__('Name')), done: this.filled($wire.name) },
                  { id: 'itemCategory', label: @js(__('Category')), done: this.filled($wire.category_id) },
                  { id: 'itemUnit', label: @js(__('Unit')), done: this.filled($wire.unit_id) },
                  { id: 'itemCost', label: @js(__('Cost price')), done: this.filled($wire.cost_price) },
                  { id: 'itemSell', label: @js(__('Selling price')), done: this.filled($wire.selling_price) },
              ]; },
              get done() { return this.required.filter(field => field.done).length; }
          }">
        <div class="row g-4">
            <div class="col-lg-8">
                {{-- 1. The item --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-md-4">
                        <h5 class="d-flex align-items-center gap-2 mb-3"><span class="step">1</span>{{ __('What are you adding?') }}</h5>
                        <div class="row g-3 mb-4" role="radiogroup" aria-label="{{ __('Item type') }}">
                            @foreach([
                                'product' => ['label' => __('Product'), 'icon' => 'ti-package', 'color' => 'info', 'hint' => __('Goods you sell, like drinks or spare parts. Stock can be tracked.')],
                                'Service' => ['label' => __('Service'), 'icon' => 'ti-tools', 'color' => 'success', 'hint' => __('Work you do, like a car wash or repair. No stock.')],
                            ] as $value => $option)
                                <div class="col-sm-6" wire:key="type-option-{{ $value }}">
                                    <label class="type-option d-flex align-items-start gap-3 p-3 h-100 m-0 {{ $type === $value ? 'selected' : '' }}">
                                        <input type="radio" class="visually-hidden" wire:model.live="type" value="{{ $value }}">
                                        <span class="type-icon bg-{{ $option['color'] }}-subtle text-{{ $option['color'] }}"><i class="ti {{ $option['icon'] }} fs-4"></i></span>
                                        <span>
                                            <span class="fw-semibold d-block">{{ $option['label'] }}</span>
                                            <small class="text-muted">{{ $option['hint'] }}</small>
                                        </span>
                                        @if($type === $value)
                                            <i class="ti ti-circle-check-filled text-primary ms-auto fs-5"></i>
                                        @endif
                                    </label>
                                </div>
                            @endforeach
                            @error('type') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>

                        @if($this->asksForBatch())
                            <fieldset class="mb-4" id="itemBatch" tabindex="-1" wire:key="batch-question">
                                <legend class="form-label fs-6">{{ __('Does this item need a batch number and expiry date?') }} <span class="text-danger">*</span></legend>
                                <div class="row g-3">
                                    @foreach([
                                        'yes' => ['label' => __('Yes, it has a batch and expiry date'), 'hint' => __('Medicines and anything that expires. Both are asked with every delivery, and expired stock cannot be sold.')],
                                        'no' => ['label' => __('No, sell it like a normal product'), 'hint' => __('Cosmetics, combs, bags and other goods without a batch.')],
                                    ] as $value => $option)
                                        <div class="col-sm-6" wire:key="batch-option-{{ $value }}">
                                            <label class="type-option d-flex align-items-start gap-3 p-3 h-100 m-0 {{ $track_batch === $value ? 'selected' : '' }}">
                                                <input type="radio" class="visually-hidden" wire:model.live="track_batch" value="{{ $value }}">
                                                <span><span class="fw-semibold d-block">{{ $option['label'] }}</span><small class="text-muted">{{ $option['hint'] }}</small></span>
                                                @if($track_batch === $value)<i class="ti ti-circle-check-filled text-primary ms-auto fs-5"></i>@endif
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                @error('track_batch') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                            </fieldset>
                        @endif

                        <div class="row g-3">
                            @if($ownerBusinesses->count() > 1)
                                <div class="col-12">
                                    <label class="form-label" for="itemBusiness">{{ __('Business') }} <span class="text-danger">*</span></label>
                                    <select id="itemBusiness" wire:model.live="business_id" class="form-select form-select-lg @error('business_id') is-invalid @enderror">
                                        <option value="">{{ __('Select business') }}</option>
                                        @foreach($ownerBusinesses as $business)
                                            <option value="{{ $business->id }}" wire:key="business-option-{{ $business->id }}">{{ $business->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('business_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            @endif

                            <div class="col-12">
                                <label class="form-label" for="itemName">{{ $type === 'Service' ? __('Service name') : __('Product name') }} <span class="text-danger">*</span></label>
                                <input type="text" id="itemName" wire:model="name" x-init="$nextTick(() => $el.focus())" x-on:item-form-reset.window="$el.focus()"
                                       class="form-control form-control-lg @error('name') is-invalid @enderror"
                                       placeholder="{{ $type === 'Service' ? __('e.g. Full Car Wash') : __('e.g. Coca-Cola 500ml') }}" maxlength="255" autocomplete="off">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center">
                                    <label class="form-label" for="itemCategory">{{ __('Category') }} <span class="text-danger">*</span></label>
                                    @if($business_id && ! $showNewCategory)
                                        <button type="button" wire:click="$set('showNewCategory', true)" class="btn btn-link btn-sm p-0 mb-2 text-decoration-none">
                                            <i class="ti ti-plus"></i> {{ __('New category') }}
                                        </button>
                                    @endif
                                </div>
                                @if($showNewCategory)
                                    <div class="input-group input-group-lg">
                                        <input type="text" id="itemCategory" wire:model="newCategoryName" wire:keydown.enter.prevent="createCategory" x-init="$nextTick(() => $el.focus())"
                                               class="form-control @error('newCategoryName') is-invalid @enderror" placeholder="{{ __('New category name') }}" maxlength="255">
                                        <button type="button" wire:click="createCategory" class="btn btn-primary">{{ __('Add') }}</button>
                                        <button type="button" wire:click="$set('showNewCategory', false)" class="btn btn-outline-secondary" aria-label="{{ __('Cancel new category') }}"><i class="ti ti-x"></i></button>
                                    </div>
                                    @error('newCategoryName') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                @else
                                    <select id="itemCategory" wire:model="category_id" class="form-select form-select-lg @error('category_id') is-invalid @enderror" @disabled(!$business_id)>
                                        <option value="">{{ !$business_id ? __('Select a business first') : (count($availableCategories) ? __('Select category') : __('No categories yet — add one')) }}</option>
                                        @foreach($availableCategories as $category)
                                            <option value="{{ $category->id }}" wire:key="category-option-{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                @error('category_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="itemUnit">{{ __('Unit') }} <span class="text-danger">*</span></label>
                                <select id="itemUnit" wire:model="unit_id" class="form-select form-select-lg @error('unit_id') is-invalid @enderror">
                                    <option value="">{{ __('Select unit') }}</option>
                                    @foreach($availableUnits as $unit)
                                        <option value="{{ $unit->id }}" wire:key="unit-option-{{ $unit->id }}">{{ $unit->name }}{{ $unit->symbol ? ' ('.$unit->symbol.')' : '' }}</option>
                                    @endforeach
                                </select>
                                @error('unit_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Price --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-md-4">
                        <h5 class="d-flex align-items-center gap-2 mb-3"><span class="step">2</span>{{ __('Price') }}</h5>
                        <div class="row g-3">
                            @foreach([
                                'cost_price' => ['id' => 'itemCost', 'label' => __('Cost price'), 'hint' => __('What it costs you')],
                                'selling_price' => ['id' => 'itemSell', 'label' => __('Selling price'), 'hint' => __('What customers pay')],
                            ] as $field => $price)
                                <div class="col-sm-6" wire:key="price-{{ $field }}">
                                    <label class="form-label" for="{{ $price['id'] }}">{{ $price['label'] }} <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text">{{ $currency }}</span>
                                        <input type="number" id="{{ $price['id'] }}" wire:model="{{ $field }}" class="form-control price-input @error($field) is-invalid @enderror" placeholder="0" min="0" step="0.01" inputmode="decimal" autocomplete="off">
                                    </div>
                                    @error($field) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    {{-- Written with separators, so a missing or extra zero stands out --}}
                                    <small class="text-muted" x-text="number($wire.{{ $field }}) >= 1000 ? money($wire.{{ $field }}) : @js($price['hint'])">{{ $price['hint'] }}</small>
                                </div>
                            @endforeach
                        </div>

                        {{-- d-flex would override x-show, so the wrapper is what hides --}}
                        <div x-show="cost > 0" x-cloak>
                        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                            <small class="text-muted">{{ __('Set selling price to cost plus') }}</small>
                            @foreach([10, 20, 30, 50, 100] as $percent)
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" x-on:click="markup({{ $percent }})">+{{ $percent }}%</button>
                            @endforeach
                        </div>
                        </div>

                        <div class="border rounded-3 p-3 mt-3">
                            <div class="text-muted small" x-show="! priced"><i class="ti ti-chart-bar me-1"></i>{{ __('Enter both prices to see where the money goes.') }}</div>
                            <div x-show="priced" x-cloak>
                                <div class="d-flex justify-content-between align-items-end mb-2">
                                    <div>
                                        <div class="small text-muted" x-text="profit < 0 ? @js(__('Loss on each sale')) : @js(__('Profit on each sale'))"></div>
                                        <div class="fs-4 fw-bold"><i class="ti ti-alert-triangle text-danger me-1" x-show="profit < 0"></i><span x-text="money(Math.abs(profit))"></span></div>
                                    </div>
                                    <div class="text-end">
                                        <div class="small text-muted">{{ __('Margin') }}</div>
                                        <div class="fw-bold" x-text="margin === null ? '-' : margin.toFixed(1) + '%'"></div>
                                    </div>
                                </div>
                                {{-- How the selling price is split. For a loss: what the price covers, and what it does not. --}}
                                <div class="price-bar" aria-hidden="true">
                                    <span x-show="profit >= 0 && cost > 0" :style="{ width: share(cost), background: 'var(--price-cost)' }" :title="@js(__('Cost')) + ': ' + money(cost)"></span>
                                    <span x-show="profit >= 0 && commission > 0" :style="{ width: share(commission), background: 'var(--price-commission)' }" :title="@js(__('Commission')) + ': ' + money(commission)"></span>
                                    <span x-show="profit > 0" :style="{ width: share(profit), background: 'var(--price-profit)' }" :title="@js(__('Profit')) + ': ' + money(profit)"></span>
                                    <span x-show="profit < 0" :style="{ width: share(sell), background: 'var(--price-cost)' }" :title="@js(__('Selling price')) + ': ' + money(sell)"></span>
                                    <span x-show="profit < 0" :style="{ width: share(-profit), background: 'var(--price-loss)' }" :title="@js(__('Loss')) + ': ' + money(-profit)"></span>
                                </div>
                                <div class="d-flex flex-wrap column-gap-4 row-gap-1 small mt-2">
                                    <span class="d-inline-flex align-items-center gap-2"><span class="dot" style="background: var(--price-cost);"></span><span x-text="profit < 0 ? @js(__('Covered by the price')) : @js(__('Cost'))"></span> <strong x-text="money(profit < 0 ? sell : cost)"></strong></span>
                                    <span x-show="profit >= 0 && commission > 0"><span class="d-inline-flex align-items-center gap-2"><span class="dot" style="background: var(--price-commission);"></span>{{ __('Commission') }} <strong x-text="money(commission)"></strong></span></span>
                                    <span x-show="profit >= 0"><span class="d-inline-flex align-items-center gap-2"><span class="dot" style="background: var(--price-profit);"></span>{{ __('Profit') }} <strong x-text="money(profit)"></strong></span></span>
                                    <span x-show="profit < 0"><span class="d-inline-flex align-items-center gap-2"><span class="dot" style="background: var(--price-loss);"></span>{{ __('Loss') }} <strong x-text="money(-profit)"></strong></span></span>
                                </div>
                                <div class="text-danger small mt-2" x-show="profit < 0">{{ __('The selling price does not cover the cost and commission.') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. Everything that can wait --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-md-4">
                        @if($errors->hasAny(['barcode', 'description', 'market_price', 'commission', 'commission_type']))
                            <span class="d-none" x-init="more = true"></span>
                        @endif
                        <button type="button" class="btn w-100 p-0 border-0 text-start d-flex align-items-center gap-2" x-on:click="more = ! more" :aria-expanded="more" aria-controls="itemMore">
                            <span class="step">3</span>
                            <span class="flex-grow-1">
                                <span class="h5 d-block mb-0">{{ __('More options') }}</span>
                                <small class="text-muted fw-normal">{{ __('Barcode, description, commission, stock and visibility. You can skip these.') }}</small>
                            </span>
                            <i class="ti ti-chevron-down fs-4" :style="{ transform: more ? 'rotate(180deg)' : '' }"></i>
                        </button>

                        <div x-show="! more">
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <span class="badge bg-success-subtle text-success-emphasis" x-show="$wire.product_stock === 'yes'"><i class="ti ti-check me-1"></i>{{ __('Track stock') }}</span>
                            <span class="badge bg-success-subtle text-success-emphasis" x-show="$wire.require_plate_number === 'yes'" x-cloak><i class="ti ti-check me-1"></i>{{ __('Ask for plate number at checkout') }}</span>
                            <span class="badge bg-success-subtle text-success-emphasis" x-show="$wire.status === 'active'"><i class="ti ti-check me-1"></i>{{ __('Active') }}</span>
                            <span class="badge bg-success-subtle text-success-emphasis" x-show="$wire.is_published" x-cloak><i class="ti ti-check me-1"></i>{{ __('Publish to public marketplace') }}</span>
                        </div>
                        </div>

                        <div id="itemMore" class="mt-4" x-show="more" x-cloak>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label" for="itemBarcode">{{ __('Barcode') }}</label>
                                    <div class="input-group">
                                        <input type="text" id="itemBarcode" wire:model="barcode" x-on:keydown.enter.prevent class="form-control @error('barcode') is-invalid @enderror" placeholder="{{ __('Type or scan') }}" autocomplete="off">
                                        <button type="button" wire:click="openScannerModal" class="btn btn-outline-primary">
                                            <i class="ti ti-scan me-1"></i>{{ __('Scan') }}
                                        </button>
                                    </div>
                                    @error('barcode') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="itemMarket">{{ __('Market price') }}</label>
                                    <div class="input-group">
                                        <span class="input-group-text">{{ $currency }}</span>
                                        <input type="number" id="itemMarket" wire:model="market_price" class="form-control @error('market_price') is-invalid @enderror" placeholder="0" min="0" step="0.01" inputmode="decimal">
                                    </div>
                                    @error('market_price') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    <small class="text-muted">{{ __('Typical price elsewhere') }}</small>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="itemDescription">{{ __('Description') }}</label>
                                    <textarea id="itemDescription" wire:model="description" rows="2" class="form-control @error('description') is-invalid @enderror" placeholder="{{ __('Short note shown on details') }}" maxlength="500"></textarea>
                                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="itemCommission">{{ __('Staff commission per sale') }}</label>
                                    <div class="input-group">
                                        <input type="number" id="itemCommission" wire:model="commission" class="form-control @error('commission') is-invalid @enderror" placeholder="0" min="0" step="0.01" inputmode="decimal">
                                        <select wire:model="commission_type" class="form-select @error('commission_type') is-invalid @enderror" style="max-width: 130px;" aria-label="{{ __('Commission type') }}">
                                            {{-- No choice means a fixed amount --}}
                                            <option value="" hidden>{{ $currency }}</option>
                                            <option value="fixed">{{ $currency }}</option>
                                            <option value="percentage">%</option>
                                        </select>
                                    </div>
                                    @error('commission') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    @error('commission_type') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="d-flex flex-column gap-2">
                                @if($type === 'product' && ! ($this->asksForBatch() && $track_batch === 'yes'))
                                    <label class="option-row form-switch" wire:key="option-stock">
                                        <span><span class="fw-semibold d-block">{{ __('Track stock') }}</span><small class="text-muted">{{ __('Deduct stock on each sale and warn when it runs low.') }}</small></span>
                                        <input class="form-check-input" type="checkbox" role="switch"
                                               x-bind:checked="$wire.product_stock === 'yes'" x-on:change="$wire.product_stock = $event.target.checked ? 'yes' : 'no'">
                                    </label>
                                @endif
                                <label class="option-row form-switch" wire:key="option-plate">
                                    <span><span class="fw-semibold d-block">{{ __('Ask for plate number at checkout') }}</span><small class="text-muted">{{ __('For vehicle services, so each sale is linked to a car. On by default for car wash businesses.') }}</small></span>
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           x-bind:checked="$wire.require_plate_number === 'yes'" x-on:change="$wire.require_plate_number = $event.target.checked ? 'yes' : 'no'">
                                </label>
                                <label class="option-row form-switch" wire:key="option-active">
                                    <span><span class="fw-semibold d-block">{{ __('Active') }}</span><small class="text-muted">{{ __('Inactive items are hidden from the POS.') }}</small></span>
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           x-bind:checked="$wire.status === 'active'" x-on:change="$wire.status = $event.target.checked ? 'active' : 'inactive'">
                                </label>
                                <label class="option-row form-switch" wire:key="option-publish">
                                    <span><span class="fw-semibold d-block">{{ __('Publish to public marketplace') }}</span><small class="text-muted">{{ __('Visible to everyone on the public site (needs a photo and active status).') }}</small></span>
                                    <input class="form-check-input" type="checkbox" role="switch" wire:model="is_published">
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Preview, progress and actions --}}
            <div class="col-lg-4">
                <div class="sticky-aside">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="mb-3">{{ __('Preview') }}</h5>
                            <label class="image-drop d-flex flex-column align-items-center justify-content-center text-center m-0 w-100"
                                   x-data="{ dragging: false }" :class="{ 'dragging': dragging }"
                                   x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
                                   x-on:drop.prevent="dragging = false; $refs.imageInput.files = $event.dataTransfer.files; $refs.imageInput.dispatchEvent(new Event('change', { bubbles: true }))">
                                <input type="file" x-ref="imageInput" wire:model="image" class="visually-hidden" accept="image/*" aria-label="{{ __('Photo') }}">
                                @if($image && $image->isPreviewable())
                                    <img src="{{ $image->temporaryUrl() }}" alt="">
                                @elseif($existingImage)
                                    <img src="{{ Storage::url($existingImage) }}" alt="">
                                @else
                                    <i class="ti ti-photo-plus fs-1 text-muted mb-1"></i>
                                    <span class="fw-medium px-3">{{ __('Drop a photo here or click to choose') }}</span>
                                    <small class="text-muted">{{ __('optional') }} · {{ __('Square works best · max 2MB') }}</small>
                                @endif
                            </label>
                            <div wire:loading wire:target="image" class="small text-primary mt-2"><span class="spinner-border spinner-border-sm me-1"></span> {{ __('Uploading...') }}</div>
                            @if($image || $existingImage)
                                <small class="text-muted d-block mt-1">{{ __('Click or drop to replace') }}</small>
                            @endif
                            @error('image') <div class="text-danger small mt-2">{{ $message }}</div> @enderror

                            <div class="d-flex justify-content-between align-items-start gap-3 mt-3">
                                <div style="min-width: 0;">
                                    <div class="fw-bold text-break" :class="filled($wire.name) || 'text-muted'" x-text="filled($wire.name) ? $wire.name : @js(__('Item name'))">{{ __('Item name') }}</div>
                                    <small class="text-muted">{{ $type === 'Service' ? __('Service') : __('Product') }}@if($editMode ? $existingSku : $nextSku) · SKU {{ $editMode ? $existingSku : $nextSku }}@endif</small>
                                </div>
                                <div class="fw-bold text-primary text-nowrap" x-text="money(sell)"></div>
                            </div>

                            <hr>

                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold" x-text="done === required.length ? @js(__('Ready to save')) : @js(__('Still needed'))"></span>
                                <span class="text-muted" x-text="done + ' / ' + required.length"></span>
                            </div>
                            <div class="progress mb-2" style="height: 8px;" role="progressbar" aria-label="{{ __('Required fields') }}" aria-valuemin="0" :aria-valuenow="done" :aria-valuemax="required.length">
                                <div class="progress-bar" :style="{ width: (done * 100 / required.length) + '%' }"></div>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mb-3">
                                <template x-for="field in required.filter(field => ! field.done)" :key="field.id">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0" x-text="field.label" x-on:click="document.getElementById(field.id)?.focus()"></button>
                                </template>
                            </div>

                            <div class="d-none d-lg-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg" wire:loading.attr="disabled" wire:target="save,image">
                                    <span wire:loading.remove wire:target="save"><i class="ti ti-check me-1"></i> {{ $editMode ? __('Save changes') : __('Save item') }}</span>
                                    <span wire:loading wire:target="save"><span class="spinner-border spinner-border-sm me-1"></span> {{ __('Saving...') }}</span>
                                </button>
                                @unless($editMode)
                                    <button type="button" wire:click="save(true)" class="btn btn-outline-primary" wire:loading.attr="disabled" wire:target="save,image">
                                        <i class="ti ti-plus me-1"></i> {{ __('Save & add another') }}
                                    </button>
                                @endunless
                                <a href="{{ route('owner.list-items') }}" class="btn btn-link text-muted text-decoration-none">{{ __('Cancel') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- On phones the save buttons stay in reach --}}
        <div class="save-bar d-flex d-lg-none gap-2">
            @unless($editMode)
                <button type="button" wire:click="save(true)" class="btn btn-outline-primary flex-fill" wire:loading.attr="disabled" wire:target="save,image">{{ __('Save & add another') }}</button>
            @endunless
            <button type="submit" class="btn btn-primary flex-fill" wire:loading.attr="disabled" wire:target="save,image"><i class="ti ti-check me-1"></i>{{ $editMode ? __('Save changes') : __('Save item') }}</button>
        </div>
    </form>

    {{-- Barcode Scanner Modal --}}
    @if($showScannerModal)
    <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.9);" wire:keydown.escape="closeScannerModal">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow bg-dark">
                <div class="modal-header border-bottom bg-dark text-white">
                    <h5 class="modal-title">
                        <i class="ti ti-scan me-2"></i> {{ __('Scan Barcode') }}
                    </h5>
                    <button type="button" wire:click="closeScannerModal" class="btn-close btn-close-white"></button>
                </div>
                <div class="modal-body p-2 bg-dark">
                    {{-- Camera preview --}}
                    <div class="scanner-container position-relative">
                        <video id="item-scanner-preview" class="w-100 rounded" style="max-height: 400px; background: #000;" autoplay playsinline></video>

                        {{-- Scanning overlay --}}
                        <div class="scanner-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center">
                            <div class="scanner-frame" style="width: 80%; height: 150px; border: 3px solid #0d6efd; border-radius: 10px; box-shadow: 0 0 0 9999px rgba(0,0,0,0.5);"></div>
                        </div>

                        {{-- Loading indicator --}}
                        <div id="item-scanner-loading" class="position-absolute top-50 start-50 translate-middle text-center text-white">
                            <div class="spinner-border text-primary mb-2" role="status"></div>
                            <div>{{ __('Starting camera...') }}</div>
                        </div>

                        {{-- Status Messages --}}
                        <div id="item-scanner-status" class="position-absolute bottom-0 start-0 end-0 text-center py-2 bg-dark bg-opacity-75 text-white" style="display: none;"></div>
                    </div>

                    {{-- Instructions --}}
                    <div class="text-center text-white mt-3">
                        <i class="ti ti-info-circle me-1"></i>
                        <small>{{ __('Position the barcode within the frame') }}</small>
                    </div>

                    {{-- Manual Entry Option --}}
                    <div class="mt-3 pt-3 border-top border-secondary">
                        <label class="form-label small text-white-50">{{ __('Or enter manually') }}:</label>
                        <div class="input-group">
                            <input type="text" id="item-manual-barcode-input" class="form-control"
                                   placeholder="{{ __('Enter barcode manually') }}">
                            <button type="button" class="btn btn-primary" onclick="window.submitItemManualBarcode()">
                                <i class="ti ti-check me-1"></i> {{ __('Use') }}
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary bg-dark">
                    <button type="button" wire:click="closeScannerModal" class="btn btn-light w-100">
                        <i class="ti ti-x me-1"></i> {{ __('Close Scanner') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ZXing Barcode Scanner Library - Always available --}}
    <script src="https://unpkg.com/@zxing/library@latest/umd/index.min.js"></script>
    <script>
        // Make variables global
        window.itemBarcodeReader = null;
        window.itemScannerInitialized = false;

        window.initItemBarcodeScanner = async function() {
            // Wait for ZXing library to load
            if (typeof ZXing === 'undefined') {
                console.log('ZXing not loaded yet, retrying...');
                setTimeout(window.initItemBarcodeScanner, 100);
                return;
            }

            const preview = document.getElementById('item-scanner-preview');
            const loading = document.getElementById('item-scanner-loading');
            const statusEl = document.getElementById('item-scanner-status');

            if (!preview) {
                console.log('Scanner preview element not found');
                return;
            }

            if (window.itemScannerInitialized) {
                console.log('Scanner already initialized');
                return;
            }

            window.itemScannerInitialized = true;

            try {
                // Show loading
                if (loading) loading.style.display = 'block';
                if (statusEl) {
                    statusEl.style.display = 'block';
                    statusEl.className = 'position-absolute bottom-0 start-0 end-0 text-center py-2 bg-dark bg-opacity-75 text-info';
                    statusEl.innerHTML = '<i class="ti ti-camera me-1"></i> Initializing camera...';
                }

                // Initialize code reader
                window.itemBarcodeReader = new ZXing.BrowserMultiFormatReader();

                // Get video devices
                const videoInputDevices = await window.itemBarcodeReader.listVideoInputDevices();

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
                window.itemBarcodeReader.decodeFromVideoDevice(selectedDeviceId, 'item-scanner-preview', (result, err) => {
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
                        window.playBeep();

                        // Send to Livewire after short delay to show success message
                        setTimeout(() => {
                            window.cleanupItemBarcodeScanner();
                            @this.call('setBarcodeFromScanner', code);
                        }, 800);
                    }

                    if (err && err.name !== 'NotFoundException') {
                        console.error('Scanner error:', err);
                    }
                });

            } catch (err) {
                console.error('Failed to start scanner:', err);
                window.itemScannerInitialized = false;
                if (loading) loading.style.display = 'none';
                if (statusEl) {
                    statusEl.style.display = 'block';
                    statusEl.className = 'position-absolute bottom-0 start-0 end-0 text-center py-2 bg-danger text-white';
                    statusEl.innerHTML = '<i class="ti ti-camera-off me-1"></i> Camera not available. Use manual entry below.';
                }
            }
        };

        window.cleanupItemBarcodeScanner = function() {
            window.itemScannerInitialized = false;

            if (window.itemBarcodeReader) {
                try {
                    window.itemBarcodeReader.reset();
                } catch (e) {
                    console.log('Error resetting scanner:', e);
                }
                window.itemBarcodeReader = null;
            }

            // Stop all video streams
            const preview = document.getElementById('item-scanner-preview');
            if (preview && preview.srcObject) {
                const tracks = preview.srcObject.getTracks();
                tracks.forEach(track => track.stop());
                preview.srcObject = null;
            }
        };

        window.submitItemManualBarcode = function() {
            var input = document.getElementById('item-manual-barcode-input');
            if (input && input.value.trim()) {
                window.cleanupItemBarcodeScanner();
                @this.call('setBarcodeFromScanner', input.value.trim());
            }
        };

        // Play beep sound on successful scan
        window.playBeep = function() {
            try {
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
            } catch (err) {
                console.log('Audio not supported');
            }
        };

        // Handle Enter key in manual input
        document.addEventListener('keypress', function(e) {
            if (e.target.id === 'item-manual-barcode-input' && e.key === 'Enter') {
                e.preventDefault();
                window.submitItemManualBarcode();
            }
        });

        // Listen for modal open event from Livewire
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('scanner-opened', () => {
                setTimeout(() => {
                    window.initItemBarcodeScanner();
                }, 300);
            });
        });

        // Cleanup on page unload
        window.addEventListener('beforeunload', () => {
            window.cleanupItemBarcodeScanner();
        });
    </script>
</div>
