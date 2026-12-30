<div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">{{ __('All Businesses') }}</h3>
    </div>

    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent">
            <div class="row g-2 align-items-center">
                <div class="col-md-6">
                    <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search businesses...') }}">
                </div>
                <div class="col-md-4">
                    <select wire:model.live="typeFilter" class="form-select" aria-label="{{ __('Type') }}">
                        <option value="">{{ __('All types') }}</option>
                        @foreach($types as $key => $option)
                            @continue($key === 'car_wash')
                            <option value="{{ $key }}">{{ $option['label'] }} ({{ $typeCounts->only($this->sameType($key))->sum() }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Owner') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Modules') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($businesses as $business)
                        <tr wire:key="business-{{ $business->id }}">
                            <td class="fw-semibold">{{ $business->name }}</td>
                            <td>{{ $business->owner->name ?? __('No Owner') }}</td>
                            <td>
                                <span class="badge {{ $business->isPharmacy() ? 'bg-success-subtle text-success-emphasis' : 'bg-light text-dark border' }}">
                                    <i class="ti {{ $types[$business->type]['icon'] ?? 'ti-building' }} me-1"></i>{{ $types[$business->type]['label'] ?? '—' }}
                                </span>
                            </td>
                            <td>
                                @forelse($business->modules->filter(fn($m) => $m->pivot->is_active ?? true) as $module)
                                    <span class="badge bg-primary-subtle text-primary me-1 mb-1">
                                        <i class="{{ $module->icon ?? 'ti ti-puzzle' }} me-1"></i>{{ __($module->name) }}
                                    </span>
                                @empty
                                    <span class="text-muted small">{{ __('No modules') }}</span>
                                @endforelse
                            </td>
                            <td>
                                <span class="badge bg-{{ $business->status === 'active' ? 'success' : 'secondary' }}">
                                    {{ __(ucfirst($business->status)) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button wire:click="openManage('{{ $business->id }}')" class="btn btn-sm btn-outline-primary" title="{{ __('Type and modules') }}">
                                    <i class="ti ti-settings me-1"></i> {{ __('Manage') }}
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">{{ __('No businesses found') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-transparent">{{ $businesses->links() }}</div>
    </div>

    {{-- Type and modules modal --}}
    @if($showManageModal)
    <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ti ti-settings me-2"></i>{{ __('Manage') }} — {{ $manageBusinessName }}
                    </h5>
                    <button type="button" class="btn-close" wire:click="closeManage"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label" for="businessType">{{ __('Business type') }}</label>
                    <select id="businessType" wire:model.live="type" class="form-select @error('type') is-invalid @enderror">
                        <option value="" disabled>{{ __('Choose a type') }}</option>
                        @foreach($types as $key => $option)
                            @continue($key === 'car_wash' && $type !== 'car_wash')
                            <option value="{{ $key }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @if($type === 'pharmacy')
                        <div class="alert alert-info small mt-2 mb-0">
                            <i class="ti ti-pill me-1"></i>{{ __('A pharmacy sells through the POS module. It gets batch numbers, expiry dates and the Batches & Expiry page, and can sell cosmetics as normal products.') }}
                        </div>
                    @endif
                    <h6 class="mt-4">{{ __('Modules') }}</h6>
                    <p class="text-muted small">
                        {{ __('Choose which modules this business can access. The module matching the business type is switched on when you choose the type; you can grant or revoke others here.') }}
                    </p>
                    <div class="row g-2">
                        @foreach($allModules as $module)
                        <div class="col-12">
                            <div class="form-check form-switch p-2 rounded border d-flex align-items-center" style="padding-left: 3rem !important;">
                                <input type="checkbox"
                                       class="form-check-input mt-0"
                                       id="mod-{{ $module->id }}"
                                       style="cursor:pointer; width:2.5em; height:1.4em;"
                                       wire:model="selectedModules.{{ $module->id }}">
                                <label class="form-check-label ms-2 mb-0 fw-medium" for="mod-{{ $module->id }}" style="cursor:pointer;">
                                    <i class="{{ $module->icon ?? 'ti ti-puzzle' }} me-1 text-primary"></i>{{ __($module->name) }}
                                    <small class="d-block text-muted fw-normal">{{ $module->key }}</small>
                                </label>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" wire:click="closeManage">{{ __('Cancel') }}</button>
                    <button type="button" class="btn btn-primary" wire:click="saveManage" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="saveManage"><i class="ti ti-check me-1"></i>{{ __('Save') }}</span>
                        <span wire:loading wire:target="saveManage">{{ __('Saving...') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
