<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold">{{ __('Users Management') }}</h4>
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none">{{ __('Dashboard') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('Users') }}</li>
                </ol>
            </nav>
        </div>
        <button wire:click="openModal" class="btn btn-primary">
            <i class="ti ti-plus me-1"></i>{{ __('Add User') }}
        </button>
    </div>

    <!-- Flash Messages -->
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

    <!-- Users Table -->
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <h5 class="card-title mb-0">{{ __('All Users') }}</h5>
                </div>
                <div class="col-auto">
                    <select wire:model.live="statusFilter" class="form-select form-select-sm" style="width: 170px;">
                        <option value="">{{ __('All statuses') }} ({{ $activeCount + $inactiveCount }})</option>
                        <option value="active">{{ __('Active') }} ({{ $activeCount }})</option>
                        <option value="inactive">{{ __('Inactive') }} ({{ $inactiveCount }})</option>
                    </select>
                </div>
                <div class="col-auto">
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <span class="input-group-text bg-transparent"><i class="ti ti-search"></i></span>
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search users...') }}">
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
                            <th class="py-3">{{ __('Email') }}</th>
                            <th class="py-3">{{ __('Role') }}</th>
                            <th class="py-3">{{ __('Business(es)') }}</th>
                            <th class="py-3">{{ __('Status') }}</th>
                            <th class="py-3">{{ __('Last Login') }}</th>
                            <th class="py-3">{{ __('Created At') }}</th>
                            <th class="py-3 text-end px-4">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $index => $user)
                            <tr>
                                <td class="px-4">{{ $users->firstItem() + $index }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="rounded-circle me-2" style="width: 35px; height: 35px; object-fit: cover;">
                                        <span class="fw-semibold">{{ $user->name }}</span>
                                    </div>
                                </td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    @php
                                        $roleColor = match($user->role) {
                                            'admin' => 'danger',
                                            'owner' => 'primary',
                                            'staff' => 'info',
                                            'customer' => 'secondary',
                                            default => 'secondary',
                                        };
                                    @endphp
                                    <span class="badge bg-{{ $roleColor }}-subtle text-{{ $roleColor }}">{{ __(ucfirst($user->role ?? '—')) }}</span>
                                </td>
                                <td>
                                    @php $businesses = $user->belongs_to_businesses; @endphp
                                    @forelse ($businesses as $business)
                                        <span class="badge bg-light text-dark border me-1 mb-1" title="{{ __(ucfirst($business->type)) }}">
                                            <i class="ti ti-building me-1"></i>{{ $business->name }}
                                            @if($business->owner_id === $user->id)
                                                <span class="text-primary">· {{ __('owner') }}</span>
                                            @else
                                                <span class="text-muted">· {{ __('staff') }}</span>
                                            @endif
                                        </span>
                                    @empty
                                        <span class="text-muted small">—</span>
                                    @endforelse
                                </td>
                                <td>
                                    @if ($user->isActive())
                                        <span class="badge bg-success-subtle text-success"><i class="ti ti-circle-check me-1"></i>{{ __('Active') }}</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary"><i class="ti ti-circle-x me-1"></i>{{ __('Inactive') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($user->last_login_at)
                                        <span title="{{ $user->last_login_at->translatedFormat('M d, Y H:i') }}{{ $user->last_login_ip ? (' · '.__('IP').' ') . $user->last_login_ip : '' }}">
                                            {{ $user->last_login_at->diffForHumans() }}
                                        </span>
                                    @else
                                        <span class="text-muted small">{{ __('Never') }}</span>
                                    @endif
                                </td>
                                <td>{{ $user->created_at->translatedFormat('M d, Y') }}</td>
                                <td class="text-end px-4">
                                    @if ($user->id !== auth()->id())
                                        @if ($user->isActive())
                                            <button wire:click="toggleStatus('{{ $user->id }}')" wire:confirm="{{ __('Deactivate :user? They will be signed out and unable to log in.', ['user' => $user->name]) }}" class="btn btn-sm btn-outline-warning me-1" title="{{ __('Deactivate') }}">
                                                <i class="ti ti-user-off"></i>
                                            </button>
                                        @else
                                            <button wire:click="toggleStatus('{{ $user->id }}')" class="btn btn-sm btn-outline-success me-1" title="{{ __('Activate') }}">
                                                <i class="ti ti-user-check"></i>
                                            </button>
                                        @endif
                                    @endif
                                    <button wire:click="edit('{{ $user->id }}')" class="btn btn-sm btn-outline-primary me-1">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                    @if ($user->id !== auth()->id() && ! $usersWithActivity->has($user->id))
                                        <button wire:click="delete('{{ $user->id }}')" wire:confirm="{{ __('Are you sure you want to delete this user?') }}" class="btn btn-sm btn-outline-danger">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="ti ti-users-minus fs-1 d-block mb-2"></i>
                                    {{ __('No users found') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($users->hasPages())
            <div class="card-footer">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <!-- Modal -->
    @if ($showModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? __('Edit User') : __('Add New User') }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Name') }}</label>
                                <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="{{ __('Enter name') }}">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Email') }}</label>
                                <input type="email" wire:model="email" class="form-control @error('email') is-invalid @enderror" placeholder="{{ __('Enter email') }}">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Password') }} {{ $editMode ? ('('.__('leave blank to keep current').')') : '' }}</label>
                                <input type="password" wire:model="password" class="form-control @error('password') is-invalid @enderror" placeholder="{{ __('Enter password') }}">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Confirm Password') }}</label>
                                <input type="password" wire:model="password_confirmation" class="form-control" placeholder="{{ __('Confirm password') }}">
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
