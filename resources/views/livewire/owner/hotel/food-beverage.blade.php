<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">{{ __('Food & Beverage Management') }}</h4>
            <p class="text-muted mb-0">{{ __('Manage outlets, tables, orders, and POS sessions') }}</p>
        </div>
        @if(in_array($activeTab, ['outlets', 'tables']))
            <button wire:click="openModal" class="btn btn-primary">
                <i class="ti ti-plus me-1"></i>
                @if($activeTab === 'outlets') {{ __('Add Outlet') }}
                @else {{ __('Add Table') }}
                @endif
            </button>
        @endif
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
        <!-- Statistics -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm border-start border-primary border-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="avatar bg-primary text-white me-3">
                                <i class="ti ti-building-store"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Active Outlets') }}</h6>
                                <h3 class="mb-0">{{ $stats['active_outlets'] }}</h3>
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
                                <i class="ti ti-table"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Total Tables') }}</h6>
                                <h3 class="mb-0">{{ $stats['total_tables'] }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-start border-warning border-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="avatar bg-warning text-white me-3">
                                <i class="ti ti-users"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Occupied Tables') }}</h6>
                                <h3 class="mb-0">{{ $stats['occupied_tables'] }}</h3>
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
                                <i class="ti ti-receipt"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Orders Today') }}</h6>
                                <h3 class="mb-0">{{ $stats['orders_today'] }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab Navigation -->
        <ul class="nav nav-tabs mb-4" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'outlets' ? 'active' : '' }}"
                        wire:click="switchTab('outlets')"
                        type="button">
                    <i class="ti ti-building-store me-1"></i> {{ __('Outlets') }}
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'tables' ? 'active' : '' }}"
                        wire:click="switchTab('tables')"
                        type="button">
                    <i class="ti ti-table me-1"></i> {{ __('Tables') }}
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'orders' ? 'active' : '' }}"
                        wire:click="switchTab('orders')"
                        type="button">
                    <i class="ti ti-receipt me-1"></i> {{ __('Orders') }}
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'sessions' ? 'active' : '' }}"
                        wire:click="switchTab('sessions')"
                        type="button">
                    <i class="ti ti-cash-register me-1"></i> {{ __('Sessions') }}
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content">
            <!-- Outlets Tab -->
            @if($activeTab === 'outlets')
                <!-- Search -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search outlets...') }}">
                    </div>
                </div>

                <!-- Outlets Table -->
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Name') }}</th>
                                        <th>{{ __('Type') }}</th>
                                        <th>{{ __('Operating Hours') }}</th>
                                        <th>{{ __('Tables') }}</th>
                                        <th>{{ __('Orders') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($outlets as $outlet)
                                        <tr>
                                            <td><strong>{{ $outlet->name }}</strong></td>
                                            <td>
                                                @php
                                                    $typeColors = [
                                                        'restaurant' => 'primary',
                                                        'bar' => 'danger',
                                                        'cafe' => 'info',
                                                        'room_service' => 'success',
                                                        'pool_bar' => 'warning',
                                                        'takeaway' => 'secondary',
                                                    ];
                                                @endphp
                                                <span class="badge bg-{{ $typeColors[$outlet->type] ?? 'secondary' }}">
                                                    {{ __(ucfirst(str_replace('_', ' ', $outlet->type))) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($outlet->open_time && $outlet->close_time)
                                                    <small>{{ $outlet->open_time }} - {{ $outlet->close_time }}</small>
                                                @else
                                                    <span class="text-muted">24/7</span>
                                                @endif
                                            </td>
                                            <td><span class="badge bg-info">{{ $outlet->tables_count }}</span></td>
                                            <td><span class="badge bg-success">{{ $outlet->orders_count }}</span></td>
                                            <td>
                                                <span class="badge bg-{{ $outlet->status === 'active' ? 'success' : 'secondary' }}">
                                                    {{ __(ucfirst($outlet->status)) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button wire:click="editOutlet('{{ $outlet->id }}')"
                                                            class="btn btn-sm btn-outline-primary"
                                                            title="{{ __('Edit') }}">
                                                        <i class="ti ti-edit"></i>
                                                    </button>
                                                    <button wire:click="deleteOutlet('{{ $outlet->id }}')"
                                                            wire:confirm="{{ __('Are you sure you want to delete this outlet?') }}"
                                                            class="btn btn-sm btn-outline-danger"
                                                            title="{{ __('Delete') }}">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-5">
                                                <i class="ti ti-building-store fs-1 text-muted"></i>
                                                <p class="text-muted mt-2">{{ __('No outlets found. Click "Add Outlet" to create one.') }}</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            {{ $outlets->links() }}
                        </div>
                    </div>
                </div>
            @endif

            <!-- Tables Tab -->
            @if($activeTab === 'tables')
                <!-- Search -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search tables...') }}">
                    </div>
                </div>

                <!-- Tables Grid -->
                <div class="row g-3">
                    @forelse($tables as $table)
                        <div class="col-md-3">
                            <div class="card shadow-sm h-100 border-start border-{{ $table->status === 'available' ? 'success' : ($table->status === 'occupied' ? 'danger' : 'warning') }} border-4">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h5 class="mb-1">{{ __('Table') }} {{ $table->table_number }}</h5>
                                            <small class="text-muted">{{ $table->outlet->name }}</small>
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-link text-muted" type="button" data-bs-toggle="dropdown">
                                                <i class="ti ti-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" wire:click="editTable('{{ $table->id }}')">
                                                    <i class="ti ti-edit me-1"></i> {{ __('Edit') }}
                                                </a></li>
                                                <li><a class="dropdown-item text-danger" wire:click="deleteTable('{{ $table->id }}')" wire:confirm="{{ __('Delete this table?') }}">
                                                    <i class="ti ti-trash me-1"></i> {{ __('Delete') }}
                                                </a></li>
                                            </ul>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <span class="badge bg-secondary">
                                            <i class="ti ti-users me-1"></i>{{ __(':capacity seats', ['capacity' => $table->capacity]) }}
                                        </span>
                                    </div>

                                    <div class="mb-2">
                                        @php
                                            $statusColors = [
                                                'available' => 'success',
                                                'occupied' => 'danger',
                                                'reserved' => 'warning',
                                                'cleaning' => 'info',
                                            ];
                                        @endphp
                                        <span class="badge bg-{{ $statusColors[$table->status] ?? 'secondary' }} w-100">
                                            {{ __(ucfirst($table->status)) }}
                                        </span>
                                    </div>

                                    @if($table->status !== 'available')
                                        <button wire:click="changeTableStatus('{{ $table->id }}', 'available')"
                                                class="btn btn-sm btn-outline-success w-100">
                                            <i class="ti ti-check me-1"></i> {{ __('Mark Available') }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-body text-center py-5">
                                    <i class="ti ti-table fs-1 text-muted"></i>
                                    <p class="text-muted mt-2">{{ __('No tables found. Click "Add Table" to create one.') }}</p>
                                </div>
                            </div>
                        </div>
                    @endforelse
                </div>

                <div class="mt-3">
                    {{ $tables->links() }}
                </div>
            @endif

            <!-- Orders Tab -->
            @if($activeTab === 'orders')
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Order No.') }}</th>
                                        <th>{{ __('Outlet') }}</th>
                                        <th>{{ __('Table') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($orders as $order)
                                        <tr>
                                            <td><span class="badge bg-primary">{{ $order->order_no }}</span></td>
                                            <td>{{ $order->outlet->name }}</td>
                                            <td>
                                                @if($order->table)
                                                    {{ __('Table') }} {{ $order->table->table_number }}
                                                @else
                                                    <span class="text-muted">{{ __('Walk-in') }}</span>
                                                @endif
                                            </td>
                                            <td><strong>{{ number_format($order->total_amount, 2) }}</strong></td>
                                            <td>
                                                @php
                                                    $orderStatusColors = [
                                                        'pending' => 'warning',
                                                        'preparing' => 'info',
                                                        'served' => 'success',
                                                        'paid' => 'success',
                                                        'cancelled' => 'danger',
                                                    ];
                                                @endphp
                                                <span class="badge bg-{{ $orderStatusColors[$order->status] ?? 'secondary' }}">
                                                    {{ __(ucfirst($order->status)) }}
                                                </span>
                                            </td>
                                            <td>{{ $order->created_at->translatedFormat('M d, H:i') }}</td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" title="{{ __('View Details') }}">
                                                    <i class="ti ti-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-5">
                                                <i class="ti ti-receipt fs-1 text-muted"></i>
                                                <p class="text-muted mt-2">{{ __('No orders found') }}</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            {{ $orders->links() }}
                        </div>
                    </div>
                </div>
            @endif

            <!-- Sessions Tab -->
            @if($activeTab === 'sessions')
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Session No.') }}</th>
                                        <th>{{ __('Outlet') }}</th>
                                        <th>{{ __('Opened At') }}</th>
                                        <th>{{ __('Closed At') }}</th>
                                        <th>{{ __('Total Sales') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($sessions as $session)
                                        <tr>
                                            <td><span class="badge bg-primary">{{ $session->session_no }}</span></td>
                                            <td>{{ $session->outlet->name }}</td>
                                            <td>{{ $session->opened_at->translatedFormat('M d, H:i') }}</td>
                                            <td>
                                                @if($session->closed_at)
                                                    {{ $session->closed_at->translatedFormat('M d, H:i') }}
                                                @else
                                                    <span class="badge bg-success">{{ __('Open') }}</span>
                                                @endif
                                            </td>
                                            <td><strong>{{ number_format($session->total_sales, 2) }}</strong></td>
                                            <td>
                                                <span class="badge bg-{{ $session->status === 'open' ? 'success' : 'secondary' }}">
                                                    {{ __(ucfirst($session->status)) }}
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" title="{{ __('View Details') }}">
                                                    <i class="ti ti-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-5">
                                                <i class="ti ti-cash-register fs-1 text-muted"></i>
                                                <p class="text-muted mt-2">{{ __('No sessions found') }}</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            {{ $sessions->links() }}
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @else
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="ti ti-bed fs-1 text-muted"></i>
                <h5 class="mt-3">{{ __('No Hotel Selected') }}</h5>
                <p class="text-muted">{{ __('Please select a hotel to manage F&B operations') }}</p>
            </div>
        </div>
    @endif

    <!-- Outlet Modal -->
    @if($showModal && $activeTab === 'outlets')
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-building-store me-2"></i>
                            {{ $editMode ? __('Edit Outlet') : __('Add Outlet') }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <form wire:submit.prevent="saveOutlet">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Outlet Name') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="outlet_name" class="form-control @error('outlet_name') is-invalid @enderror">
                                @error('outlet_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Type') }} <span class="text-danger">*</span></label>
                                <select wire:model="outlet_type" class="form-select @error('outlet_type') is-invalid @enderror">
                                    <option value="restaurant">{{ __('Restaurant') }}</option>
                                    <option value="bar">{{ __('Bar') }}</option>
                                    <option value="cafe">{{ __('Cafe') }}</option>
                                    <option value="room_service">{{ __('Room Service') }}</option>
                                    <option value="pool_bar">{{ __('Pool Bar') }}</option>
                                    <option value="takeaway">{{ __('Takeaway') }}</option>
                                </select>
                                @error('outlet_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Open Time') }}</label>
                                    <input type="time" wire:model="open_time" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Close Time') }}</label>
                                    <input type="time" wire:model="close_time" class="form-control">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Status') }} <span class="text-danger">*</span></label>
                                <select wire:model="outlet_status" class="form-select">
                                    <option value="active">{{ __('Active') }}</option>
                                    <option value="inactive">{{ __('Inactive') }}</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-primary" wire:click="saveOutlet">
                            <i class="ti ti-device-floppy me-1"></i>
                            {{ $editMode ? __('Update Outlet') : __('Save Outlet') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Table Modal -->
    @if($showModal && $activeTab === 'tables')
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-table me-2"></i>
                            {{ $editMode ? __('Edit Table') : __('Add Table') }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <form wire:submit.prevent="saveTable">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Outlet') }} <span class="text-danger">*</span></label>
                                <select wire:model="selectedOutlet" class="form-select @error('selectedOutlet') is-invalid @enderror">
                                    <option value="">-- {{ __('Select Outlet') }} --</option>
                                    @foreach($outlets as $outlet)
                                        <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                                    @endforeach
                                </select>
                                @error('selectedOutlet')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Table Number') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="table_number" class="form-control @error('table_number') is-invalid @enderror">
                                @error('table_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Capacity') }} <span class="text-danger">*</span></label>
                                <input type="number" wire:model="table_capacity" class="form-control @error('table_capacity') is-invalid @enderror" min="1" max="20">
                                @error('table_capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Status') }} <span class="text-danger">*</span></label>
                                <select wire:model="table_status" class="form-select">
                                    <option value="available">{{ __('Available') }}</option>
                                    <option value="occupied">{{ __('Occupied') }}</option>
                                    <option value="reserved">{{ __('Reserved') }}</option>
                                    <option value="cleaning">{{ __('Cleaning') }}</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-primary" wire:click="saveTable">
                            <i class="ti ti-device-floppy me-1"></i>
                            {{ $editMode ? __('Update Table') : __('Save Table') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
