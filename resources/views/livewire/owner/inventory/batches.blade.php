<div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="mb-1">{{ __('Batches & Expiry') }}</h3>
            @if($batches)
                <p class="text-muted mb-0">{{ __('Dispensing order') }}: {{ __(\App\Services\Stock\BatchStock::METHODS[$method]) }}</p>
            @endif
        </div>
        <div class="d-flex gap-2">
            @if(count($businesses) > 1)
                <select wire:model.live="business_id" class="form-select" aria-label="{{ __('Business') }}">
                    @foreach($businesses as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            @endif
            @if($batches && $this->canAdjust())
                <button type="button" wire:click="openAdd" class="btn btn-primary text-nowrap"><i class="ti ti-plus me-1"></i>{{ __('Add batch') }}</button>
            @endif
        </div>
    </div>

    @if(session()->has('message'))
        <div class="alert alert-success"><i class="ti ti-check me-1"></i>{{ session('message') }}</div>
    @endif

    @if(! $batches)
        <div class="alert alert-info">{{ __('Please select a business first.') }}</div>
    @else
        <div class="row g-3 mb-4">
            @foreach([
                '' => ['label' => __('Batches in stock'), 'color' => 'primary', 'icon' => 'ti-packages'],
                'expiring' => ['label' => __('Expiring within :days days', ['days' => $alertDays]), 'color' => 'warning', 'icon' => 'ti-clock-exclamation'],
                'expired' => ['label' => __('Expired, still in stock'), 'color' => 'danger', 'icon' => 'ti-alert-triangle'],
            ] as $key => $card)
                <div class="col-md-4" wire:key="card-{{ $key ?: 'all' }}">
                    <button type="button" wire:click="$set('filter', '{{ $key }}')" class="card w-100 text-start shadow-sm {{ $filter === $key ? 'border-primary' : 'border-0' }}">
                        <span class="card-body d-flex align-items-center gap-3">
                            <i class="ti {{ $card['icon'] }} fs-2 text-{{ $card['color'] }}"></i>
                            <span>
                                <span class="d-block small text-muted">{{ $card['label'] }}</span>
                                <span class="d-block h4 mb-0">{{ number_format($stats[$key]['count']) }}</span>
                                <span class="d-block small text-muted">{{ __('Cost') }} TZS {{ number_format($stats[$key]['value'], 0) }}</span>
                            </span>
                        </span>
                    </button>
                </div>
            @endforeach
        </div>

        @if($withoutBatch->isNotEmpty())
            <div class="alert alert-warning">
                <div class="fw-semibold"><i class="ti ti-alert-circle me-1"></i>{{ __('Stock without a batch') }}</div>
                <small class="d-block mb-2">{{ __('This stock was counted before batches were tracked. It cannot be sold until you name its batch.') }}</small>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($withoutBatch as $row)
                        <button type="button" wire:key="unassigned-{{ $row['id'] }}" wire:click="openAdd('{{ $row['id'] }}')" class="btn btn-sm btn-outline-dark" @disabled(! $this->canAdjust())>{{ $row['name'] }}: {{ $row['quantity'] }}</button>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex flex-wrap gap-2">
                <input type="search" wire:model.live.debounce.300ms="search" class="form-control" style="max-width: 340px;" placeholder="{{ __('Search item or batch number...') }}" aria-label="{{ __('Search') }}">
                <select wire:model.live="filter" class="form-select" style="max-width: 240px;" aria-label="{{ __('Status') }}">
                    <option value="">{{ __('In stock') }}</option>
                    <option value="expiring">{{ __('Expiring soon') }}</option>
                    <option value="expired">{{ __('Expired') }}</option>
                    <option value="empty">{{ __('Finished batches') }}</option>
                </select>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Item') }}</th>
                            <th>{{ __('Batch') }}</th>
                            <th>{{ __('Expiry date') }}</th>
                            <th class="text-end">{{ __('Left') }}</th>
                            <th>{{ __('Received') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($batches as $batch)
                            @php $days = $batch->days_left; @endphp
                            <tr wire:key="batch-{{ $batch->id }}">
                                <td class="fw-medium">{{ $batch->item?->name ?? '-' }}</td>
                                <td>{{ $batch->batch_no }}</td>
                                <td>
                                    {{ $batch->expiry_date->format('d/m/Y') }}
                                    @if($days < 0)
                                        <span class="badge bg-danger-subtle text-danger-emphasis">{{ __('Expired') }}</span>
                                    @elseif($days <= $alertDays)
                                        <span class="badge bg-warning-subtle text-warning-emphasis">{{ $days === 0 ? __('Expires today') : trans_choice(':count day left|:count days left', $days) }}</span>
                                    @endif
                                </td>
                                <td class="text-end">{{ (float) $batch->quantity }} {{ $batch->item?->unit?->symbol ?: $batch->item?->unit?->name }}</td>
                                <td>{{ $batch->received_at->format('d/m/Y') }}@if($batch->supplier)<small class="d-block text-muted">{{ $batch->supplier->name }}</small>@endif</td>
                                <td class="text-end">
                                    @if($this->canAdjust())
                                        @if($days < 0 && $batch->quantity > 0)
                                            <button type="button" wire:click="openAdjust('{{ $batch->id }}', true)" class="btn btn-sm btn-outline-danger">{{ __('Write off') }}</button>
                                        @endif
                                        <button type="button" wire:click="openAdjust('{{ $batch->id }}')" class="btn btn-sm btn-outline-primary">{{ __('Correct') }}</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">{{ __('No batches found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($batches->hasPages())
                <div class="card-footer bg-transparent">{{ $batches->links() }}</div>
            @endif
        </div>

        @if($showAdd)
            <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" x-on:keydown.escape.window="$wire.closeModals()">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" wire:submit="saveBatch">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ $already_counted ? __('Name the batch of existing stock') : __('Add batch') }}</h5>
                            <button type="button" class="btn-close" wire:click="closeModals"></button>
                        </div>
                        <div class="modal-body row g-3">
                            <div class="col-12">
                                <label class="form-label" for="batchItem">{{ __('Item') }}</label>
                                <select id="batchItem" wire:model="item_id" class="form-select @error('item_id') is-invalid @enderror">
                                    <option value="">{{ __('Choose an item.') }}</option>
                                    @foreach($trackedItems as $item)
                                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                                    @endforeach
                                </select>
                                @error('item_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                @if($trackedItems->isEmpty())<small class="text-muted">{{ __('No item is tracked by batch yet. Turn it on when you add or edit the item.') }}</small>@endif
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="batchNo">{{ __('Batch number') }}</label>
                                <input type="text" id="batchNo" wire:model="batch_no" maxlength="60" class="form-control @error('batch_no') is-invalid @enderror">
                                @error('batch_no') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="batchExpiry">{{ __('Expiry date') }}</label>
                                <input type="date" id="batchExpiry" wire:model="expiry_date" class="form-control @error('expiry_date') is-invalid @enderror">
                                @error('expiry_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="batchQuantity">{{ __('Quantity') }}</label>
                                <input type="number" step="any" min="0" id="batchQuantity" wire:model="quantity" class="form-control @error('quantity') is-invalid @enderror">
                                @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-check">
                                    <input type="checkbox" class="form-check-input" wire:model.live="already_counted">
                                    <span class="form-check-label">{{ __('This stock is already in my balance') }}</span>
                                </label>
                                <small class="text-muted">{{ $already_counted ? __('The balance stays the same; only the batch is recorded.') : __('The quantity is added to your stock.') }}</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" wire:click="closeModals">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @if($adjusting)
            <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" x-on:keydown.escape.window="$wire.closeModals()">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" wire:submit="saveAdjustment">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ $adjusting->item?->name }} · {{ __('Batch') }} {{ $adjusting->batch_no }}</h5>
                            <button type="button" class="btn-close" wire:click="closeModals"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted">{{ __('Now in stock') }}: <strong>{{ (float) $adjusting->quantity }}</strong> · {{ __('Exp') }} {{ $adjusting->expiry_date->format('d/m/Y') }}</p>
                            <label class="form-label" for="newQuantity">{{ __('Quantity after this change') }}</label>
                            <input type="number" step="any" min="0" id="newQuantity" wire:model="new_quantity" class="form-control mb-3 @error('new_quantity') is-invalid @enderror">
                            @error('new_quantity') <div class="text-danger small mb-3">{{ $message }}</div> @enderror
                            <label class="form-label" for="adjustReason">{{ __('Reason') }}</label>
                            <select id="adjustReason" wire:model="reason" class="form-select">
                                @foreach($this->reasons() as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" wire:click="closeModals">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
</div>
