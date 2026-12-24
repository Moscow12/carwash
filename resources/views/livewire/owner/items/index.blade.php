<div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">{{ __('Items & Services') }}</h3>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent">
            <div class="row align-items-center g-3">
                <div class="col-md-4">
                    <input type="text" wire:model.live="search" class="form-control" placeholder="{{ __('Search items...') }}">
                </div>
                <div class="col-md-4">
                    <x-forms.select2
                        name="selectedBusiness"
                        :placeholder="__('All Businesses')"
                        :options="$businesses->pluck('name', 'id')"
                        wire:model.live="selectedBusiness"
                        wrapper="false"
                    />
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Selling Price') }}</th>
                            <th>{{ __('Business') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                        <tr>
                            <td>{{ $item->name }}</td>
                            <td><span class="badge bg-info">{{ __($item->type) }}</span></td>
                            <td>{{ number_format($item->selling_price) }}</td>
                            <td>{{ $item->business->name ?? '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $item->status === 'active' ? 'success' : 'secondary' }}">
                                    {{ __(ucfirst($item->status)) }}
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary"><i class="ti ti-eye"></i></button>
                                <button class="btn btn-sm btn-outline-secondary"><i class="ti ti-edit"></i></button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">{{ __('No items found') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-transparent">{{ $items->links() }}</div>
    </div>
</div>
