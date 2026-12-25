<div class="site-page marketplace-page">
    <x-ui.site-animations />
    <style>
        .market-filters { border-radius: 16px; animation: site-rise .6s .3s ease both; }

        /* Runs for every card as it is added, so new results animate in after filtering too */
        .market-grid { transition: opacity .2s ease; }
        .market-grid.is-loading { opacity: .5; }
        .market-grid > * { animation: site-rise .55s cubic-bezier(.2, .8, .2, 1) both; }
        .market-grid > :nth-child(4n + 2) { animation-delay: .08s; }
        .market-grid > :nth-child(4n + 3) { animation-delay: .16s; }
        .market-grid > :nth-child(4n) { animation-delay: .24s; }
    </style>

    {{-- Page Header --}}
    <section class="hero-section" style="min-height: 40vh;">
        <x-ui.site-orbs :icons="['fa-shopping-bag', 'fa-bed', 'fa-key', 'fa-tag']" />
        <div class="container position-relative">
            <div class="row align-items-center" style="min-height: 40vh;">
                <div class="col-lg-8 mx-auto text-center site-intro">
                    <h1 class="hero-title"><x-ui.accent-title :text="__('The *Marketplace*')" /></h1>
                    <p class="hero-subtitle">
                        {{ __('Browse products, rentals, hotel rooms and more from businesses on BIMS') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="section-padding">
        <div class="container">
            {{-- Filters --}}
            <div class="card border-0 shadow-sm mb-4 market-filters">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label small text-muted mb-1">{{ __('Search') }}</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                                <input type="text" wire:model.live.debounce.400ms="search"
                                       class="form-control form-control-site border-start-0 ps-0" placeholder="{{ __('Search listings...') }}">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small text-muted mb-1">{{ __('Listing type') }}</label>
                            <select wire:model.live="listingType" class="form-select">
                                <option value="">{{ __('All types') }}</option>
                                @foreach($listingTypes as $key => $label)
                                    <option value="{{ $key }}">{{ __($label) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small text-muted mb-1">{{ __('Business type') }}</label>
                            <select wire:model.live="businessType" class="form-select">
                                <option value="">{{ __('All businesses') }}</option>
                                @foreach($businessTypes as $t)
                                    <option value="{{ $t }}">{{ __(ucfirst(str_replace('_',' ', $t))) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label small text-muted mb-1">{{ __('Category') }}</label>
                            <select wire:model.live="category" class="form-select">
                                <option value="">{{ __('All') }}</option>
                                @foreach($categories as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @if($search || $businessType || $listingType || $category)
                        <div class="mt-3">
                            <button wire:click="clearFilters" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-times me-1"></i>{{ __('Clear filters') }}
                            </button>
                            <span class="text-muted small ms-2">{{ __(':count result(s)', ['count' => $listings->total()]) }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Grid --}}
            <div class="row g-4 market-grid" wire:loading.class="is-loading">
                @forelse($listings as $card)
                    <div class="col-lg-3 col-md-4 col-sm-6" wire:key="listing-{{ $card['type'] }}-{{ $card['id'] }}">
                        <x-listing-card :card="$card" />
                    </div>
                @empty
                    <div class="col-12">
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-store-slash fs-1 d-block mb-3" style="opacity:.4;"></i>
                            <h5>{{ __('No listings found') }}</h5>
                            <p class="small mb-0">{{ __('Try adjusting your filters, or check back later as businesses publish more.') }}</p>
                        </div>
                    </div>
                @endforelse
            </div>

            @if($listings->hasPages())
                <div class="d-flex justify-content-center mt-5">{{ $listings->links() }}</div>
            @endif
        </div>
    </section>
</div>
