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
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('owner.list-items') }}">{{ __('Items') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('Edit Item') }}</li>
                </ol>
            </nav>
            <h3 class="mb-0">{{ __('Edit Item') }}</h3>
        </div>
        <a href="{{ route('owner.list-items') }}" class="btn btn-outline-secondary">
            <i class="ti ti-arrow-left me-1"></i> {{ __('Back to List') }}
        </a>
    </div>

    @if($item)
    <form wire:submit="save">
        <div class="row">
            {{-- Left Column - Main Details --}}
            <div class="col-lg-8">
                {{-- Basic Information --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title mb-0"><i class="ti ti-info-circle me-2"></i>{{ __('Basic Information') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">{{ __('Item Name') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="{{ __('Enter item name') }}">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <x-forms.select2
                                    name="type"
                                    :label="__('Type')"
                                    :options="collect(['Service' => __('Service'), 'product' => __('Product')])"
                                    wire:model="type"
                                    required
                                    wrapper="false"
                                />
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">SKU</label>
                                <input type="text" class="form-control bg-body-tertiary" value="{{ $item->sku ?? '-' }}" readonly tabindex="-1" title="{{ __('Assigned automatically') }}">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">{{ __('Barcode') }}</label>
                                <div class="input-group">
                                    <input type="text" wire:model="barcode" class="form-control @error('barcode') is-invalid @enderror" placeholder="{{ __('Enter or scan barcode') }}">
                                    <button type="button" wire:click="openScannerModal" class="btn btn-outline-primary">
                                        <i class="ti ti-scan"></i>
                                    </button>
                                </div>
                                @error('barcode') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <x-forms.select2
                                    name="status"
                                    :label="__('Status')"
                                    :options="collect(['active' => __('Active'), 'inactive' => __('Inactive')])"
                                    wire:model="status"
                                    required
                                    wrapper="false"
                                />
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('Description') }} <span class="text-danger">*</span></label>
                                <textarea wire:model="description" class="form-control @error('description') is-invalid @enderror" rows="3" placeholder="{{ __('Enter item description') }}"></textarea>
                                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch p-2 rounded border bg-light" style="padding-left: 3rem !important;">
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           id="editItemPublish" style="cursor:pointer;width:2.5em;height:1.4em;"
                                           wire:model="is_published">
                                    <label class="form-check-label ms-2 fw-medium" for="editItemPublish" style="cursor:pointer;">
                                        <i class="ti ti-world me-1 text-info"></i>{{ __('Publish to public marketplace') }}
                                        <small class="d-block text-muted fw-normal">{{ __('Visible to everyone on the public site (needs a photo & active status).') }}</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Pricing --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title mb-0"><i class="ti ti-currency-dollar me-2"></i>{{ __('Pricing') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Cost Price') }} <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">TZS</span>
                                    <input type="number" step="0.01" wire:model="cost_price" class="form-control @error('cost_price') is-invalid @enderror" placeholder="0.00">
                                </div>
                                @error('cost_price') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Selling Price') }} <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">TZS</span>
                                    <input type="number" step="0.01" wire:model="selling_price" class="form-control @error('selling_price') is-invalid @enderror" placeholder="0.00">
                                </div>
                                @error('selling_price') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Market Price') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text">TZS</span>
                                    <input type="number" step="0.01" wire:model="market_price" class="form-control @error('market_price') is-invalid @enderror" placeholder="0.00">
                                </div>
                                @error('market_price') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Commission (for Services) --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title mb-0"><i class="ti ti-percentage me-2"></i>{{ __('Commission') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Commission Amount') }}</label>
                                <input type="number" step="0.01" wire:model="commission" class="form-control @error('commission') is-invalid @enderror" placeholder="0.00">
                                @error('commission') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <x-forms.select2
                                    name="commission_type"
                                    :label="__('Commission Type')"
                                    :placeholder="__('Select Type')"
                                    :options="collect(['' => __('Select Type'), 'fixed' => __('Fixed Amount'), 'percentage' => __('Percentage')])"
                                    wire:model="commission_type"
                                    wrapper="false"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column - Category, Settings, Image --}}
            <div class="col-lg-4">
                {{-- Category & Unit --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title mb-0"><i class="ti ti-category me-2"></i>{{ __('Classification') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <x-forms.select2
                                name="business_id"
                                :label="__('Business')"
                                :options="collect($ownerBusinesses)->pluck('name', 'id')"
                                wire:model.live="business_id"
                                required
                                wrapper="false"
                            />
                        </div>
                        <div class="mb-3">
                            <x-forms.select2
                                name="category_id"
                                :label="__('Category')"
                                :placeholder="__('Select category')"
                                :options="$availableCategories->pluck('name', 'id')"
                                wire:model="category_id"
                                required
                                wrapper="false"
                            />
                        </div>
                        <div>
                            <x-forms.select2
                                name="unit_id"
                                :label="__('Unit')"
                                :placeholder="__('Select unit')"
                                :options="$availableUnits->pluck('name', 'id')"
                                wire:model="unit_id"
                                required
                                wrapper="false"
                            />
                        </div>
                    </div>
                </div>

                {{-- Settings --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title mb-0"><i class="ti ti-settings me-2"></i>{{ __('Settings') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Track Stock') }} <span class="text-danger">*</span></label>
                            <select wire:model="product_stock" class="form-select @error('product_stock') is-invalid @enderror">
                                <option value="no">{{ __('No') }}</option>
                                <option value="yes">{{ __('Yes') }}</option>
                            </select>
                            @error('product_stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <small class="text-muted">{{ __('Enable stock tracking for this item') }}</small>
                        </div>
                        @if($this->asksForBatch())
                            <div class="mb-3">
                                <label class="form-label" for="editTrackBatch">{{ __('Does this item need a batch number and expiry date?') }}</label>
                                <select id="editTrackBatch" wire:model="track_batch" class="form-select @error('track_batch') is-invalid @enderror">
                                    <option value="no">{{ __('No') }}</option>
                                    <option value="yes">{{ __('Yes') }}</option>
                                </select>
                                @error('track_batch') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <small class="text-muted">{{ __('If yes, stock is tracked and expired stock cannot be sold.') }}</small>
                            </div>
                        @endif
                        <div>
                            <label class="form-label">{{ __('Require Plate Number') }} <span class="text-danger">*</span></label>
                            <select wire:model="require_plate_number" class="form-select @error('require_plate_number') is-invalid @enderror">
                                <option value="no">{{ __('No') }}</option>
                                <option value="yes">{{ __('Yes') }}</option>
                            </select>
                            @error('require_plate_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <small class="text-muted">{{ __('Require vehicle plate number at checkout') }}</small>
                        </div>
                    </div>
                </div>

                {{-- Image --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title mb-0"><i class="ti ti-photo me-2"></i>{{ __('Image') }}</h5>
                    </div>
                    <div class="card-body">
                        @if($existingImage)
                            <div class="mb-3 text-center">
                                <img src="{{ Storage::url($existingImage) }}" alt="{{ __('Item Image') }}" class="img-fluid rounded mb-2" style="max-height: 150px;">
                                <div>
                                    <button type="button" wire:click="removeImage" wire:confirm="{{ __('Are you sure you want to remove this image?') }}" class="btn btn-sm btn-outline-danger">
                                        <i class="ti ti-trash me-1"></i> {{ __('Remove Image') }}
                                    </button>
                                </div>
                            </div>
                        @endif
                        <div>
                            <label class="form-label">{{ $existingImage ? __('Replace Image') : __('Upload Image') }}</label>
                            <input type="file" wire:model="image" class="form-control @error('image') is-invalid @enderror" accept="image/*">
                            @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <small class="text-muted">{{ __('Max 2MB. Supported: JPG, PNG, GIF') }}</small>
                        </div>
                        @if($image)
                            <div class="mt-2 text-center">
                                <p class="small text-muted mb-1">{{ __('Preview') }}:</p>
                                <img src="{{ $image->temporaryUrl() }}" alt="{{ __('Preview') }}" class="img-fluid rounded" style="max-height: 100px;">
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Save Button --}}
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <span wire:loading.remove wire:target="save">
                            <i class="ti ti-device-floppy me-1"></i> {{ __('Save Changes') }}
                        </span>
                        <span wire:loading wire:target="save">
                            <span class="spinner-border spinner-border-sm me-1"></span> {{ __('Saving...') }}
                        </span>
                    </button>
                    <a href="{{ route('owner.list-items') }}" class="btn btn-outline-secondary">
                        {{ __('Cancel') }}
                    </a>
                </div>
            </div>
        </div>
    </form>
    @else
        <div class="alert alert-warning">
            <i class="ti ti-alert-triangle me-2"></i> {{ __('Item not found.') }}
        </div>
    @endif

    {{-- Barcode Scanner Modal --}}
    @if($showScannerModal)
    <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="ti ti-scan me-2"></i>{{ __('Scan Barcode') }}</h5>
                    <button type="button" class="btn-close" wire:click="closeScannerModal"></button>
                </div>
                <div class="modal-body">
                    <div id="barcode-scanner" style="width: 100%; height: 300px;"></div>
                    <p class="text-muted text-center mt-2 mb-0">
                        <i class="ti ti-info-circle me-1"></i> {{ __('Point your camera at a barcode') }}
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" wire:click="closeScannerModal" class="btn btn-secondary">{{ __('Cancel') }}</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/html5-qrcode"></script>
    <script>
        document.addEventListener('livewire:initialized', function() {
            const html5QrCode = new Html5Qrcode("barcode-scanner");

            html5QrCode.start(
                { facingMode: "environment" },
                {
                    fps: 10,
                    qrbox: { width: 250, height: 100 },
                    formatsToSupport: [
                        Html5QrcodeSupportedFormats.EAN_13,
                        Html5QrcodeSupportedFormats.EAN_8,
                        Html5QrcodeSupportedFormats.CODE_128,
                        Html5QrcodeSupportedFormats.CODE_39,
                        Html5QrcodeSupportedFormats.UPC_A,
                        Html5QrcodeSupportedFormats.UPC_E,
                    ]
                },
                (decodedText) => {
                    html5QrCode.stop();
                    @this.call('setBarcodeFromScanner', decodedText);
                },
                (errorMessage) => {}
            ).catch((err) => {
                console.log('Scanner error:', err);
            });

            Livewire.on('closeScannerModal', () => {
                html5QrCode.stop().catch(err => {});
            });
        });
    </script>
    @endif

    {{-- Loading Overlay --}}
    <div wire:loading.delay wire:loading.class="opacity-100" class="opacity-0 position-fixed top-0 end-0 m-3 p-2 bg-primary text-white rounded shadow" style="z-index: 1050; transition: opacity 0.2s;">
        <div class="d-flex align-items-center gap-2">
            <div class="spinner-border spinner-border-sm" role="status"></div>
            <span>{{ __('Processing...') }}</span>
        </div>
    </div>
</div>
