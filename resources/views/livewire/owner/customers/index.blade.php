<div class="container-fluid py-4 customers-page">
    <style>
        .customers-page .stat { border: 1px solid var(--ds-border-color); border-radius: 16px; transition: transform .18s, box-shadow .18s; animation: cust-rise .35s ease-out backwards; }
        .customers-page button.stat { width: 100%; text-align: left; background: var(--ds-card-bg, var(--ds-body-bg)); color: inherit; padding: 0; }
        @media (hover: hover) { .customers-page button.stat:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(0, 0, 0, .08); } }
        .customers-page .stat.active { border-color: var(--ds-danger); box-shadow: 0 0 0 1px var(--ds-danger); }
        .customers-page .stat-icon { width: 42px; height: 42px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .customers-page .avatar-initials { width: 40px; height: 40px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-weight: 700; background: var(--ds-primary-bg-subtle); color: var(--ds-primary-text-emphasis); }
        .customers-page .customer-link { background: none; border: 0; padding: 0; color: inherit; text-align: left; }
        .customers-page .customer-link:hover .fw-semibold { color: var(--ds-primary); text-decoration: underline; }
        .customers-page tr.is-selected > * { background: rgba(var(--ds-primary-rgb), .07); }
        .customers-page .form-check-input { width: 1.2em; height: 1.2em; cursor: pointer; }
        .customers-page .num { white-space: nowrap; font-variant-numeric: tabular-nums; }
        .customers-page .selection-bar { position: sticky; bottom: 16px; z-index: 20; border-radius: 14px; background: var(--ds-primary); color: #fff; box-shadow: 0 12px 28px rgba(0, 0, 0, .25); animation: cust-rise .25s ease-out; }
        @keyframes cust-rise { from { opacity: 0; transform: translateY(12px); } }
        @media (prefers-reduced-motion: reduce) { .customers-page * { animation: none !important; transition: none !important; } }
    </style>

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="mb-1">Customers</h4>
            <p class="text-muted mb-0">See what customers bought, who owes you, and message them</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('send_customer_sms')
                <button type="button" wire:click="messageAll" class="btn btn-outline-primary" @disabled($messageableCount === 0)>
                    <i class="ti ti-message me-1"></i> SMS all ({{ number_format($messageableCount) }})
                </button>
            @endcan
            <button wire:click="openModal" class="btn btn-primary">
                <i class="ti ti-plus me-1"></i> Add Customer
            </button>
        </div>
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

    <!-- Summary -->
    <div class="row g-3 mb-4">
        @foreach([
            ['label' => 'Customers', 'value' => number_format($totalCustomers), 'icon' => 'ti-users', 'tone' => 'primary'],
            ['label' => 'Active', 'value' => number_format($activeCustomers), 'icon' => 'ti-user-check', 'tone' => 'success'],
        ] as $stat)
            <div class="col-6 col-xl-3">
                <div class="card stat h-100"><div class="card-body d-flex justify-content-between align-items-center gap-2">
                    <div><div class="small text-muted">{{ $stat['label'] }}</div><div class="fs-4 fw-bold">{{ $stat['value'] }}</div></div>
                    <span class="stat-icon bg-{{ $stat['tone'] }}-subtle text-{{ $stat['tone'] }}"><i class="ti {{ $stat['icon'] }} fs-4"></i></span>
                </div></div>
            </div>
        @endforeach
        <div class="col-sm-6 col-xl-3">
            <button type="button" wire:click="$toggle('debtOnly')" class="stat h-100 {{ $debtOnly ? 'active' : '' }}" aria-pressed="{{ $debtOnly ? 'true' : 'false' }}">
                <span class="p-4 d-flex justify-content-between align-items-center gap-2">
                    <span><span class="small text-muted d-block">Customers owing you</span><span class="fs-4 fw-bold">{{ number_format($owingCustomers) }}</span>
                        <span class="small text-muted d-block">{{ $debtOnly ? 'Click to show everyone' : 'Click to show only them' }}</span></span>
                    <span class="stat-icon bg-danger-subtle text-danger"><i class="ti ti-user-exclamation fs-4"></i></span>
                </span>
            </button>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card stat h-100"><div class="card-body d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="small text-muted">Total debt</div>
                    <div class="fs-4 fw-bold num {{ $totalDebt > 0 ? 'text-danger' : '' }}">TZS {{ number_format($totalDebt) }}</div>
                    @can('send_customer_sms')
                        @if($owingCustomers > 0)
                            <button type="button" wire:click="remindDebtors" class="btn btn-link btn-sm p-0 text-decoration-none"><i class="ti ti-message me-1"></i>Remind them by SMS</button>
                        @endif
                    @endcan
                </div>
                <span class="stat-icon bg-warning-subtle text-warning"><i class="ti ti-cash fs-4"></i></span>
            </div></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card stat mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small" for="customerSearch">Search</label>
                    <input type="search" id="customerSearch" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Name, phone or email">
                </div>
                <div class="col-sm-6 col-md-4">
                    <label class="form-label small" for="customerBusiness">Business</label>
                    <select id="customerBusiness" wire:model.live="selectedBusiness" class="form-select">
                        @if(count($businesses) !== 1)
                            <option value="">All businesses</option>
                        @endif
                        @foreach($businesses as $id => $businessName)
                            <option value="{{ $id }}" wire:key="customer-business-{{ $id }}">{{ $businessName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label small" for="customerStatus">Status</label>
                    <select id="customerStatus" wire:model.live="statusFilter" class="form-select">
                        <option value="">All</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Customers -->
    @php
        $pageIds = $customers->pluck('id')->all();
        $pageSelected = $pageIds !== [] && array_diff($pageIds, $selected) === [];
    @endphp
    <div class="card stat overflow-hidden">
        <div class="table-responsive" wire:loading.class="opacity-50" wire:target="search,selectedBusiness,statusFilter,debtOnly">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        @can('send_customer_sms')
                            <th style="width: 44px;">
                                <input type="checkbox" class="form-check-input" wire:key="page-check-{{ $customers->currentPage() }}-{{ $pageSelected ? 1 : 0 }}" @checked($pageSelected) x-on:change="$wire.togglePage(@js($pageIds), $event.target.checked)" aria-label="Select everyone on this page">
                            </th>
                        @endcan
                        <th>Customer</th>
                        <th>Contact</th>
                        <th class="text-end">Debt</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr wire:key="customer-{{ $customer->id }}" class="{{ in_array($customer->id, $selected, true) ? 'is-selected' : '' }}">
                            @can('send_customer_sms')
                                <td><input type="checkbox" class="form-check-input" wire:model.live="selected" value="{{ $customer->id }}" aria-label="Select {{ $customer->name }}"></td>
                            @endcan
                            <td>
                                <button type="button" class="customer-link d-flex align-items-center gap-2" x-on:click="$dispatch('show-customer', { id: '{{ $customer->id }}' })" title="See history">
                                    <span class="avatar-initials">{{ mb_strtoupper(mb_substr($customer->name, 0, 2)) }}</span>
                                    <span>
                                        <span class="fw-semibold d-block">{{ $customer->name }}</span>
                                        <small class="text-muted">{{ $customer->business?->name }}</small>
                                    </span>
                                </button>
                            </td>
                            <td>
                                <div class="num">{{ $customer->phone ?: 'No phone' }}</div>
                                @if($customer->email)<small class="text-muted">{{ $customer->email }}</small>@endif
                                @if($customer->address)<small class="text-muted d-block">{{ Str::limit($customer->address, 30) }}</small>@endif
                            </td>
                            <td class="text-end num">
                                @if($customer->debt > 0)
                                    <span class="fw-bold text-danger">TZS {{ number_format($customer->debt) }}</span>
                                @else
                                    <span class="text-muted">None</span>
                                @endif
                            </td>
                            <td class="text-center"><span class="badge bg-{{ $customer->status_badge_class }}">{{ ucfirst($customer->status) }}</span></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" x-on:click="$dispatch('show-customer', { id: '{{ $customer->id }}' })" class="btn btn-outline-secondary" title="History" aria-label="History of {{ $customer->name }}"><i class="ti ti-history"></i></button>
                                    @can('send_customer_sms')
                                        <button type="button" x-on:click="$dispatch('compose-sms', { ids: ['{{ $customer->id }}'] })" class="btn btn-outline-primary" title="Send SMS" aria-label="Send SMS to {{ $customer->name }}"><i class="ti ti-message"></i></button>
                                    @endcan
                                    <button type="button" wire:click="edit('{{ $customer->id }}')" class="btn btn-outline-secondary" title="Edit" aria-label="Edit {{ $customer->name }}"><i class="ti ti-edit"></i></button>
                                    <button type="button" wire:click="toggleStatus('{{ $customer->id }}')" class="btn btn-outline-secondary" title="{{ $customer->status === 'active' ? 'Deactivate' : 'Activate' }}" aria-label="{{ $customer->status === 'active' ? 'Deactivate' : 'Activate' }} {{ $customer->name }}"><i class="ti ti-{{ $customer->status === 'active' ? 'user-off' : 'user-check' }}"></i></button>
                                    @if($customer->has_transactions)
                                        <button type="button" class="btn btn-outline-secondary" disabled title="Has transactions, so can't be deleted. Deactivate instead." aria-label="{{ $customer->name }} has transactions and can't be deleted"><i class="ti ti-trash-off"></i></button>
                                    @else
                                        <button type="button" wire:click="delete('{{ $customer->id }}')" wire:confirm="Are you sure you want to delete this customer?" class="btn btn-outline-danger" title="Delete" aria-label="Delete {{ $customer->name }}"><i class="ti ti-trash"></i></button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="ti ti-users fs-1 d-block mb-2"></i>
                                {{ $search || $statusFilter || $debtOnly ? 'No customers match your filters.' : 'No customers yet.' }}
                                <div><button wire:click="openModal" class="btn btn-primary btn-sm mt-3"><i class="ti ti-plus me-1"></i> Add Customer</button></div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($customers->hasPages())
            <div class="card-footer bg-transparent">{{ $customers->links() }}</div>
        @endif
    </div>

    <!-- Appears once someone is ticked -->
    @can('send_customer_sms')
        @if($selected !== [])
            <div class="selection-bar d-flex flex-wrap align-items-center gap-2 px-3 py-2 mt-3">
                <strong class="me-auto">{{ number_format(count($selected)) }} {{ Str::plural('customer', count($selected)) }} selected</strong>
                @if($messageableCount > count($selected))
                    <button type="button" wire:click="selectAll" class="btn btn-sm btn-link text-white">Select all {{ number_format($messageableCount) }}{{ $statusFilter ? '' : ' active' }}</button>
                @endif
                <button type="button" wire:click="clearSelection" class="btn btn-sm btn-link text-white">Clear</button>
                <button type="button" wire:click="messageSelected" class="btn btn-light"><i class="ti ti-message me-1"></i> Send SMS</button>
            </div>
        @endif
    @endcan

    <livewire:owner.customers.history />
    @can('send_customer_sms')
        <livewire:owner.customers.sms-composer />
    @endcan

    <!-- Add/Edit Customer Modal -->
    @if($showModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-user me-2"></i>
                            {{ $editingId ? 'Edit Customer' : 'Add Customer' }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Name <span class="text-danger">*</span></label>
                                <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="Enter customer name">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone <span class="text-danger">*</span></label>
                                <input type="text" wire:model="phone" class="form-control @error('phone') is-invalid @enderror" placeholder="+255 xxx xxx xxx">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" wire:model="email" class="form-control @error('email') is-invalid @enderror" placeholder="email@example.com">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address</label>
                                <textarea wire:model="address" class="form-control" rows="2" placeholder="Enter address"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Business <span class="text-danger">*</span></label>
                                <x-forms.select2
                                    name="business_id"
                                    :options="$businesses"
                                    wire:model="business_id"
                                    placeholder="Select Business"
                                    wrapper="false"
                                />
                                @error('business_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <x-forms.select2
                                    name="status"
                                    :options="[['id' => 'active', 'name' => 'Active'], ['id' => 'inactive', 'name' => 'Inactive']]"
                                    wire:model="status"
                                    wrapper="false"
                                />
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">Cancel</button>
                        <button type="button" class="btn btn-primary" wire:click="save">
                            <i class="ti ti-device-floppy me-1"></i>
                            {{ $editingId ? 'Update' : 'Save' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
