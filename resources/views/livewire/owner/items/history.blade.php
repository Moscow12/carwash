<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">{{ __('Product stock history') }}</h4>
            <p class="text-muted mb-0">{{ __('View all stock transactions for your products') }}</p>
        </div>
        <a href="{{ route('owner.list-items') }}" class="btn btn-outline-secondary">
            <i class="ti ti-arrow-left me-1"></i> {{ __('Back to Products') }}
        </a>
    </div>

    <!-- Item Selection Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            @if($item)
                <h5 class="mb-3">{{ $item->name }}</h5>
            @endif
            <div class="row g-3">
                <div class="col-md-6">
                    <x-forms.select2
                        name="selectedBusiness"
                        :label="__('Business Location')"
                        :placeholder="__('Select Location')"
                        :options="$businesses->pluck('name', 'id')"
                        wire:model.live="selectedBusiness"
                        wrapper="false"
                    />
                </div>
                <div class="col-md-6">
                    <x-forms.select2
                        name="itemId"
                        :label="__('Product')"
                        :placeholder="__('Select Product')"
                        :options="collect($itemsList)->pluck('name', 'id')"
                        wire:model.live="itemId"
                        wrapper="false"
                    />
                </div>
            </div>
        </div>
    </div>


    @if($item && $itemId)
        <!-- Summary Card -->
        <div class="card border-0 shadow-sm mb-4" data-print-area>
            <div class="card-body">
                <h5 class="mb-4">{{ $item->name }} @if($item->sku ?? false)({{ $item->sku }})@endif</h5>

                <div class="row">
                    <!-- Quantities In -->
                    <div class="col-md-4">
                        <h6 class="text-primary mb-3">{{ __('Quantities In') }}</h6>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td class="text-muted">{{ __('Total Purchase') }}</td>
                                <td class="text-end fw-medium">{{ number_format($totalPurchase, 2) }} {{ $item->unit?->symbol ?? __('Pc(s)') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Opening Stock') }}</td>
                                <td class="text-end fw-medium">{{ number_format($openingStock, 2) }} {{ $item->unit?->symbol ?? __('Pc(s)') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Total Sell Return') }}</td>
                                <td class="text-end fw-medium">{{ number_format($totalSellReturn, 2) }} {{ $item->unit?->symbol ?? __('Pc(s)') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Stock Transfers (In)') }}</td>
                                <td class="text-end fw-medium">{{ number_format($stockTransfersIn, 2) }} {{ $item->unit?->symbol ?? __('Pc(s)') }}</td>
                            </tr>
                        </table>
                    </div>

                    <!-- Quantities Out -->
                    <div class="col-md-4">
                        <h6 class="text-danger mb-3">{{ __('Quantities Out') }}</h6>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td class="text-muted">{{ __('Total Sold') }}</td>
                                <td class="text-end fw-medium">{{ number_format($totalSold, 2) }} {{ $item->unit?->symbol ?? __('Pc(s)') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Total Stock Adjustment') }}</td>
                                <td class="text-end fw-medium">{{ number_format($totalAdjustment, 2) }} {{ $item->unit?->symbol ?? __('Pc(s)') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Total Purchase Return') }}</td>
                                <td class="text-end fw-medium">{{ number_format($totalPurchaseReturn, 2) }} {{ $item->unit?->symbol ?? __('Pc(s)') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">{{ __('Stock Transfers (Out)') }}</td>
                                <td class="text-end fw-medium">{{ number_format($stockTransfersOut, 2) }} {{ $item->unit?->symbol ?? __('Pc(s)') }}</td>
                            </tr>
                        </table>
                    </div>

                    <!-- Totals -->
                    <div class="col-md-4">
                        <h6 class="text-success mb-3">{{ __('Totals') }}</h6>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td class="text-muted">{{ __('Current stock') }}</td>
                                <td class="text-end fw-bold fs-5 text-success">{{ number_format($currentStock, 2) }} {{ $item->unit?->symbol ?? __('Pc(s)') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transactions Table Card -->
        <div class="card border-0 shadow-sm" data-print-area>
            <div class="card-body">
                <!-- Table Controls -->
                <div class="row g-3 mb-3 align-items-end" data-print-exclude>
                    <div class="col-md-2">
                        <label class="form-label small">{{ __('Show') }}</label>
                        <x-forms.select2
                            name="perPage"
                            :placeholder="__('Show entries')"
                            :options="collect(['10' => '10', '25' => '25', '50' => '50', '100' => '100'])"
                            wire:model.live="perPage"
                            wrapper="false"
                        />
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">{{ __('Type') }}</label>
                        <x-forms.select2
                            name="typeFilter"
                            :placeholder="__('All Types')"
                            :options="collect(['' => __('All Types'), 'sale' => __('Sale'), 'purchase' => __('Purchase'), 'restock' => __('Restock'), 'adjustment' => __('Adjustment'), 'initial_stock' => __('Initial Stock'), 'return' => __('Return'), 'refund' => __('Refund')])"
                            wire:model.live="typeFilter"
                            wrapper="false"
                        />
                    </div>
                    <div class="col-md-7">
                        <div class="btn-group btn-group-sm">
                            <x-print.button :title="__('Stock History')" :business="$item->business_id" all class="btn btn-outline-secondary" :meta="[
                                'Item' => $item->name.($item->sku ? ' (SKU '.$item->sku.')' : ''),
                                'Type' => $typeFilter ? ucwords(str_replace('_', ' ', $typeFilter)) : __('All transactions'),
                            ]" />
                        </div>
                    </div>
                </div>

                <!-- Transactions Table -->
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Type') }}</th>
                                <th class="text-end">{{ __('Quantity change') }}</th>
                                <th class="text-end">{{ __('New Quantity') }}</th>
                                <th>{{ __('Batch') }}</th>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Reference No') }}</th>
                                <th>{{ __('Customer/Supplier') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions as $transaction)
                                @php
                                    $info = $this->getTransactionInfo($transaction);
                                    $qtyChange = $transaction->quantity_changed ?? ($transaction->current_balance - $transaction->previous_balance);
                                    // Sales are stored without a sign, so the direction comes from the stock type
                                    $qtyChange = $transaction->stock_type === 'out' ? -abs($qtyChange) : abs($qtyChange);
                                    $isPositive = $qtyChange >= 0;
                                @endphp
                                <tr>
                                    <td>
                                        <span class="badge bg-{{ $transaction->stock_type === 'in' ? 'success' : 'danger' }}-subtle text-{{ $transaction->stock_type === 'in' ? 'success' : 'danger' }}">
                                            {{ __($transaction->transaction_type_label) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <span class="{{ $isPositive ? 'text-success' : 'text-danger' }} fw-medium">
                                            {{ $isPositive ? '+' : '' }}{{ number_format($qtyChange, 2) }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-medium">{{ number_format($transaction->current_balance, 2) }}</td>
                                    <td>
                                        @if($transaction->batch)
                                            <span class="fw-medium">{{ $transaction->batch->batch_no }}</span>
                                            <small class="d-block text-muted">{{ __('Exp') }} {{ $transaction->batch->expiry_date->format('d/m/Y') }}</small>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $transaction->created_at->format('m/d/Y H:i') }}</td>
                                    <td>
                                        <span class="text-muted">{{ $info['reference'] }}</span>
                                    </td>
                                    <td>{{ $info['customer_supplier'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="ti ti-history-off fs-1 d-block mb-2"></i>
                                            {{ __('No transaction history found') }}
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            @if($transactions instanceof \Illuminate\Pagination\LengthAwarePaginator && $transactions->hasPages())
                <div class="card-footer bg-transparent d-flex justify-content-between align-items-center" data-print-exclude>
                    <div class="text-muted small">
                        {{ __('Showing :first_item to :last_item of :count entries', ['first_item' => $transactions->firstItem(), 'last_item' => $transactions->lastItem(), 'count' => $transactions->total()]) }}
                    </div>
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    @else
        <!-- No Item Selected -->
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <div class="text-muted">
                    <i class="ti ti-package fs-1 d-block mb-2"></i>
                    {{ __('Please select a product to view its stock history') }}
                </div>
            </div>
        </div>
    @endif
</div>
