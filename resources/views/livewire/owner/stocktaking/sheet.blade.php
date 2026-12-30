<div>
    {{-- Flash Messages --}}
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check me-2"></i>{{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="mb-1">
                {{ __('Stock Count') }}
                @if($referenceNo)
                    <span class="text-muted fs-5">{{ $referenceNo }}</span>
                @endif
            </h3>
            <p class="text-muted mb-0">
                @if($isReadOnly)
                    <span class="badge bg-success-subtle text-success me-1">{{ __('Approved') }}</span>
                    {{ __('Approved :approved_at by :approved_by', ['approved_at' => $stock?->approved_at?->translatedFormat('d M Y H:i'), 'approved_by' => $stock?->approvedBy?->name ?? '-']) }}
                @elseif($stockId)
                    <span class="badge bg-warning-subtle text-warning me-1">{{ __('Draft') }}</span>
                    {{ __('Balances update only after you approve this count.') }}
                @else
                    {{ __('Count your products and enter the current balance. Save a draft any time.') }}
                @endif
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('owner.stocktaking') }}" class="btn btn-outline-secondary">
                <i class="ti ti-arrow-left me-1"></i> {{ __('Back') }}
            </a>
            @unless($isReadOnly)
                <button wire:click="saveDraft" wire:loading.attr="disabled" class="btn btn-outline-primary">
                    <span wire:loading.remove wire:target="saveDraft"><i class="ti ti-device-floppy me-1"></i> {{ __('Save Draft') }}</span>
                    <span wire:loading wire:target="saveDraft"><span class="spinner-border spinner-border-sm me-1"></span> {{ __('Saving...') }}</span>
                </button>
                <button wire:click="approve"
                        wire:confirm="{{ __('Approve this stock count? Item balances will be adjusted to the counted quantities and the count can no longer be edited.') }}"
                        wire:loading.attr="disabled"
                        class="btn btn-success">
                    <span wire:loading.remove wire:target="approve"><i class="ti ti-circle-check me-1"></i> {{ __('Approve & Post') }}</span>
                    <span wire:loading wire:target="approve"><span class="spinner-border spinner-border-sm me-1"></span> {{ __('Posting...') }}</span>
                </button>
            @endunless
        </div>
    </div>

    {{-- Filters & Summary --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <select wire:model.live="business_id" class="form-select" @disabled($isReadOnly || $stockId)>
                        @foreach($ownerBusinesses as $business)
                            <option value="{{ $business->id }}" wire:key="business-{{ $business->id }}">{{ $business->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text"><i class="ti ti-search"></i></span>
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ $hasBatchItems ? __('Search name, barcode or batch number...') : __('Search name or barcode...') }}" aria-label="{{ __('Search') }}">
                    </div>
                </div>
                <div class="col-md-4 d-flex flex-wrap gap-2 justify-content-md-end">
                    <span class="badge bg-primary-subtle text-primary py-2 px-3">{{ __(':summary products', ['summary' => $summary['total']]) }}</span>
                    <span class="badge bg-success-subtle text-success py-2 px-3">{{ __(':counted counted', ['counted' => $summary['counted']]) }}</span>
                    <span class="badge bg-secondary-subtle text-secondary py-2 px-3">{{ __(':remaining not counted', ['remaining' => $summary['remaining']]) }}</span>
                </div>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger py-2" role="alert">
            @foreach(array_slice(array_unique($errors->all()), 0, 8) as $message)
                <div>{{ $message }}</div>
            @endforeach
        </div>
    @endif

    {{-- Count Sheet --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="table-responsive" style="max-height: 65vh; overflow-y: auto;">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light sticky-top">
                    <tr>
                        <th class="border-0" style="width: 50px;">#</th>
                        <th class="border-0">
                            <button type="button" wire:click="toggleSort" class="btn btn-link p-0 text-reset fw-semibold text-decoration-none">
                                {{ __('Item') }}
                                <i class="ti ti-sort-{{ $sortDirection === 'asc' ? 'ascending' : 'descending' }}-letters ms-1"></i>
                                <small class="text-muted fw-normal">{{ $sortDirection === 'asc' ? 'A–Z' : 'Z–A' }}</small>
                            </button>
                        </th>
                        @if($hasBatchItems)
                            <th class="border-0" style="min-width: 150px;">{{ __('Batch number') }}</th>
                            <th class="border-0" style="min-width: 150px;">{{ __('Expiry date') }}</th>
                        @endif
                        @if($showPrice)
                            <th class="border-0 text-end" style="min-width: 130px;">{{ __('Buying price') }}</th>
                        @endif
                        <th class="border-0 text-end">{{ __('Previous Balance') }}</th>
                        <th class="border-0 text-end" style="min-width: 130px;">{{ __('Counted') }}</th>
                        <th class="border-0 text-end">{{ __('Variance') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        @php
                            // One line per thing to count: the item itself, or each of its batches
                            $lines = [];
                            if ($isReadOnly) {
                                foreach ($savedLines[$product->id] as $saved) {
                                    $lines[] = ['key' => $saved->id, 'batch' => $saved->batch_no ?: ($product->track_batch ? __('Without a batch') : null), 'expiry' => $saved->expiry_date,
                                        'previous' => (float) $saved->previous_balance, 'count' => (float) $saved->current_balance, 'price' => $saved->cost_price];
                                }
                            } elseif (! $product->track_batch) {
                                $lines[] = ['key' => 'item', 'previous' => $balances[$product->id] ?? 0, 'model' => "counts.{$product->id}", 'priceModel' => "prices.{$product->id}", 'price' => $product->cost_price];
                            } else {
                                foreach ($batches[$product->id] ?? [] as $batch) {
                                    $lines[] = ['key' => $batch->id, 'batch' => $batch->batch_no, 'expiry' => $batch->expiry_date, 'previous' => (float) $batch->quantity,
                                        'model' => "batchCounts.{$batch->id}", 'priceModel' => "batchPrices.{$batch->id}", 'price' => $batch->cost_price ?? $product->cost_price];
                                }
                                $unassigned = round(($balances[$product->id] ?? 0) - ($batches[$product->id] ?? collect())->sum('quantity'), 3);
                                if ($unassigned > 0 || filled($counts[$product->id] ?? null)) {
                                    $lines[] = ['key' => 'none', 'batch' => __('Without a batch'), 'previous' => $unassigned, 'model' => "counts.{$product->id}", 'priceModel' => "prices.{$product->id}", 'price' => $product->cost_price];
                                }
                                $newRows = $newBatches[$product->id] ?? [];
                                $rowIndexes = $newRows || isset($batches[$product->id]) ? array_keys($newRows) : [0];
                                foreach ($rowIndexes as $index) {
                                    $path = "newBatches.{$product->id}.{$index}";
                                    $lines[] = ['key' => "new-{$index}", 'new' => $path, 'index' => $index, 'previous' => 0, 'model' => "{$path}.quantity", 'priceModel' => "{$path}.price", 'price' => $product->cost_price];
                                }
                            }
                        @endphp
                        @foreach($lines as $line)
                            @php
                                $count = $isReadOnly ? $line['count'] : data_get($this, $line['model']);
                                $isCounted = $count !== null && is_numeric($count);
                                $variance = $isCounted ? round((float) $count - $line['previous'], 3) : null;
                            @endphp
                            <tr wire:key="stock-row-{{ $product->id }}-{{ $line['key'] }}" class="{{ $isCounted ? '' : 'text-muted' }}">
                                <td>@if($loop->first)<span class="badge bg-light text-dark">{{ $loop->parent->iteration }}</span>@endif</td>
                                <td>
                                    @if($loop->first)
                                        <div class="fw-medium text-body">{{ $product->name }}</div>
                                        <small class="text-muted">{{ $product->category?->name ?? '-' }} · {{ $product->unit?->name ?? '-' }}</small>
                                        @if($product->track_batch && ! $isReadOnly)
                                            <button type="button" wire:click="addBatch('{{ $product->id }}')" class="btn btn-link btn-sm p-0 d-block text-decoration-none"><i class="ti ti-plus me-1"></i>{{ __('Add batch') }}</button>
                                        @endif
                                    @endif
                                </td>
                                @if($hasBatchItems)
                                    @if(isset($line['new']))
                                        <td><input type="text" maxlength="60" wire:model.blur="{{ $line['new'] }}.batch_no" class="form-control form-control-sm text-uppercase @error($line['new'].'.batch_no') is-invalid @enderror" placeholder="{{ __('Batch number') }}" aria-label="{{ $product->name }}: {{ __('Batch number') }}"></td>
                                        <td><input type="date" wire:model.blur="{{ $line['new'] }}.expiry_date" class="form-control form-control-sm @error($line['new'].'.expiry_date') is-invalid @enderror" aria-label="{{ $product->name }}: {{ __('Expiry date') }}"></td>
                                    @else
                                        <td class="text-body">{{ $line['batch'] ?? '' }}</td>
                                        <td>
                                            {{ ($line['expiry'] ?? null)?->format('d/m/Y') }}
                                            @if(! $isReadOnly && ($line['expiry'] ?? null)?->lt(today()))
                                                <span class="badge bg-danger-subtle text-danger-emphasis">{{ __('Expired') }}</span>
                                            @endif
                                        </td>
                                    @endif
                                @endif
                                @if($showPrice)
                                    <td class="text-end">
                                        @if($isReadOnly)
                                            {{ $line['price'] !== null ? number_format((float) $line['price'], 2) : '-' }}
                                        @else
                                            <input type="number" step="any" min="0" inputmode="decimal" wire:model.blur="{{ $line['priceModel'] }}" class="form-control form-control-sm text-end @error($line['priceModel']) is-invalid @enderror" placeholder="{{ (float) $line['price'] }}" aria-label="{{ $product->name }}: {{ __('Buying price') }}">
                                        @endif
                                    </td>
                                @endif
                                <td class="text-end">{{ rtrim(rtrim(number_format($line['previous'], 3), '0'), '.') }}</td>
                                <td class="text-end">
                                    @if($isReadOnly)
                                        {{ $count }}
                                    @else
                                        <input type="number" step="any" min="0" inputmode="decimal" wire:model.blur="{{ $line['model'] }}" class="form-control form-control-sm text-end @error($line['model']) is-invalid @enderror" placeholder="{{ __('Enter count') }}" aria-label="{{ $product->name }}: {{ __('Counted') }}">
                                    @endif
                                </td>
                                <td class="text-end fw-medium text-nowrap">
                                    @if($variance === null)
                                        <span class="text-muted">-</span>
                                    @else
                                        <span class="{{ $variance > 0 ? 'text-success' : ($variance < 0 ? 'text-danger' : 'text-muted') }}">{{ $variance > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($variance, 3), '0'), '.') }}</span>
                                    @endif
                                    @if(isset($line['new'], $newBatches[$product->id][$line['index']]))
                                        <button type="button" wire:click="removeBatch('{{ $product->id }}', {{ $line['index'] }})" class="btn btn-sm btn-link text-danger p-0 ms-2" aria-label="{{ __('Remove') }}"><i class="ti ti-x"></i></button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="ti ti-package-off fs-1 d-block mb-2"></i>
                                {{ $search ? __('No products match your search.') : __('No active products found for this business.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Notes --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <label class="form-label fw-medium">{{ __('Notes') }}</label>
            <textarea wire:model.blur="notes" rows="2" class="form-control @error('notes') is-invalid @enderror" placeholder="{{ __('Optional notes about this stock count') }}" @disabled($isReadOnly)></textarea>
            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
            @unless($isReadOnly)
                <small class="text-muted d-block mt-2">
                    <i class="ti ti-info-circle me-1"></i>
                    {{ __('Leave a product blank to skip it. Only counted products are adjusted when the count is approved.') }}
                    @if($showPrice) {{ __('Leave the buying price blank to keep the current one.') }} @endif
                    @if($hasBatchItems) {{ __('Enter 0 for a batch that is finished. If you find a batch that is not on the list, use Add batch.') }} @endif
                </small>
            @endunless
        </div>
    </div>
</div>
