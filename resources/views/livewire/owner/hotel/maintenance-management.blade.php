<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">{{ __('Maintenance Management') }}</h4>
            <p class="text-muted mb-0">{{ __('Track and manage maintenance requests') }}</p>
        </div>
        <button wire:click="openModal" class="btn btn-primary">
            <i class="ti ti-plus me-1"></i> {{ __('New Request') }}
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

    <!-- Hotel Selection -->
    @if($hotels->count() > 1)
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <label class="form-label">{{ __('Select Hotel') }}</label>
                <select wire:model.live="selectedHotel" class="form-select">
                    @foreach($hotels as $hotel)
                        <option value="{{ $hotel->id }}">{{ $hotel->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    @endif

    @if($selectedHotel)
        <!-- Tab Navigation -->
        <ul class="nav nav-tabs mb-4" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'requests' ? 'active' : '' }}"
                        wire:click="switchTab('requests')"
                        type="button">
                    <i class="ti ti-tool me-1"></i> {{ __('Maintenance Requests') }}
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'preventive' ? 'active' : '' }}"
                        wire:click="switchTab('preventive')"
                        type="button">
                    <i class="ti ti-calendar-event me-1"></i> {{ __('Preventive Maintenance') }}
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content">
            <!-- Maintenance Requests Tab -->
            @if($activeTab === 'requests')
                <!-- Statistics -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="card shadow-sm border-start border-warning border-4">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="avatar bg-warning text-white me-3">
                                        <i class="ti ti-alert-circle"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">{{ __('Open') }}</h6>
                                        <h3 class="mb-0">{{ $stats['open'] }}</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm border-start border-info border-4">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="avatar bg-info text-white me-3">
                                        <i class="ti ti-loader"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">{{ __('In Progress') }}</h6>
                                        <h3 class="mb-0">{{ $stats['in_progress'] }}</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm border-start border-danger border-4">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="avatar bg-danger text-white me-3">
                                        <i class="ti ti-urgent"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">{{ __('Urgent') }}</h6>
                                        <h3 class="mb-0">{{ $stats['urgent'] }}</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm border-start border-success border-4">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="avatar bg-success text-white me-3">
                                        <i class="ti ti-currency-dollar"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">{{ __('Total Cost') }}</h6>
                                        <h3 class="mb-0">{{ number_format($stats['total_cost'], 2) }}</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">{{ __('Search') }}</label>
                                <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search...') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">{{ __('Category') }}</label>
                                <select wire:model.live="categoryFilter" class="form-select">
                                    <option value="">{{ __('All Categories') }}</option>
                                    <option value="plumbing">{{ __('Plumbing') }}</option>
                                    <option value="electrical">{{ __('Electrical') }}</option>
                                    <option value="AC">{{ __('AC') }}</option>
                                    <option value="furniture">{{ __('Furniture') }}</option>
                                    <option value="network">{{ __('Network') }}</option>
                                    <option value="other">{{ __('Other') }}</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">{{ __('Priority') }}</label>
                                <select wire:model.live="priorityFilter" class="form-select">
                                    <option value="">{{ __('All Priorities') }}</option>
                                    <option value="urgent">{{ __('Urgent') }}</option>
                                    <option value="high">{{ __('High') }}</option>
                                    <option value="normal">{{ __('Normal') }}</option>
                                    <option value="low">{{ __('Low') }}</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">{{ __('Status') }}</label>
                                <select wire:model.live="statusFilter" class="form-select">
                                    <option value="">{{ __('All Status') }}</option>
                                    <option value="open">{{ __('Open') }}</option>
                                    <option value="in_progress">{{ __('In Progress') }}</option>
                                    <option value="resolved">{{ __('Resolved') }}</option>
                                    <option value="closed">{{ __('Closed') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Requests Table -->
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Room/Area') }}</th>
                                        <th>{{ __('Category') }}</th>
                                        <th>{{ __('Description') }}</th>
                                        <th>{{ __('Priority') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Assigned To') }}</th>
                                        <th>{{ __('Cost') }}</th>
                                        <th>{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($requests as $request)
                                        <tr>
                                            <td>
                                                @if($request->room)
                                                    <span class="badge bg-primary">{{ __('Room') }} {{ $request->room->number }}</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ __('Common Area') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @php
                                                    $categoryColors = [
                                                        'plumbing' => 'info',
                                                        'electrical' => 'warning',
                                                        'AC' => 'primary',
                                                        'furniture' => 'secondary',
                                                        'network' => 'success',
                                                        'other' => 'dark',
                                                    ];
                                                @endphp
                                                <span class="badge bg-{{ $categoryColors[$request->category] ?? 'secondary' }}">
                                                    {{ __(ucfirst($request->category)) }}
                                                </span>
                                            </td>
                                            <td>
                                                <small>{{ Str::limit($request->description, 50) }}</small>
                                            </td>
                                            <td>
                                                @php
                                                    $priorityColors = [
                                                        'urgent' => 'danger',
                                                        'high' => 'warning',
                                                        'normal' => 'info',
                                                        'low' => 'secondary',
                                                    ];
                                                @endphp
                                                <span class="badge bg-{{ $priorityColors[$request->priority] ?? 'secondary' }}">
                                                    {{ __(ucfirst($request->priority)) }}
                                                </span>
                                            </td>
                                            <td>
                                                @php
                                                    $statusColors = [
                                                        'open' => 'warning',
                                                        'in_progress' => 'info',
                                                        'resolved' => 'success',
                                                        'closed' => 'secondary',
                                                    ];
                                                @endphp
                                                <span class="badge bg-{{ $statusColors[$request->status] ?? 'secondary' }}">
                                                    {{ __(ucfirst(str_replace('_', ' ', $request->status))) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($request->assignedTo)
                                                    <small>{{ $request->assignedTo->name }}</small>
                                                @else
                                                    <span class="text-muted">{{ __('Unassigned') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($request->actual_cost > 0)
                                                    <span class="text-success">{{ number_format($request->actual_cost, 2) }}</span>
                                                @elseif($request->estimated_cost > 0)
                                                    <span class="text-muted">~{{ number_format($request->estimated_cost, 2) }}</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    @if($request->status === 'open')
                                                        <button wire:click="updateStatus('{{ $request->id }}', 'in_progress')"
                                                                class="btn btn-sm btn-outline-info"
                                                                title="{{ __('Start Work') }}">
                                                            <i class="ti ti-player-play"></i>
                                                        </button>
                                                    @elseif($request->status === 'in_progress')
                                                        <button wire:click="updateStatus('{{ $request->id }}', 'resolved')"
                                                                class="btn btn-sm btn-outline-success"
                                                                title="{{ __('Mark Resolved') }}">
                                                            <i class="ti ti-check"></i>
                                                        </button>
                                                    @endif
                                                    <button wire:click="editRequest('{{ $request->id }}')"
                                                            class="btn btn-sm btn-outline-primary"
                                                            title="{{ __('Edit') }}">
                                                        <i class="ti ti-edit"></i>
                                                    </button>
                                                    <button wire:click="delete('{{ $request->id }}')"
                                                            wire:confirm="{{ __('Are you sure you want to delete this request?') }}"
                                                            class="btn btn-sm btn-outline-danger"
                                                            title="{{ __('Delete') }}">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center py-5">
                                                <i class="ti ti-tool fs-1 text-muted"></i>
                                                <p class="text-muted mt-2">{{ __('No maintenance requests found') }}</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="mt-3">
                            {{ $requests->links() }}
                        </div>
                    </div>
                </div>
            @endif

            <!-- Preventive Maintenance Tab -->
            @if($activeTab === 'preventive')
                <div class="card shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="ti ti-calendar-event fs-1 text-muted"></i>
                        <h5 class="mt-3">{{ __('Preventive Maintenance Schedule') }}</h5>
                        <p class="text-muted">{{ __('Schedule and track preventive maintenance tasks for equipment and facilities') }}</p>
                        <p class="text-info"><small>{{ __('This feature will include scheduled maintenance tasks, equipment tracking, and automated reminders') }}</small></p>
                    </div>
                </div>
            @endif
        </div>
    @else
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="ti ti-bed fs-1 text-muted"></i>
                <h5 class="mt-3">{{ __('No Hotel Selected') }}</h5>
                <p class="text-muted">{{ __('Please select a hotel to manage maintenance') }}</p>
            </div>
        </div>
    @endif

    <!-- Create/Edit Modal -->
    @if($showModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-tool me-2"></i>
                            {{ $editMode ? __('Edit Maintenance Request') : __('New Maintenance Request') }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <form wire:submit.prevent="save">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Room/Area') }}</label>
                                    <select wire:model="room_id" class="form-select @error('room_id') is-invalid @enderror">
                                        <option value="">{{ __('Common Area') }}</option>
                                        @foreach($rooms as $room)
                                            <option value="{{ $room->id }}">{{ __('Room') }} {{ $room->number }}</option>
                                        @endforeach
                                    </select>
                                    @error('room_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Category') }} <span class="text-danger">*</span></label>
                                    <select wire:model="category" class="form-select @error('category') is-invalid @enderror">
                                        <option value="plumbing">{{ __('Plumbing') }}</option>
                                        <option value="electrical">{{ __('Electrical') }}</option>
                                        <option value="AC">{{ __('AC') }}</option>
                                        <option value="furniture">{{ __('Furniture') }}</option>
                                        <option value="network">{{ __('Network') }}</option>
                                        <option value="other">{{ __('Other') }}</option>
                                    </select>
                                    @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label">{{ __('Description') }} <span class="text-danger">*</span></label>
                                    <textarea wire:model="description" class="form-control @error('description') is-invalid @enderror" rows="3" placeholder="{{ __('Describe the issue...') }}"></textarea>
                                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Priority') }} <span class="text-danger">*</span></label>
                                    <select wire:model="priority" class="form-select @error('priority') is-invalid @enderror">
                                        <option value="low">{{ __('Low') }}</option>
                                        <option value="normal">{{ __('Normal') }}</option>
                                        <option value="high">{{ __('High') }}</option>
                                        <option value="urgent">{{ __('Urgent') }}</option>
                                    </select>
                                    @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Assigned To') }}</label>
                                    <select wire:model="assigned_to" class="form-select">
                                        <option value="">{{ __('Unassigned') }}</option>
                                        @foreach($staff as $member)
                                            <option value="{{ $member->id }}">{{ $member->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Estimated Cost') }}</label>
                                    <input type="number" wire:model="estimated_cost" class="form-control" step="0.01" min="0">
                                </div>

                                @if($editMode)
                                    <div class="col-md-12">
                                        <label class="form-label">{{ __('Actual Cost') }}</label>
                                        <input type="number" wire:model="actual_cost" class="form-control" step="0.01" min="0">
                                    </div>
                                @endif
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">
                            <i class="ti ti-x me-1"></i> {{ __('Cancel') }}
                        </button>
                        <button type="button" class="btn btn-primary" wire:click="save">
                            <i class="ti ti-device-floppy me-1"></i>
                            {{ $editMode ? __('Update Request') : __('Create Request') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
