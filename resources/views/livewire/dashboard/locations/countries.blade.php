<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold">{{ __('Countries Management') }}</h4>
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none">{{ __('Dashboard') }}</a></li>
                    <li class="breadcrumb-item">{{ __('Locations') }}</li>
                    <li class="breadcrumb-item active">{{ __('Countries') }}</li>
                </ol>
            </nav>
        </div>
        <div>
            <button wire:click="syncFromAPI" class="btn btn-success me-2" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="syncFromAPI">
                    <i class="ti ti-refresh me-1"></i>{{ __('Sync from API') }}
                </span>
                <span wire:loading wire:target="syncFromAPI">
                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>{{ __('Syncing...') }}
                </span>
            </button>
            <button wire:click="openModal" class="btn btn-primary">
                <i class="ti ti-plus me-1"></i>{{ __('Add Country') }}
            </button>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <h5 class="card-title mb-0">{{ __('All Countries') }}</h5>
                </div>
                <div class="col-auto">
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <span class="input-group-text bg-transparent"><i class="ti ti-search"></i></span>
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search countries...') }}">
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="px-4 py-3">#</th>
                            <th class="py-3">{{ __('Name') }}</th>
                            <th class="py-3">{{ __('Code') }}</th>
                            <th class="py-3">{{ __('Short Code') }}</th>
                            <th class="py-3 text-end px-4">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($countries as $index => $country)
                            <tr>
                                <td class="px-4">{{ $countries->firstItem() + $index }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-sm bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 35px; height: 35px;">
                                            <i class="ti ti-world"></i>
                                        </div>
                                        <span class="fw-semibold">{{ $country->name }}</span>
                                    </div>
                                </td>
                                <td><span class="badge bg-primary">{{ $country->code }}</span></td>
                                <td><span class="badge bg-secondary">{{ $country->shortcode }}</span></td>
                                <td class="text-end px-4">
                                    <button wire:click="edit('{{ $country->id }}')" class="btn btn-sm btn-outline-primary me-1">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                    <button wire:click="delete('{{ $country->id }}')" wire:confirm="{{ __('Are you sure?') }}" class="btn btn-sm btn-outline-danger">
                                        <i class="ti ti-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="ti ti-world-off fs-1 d-block mb-2"></i>
                                    {{ __('No countries found') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($countries->hasPages())
            <div class="card-footer">{{ $countries->links() }}</div>
        @endif
    </div>

    @if ($showModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? __('Edit Country') : __('Add New Country') }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Name') }}</label>
                                <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="{{ __('e.g., Tanzania') }}">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Code') }}</label>
                                <input type="text" wire:model="code" class="form-control @error('code') is-invalid @enderror" placeholder="{{ __('e.g., TZA') }}">
                                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Short Code') }}</label>
                                <input type="text" wire:model="shortcode" class="form-control @error('shortcode') is-invalid @enderror" placeholder="{{ __('e.g., TZ') }}">
                                @error('shortcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeModal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary">
                                <span wire:loading.remove wire:target="save">{{ $editMode ? __('Update') : __('Create') }}</span>
                                <span wire:loading wire:target="save">{{ __('Saving...') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
