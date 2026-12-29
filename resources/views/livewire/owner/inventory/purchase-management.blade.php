<div class="container-fluid px-6 py-4">
    <div class="row">
        <div class="col-lg-12 col-md-12 col-12">
            <div class="border-bottom pb-4 mb-4 d-flex align-items-center justify-content-between">
                <div class="mb-2 mb-lg-0">
                    <h1 class="mb-1 h2 fw-bold">{{ __('Purchase Orders') }}</h1>
                    <nav aria-label="{{ __('breadcrumb') }}">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">{{ __('Dashboard') }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('Purchase Orders') }}</li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <a href="{{ route('owner.inventory.purchases.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-2"></i>{{ __('New Purchase Order') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Flash Messages -->
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Business') }}</label>
                    <select wire:model.live="selectedBusiness" class="form-select">
                        <option value="">{{ __('Select Business') }}</option>
                        @foreach($businesses as $business)
                            <option value="{{ $business->id }}">{{ $business->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Outlet') }}</label>
                    <select wire:model.live="selectedOutlet" class="form-select">
                        <option value="">{{ __('Select Outlet') }}</option>
                        @foreach($outlets as $outlet)
                            <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Status') }}</label>
                    <select wire:model.live="statusFilter" class="form-select">
                        <option value="all">{{ __('All Status') }}</option>
                        <option value="draft">{{ __('Draft') }}</option>
                        <option value="submitted">{{ __('Submitted') }}</option>
                        <option value="approved">{{ __('Approved') }}</option>
                        <option value="partially_received">{{ __('Partially Received') }}</option>
                        <option value="received">{{ __('Received') }}</option>
                        <option value="cancelled">{{ __('Cancelled') }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Search') }}</label>
                    <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('PO Number or Supplier...') }}">
                </div>
            </div>
        </div>
    </div>

    <!-- Purchase Orders Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>{{ __('PO Number') }}</th>
                            <th>{{ __('Supplier') }}</th>
                            <th>{{ __('Order Date') }}</th>
                            <th>{{ __('Expected Date') }}</th>
                            <th>{{ __('Items') }}</th>
                            <th>{{ __('Total Amount') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchaseOrders as $po)
                            <tr wire:key="po-{{ $po->id }}">
                                <td>
                                    <strong>{{ $po->po_number }}</strong>
                                </td>
                                <td>{{ $po->supplier->name ?? __('N/A') }}</td>
                                <td>{{ $po->order_date ? $po->order_date->translatedFormat('M d, Y') : __('N/A') }}</td>
                                <td>{{ $po->expected_date ? $po->expected_date->translatedFormat('M d, Y') : __('N/A') }}</td>
                                <td>
                                    <span class="badge bg-info">
                                        {{ __(':count item(s)', ['count' => $po->items->count()]) }}
                                    </span>
                                </td>
                                <td class="fw-semibold">TSh {{ number_format($po->total_amount, 2) }}</td>
                                <td>
                                    @php
                                        $statusColors = [
                                            'draft' => 'secondary',
                                            'submitted' => 'warning',
                                            'approved' => 'info',
                                            'partially_received' => 'primary',
                                            'received' => 'success',
                                            'cancelled' => 'danger'
                                        ];
                                        $color = $statusColors[$po->status] ?? 'secondary';
                                    @endphp
                                    <span class="badge bg-{{ $color }}">{{ __(ucfirst(str_replace('_', ' ', $po->status))) }}</span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" wire:click="viewPurchaseOrder('{{ $po->id }}')" class="btn btn-outline-primary" title="{{ __('View') }}">
                                            <i class="ti ti-eye"></i>
                                        </button>

                                        @if($po->status !== 'received' && $po->status !== 'cancelled')
                                            <div class="dropdown">
                                                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="ti ti-dots-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    @if($po->status === 'draft')
                                                        <li><a class="dropdown-item" wire:click="updatePurchaseOrderStatus('{{ $po->id }}', 'submitted')">{{ __('Submit for Approval') }}</a></li>
                                                    @endif
                                                    @if($po->status === 'submitted')
                                                        <li><a class="dropdown-item" wire:click="updatePurchaseOrderStatus('{{ $po->id }}', 'approved')">{{ __('Approve') }}</a></li>
                                                    @endif
                                                    @if($po->status === 'approved')
                                                        <li><a class="dropdown-item" wire:click="updatePurchaseOrderStatus('{{ $po->id }}', 'partially_received')">{{ __('Mark as Partially Received') }}</a></li>
                                                    @endif
                                                    @if($po->status === 'partially_received')
                                                        <li><a class="dropdown-item" wire:click="updatePurchaseOrderStatus('{{ $po->id }}', 'received')">{{ __('Mark as Fully Received') }}</a></li>
                                                    @endif
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item text-danger" wire:click="deletePurchaseOrder('{{ $po->id }}')" wire:confirm="{{ __('Are you sure you want to delete this purchase order?') }}">{{ __('Delete') }}</a></li>
                                                </ul>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="ti ti-file-invoice fs-1 text-muted"></i>
                                    <p class="text-muted mt-2">{{ __('No purchase orders found') }}</p>
                                    <a href="{{ route('owner.inventory.purchases.create') }}" class="btn btn-sm btn-primary mt-2">
                                        <i class="ti ti-plus me-1"></i>{{ __('Create First Purchase Order') }}
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-3">
                {{ $purchaseOrders->links() }}
            </div>
        </div>
    </div>

    <!-- Batches of a delivery -->
    @if($receivingOrderId)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <form class="modal-content" wire:submit="receiveWithBatches">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Batches received') }}</h5>
                        <button type="button" class="btn-close" wire:click="closeReceiveModal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted">{{ __('Read the batch number and expiry date from the boxes.') }}</p>
                        @foreach($receiveBatches as $lineId => $line)
                            <div class="row g-2 align-items-start mb-3" wire:key="receive-{{ $lineId }}">
                                <div class="col-md-4"><div class="fw-semibold">{{ $line['name'] }}</div><small class="text-muted">{{ __('Quantity') }}: {{ $line['quantity'] }}</small></div>
                                <div class="col-md-4">
                                    <input type="text" wire:model="receiveBatches.{{ $lineId }}.batch_no" maxlength="60" class="form-control @error('receiveBatches.'.$lineId.'.batch_no') is-invalid @enderror" placeholder="{{ __('Batch number') }}" aria-label="{{ __('Batch number') }}">
                                    @error('receiveBatches.'.$lineId.'.batch_no') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4">
                                    <input type="date" wire:model="receiveBatches.{{ $lineId }}.expiry_date" class="form-control @error('receiveBatches.'.$lineId.'.expiry_date') is-invalid @enderror" aria-label="{{ __('Expiry date') }}">
                                    @error('receiveBatches.'.$lineId.'.expiry_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeReceiveModal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Receive stock') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- View Purchase Order Modal -->
    @if($showViewModal && $viewingPurchaseOrder)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Purchase Order Details') }} - {{ $viewingPurchaseOrder->po_number }}</h5>
                        <button type="button" class="btn-close" wire:click="closeViewModal"></button>
                    </div>
                    <div class="modal-body">
                        <!-- PO Info -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6 class="fw-bold">{{ __('Supplier Information') }}</h6>
                                <p class="mb-1"><strong>{{ __('Name') }}:</strong> {{ $viewingPurchaseOrder->supplier->name }}</p>
                                <p class="mb-1"><strong>{{ __('Contact') }}:</strong> {{ $viewingPurchaseOrder->supplier->phone ?? __('N/A') }}</p>
                            </div>
                            <div class="col-md-6 text-end">
                                <p class="mb-1"><strong>{{ __('Order Date') }}:</strong> {{ $viewingPurchaseOrder->order_date->translatedFormat('M d, Y') }}</p>
                                <p class="mb-1"><strong>{{ __('Expected Date') }}:</strong> {{ $viewingPurchaseOrder->expected_date ? $viewingPurchaseOrder->expected_date->translatedFormat('M d, Y') : __('N/A') }}</p>
                                <p class="mb-1"><strong>{{ __('Status') }}:</strong> <span class="badge bg-primary">{{ __(ucfirst(str_replace('_', ' ', $viewingPurchaseOrder->status))) }}</span></p>
                            </div>
                        </div>

                        <!-- Items Table -->
                        <h6 class="fw-bold mb-3">{{ __('Order Items') }} ({{ $viewingPurchaseOrder->items->count() }})</h6>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Item') }}</th>
                                        <th>{{ __('Qty Ordered') }}</th>
                                        <th>{{ __('Qty Received') }}</th>
                                        <th>{{ __('Unit Cost') }}</th>
                                        <th>{{ __('Tax') }}</th>
                                        <th>{{ __('Subtotal') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($viewingPurchaseOrder->items as $item)
                                        <tr>
                                            <td>{{ $item->item->name ?? __('N/A') }}
                                                @if($item->batch_no)<small class="d-block text-muted">{{ __('Batch') }} {{ $item->batch_no }} · {{ __('Exp') }} {{ $item->expiry_date?->format('d/m/Y') }}</small>@endif
                                            </td>
                                            <td>{{ number_format($item->quantity_ordered, 2) }}</td>
                                            <td>{{ number_format($item->quantity_received, 2) }}</td>
                                            <td>TSh {{ number_format($item->unit_cost, 2) }}</td>
                                            <td>TSh {{ number_format($item->tax_amount, 2) }}</td>
                                            <td>TSh {{ number_format($item->subtotal, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="5" class="text-end">{{ __('Subtotal') }}:</th>
                                        <th>TSh {{ number_format($viewingPurchaseOrder->subtotal, 2) }}</th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="text-end">{{ __('Tax') }}:</th>
                                        <th>TSh {{ number_format($viewingPurchaseOrder->tax_amount, 2) }}</th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="text-end">{{ __('Total Amount') }}:</th>
                                        <th class="text-primary">TSh {{ number_format($viewingPurchaseOrder->total_amount, 2) }}</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        @if($viewingPurchaseOrder->notes)
                            <div class="mt-3">
                                <h6 class="fw-bold">{{ __('Notes') }}</h6>
                                <p>{{ $viewingPurchaseOrder->notes }}</p>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeViewModal">{{ __('Close') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
