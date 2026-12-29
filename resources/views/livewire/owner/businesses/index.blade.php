<div>
    {{-- Flash Messages --}}
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check me-2"></i>{{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">{{ __('My Businesses') }}</h3>
            <p class="text-muted mb-0">{{ __('Manage your business locations and track performance') }}</p>
        </div>
        <button wire:click="openModal" class="btn btn-primary">
            <i class="ti ti-plus me-1"></i> {{ __('Add Business') }}
        </button>
    </div>

    {{-- Performance Summary Cards --}}
    <div class="row g-3 mb-4">
        {{-- Total Revenue --}}
        <div class="col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avatar avatar-lg bg-success-subtle rounded">
                                <i class="ti ti-currency-dollar text-success fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">{{ __('Total Revenue') }}</h6>
                            <h4 class="mb-0">TZS {{ number_format($metrics['totalRevenue'], 0) }}</h4>
                            <div class="d-flex align-items-center mt-1">
                                @if($metrics['revenueGrowth'] >= 0)
                                    <span class="badge bg-success-subtle text-success me-2">
                                        <i class="ti ti-trending-up me-1"></i>{{ $metrics['revenueGrowth'] }}%
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger me-2">
                                        <i class="ti ti-trending-down me-1"></i>{{ abs($metrics['revenueGrowth']) }}%
                                    </span>
                                @endif
                                <small class="text-muted">{{ __('vs last month') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- This Month Sales --}}
        <div class="col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avatar avatar-lg bg-primary-subtle rounded">
                                <i class="ti ti-receipt text-primary fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">{{ __('This Month') }}</h6>
                            <h4 class="mb-0">TZS {{ number_format($metrics['thisMonthRevenue'], 0) }}</h4>
                            <small class="text-muted">{{ __(':this_month_sales transactions', ['this_month_sales' => $metrics['thisMonthSales']]) }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Total Customers --}}
        <div class="col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avatar avatar-lg bg-info-subtle rounded">
                                <i class="ti ti-users text-info fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">{{ __('Total Customers') }}</h6>
                            <h4 class="mb-0">{{ number_format($metrics['totalCustomers']) }}</h4>
                            @if($metrics['newCustomersThisMonth'] > 0)
                                <small class="text-success">
                                    <i class="ti ti-plus"></i> {{ __(':new_customers_this_month new this month', ['new_customers_this_month' => $metrics['newCustomersThisMonth']]) }}
                                </small>
                            @else
                                <small class="text-muted">{{ __('No new customers this month') }}</small>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bookings Overview --}}
        <div class="col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avatar avatar-lg bg-warning-subtle rounded">
                                <i class="ti ti-calendar-event text-warning fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">{{ __('Bookings') }}</h6>
                            <h4 class="mb-0">{{ number_format($metrics['totalBookings']) }}</h4>
                            <div class="d-flex gap-2">
                                @if($metrics['pendingBookings'] > 0)
                                    <span class="badge bg-warning-subtle text-warning">
                                        {{ __(':pending_bookings pending', ['pending_bookings' => $metrics['pendingBookings']]) }}
                                    </span>
                                @endif
                                <small class="text-muted">{{ __(':completed_bookings completed', ['completed_bookings' => $metrics['completedBookings']]) }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Quick Stats Row --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card border-0 bg-gradient-primary text-white shadow">
                <div class="card-body py-3">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <i class="ti ti-building-store fs-1 opacity-75"></i>
                        </div>
                        <div class="col">
                            <div class="row text-center">
                                <div class="col-md-3 col-6 border-end border-white-25">
                                    <h3 class="mb-0">{{ $metrics['totalBusinesses'] }}</h3>
                                    <small class="opacity-75">{{ __('Total Businesses') }}</small>
                                </div>
                                <div class="col-md-3 col-6 border-end-md border-white-25">
                                    <h3 class="mb-0">{{ $metrics['activeBusinesses'] }}</h3>
                                    <small class="opacity-75">{{ __('Active') }}</small>
                                </div>
                                <div class="col-md-3 col-6 border-end border-white-25 mt-3 mt-md-0">
                                    <h3 class="mb-0">{{ $metrics['totalSales'] }}</h3>
                                    <small class="opacity-75">{{ __('Total Sales') }}</small>
                                </div>
                                <div class="col-md-3 col-6 mt-3 mt-md-0">
                                    <h3 class="mb-0">{{ $metrics['totalBookings'] }}</h3>
                                    <small class="opacity-75">{{ __('Total Bookings') }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Card --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0">
                            <i class="ti ti-search"></i>
                        </span>
                        <input type="text" wire:model.live.debounce.300ms="search"
                               class="form-control border-start-0 ps-0"
                               placeholder="{{ __('Search businesses...') }}">
                    </div>
                </div>
                <div class="col-md-8 text-end">
                    <span class="text-muted">{{ __(':count business(es) found', ['count' => $businesses->total()]) }}</span>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="bg-light">
                            <th class="border-0 ps-4">{{ __('Business') }}</th>
                            <th class="border-0">{{ __('Location') }}</th>
                            <th class="border-0 text-center">{{ __('Performance') }}</th>
                            <th class="border-0 text-center">{{ __('Status') }}</th>
                            <th class="border-0 text-end pe-4">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($businesses as $business)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="avatar avatar-md bg-primary-subtle text-primary rounded me-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                        <i class="ti ti-car-wash fs-5"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-0">{{ $business->name }}</h6>
                                        <small class="text-muted">{{ Str::limit($business->address, 35) }}</small>
                                        <div class="mt-1">
                                            <span class="badge bg-light text-dark me-1">
                                                <i class="ti ti-package text-muted me-1"></i>{{ __(':count items', ['count' => $business->items_count]) }}
                                            </span>
                                            <span class="badge bg-light text-dark">
                                                <i class="ti ti-users text-muted me-1"></i>{{ __(':count staff', ['count' => $business->staffs_count]) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <span class="d-block fw-medium">{{ $business->regions->name ?? '-' }}</span>
                                    <small class="text-muted">
                                        {{ $business->districts->name ?? '' }}{{ $business->wards ? ', ' . $business->wards->name : '' }}
                                    </small>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-3">
                                    <div class="text-center">
                                        <div class="avatar avatar-sm bg-success-subtle rounded mb-1 mx-auto d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                            <i class="ti ti-receipt text-success"></i>
                                        </div>
                                        <div class="fw-bold">{{ $business->sales_count }}</div>
                                        <small class="text-muted">{{ __('Sales') }}</small>
                                    </div>
                                    <div class="text-center">
                                        <div class="avatar avatar-sm bg-info-subtle rounded mb-1 mx-auto d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                            <i class="ti ti-users text-info"></i>
                                        </div>
                                        <div class="fw-bold">{{ $business->customers_count }}</div>
                                        <small class="text-muted">{{ __('Customers') }}</small>
                                    </div>
                                    <div class="text-center">
                                        <div class="avatar avatar-sm bg-warning-subtle rounded mb-1 mx-auto d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                            <i class="ti ti-calendar text-warning"></i>
                                        </div>
                                        <div class="fw-bold">{{ $business->bookings_count }}</div>
                                        <small class="text-muted">{{ __('Bookings') }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill bg-{{ $business->status === 'active' ? 'success' : 'secondary' }}-subtle text-{{ $business->status === 'active' ? 'success' : 'secondary' }} px-3 py-2">
                                    <i class="ti ti-{{ $business->status === 'active' ? 'check' : 'x' }} me-1"></i>
                                    {{ __(ucfirst($business->status)) }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <a href="{{ route('owner.mybusiness', ['id' => $business->id]) }}"
                                       class="btn btn-sm btn-outline-primary" title="{{ __('View Details') }}">
                                        <i class="ti ti-eye"></i>
                                    </a>
                                    <button wire:click="editBusiness('{{ $business->id }}')"
                                            class="btn btn-sm btn-outline-secondary" title="{{ __('Edit') }}">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="ti ti-car-wash display-4 d-block mb-3 opacity-50"></i>
                                    <h5>{{ __('No businesses found') }}</h5>
                                    <p class="mb-3">{{ __('Get started by adding your first business') }}</p>
                                    <button wire:click="openModal" class="btn btn-primary btn-sm">
                                        <i class="ti ti-plus me-1"></i> {{ __('Add Business') }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($businesses->hasPages())
        <div class="card-footer bg-transparent border-top">
            {{ $businesses->links() }}
        </div>
        @endif
    </div>

    {{-- Add/Edit Modal --}}
    @if($showModal)
    <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" wire:keydown.escape="closeModal">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: 900px;">
            <div class="modal-content border-0 shadow" style="max-height: 90vh;">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title">
                        <i class="ti ti-{{ $editMode ? 'edit' : 'plus' }} me-2"></i>
                        {{ $editMode ? __('Edit Business') : __('Add New Business') }}
                    </h5>
                    <button type="button" wire:click="closeModal" class="btn-close"></button>
                </div>

                <form wire:submit="save">
                    <div class="modal-body" style="overflow-y: auto; max-height: calc(90vh - 130px);">
                        {{-- Basic Information --}}
                        <h6 class="text-primary mb-3">
                            <i class="ti ti-info-circle me-1"></i> {{ __('Basic Information') }}
                        </h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Business Name') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="{{ __('Enter business name') }}">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <x-forms.select2
                                    name="status"
                                    :label="__('Status')"
                                    :placeholder="__('Select status')"
                                    :options="['active' => __('Active'), 'inactive' => __('Inactive')]"
                                    wire:model="status"
                                    wrapper="false"
                                />
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('Address') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="address" class="form-control @error('address') is-invalid @enderror" placeholder="{{ __('Enter full address') }}">
                                @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('Description') }}</label>
                                <textarea wire:model="description" class="form-control @error('description') is-invalid @enderror" rows="2" placeholder="{{ __('Brief description of your business') }}"></textarea>
                                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Operating Hours') }}</label>
                                <input type="text" wire:model="operating_hours" class="form-control" placeholder="{{ __('e.g., 8:00 AM - 6:00 PM') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Business type') }}</label>
                               <select class="form-select" wire:model="type">
                                    <option value="restaurant">{{ __('Restaurant') }}</option>
                                    <option value="bar">{{ __('Bar') }}</option>
                                    <option value="hotel">{{ __('Hotel') }}</option>
                                    <option value="rental">{{ __('Rental') }}</option>
                                    <option value="pos">POS</option>
                                    <option value="pharmacy">{{ __('Pharmacy') }}</option>
                                    <option value="other">{{ __('Other') }}</option>
                                </select>
                            </div>
                        </div>

                        {{-- Location --}}
                        <h6 class="text-primary mb-3">
                            <i class="ti ti-map-pin me-1"></i> {{ __('Location') }}
                        </h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <x-forms.select2
                                    name="region_id"
                                    :label="__('Region')"
                                    :placeholder="__('Select region')"
                                    :options="collect($allRegions)->pluck('name', 'id')"
                                    wire:model.live="region_id"
                                    wrapper="false"
                                />
                            </div>
                            <div class="col-md-6">
                                <x-forms.select2
                                    name="district_id"
                                    :label="__('District')"
                                    :placeholder="__('Select district')"
                                    :options="collect($allDistricts)->pluck('name', 'id')"
                                    wire:model.live="district_id"
                                    wrapper="false"
                                />
                            </div>
                            <div class="col-md-6">
                                <x-forms.select2
                                    name="ward_id"
                                    :label="__('Ward')"
                                    :placeholder="__('Select ward')"
                                    :options="collect($allWards)->pluck('name', 'id')"
                                    wire:model.live="ward_id"
                                    wrapper="false"
                                />
                            </div>
                            <div class="col-md-6">
                                <x-forms.select2
                                    name="street_id"
                                    :label="__('Street')"
                                    :placeholder="__('Select street (Optional)')"
                                    :options="collect($allStreets)->pluck('name', 'id')"
                                    wire:model="street_id"
                                    wrapper="false"
                                />
                            </div>
                        </div>

                        {{-- Representative --}}
                        <h6 class="text-primary mb-3">
                            <i class="ti ti-user me-1"></i> {{ __('Representative') }}
                        </h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Representative Name') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="resentative_name" class="form-control @error('resentative_name') is-invalid @enderror" placeholder="{{ __('Full name') }}">
                                @error('resentative_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Representative Phone') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="resentative_phone" class="form-control @error('resentative_phone') is-invalid @enderror" placeholder="{{ __('Phone number') }}">
                                @error('resentative_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        {{-- Contact & Social --}}
                        <h6 class="text-primary mb-3">
                            <i class="ti ti-world me-1"></i> {{ __('Contact & Social Media') }}
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Email') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-mail"></i></span>
                                    <input type="email" wire:model="email" class="form-control @error('email') is-invalid @enderror" placeholder="email@example.com">
                                </div>
                                @error('email') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Website') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-world"></i></span>
                                    <input type="url" wire:model="website" class="form-control @error('website') is-invalid @enderror" placeholder="https://example.com">
                                </div>
                                @error('website') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">WhatsApp</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-brand-whatsapp"></i></span>
                                    <input type="text" wire:model="whatsapp" class="form-control" placeholder="+255...">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Instagram</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-brand-instagram"></i></span>
                                    <input type="text" wire:model="instagram" class="form-control" placeholder="@username">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-top bg-light">
                        <button type="button" wire:click="closeModal" class="btn btn-outline-secondary">
                            <i class="ti ti-x me-1"></i> {{ __('Cancel') }}
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <span wire:loading.remove wire:target="save">
                                <i class="ti ti-{{ $editMode ? 'check' : 'plus' }} me-1"></i>
                                {{ $editMode ? __('Update Business') : __('Create Business') }}
                            </span>
                            <span wire:loading wire:target="save">
                                <span class="spinner-border spinner-border-sm me-1"></span> {{ __('Saving...') }}
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
