<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">{{ __('Billing & Finance') }}</h4>
            <p class="text-muted mb-0">{{ __('Manage folios, invoices, payments, and tax configuration') }}</p>
        </div>
        @if($activeTab === 'tax')
            <button wire:click="openTaxModal" class="btn btn-primary">
                <i class="ti ti-plus me-1"></i> {{ __('Add Tax') }}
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
                <div class="card shadow-sm border-start border-warning border-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="avatar bg-warning text-white me-3">
                                <i class="ti ti-file-invoice"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Open Folios') }}</h6>
                                <h3 class="mb-0">{{ $stats['open_folios'] }}</h3>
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
                                <i class="ti ti-currency-dollar"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Total Balance') }}</h6>
                                <h3 class="mb-0">{{ number_format($stats['total_balance'], 2) }}</h3>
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
                                <i class="ti ti-cash"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Payments Today') }}</h6>
                                <h3 class="mb-0">{{ number_format($stats['payments_today'], 2) }}</h3>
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
                                <i class="ti ti-chart-line"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Revenue Today') }}</h6>
                                <h3 class="mb-0">{{ number_format($stats['revenue_today'], 2) }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab Navigation -->
        <ul class="nav nav-tabs mb-4" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'folios' ? 'active' : '' }}"
                        wire:click="switchTab('folios')"
                        type="button">
                    <i class="ti ti-file-invoice me-1"></i> {{ __('Folios') }}
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'invoices' ? 'active' : '' }}"
                        wire:click="switchTab('invoices')"
                        type="button">
                    <i class="ti ti-receipt me-1"></i> {{ __('Invoices') }}
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'payments' ? 'active' : '' }}"
                        wire:click="switchTab('payments')"
                        type="button">
                    <i class="ti ti-cash me-1"></i> {{ __('Payments') }}
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'tax' ? 'active' : '' }}"
                        wire:click="switchTab('tax')"
                        type="button">
                    <i class="ti ti-percentage me-1"></i> {{ __('Tax Configuration') }}
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content">
            <!-- Folios Tab -->
            @if($activeTab === 'folios')
                <!-- Filters -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Search') }}</label>
                                <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search by folio number or guest...') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Status') }}</label>
                                <select wire:model.live="statusFilter" class="form-select">
                                    <option value="">{{ __('All Status') }}</option>
                                    <option value="open">{{ __('Open') }}</option>
                                    <option value="closed">{{ __('Closed') }}</option>
                                    <option value="settled">{{ __('Settled') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Folios Table -->
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Folio No.') }}</th>
                                        <th>{{ __('Guest') }}</th>
                                        <th>{{ __('Charges') }}</th>
                                        <th>{{ __('Payments') }}</th>
                                        <th>{{ __('Balance') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($folios as $folio)
                                        <tr>
                                            <td><span class="badge bg-primary">{{ $folio->folio_no }}</span></td>
                                            <td>
                                                @if($folio->guest)
                                                    <div>{{ $folio->guest->full_name }}</div>
                                                    <small class="text-muted">{{ $folio->guest->email }}</small>
                                                @else
                                                    <span class="text-muted">{{ __('No Guest') }}</span>
                                                @endif
                                            </td>
                                            <td><span class="text-danger">{{ number_format($folio->total_charges, 2) }}</span></td>
                                            <td><span class="text-success">{{ number_format($folio->total_payments, 2) }}</span></td>
                                            <td>
                                                @if($folio->balance > 0)
                                                    <span class="badge bg-warning">{{ number_format($folio->balance, 2) }}</span>
                                                @elseif($folio->balance < 0)
                                                    <span class="badge bg-info">{{ __(':balance CR', ['balance' => number_format(abs($folio->balance), 2)]) }}</span>
                                                @else
                                                    <span class="badge bg-success">0.00</span>
                                                @endif
                                            </td>
                                            <td>
                                                @php
                                                    $statusColors = [
                                                        'open' => 'warning',
                                                        'closed' => 'secondary',
                                                        'settled' => 'success',
                                                    ];
                                                @endphp
                                                <span class="badge bg-{{ $statusColors[$folio->status] ?? 'secondary' }}">
                                                    {{ __(ucfirst($folio->status)) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button wire:click="viewFolio('{{ $folio->id }}')"
                                                            class="btn btn-sm btn-outline-primary"
                                                            title="{{ __('View Details') }}">
                                                        <i class="ti ti-eye"></i>
                                                    </button>
                                                    @if($folio->status === 'open')
                                                        <button wire:click="openChargeModal('{{ $folio->id }}')"
                                                                class="btn btn-sm btn-outline-danger"
                                                                title="{{ __('Add Charge') }}">
                                                            <i class="ti ti-plus"></i>
                                                        </button>
                                                        <button wire:click="openPaymentModal('{{ $folio->id }}')"
                                                                class="btn btn-sm btn-outline-success"
                                                                title="{{ __('Record Payment') }}">
                                                            <i class="ti ti-cash"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-5">
                                                <i class="ti ti-file-invoice fs-1 text-muted"></i>
                                                <p class="text-muted mt-2">{{ __('No folios found') }}</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="mt-3">
                            {{ $folios->links() }}
                        </div>
                    </div>
                </div>
            @endif

            <!-- Invoices Tab -->
            @if($activeTab === 'invoices')
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Invoice No.') }}</th>
                                        <th>{{ __('Folio') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($invoices as $invoice)
                                        <tr>
                                            <td><span class="badge bg-primary">{{ $invoice->invoice_no }}</span></td>
                                            <td>{{ $invoice->folio->folio_no ?? __('N/A') }}</td>
                                            <td>{{ number_format($invoice->amount, 2) }}</td>
                                            <td>{{ $invoice->created_at->translatedFormat('M d, Y') }}</td>
                                            <td>
                                                <span class="badge bg-{{ $invoice->status === 'paid' ? 'success' : 'warning' }}">
                                                    {{ __(ucfirst($invoice->status)) }}
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" title="{{ __('Print') }}">
                                                    <i class="ti ti-printer"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-5">
                                                <i class="ti ti-receipt fs-1 text-muted"></i>
                                                <p class="text-muted mt-2">{{ __('No invoices found') }}</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            {{ $invoices->links() }}
                        </div>
                    </div>
                </div>
            @endif

            <!-- Payments Tab -->
            @if($activeTab === 'payments')
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Folio') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                        <th>{{ __('Method') }}</th>
                                        <th>{{ __('Reference') }}</th>
                                        <th>{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($payments as $payment)
                                        <tr>
                                            <td>{{ $payment->paid_at->translatedFormat('M d, Y H:i') }}</td>
                                            <td>{{ $payment->folio->folio_no ?? __('N/A') }}</td>
                                            <td><span class="text-success fw-bold">{{ number_format($payment->amount, 2) }}</span></td>
                                            <td>
                                                @php
                                                    $methodColors = [
                                                        'cash' => 'success',
                                                        'card' => 'primary',
                                                        'bank_transfer' => 'info',
                                                        'mobile_money' => 'warning',
                                                    ];
                                                @endphp
                                                <span class="badge bg-{{ $methodColors[$payment->payment_method] ?? 'secondary' }}">
                                                    {{ __(ucfirst(str_replace('_', ' ', $payment->payment_method))) }}
                                                </span>
                                            </td>
                                            <td>
                                                <small>{{ $payment->reference ?? '-' }}</small>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" title="{{ __('Print Receipt') }}">
                                                    <i class="ti ti-printer"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-5">
                                                <i class="ti ti-cash fs-1 text-muted"></i>
                                                <p class="text-muted mt-2">{{ __('No payments found') }}</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            {{ $payments->links() }}
                        </div>
                    </div>
                </div>
            @endif

            <!-- Tax Configuration Tab -->
            @if($activeTab === 'tax')
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Tax Name') }}</th>
                                        <th>{{ __('Rate (%)') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($taxes as $tax)
                                        <tr>
                                            <td>{{ $tax->tax_name }}</td>
                                            <td><span class="badge bg-info">{{ $tax->rate }}%</span></td>
                                            <td>
                                                <span class="badge bg-{{ $tax->status === 'active' ? 'success' : 'secondary' }}">
                                                    {{ __(ucfirst($tax->status)) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button wire:click="editTax('{{ $tax->id }}')"
                                                            class="btn btn-sm btn-outline-primary"
                                                            title="{{ __('Edit') }}">
                                                        <i class="ti ti-edit"></i>
                                                    </button>
                                                    <button wire:click="deleteTax('{{ $tax->id }}')"
                                                            wire:confirm="{{ __('Are you sure you want to delete this tax?') }}"
                                                            class="btn btn-sm btn-outline-danger"
                                                            title="{{ __('Delete') }}">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-5">
                                                <i class="ti ti-percentage fs-1 text-muted"></i>
                                                <p class="text-muted mt-2">{{ __('No tax configurations found. Click "Add Tax" to create one.') }}</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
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
                <p class="text-muted">{{ __('Please select a hotel to manage billing') }}</p>
            </div>
        </div>
    @endif

    <!-- Folio Details Modal -->
    @if($showModal && $selectedFolio)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-file-invoice me-2"></i>
                            {{ __('Folio Details') }} - {{ $selectedFolio->folio_no }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Guest Info -->
                        @if($selectedFolio->guest)
                            <div class="card mb-3">
                                <div class="card-body">
                                    <h6 class="text-primary">{{ __('Guest Information') }}</h6>
                                    <p class="mb-1"><strong>{{ __('Name') }}:</strong> {{ $selectedFolio->guest->full_name }}</p>
                                    <p class="mb-1"><strong>{{ __('Email') }}:</strong> {{ $selectedFolio->guest->email }}</p>
                                    <p class="mb-0"><strong>{{ __('Phone') }}:</strong> {{ $selectedFolio->guest->phone }}</p>
                                </div>
                            </div>
                        @endif

                        <!-- Charges -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h6 class="mb-0">{{ __('Charges') }}</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Date') }}</th>
                                            <th>{{ __('Type') }}</th>
                                            <th>{{ __('Description') }}</th>
                                            <th>{{ __('Amount') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($selectedFolio->charges as $charge)
                                            <tr>
                                                <td>{{ $charge->charge_date->translatedFormat('M d, Y') }}</td>
                                                <td><span class="badge bg-secondary">{{ __(ucfirst($charge->charge_type)) }}</span></td>
                                                <td>{{ $charge->description }}</td>
                                                <td>{{ number_format($charge->amount, 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">{{ __('No charges') }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Payments -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h6 class="mb-0">{{ __('Payments') }}</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Date') }}</th>
                                            <th>{{ __('Method') }}</th>
                                            <th>{{ __('Reference') }}</th>
                                            <th>{{ __('Amount') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($selectedFolio->payments as $payment)
                                            <tr>
                                                <td>{{ $payment->paid_at->translatedFormat('M d, Y H:i') }}</td>
                                                <td><span class="badge bg-success">{{ __(ucfirst(str_replace('_', ' ', $payment->payment_method))) }}</span></td>
                                                <td>{{ $payment->reference ?? '-' }}</td>
                                                <td>{{ number_format($payment->amount, 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">{{ __('No payments') }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Summary -->
                        <div class="card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <p class="mb-1"><strong>{{ __('Total Charges') }}:</strong> <span class="text-danger">{{ number_format($selectedFolio->total_charges, 2) }}</span></p>
                                    </div>
                                    <div class="col-md-4">
                                        <p class="mb-1"><strong>{{ __('Total Payments') }}:</strong> <span class="text-success">{{ number_format($selectedFolio->total_payments, 2) }}</span></p>
                                    </div>
                                    <div class="col-md-4">
                                        <p class="mb-1"><strong>{{ __('Balance') }}:</strong>
                                            <span class="badge bg-{{ $selectedFolio->balance > 0 ? 'warning' : 'success' }}">
                                                {{ number_format($selectedFolio->balance, 2) }}
                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">{{ __('Close') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Add Charge Modal -->
    @if($showChargeModal && $selectedFolio)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Add Charge to') }} {{ $selectedFolio->folio_no }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <form wire:submit.prevent="addCharge">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Charge Type') }} <span class="text-danger">*</span></label>
                                <select wire:model="charge_type" class="form-select @error('charge_type') is-invalid @enderror">
                                    <option value="room">{{ __('Room') }}</option>
                                    <option value="restaurant">{{ __('Restaurant') }}</option>
                                    <option value="bar">{{ __('Bar') }}</option>
                                    <option value="minibar">{{ __('Minibar') }}</option>
                                    <option value="laundry">{{ __('Laundry') }}</option>
                                    <option value="telephone">{{ __('Telephone') }}</option>
                                    <option value="spa">{{ __('Spa') }}</option>
                                    <option value="other">{{ __('Other') }}</option>
                                </select>
                                @error('charge_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Description') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="charge_description" class="form-control @error('charge_description') is-invalid @enderror">
                                @error('charge_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Amount') }} <span class="text-danger">*</span></label>
                                <input type="number" wire:model="charge_amount" class="form-control @error('charge_amount') is-invalid @enderror" step="0.01" min="0">
                                @error('charge_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Date') }}</label>
                                <input type="date" wire:model="charge_date" class="form-control">
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-primary" wire:click="addCharge">
                            <i class="ti ti-plus me-1"></i> {{ __('Add Charge') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Record Payment Modal -->
    @if($showPaymentModal && $selectedFolio)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Record Payment for') }} {{ $selectedFolio->folio_no }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <strong>{{ __('Balance Due') }}:</strong> {{ number_format($selectedFolio->balance, 2) }}
                        </div>
                        <form wire:submit.prevent="recordPayment">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Amount') }} <span class="text-danger">*</span></label>
                                <input type="number" wire:model="payment_amount" class="form-control @error('payment_amount') is-invalid @enderror" step="0.01" min="0">
                                @error('payment_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Payment Method') }} <span class="text-danger">*</span></label>
                                <select wire:model="payment_method" class="form-select @error('payment_method') is-invalid @enderror">
                                    <option value="cash">{{ __('Cash') }}</option>
                                    <option value="card">{{ __('Card') }}</option>
                                    <option value="bank_transfer">{{ __('Bank Transfer') }}</option>
                                    <option value="mobile_money">{{ __('Mobile Money') }}</option>
                                </select>
                                @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Reference') }}</label>
                                <input type="text" wire:model="payment_reference" class="form-control" placeholder="{{ __('Transaction reference...') }}">
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-success" wire:click="recordPayment">
                            <i class="ti ti-cash me-1"></i> {{ __('Record Payment') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Tax Configuration Modal -->
    @if($showModal && $activeTab === 'tax')
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-percentage me-2"></i>
                            {{ $editMode ? __('Edit Tax') : __('Add Tax') }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <form wire:submit.prevent="saveTax">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Tax Name') }} <span class="text-danger">*</span></label>
                                <input type="text" wire:model="tax_name" class="form-control @error('tax_name') is-invalid @enderror" placeholder="{{ __('e.g., VAT, Service Charge') }}">
                                @error('tax_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Rate (%)') }} <span class="text-danger">*</span></label>
                                <input type="number" wire:model="tax_rate" class="form-control @error('tax_rate') is-invalid @enderror" step="0.01" min="0" max="100">
                                @error('tax_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Status') }} <span class="text-danger">*</span></label>
                                <select wire:model="tax_status" class="form-select">
                                    <option value="active">{{ __('Active') }}</option>
                                    <option value="inactive">{{ __('Inactive') }}</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-primary" wire:click="saveTax">
                            <i class="ti ti-device-floppy me-1"></i>
                            {{ $editMode ? __('Update Tax') : __('Save Tax') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
