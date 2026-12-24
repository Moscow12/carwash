<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">{{ __('Staff Management') }}</h4>
            <p class="text-muted mb-0">{{ __('Manage your business staff members') }}</p>
        </div>
        <button wire:click="openModal" class="btn btn-primary">
            <i class="ti ti-plus me-1"></i> {{ __('Add Staff') }}
        </button>
    </div>

    <!-- Flash Messages -->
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

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 opacity-75">{{ __('Total Staff') }}</p>
                            <h3 class="mb-0">{{ number_format($totalStaff) }}</h3>
                        </div>
                        <div class="bg-white bg-opacity-25 rounded-circle p-3">
                            <i class="ti ti-users fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 opacity-75">{{ __('Active Staff') }}</p>
                            <h3 class="mb-0">{{ number_format($activeStaff) }}</h3>
                        </div>
                        <div class="bg-white bg-opacity-25 rounded-circle p-3">
                            <i class="ti ti-user-check fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-secondary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 opacity-75">{{ __('Inactive Staff') }}</p>
                            <h3 class="mb-0">{{ number_format($inactiveStaff) }}</h3>
                        </div>
                        <div class="bg-white bg-opacity-25 rounded-circle p-3">
                            <i class="ti ti-user-off fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small">{{ __('Business') }}</label>
                    <x-forms.select2
                        name="selectedBusiness"
                        :options="$businesses"
                        wire:model.live="selectedBusiness"
                        :placeholder="__('All Businesses')"
                        wrapper="false"
                    />
                </div>
                <div class="col-md-3">
                    <label class="form-label small">{{ __('Status') }}</label>
                    <x-forms.select2
                        name="statusFilter"
                        :options="collect(['' => __('All Status'), 'active' => __('Active'), 'inactive' => __('Inactive')])"
                        wire:model.live="statusFilter"
                        :placeholder="__('All Status')"
                        wrapper="false"
                    />
                </div>
                <div class="col-md-5">
                    <label class="form-label small">{{ __('Search') }}</label>
                    <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search by name, phone, email, position...') }}">
                </div>
            </div>
        </div>
    </div>

    <!-- Staff Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Staff Member') }}</th>
                            <th>{{ __('Position') }}</th>
                            <th>{{ __('Contact') }}</th>
                            <th>{{ __('Payment') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-center">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($staffs as $staff)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-sm bg-primary bg-opacity-10 text-primary rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            <span class="fw-bold">{{ strtoupper(substr($staff->name, 0, 2)) }}</span>
                                        </div>
                                        <div>
                                            <span class="fw-medium">{{ $staff->name }}</span>
                                            @if($staff->user)
                                                <span class="badge bg-info bg-opacity-10 text-info ms-2" title="{{ __('Has system login access') }}">
                                                    <i class="ti ti-key fs-6"></i>
                                                </span>
                                            @endif
                                            @if($staff->business)
                                                <br>
                                                <small class="text-muted">{{ $staff->business->name }}</small>
                                            @endif
                                            @if($staff->user && $staff->user->assignedRole)
                                                <br>
                                                <small class="text-primary">
                                                    <i class="ti ti-shield-check"></i> {{ $staff->user->assignedRole->display_name }}
                                                </small>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $staff->position ?? '-' }}</td>
                                <td>
                                    <div>
                                        <i class="ti ti-phone me-1 text-muted"></i>{{ $staff->phone }}
                                    </div>
                                    @if($staff->email)
                                        <small class="text-muted">
                                            <i class="ti ti-mail me-1"></i>{{ $staff->email }}
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-info bg-opacity-10 text-info">{{ __($staff->payment_mode_display) }}</span>
                                    @if($staff->amount)
                                        <br>
                                        <small class="text-muted">{{ $staff->commission_display }}</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $staff->status_badge_class }}">
                                        {{ __(ucfirst($staff->status)) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <button wire:click="edit('{{ $staff->id }}')" class="btn btn-outline-primary" title="{{ __('Edit') }}">
                                            <i class="ti ti-edit"></i>
                                        </button>
                                        <button wire:click="toggleStatus('{{ $staff->id }}')" class="btn btn-outline-{{ $staff->status === 'active' ? 'warning' : 'success' }}" title="{{ $staff->status === 'active' ? __('Deactivate') : __('Activate') }}">
                                            <i class="ti ti-{{ $staff->status === 'active' ? 'user-off' : 'user-check' }}"></i>
                                        </button>
                                        <button wire:click="delete('{{ $staff->id }}')" wire:confirm="{{ __('Are you sure you want to delete this staff member?') }}" class="btn btn-outline-danger" title="{{ __('Delete') }}">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="ti ti-users-group fs-1 d-block mb-2"></i>
                                        {{ __('No staff members found') }}
                                        <br>
                                        <button wire:click="openModal" class="btn btn-primary btn-sm mt-2">
                                            <i class="ti ti-plus me-1"></i> {{ __('Add Staff') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($staffs->hasPages())
            <div class="card-footer bg-transparent">
                {{ $staffs->links() }}
            </div>
        @endif
    </div>

    <!-- Add/Edit Staff Modal -->
    @if($showModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-user me-2"></i>
                            {{ $editingId ? __('Edit Staff') : __('Add Staff') }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <!-- Basic Info -->
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Name') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="{{ __('Enter full name') }}">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Position') }}</label>
                                <input type="text" wire:model="position" class="form-control" placeholder="{{ __('e.g., Car Washer, Cashier') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Phone') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="phone" class="form-control @error('phone') is-invalid @enderror" placeholder="+{{ __('255 xxx xxx xxx') }}">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Email') }}</label>
                                <input type="email" wire:model="email" class="form-control @error('email') is-invalid @enderror" placeholder="email@example.com">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Payment Settings -->
                            <div class="col-12">
                                <hr class="my-2">
                                <h6 class="mb-3">{{ __('Payment Settings') }}</h6>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Payment Mode') }} <span class="text-danger">*</span></label>
                                <x-forms.select2
                                    name="payment_mode"
                                    :options="collect(['commission' => __('Commission Based'), 'salary' => __('Monthly Salary'), 'hourly' => __('Hourly Rate')])"
                                    wire:model="payment_mode"
                                    wrapper="false"
                                />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Commission Type') }}</label>
                                <x-forms.select2
                                    name="commission_type"
                                    :options="collect(['fixed' => __('Fixed Amount'), 'percentage' => __('Percentage')])"
                                    wire:model="commission_type"
                                    wrapper="false"
                                />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Amount') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text">{{ $commission_type === 'percentage' ? '%' : 'TZS' }}</span>
                                    <input type="number" wire:model="amount" class="form-control" placeholder="0" step="0.01">
                                </div>
                            </div>

                            <!-- Assignment -->
                            <div class="col-12">
                                <hr class="my-2">
                                <h6 class="mb-3">{{ __('Assignment') }}</h6>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Business') }} <span class="text-danger">*</span></label>
                                <x-forms.select2
                                    name="business_id"
                                    :options="collect($businesses)"
                                    wire:model="business_id"
                                    :placeholder="__('Select Business')"
                                    wrapper="false"
                                />
                                @error('business_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Status') }}</label>
                                <x-forms.select2
                                    name="status"
                                    :options="collect(['active' => __('Active'), 'inactive' => __('Inactive')])"
                                    wire:model="status"
                                    wrapper="false"
                                />
                            </div>

                            <!-- System Login Access -->
                            <div class="col-12">
                                <hr class="my-2">
                                <h6 class="mb-3">{{ __('System Login Access') }}</h6>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" wire:model.live="canLogin" id="canLoginSwitch">
                                    <label class="form-check-label" for="canLoginSwitch">
                                        <strong>{{ __('Allow this staff member to login to the system') }}</strong>
                                        <br>
                                        <small class="text-muted">{{ __('Enable this to create a user account for system access') }}</small>
                                    </label>
                                </div>
                            </div>

                            @if($canLogin)
                                <div class="col-12">
                                    <div class="alert alert-info mb-3">
                                        <i class="ti ti-info-circle me-2"></i>
                                        <small>{{ __('This staff member will be able to login using their') }} <strong>{{ __('email address') }} ({{ $email ?: __('enter email above') }})</strong> {{ __('and the password you set below.') }}</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('User Role') }} <span class="text-danger">*</span></label>
                                    <x-forms.select2
                                        name="selectedRoleId"
                                        :options="collect($availableRoles)"
                                        wire:model="selectedRoleId"
                                        :placeholder="__('Select Role')"
                                        wrapper="false"
                                    />
                                    @error('selectedRoleId')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">{{ __('Assign permissions by selecting a role') }}</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Password') }} <span class="text-danger">{{ $editingId && $this->canLogin ? '' : '*' }}</span></label>
                                    <input type="password" wire:model="password" class="form-control @error('password') is-invalid @enderror" placeholder="{{ $editingId ? __('Leave blank to keep current') : __('Min 8 characters') }}">
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    @if($editingId)
                                        <small class="text-muted d-block">{{ __('Leave blank to keep the current password') }}</small>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-primary" wire:click="save">
                            <i class="ti ti-device-floppy me-1"></i>
                            {{ $editingId ? __('Update') : __('Save') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
