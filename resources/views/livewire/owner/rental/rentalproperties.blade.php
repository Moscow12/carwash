<div>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">{{ __('Rental Properties') }}</h3>
            <p class="text-muted mb-0">{{ __('Buildings & estates available for letting') }}</p>
        </div>
        <button wire:click="openAddModal" class="btn btn-primary" @disabled(!$selectedBusiness)>
            <i class="ti ti-plus me-1"></i> {{ __('Add Property') }}
        </button>
    </div>

    {{-- Business Selector --}}
    @if(count($businesses) > 0)
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <label class="form-label mb-1 small text-muted">{{ __('Rental Business') }}</label>
                    <select wire:model.live="selectedBusiness" class="form-select">
                        <option value="">{{ __('Choose business...') }}</option>
                        @foreach($businesses as $business)
                            <option value="{{ $business->id }}">{{ $business->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8">
                    @if($selectedBusiness)
                    <div class="alert alert-info mb-0 py-2">
                        <i class="ti ti-info-circle me-2"></i>
                        <small>{{ __('Properties under') }} <strong>{{ $businesses->firstWhere('id', $selectedBusiness)?->name }}</strong></small>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @else
        <div class="alert alert-warning">
            <i class="ti ti-alert-triangle me-2"></i>
            {{ __('You don\'t have any rental businesses yet. Create one under') }}
            <a href="{{ route('owner.businesses') }}" class="alert-link">{{ __('My Businesses') }}</a> {{ __('with type') }} <strong>rental</strong> {{ __('to start managing properties.') }}
        </div>
    @endif

    {{-- Setup steps --}}
    <x-rental.setup-steps :setup="$selectedBusiness ? new \App\Support\RentalSetup($selectedBusiness) : null" page="properties" />

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar bg-primary-subtle text-primary rounded-3 me-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                            <i class="ti ti-building fs-4"></i>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('Total Properties') }}</div>
                            <div class="h4 mb-0">{{ number_format($stats['total']) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar bg-success-subtle text-success rounded-3 me-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                            <i class="ti ti-circle-check fs-4"></i>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('Active') }}</div>
                            <div class="h4 mb-0">{{ number_format($stats['active']) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar bg-secondary-subtle text-secondary rounded-3 me-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                            <i class="ti ti-circle-x fs-4"></i>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('Inactive') }}</div>
                            <div class="h4 mb-0">{{ number_format($stats['inactive']) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar bg-info-subtle text-info rounded-3 me-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                            <i class="ti ti-home-2 fs-4"></i>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('Total Units') }}</div>
                            <div class="h4 mb-0">{{ number_format($stats['units']) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0"><i class="ti ti-search"></i></span>
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control border-start-0 ps-0" placeholder="{{ __('Search name, address, description…') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <select wire:model.live="typeFilter" class="form-select">
                        <option value="">{{ __('All Types') }}</option>
                        <option value="apartment">{{ __('Apartment') }}</option>
                        <option value="standalone">{{ __('Standalone') }}</option>
                        <option value="hostel">{{ __('Hostel') }}</option>
                        <option value="commercial">{{ __('Commercial') }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <x-forms.search-picker
                        name="landlordFilter"
                        :selected="$selectedFilterLandlord"
                        :items="$landlordFilterResults"
                        :search-value="$landlordFilterSearch"
                        :show-dropdown="$showLandlordFilterDropdown"
                        search-prop="landlordFilterSearch"
                        dropdown-prop="showLandlordFilterDropdown"
                        select-method="selectLandlordFilter"
                        clear-method="clearLandlordFilter"
                        sublabel-key="phone"
                        :disabled="!$selectedBusiness"
                        disabled-text="{{ __('Select a business first') }}"
                        search-placeholder="{{ __('All landlords — search...') }}" />
                </div>
                <div class="col-md-2">
                    <select wire:model.live="statusFilter" class="form-select">
                        <option value="">{{ __('All Status') }}</option>
                        <option value="active">{{ __('Active') }}</option>
                        <option value="inactive">{{ __('Inactive') }}</option>
                    </select>
                </div>
                <div class="col-md-1 text-end">
                    <span class="text-muted small">{{ $properties->total() }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Properties Grid --}}
    <div class="row g-3">
        @forelse($properties as $property)
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex align-items-center">
                            <div class="avatar bg-primary-subtle text-primary rounded-3 me-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                                <i class="ti ti-building fs-4"></i>
                            </div>
                            <div>
                                <h6 class="mb-0">{{ $property->property_name }}</h6>
                                <small class="text-muted">{{ __(ucfirst($property->property_type)) }} · {{ $property->units_count }} {{ __('unit(s)') }}</small>
                            </div>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-light" data-bs-toggle="dropdown">
                                <i class="ti ti-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#" wire:click.prevent="openViewModal('{{ $property->id }}')"><i class="ti ti-eye me-2"></i>{{ __('View') }}</a></li>
                                <li><a class="dropdown-item" href="#" wire:click.prevent="openEditModal('{{ $property->id }}')"><i class="ti ti-edit me-2"></i>{{ __('Edit') }}</a></li>
                                <li><a class="dropdown-item" href="#" wire:click.prevent="toggleStatus('{{ $property->id }}')">
                                    <i class="ti ti-{{ $property->status === 'active' ? 'circle-x' : 'circle-check' }} me-2"></i>
                                    {{ $property->status === 'active' ? __('Deactivate') : __('Activate') }}
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="#" wire:click.prevent="deleteProperty('{{ $property->id }}')" wire:confirm="{{ __('Delete this property? It must have no units.') }}">
                                    <i class="ti ti-trash me-2"></i>{{ __('Delete') }}
                                </a></li>
                            </ul>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="ti ti-user text-muted me-2"></i>
                            <span class="small">{{ $property->landlord?->name ?? '—' }}</span>
                        </div>
                        @if($property->region || $property->district)
                        <div class="d-flex align-items-start mb-2">
                            <i class="ti ti-map-pin text-muted me-2 mt-1"></i>
                            <span class="text-muted small">
                                {{ collect([$property->district?->name, $property->region?->name])->filter()->implode(', ') }}
                            </span>
                        </div>
                        @endif
                        @if($property->postal_address)
                        <div class="d-flex align-items-start">
                            <i class="ti ti-mailbox text-muted me-2 mt-1"></i>
                            <span class="text-muted small">{{ $property->postal_address }}</span>
                        </div>
                        @endif
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <span class="badge bg-{{ $property->status === 'active' ? 'success' : 'secondary' }}-subtle text-{{ $property->status === 'active' ? 'success' : 'secondary' }}">
                            {{ __(ucfirst($property->status)) }}
                        </span>
                        <small class="text-muted">{{ __('Added') }} {{ $property->created_at->diffForHumans() }}</small>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <div class="avatar avatar-lg bg-light text-muted rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:64px;height:64px;">
                        <i class="ti ti-building fs-1"></i>
                    </div>
                    <h6 class="text-muted">{{ __('No properties yet') }}</h6>
                    <p class="text-muted small mb-3">
                        @if($selectedBusiness)
                            {{ __('Add your first property to start tracking units and tenants.') }}
                        @else
                            {{ __('Select a rental business to see its properties.') }}
                        @endif
                    </p>
                    @if($selectedBusiness)
                    <button wire:click="openAddModal" class="btn btn-primary btn-sm">
                        <i class="ti ti-plus me-1"></i> {{ __('Add Property') }}
                    </button>
                    @endif
                </div>
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($properties->hasPages())
    <div class="d-flex justify-content-center mt-4">
        {{ $properties->links() }}
    </div>
    @endif

    {{-- Add/Edit Modal --}}
    @if($showModal)
    <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title">
                        <i class="ti ti-{{ $editMode ? 'edit' : 'plus' }} me-2"></i>
                        {{ $editMode ? __('Edit Property') : __('Add Property') }}
                    </h5>
                    <button type="button" class="btn-close" wire:click="closeModal"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="saveProperty">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <x-forms.search-picker
                                    name="landlord_id"
                                    label="{{ __('Landlord') }}"
                                    :required="true"
                                    :selected="$selectedFormLandlord"
                                    :items="$landlordResults"
                                    :search-value="$landlordSearch"
                                    :show-dropdown="$showLandlordDropdown"
                                    search-prop="landlordSearch"
                                    dropdown-prop="showLandlordDropdown"
                                    select-method="selectLandlord"
                                    clear-method="clearLandlord"
                                    sublabel-key="phone"
                                    search-placeholder="{{ __('Search landlord by name or phone...') }}" />
                                @if($landlordCount === 0)
                                    <small class="text-warning d-block mt-1"><i class="ti ti-alert-triangle me-1"></i>{{ __('No landlords yet — add one under Landlords first.') }}</small>
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">{{ __('Property Type') }} <span class="text-danger">*</span></label>
                                <select wire:model="property_type" class="form-select @error('property_type') is-invalid @enderror">
                                    <option value="apartment">{{ __('Apartment') }}</option>
                                    <option value="standalone">{{ __('Standalone House') }}</option>
                                    <option value="hostel">{{ __('Hostel') }}</option>
                                    <option value="commercial">{{ __('Commercial') }}</option>
                                </select>
                                @error('property_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label">{{ __('Property Name') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="property_name" class="form-control @error('property_name') is-invalid @enderror" placeholder="{{ __('e.g. Mlimani View Apartments') }}">
                                @error('property_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <x-forms.search-picker
                                    name="country_id"
                                    label="{{ __('Country') }}"
                                    :selected="$selectedCountry"
                                    :items="$countryResults"
                                    :search-value="$countrySearch"
                                    :show-dropdown="$showCountryDropdown"
                                    search-prop="countrySearch"
                                    dropdown-prop="showCountryDropdown"
                                    select-method="selectCountry"
                                    clear-method="clearCountry"
                                    search-placeholder="{{ __('Search country...') }}" />
                            </div>

                            <div class="col-md-6">
                                <x-forms.search-picker
                                    name="region_id"
                                    label="{{ __('Region') }}"
                                    :selected="$selectedRegion"
                                    :items="$regionResults"
                                    :search-value="$regionSearch"
                                    :show-dropdown="$showRegionDropdown"
                                    search-prop="regionSearch"
                                    dropdown-prop="showRegionDropdown"
                                    select-method="selectRegion"
                                    clear-method="clearRegion"
                                    :disabled="!$country_id"
                                    disabled-text="{{ __('Pick a country first') }}"
                                    search-placeholder="{{ __('Search region...') }}" />
                            </div>

                            <div class="col-md-6">
                                <x-forms.search-picker
                                    name="district_id"
                                    label="{{ __('District') }}"
                                    :selected="$selectedDistrict"
                                    :items="$districtResults"
                                    :search-value="$districtSearch"
                                    :show-dropdown="$showDistrictDropdown"
                                    search-prop="districtSearch"
                                    dropdown-prop="showDistrictDropdown"
                                    select-method="selectDistrict"
                                    clear-method="clearDistrict"
                                    :disabled="!$region_id"
                                    disabled-text="{{ __('Pick a region first') }}"
                                    search-placeholder="{{ __('Search district...') }}" />
                            </div>

                            <div class="col-md-6">
                                <x-forms.search-picker
                                    name="ward_id"
                                    label="{{ __('Ward') }}"
                                    :selected="$selectedWard"
                                    :items="$wardResults"
                                    :search-value="$wardSearch"
                                    :show-dropdown="$showWardDropdown"
                                    search-prop="wardSearch"
                                    dropdown-prop="showWardDropdown"
                                    select-method="selectWard"
                                    clear-method="clearWard"
                                    :disabled="!$district_id"
                                    disabled-text="{{ __('Pick a district first') }}"
                                    search-placeholder="{{ __('Search ward...') }}" />
                            </div>

                            <div class="col-md-6">
                                <x-forms.search-picker
                                    name="street_id"
                                    label="{{ __('Street') }}"
                                    :selected="$selectedStreet"
                                    :items="$streetResults"
                                    :search-value="$streetSearch"
                                    :show-dropdown="$showStreetDropdown"
                                    search-prop="streetSearch"
                                    dropdown-prop="showStreetDropdown"
                                    select-method="selectStreet"
                                    clear-method="clearStreet"
                                    :disabled="!$ward_id"
                                    disabled-text="{{ __('Pick a ward first') }}"
                                    search-placeholder="{{ __('Search street...') }}" />
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">{{ __('Postal Address') }}</label>
                                <input type="text" wire:model="postal_address" class="form-control @error('postal_address') is-invalid @enderror" placeholder="{{ __('e.g. P.O. Box 1234, Dar es Salaam') }}">
                                @error('postal_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label">{{ __('Description') }}</label>
                                <textarea wire:model="description" class="form-control @error('description') is-invalid @enderror" rows="2" placeholder="{{ __('Optional notes about the property') }}"></textarea>
                                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">{{ __('Status') }} <span class="text-danger">*</span></label>
                                <select wire:model="status" class="form-select @error('status') is-invalid @enderror">
                                    <option value="active">{{ __('Active') }}</option>
                                    <option value="inactive">{{ __('Inactive') }}</option>
                                </select>
                                @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="d-flex gap-2 pt-4">
                            <button type="button" wire:click="closeModal" class="btn btn-light flex-fill">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary flex-fill" wire:loading.attr="disabled" wire:target="saveProperty">
                                <span wire:loading.remove wire:target="saveProperty">
                                    <i class="ti ti-check me-1"></i> {{ $editMode ? __('Update Property') : __('Save Property') }}
                                </span>
                                <span wire:loading wire:target="saveProperty">
                                    <span class="spinner-border spinner-border-sm me-1"></span> {{ __('Saving...') }}
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- View Modal --}}
    @if($showViewModal && $viewProperty)
    <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title"><i class="ti ti-building me-2"></i>{{ __('Property Details') }}</h5>
                    <button type="button" class="btn-close" wire:click="closeViewModal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="avatar bg-primary-subtle text-primary rounded-3 mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:72px;height:72px;">
                            <i class="ti ti-building fs-1"></i>
                        </div>
                        <h5 class="mb-1">{{ $viewProperty->property_name }}</h5>
                        <span class="badge bg-{{ $viewProperty->status === 'active' ? 'success' : 'secondary' }}-subtle text-{{ $viewProperty->status === 'active' ? 'success' : 'secondary' }}">
                            {{ __(ucfirst($viewProperty->status)) }}
                        </span>
                    </div>

                    <div class="list-group list-group-flush">
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted"><i class="ti ti-tag me-2"></i>{{ __('Type') }}</span>
                            <span class="fw-medium">{{ __(ucfirst($viewProperty->property_type)) }}</span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted"><i class="ti ti-user me-2"></i>{{ __('Landlord') }}</span>
                            <span class="fw-medium">{{ $viewProperty->landlord?->name ?? '—' }}</span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted"><i class="ti ti-home-2 me-2"></i>{{ __('Units') }}</span>
                            <span class="fw-medium">{{ $viewProperty->units_count }}</span>
                        </div>
                        @if($viewProperty->region || $viewProperty->district || $viewProperty->ward)
                        <div class="list-group-item px-0">
                            <span class="text-muted d-block mb-1"><i class="ti ti-map-pin me-2"></i>{{ __('Location') }}</span>
                            <span>
                                {{ collect([
                                    $viewProperty->ward?->name,
                                    $viewProperty->district?->name,
                                    $viewProperty->region?->name,
                                ])->filter()->implode(', ') }}
                            </span>
                        </div>
                        @endif
                        @if($viewProperty->postal_address)
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted"><i class="ti ti-mailbox me-2"></i>{{ __('Postal') }}</span>
                            <span class="fw-medium">{{ $viewProperty->postal_address }}</span>
                        </div>
                        @endif
                        @if($viewProperty->description)
                        <div class="list-group-item px-0">
                            <span class="text-muted d-block mb-1"><i class="ti ti-file-description me-2"></i>{{ __('Description') }}</span>
                            <span>{{ $viewProperty->description }}</span>
                        </div>
                        @endif
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted"><i class="ti ti-calendar me-2"></i>{{ __('Added') }}</span>
                            <span class="fw-medium">{{ $viewProperty->created_at->translatedFormat('M d, Y') }}</span>
                        </div>
                    </div>

                    <div class="d-flex gap-2 pt-4">
                        <button wire:click="closeViewModal" class="btn btn-light flex-fill">{{ __('Close') }}</button>
                        <button wire:click="openEditModal('{{ $viewProperty->id }}')" class="btn btn-primary flex-fill">
                            <i class="ti ti-edit me-1"></i>{{ __('Edit') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
