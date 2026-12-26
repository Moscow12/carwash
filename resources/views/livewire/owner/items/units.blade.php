<div class="units-page">
    <style>
        .units-page .stat-card { width: 100%; text-align: start; color: inherit; cursor: pointer; transition: transform .12s, box-shadow .12s, border-color .12s; border: 2px solid transparent; }
        .units-page .stat-card:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .08) !important; }
        .units-page .stat-card.active { border-color: var(--ds-primary); }
        .units-page .stat-icon { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .units-page .unit-tile { min-width: 48px; height: 44px; padding: 0 8px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: .875rem; font-weight: 700; }
        .units-page .table > :not(caption) > * > * { padding-top: .65rem; padding-bottom: .65rem; }
        .units-page .table > :not(caption) > * > :first-child { padding-inline-start: 1.25rem; }
        .units-page .table > :not(caption) > * > :last-child { padding-inline-end: 1.25rem; }
        .units-page .table thead th { white-space: nowrap; font-size: .8rem; text-transform: uppercase; letter-spacing: .02em; color: var(--ds-secondary-color); }
        .units-page .row-actions .btn { width: 36px; height: 36px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
        .units-page .pick { display: flex; align-items: center; gap: .65rem; height: 100%; padding: .6rem .75rem; border: 1px solid var(--ds-border-color); border-radius: 10px; cursor: pointer; transition: border-color .12s, background-color .12s; }
        .units-page .pick:hover { border-color: var(--ds-primary); }
        .units-page .pick:has(:checked) { border-color: var(--ds-primary); background: var(--ds-primary-bg-subtle); }
        .units-page .pick .form-check-input { margin: 0; flex-shrink: 0; }
        .units-page .modal { background: rgba(0, 0, 0, .5); }
        @media (prefers-reduced-motion: reduce) { .units-page .stat-card { transition: none; } .units-page .stat-card:hover { transform: none; } }
    </style>

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="mb-1">{{ __('Units') }}</h4>
            <p class="text-muted mb-0">{{ __('Manage measurement units for your items and services') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" wire:click="openLoadModal" wire:loading.attr="disabled" wire:target="openLoadModal" class="btn btn-outline-primary">
                <i class="ti ti-download me-1"></i> {{ __('Load common units') }}
            </button>
            <button type="button" wire:click="openModal" class="btn btn-primary">
                <i class="ti ti-plus me-1"></i> {{ __('Add Unit') }}
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
        </div>
    @endif

    {{-- Summary cards double as quick filters --}}
    @php
        $statCards = [
            ['filter' => '', 'label' => __('All units'), 'value' => $counts['all'], 'icon' => 'ti-ruler-2', 'color' => 'primary'],
            ['filter' => 'parts', 'label' => __('Sold in parts'), 'value' => $counts['parts'], 'icon' => 'ti-scale', 'color' => 'success'],
            ['filter' => 'whole', 'label' => __('Sold whole'), 'value' => $counts['whole'], 'icon' => 'ti-package', 'color' => 'info'],
            ['filter' => 'inactive', 'label' => __('Inactive'), 'value' => $counts['inactive'], 'icon' => 'ti-eye-off', 'color' => 'secondary'],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach($statCards as $card)
            <div class="col-6 col-lg-3" wire:key="stat-{{ $card['icon'] }}">
                <button type="button" wire:click="quickFilter('{{ $card['filter'] }}')" class="card shadow-sm h-100 stat-card {{ $filter === $card['filter'] ? 'active' : '' }}" aria-pressed="{{ $filter === $card['filter'] ? 'true' : 'false' }}">
                    <span class="card-body d-flex align-items-center gap-3 w-100">
                        <span class="stat-icon bg-{{ $card['color'] }}-subtle text-{{ $card['color'] }}-emphasis"><i class="ti {{ $card['icon'] }} fs-4"></i></span>
                        <span>
                            <span class="d-block text-muted small">{{ $card['label'] }}</span>
                            <span class="d-block h4 mb-0">{{ number_format($card['value']) }}</span>
                        </span>
                    </span>
                </button>
            </div>
        @endforeach
    </div>

    {{-- Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="input-group" style="max-width: 360px;">
                <span class="input-group-text bg-body"><i class="ti ti-search"></i></span>
                <input type="search" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search units...') }}" aria-label="{{ __('Search units...') }}">
            </div>
            <span class="text-muted small">{{ __('Total: :count units', ['count' => $units->total()]) }}</span>
        </div>

        <div class="table-responsive" wire:loading.class="opacity-50" wire:target="search,quickFilter,clearFilters,gotoPage,nextPage,previousPage">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Unit') }}</th>
                        <th class="d-none d-md-table-cell">{{ __('How it is sold') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($units as $unit)
                        <tr wire:key="unit-{{ $unit->id }}">
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="unit-tile {{ $unit->allow_decimal ? 'bg-success-subtle text-success-emphasis' : 'bg-info-subtle text-info-emphasis' }}">{{ Str::limit($unit->symbol ?: mb_strtoupper(mb_substr($unit->name, 0, 2)), 6, '…') }}</span>
                                    <div>
                                        <div class="fw-semibold">{{ $unit->name }}</div>
                                        @if($unit->description)
                                            <small class="text-muted">{{ Str::limit($unit->description, 60) }}</small>
                                        @endif
                                        <small class="d-block d-md-none text-muted">{{ $unit->allow_decimal ? __('Can be sold in parts') : __('Whole numbers only') }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                <i class="ti {{ $unit->allow_decimal ? 'ti-scale text-success' : 'ti-package text-info' }} me-1"></i>
                                {{ $unit->allow_decimal ? __('Parts, e.g. 0.5 or 0.25') : __('Whole numbers only') }}
                            </td>
                            <td>
                                <button type="button" wire:click="toggleStatus('{{ $unit->id }}')" class="btn btn-sm border-0 p-0" title="{{ __('Click to toggle status') }}">
                                    @if($unit->status === 'active')
                                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis px-3 py-2"><i class="ti ti-check me-1"></i>{{ __('Active') }}</span>
                                    @else
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis px-3 py-2"><i class="ti ti-x me-1"></i>{{ __('Inactive') }}</span>
                                    @endif
                                </button>
                            </td>
                            <td>
                                <div class="d-flex justify-content-end gap-2 row-actions">
                                    <button type="button" wire:click="edit('{{ $unit->id }}')" class="btn btn-outline-primary" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }} {{ $unit->name }}"><i class="ti ti-pencil"></i></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-5">
                                <i class="ti ti-ruler-2 fs-1 d-block mb-2"></i>
                                @if($search !== '' || $filter !== '')
                                    <div class="fw-semibold">{{ __('No units match your search') }}</div>
                                    <button type="button" wire:click="clearFilters" class="btn btn-outline-primary btn-sm mt-2"><i class="ti ti-filter-off me-1"></i> {{ __('Clear filters') }}</button>
                                @else
                                    <div class="fw-semibold">{{ __('No units found') }}</div>
                                    <p class="mb-3">{{ __('Load common units, or add your own.') }}</p>
                                    <button type="button" wire:click="openLoadModal" class="btn btn-primary btn-sm"><i class="ti ti-download me-1"></i> {{ __('Load common units') }}</button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($units->hasPages())
            <div class="card-footer bg-transparent">{{ $units->links() }}</div>
        @endif
    </div>

    {{-- Add / edit --}}
    @if($showModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="unitModalTitle" x-data x-on:keydown.escape.window="$wire.closeModal()">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <form wire:submit="save" class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title" id="unitModalTitle">{{ $editMode ? __('Edit Unit') : __('Add New Unit') }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-sm-8">
                                <label class="form-label" for="unitName">{{ __('Unit Name') }} <span class="text-danger">*</span></label>
                                <input type="text" id="unitName" wire:model.blur="name" x-init="$nextTick(() => $el.focus())" class="form-control @error('name') is-invalid @enderror" placeholder="{{ __('e.g., Kilogram, Liter, Piece') }}">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" for="unitSymbol">{{ __('Symbol') }}</label>
                                <input type="text" id="unitSymbol" wire:model.blur="symbol" class="form-control @error('symbol') is-invalid @enderror" placeholder="{{ __('e.g., kg, L, pcs') }}">
                                @error('symbol')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 mt-1"><small class="text-muted">{{ __('Symbol') }}: {{ __('Shown on receipts and beside quantities') }}</small></div>
                            <div class="col-12">
                                <label class="pick" for="allowDecimal">
                                    <span class="flex-grow-1">
                                        <span class="d-block fw-semibold">{{ __('Can be sold in parts') }}</span>
                                        <small class="text-muted">{{ __('For example 0.5 or 0.25 of a kg or litre. Leave off for items sold whole.') }}</small>
                                    </span>
                                    <span class="form-check form-switch m-0 p-0"><input type="checkbox" role="switch" id="allowDecimal" wire:model="allow_decimal" class="form-check-input"></span>
                                </label>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="unitDescription">{{ __('Description') }}</label>
                                <textarea id="unitDescription" wire:model="description" rows="2" class="form-control @error('description') is-invalid @enderror" placeholder="{{ __('Optional description...') }}"></textarea>
                                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <span class="form-label d-block">{{ __('Status') }}</span>
                                <div class="btn-group w-100" role="group" aria-label="{{ __('Status') }}">
                                    <input type="radio" class="btn-check" id="statusActive" value="active" wire:model="status">
                                    <label class="btn btn-outline-success" for="statusActive"><i class="ti ti-check me-1"></i> {{ __('Active') }}</label>
                                    <input type="radio" class="btn-check" id="statusInactive" value="inactive" wire:model="status">
                                    <label class="btn btn-outline-secondary" for="statusInactive"><i class="ti ti-x me-1"></i> {{ __('Inactive') }}</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" wire:click="closeModal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                            <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1"></span>
                            {{ $editMode ? __('Update Unit') : __('Add Unit') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Load common units --}}
    @if($showLoadModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="loadModalTitle" x-data x-on:keydown.escape.window="$wire.closeLoadModal()">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title" id="loadModalTitle">{{ __('Load common units') }}</h5>
                        <button type="button" class="btn-close" wire:click="closeLoadModal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        @if($commonUnits)
                            <p class="text-muted mb-2">{{ __('Untick the units you do not need. Units you already have are not listed.') }}</p>
                            <div class="d-flex gap-3 mb-3">
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" x-on:click="$wire.unitsToLoad = @js(array_keys($commonUnits))">{{ __('Tick all') }}</button>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" x-on:click="$wire.unitsToLoad = []">{{ __('Untick all') }}</button>
                            </div>
                            @error('unitsToLoad')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                            @foreach(collect($commonUnits)->groupBy('allow_decimal', true)->sortKeysDesc() as $inParts => $group)
                                <h6 class="{{ $loop->first ? '' : 'mt-4' }}"><i class="ti {{ $inParts ? 'ti-scale text-success' : 'ti-package text-info' }} me-1"></i> {{ $inParts ? __('Sold in parts') : __('Sold whole') }}</h6>
                                <div class="row g-2">
                                    @foreach($group as $name => $common)
                                        <div class="col-6 col-md-4" wire:key="common-{{ Str::slug($name) }}">
                                            <label class="pick">
                                                <input type="checkbox" class="form-check-input" value="{{ $name }}" wire:model="unitsToLoad">
                                                <span>{{ $name }} <small class="text-muted">{{ $common['symbol'] }}</small></span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        @else
                            <div class="text-center text-muted py-4">
                                <i class="ti ti-circle-check text-success fs-1 d-block mb-2"></i>
                                {{ __('You already have all the common units.') }}
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" wire:click="closeLoadModal">{{ $commonUnits ? __('Cancel') : __('Close') }}</button>
                        @if($commonUnits)
                            <button type="button" class="btn btn-primary" wire:click="loadUnits" wire:loading.attr="disabled" wire:target="loadUnits">
                                <span wire:loading wire:target="loadUnits" class="spinner-border spinner-border-sm me-1"></span>
                                {{ __('Add ticked units') }} (<span x-text="$wire.unitsToLoad.length">{{ count($unitsToLoad) }}</span>)
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
