<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">{{ __('Lost & Found') }}</h4>
            <p class="text-muted mb-0">{{ __('Track and manage lost and found items') }}</p>
        </div>
        <button wire:click="openModal" class="btn btn-primary">
            <i class="ti ti-plus me-1"></i> {{ __('Log New Item') }}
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
        <!-- Statistics -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm border-start border-primary border-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="avatar bg-primary text-white me-3">
                                <i class="ti ti-inbox"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Total Items') }}</h6>
                                <h3 class="mb-0">{{ $stats['total'] }}</h3>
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
                                <i class="ti ti-search"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Unclaimed') }}</h6>
                                <h3 class="mb-0">{{ $stats['found'] }}</h3>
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
                                <i class="ti ti-user-check"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Claimed') }}</h6>
                                <h3 class="mb-0">{{ $stats['claimed'] }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-start border-secondary border-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="avatar bg-secondary text-white me-3">
                                <i class="ti ti-trash"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-1">{{ __('Disposed') }}</h6>
                                <h3 class="mb-0">{{ $stats['disposed'] }}</h3>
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
                    <div class="col-md-4">
                        <label class="form-label">{{ __('Search') }}</label>
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search item name, location...') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('Category') }}</label>
                        <select wire:model.live="filterCategory" class="form-select">
                            <option value="">{{ __('All Categories') }}</option>
                            <option value="electronics">{{ __('Electronics') }}</option>
                            <option value="clothing">{{ __('Clothing') }}</option>
                            <option value="jewelry">{{ __('Jewelry') }}</option>
                            <option value="documents">{{ __('Documents') }}</option>
                            <option value="personal_items">{{ __('Personal Items') }}</option>
                            <option value="luggage">{{ __('Luggage') }}</option>
                            <option value="other">{{ __('Other') }}</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('Status') }}</label>
                        <select wire:model.live="filterStatus" class="form-select">
                            <option value="">{{ __('All Status') }}</option>
                            <option value="found">{{ __('Found') }}</option>
                            <option value="claimed">{{ __('Claimed') }}</option>
                            <option value="disposed">{{ __('Disposed') }}</option>
                            <option value="donated">{{ __('Donated') }}</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Items List -->
        <div class="card shadow-sm">
            <div class="card-header">
                <h6 class="mb-0">{{ __('Lost & Found Items') }}</h6>
            </div>
            <div class="card-body">
                @if($items->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Item') }}</th>
                                    <th>{{ __('Category') }}</th>
                                    <th>{{ __('Found Date') }}</th>
                                    <th>{{ __('Location') }}</th>
                                    <th>{{ __('Guest') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($items as $item)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-start">
                                                @if($item->photo_path)
                                                    <img src="{{ Storage::url($item->photo_path) }}" alt="{{ $item->item_name }}"
                                                         class="rounded me-2" style="width: 50px; height: 50px; object-fit: cover;">
                                                @else
                                                    <div class="avatar bg-light text-primary me-2">
                                                        <i class="ti ti-inbox"></i>
                                                    </div>
                                                @endif
                                                <div>
                                                    <div class="fw-bold">{{ $item->item_name }}</div>
                                                    <small class="text-muted">{{ Str::limit($item->item_description, 50) }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @php
                                                $categoryIcons = [
                                                    'electronics' => 'device-mobile',
                                                    'clothing' => 'shirt',
                                                    'jewelry' => 'diamond',
                                                    'documents' => 'file-text',
                                                    'personal_items' => 'briefcase',
                                                    'luggage' => 'luggage',
                                                    'other' => 'box',
                                                ];
                                            @endphp
                                            <span class="badge bg-light text-dark">
                                                <i class="ti ti-{{ $categoryIcons[$item->category] ?? 'box' }} me-1"></i>
                                                {{ __(ucfirst(str_replace('_', ' ', $item->category))) }}
                                            </span>
                                        </td>
                                        <td>{{ $item->found_date->translatedFormat('M d, Y') }}</td>
                                        <td>
                                            <div>{{ $item->found_location }}</div>
                                            @if($item->room)
                                                <small class="text-muted">{{ __('Room') }}: {{ $item->room->number }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            @if($item->claimedByGuest)
                                                <div>{{ $item->claimedByGuest->full_name }}</div>
                                                <small class="text-muted">{{ $item->claimedByGuest->phone }}</small>
                                            @else
                                                <span class="text-muted">{{ __('Unknown') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $statusColors = [
                                                    'found' => 'warning',
                                                    'claimed' => 'success',
                                                    'disposed' => 'secondary',
                                                    'donated' => 'info',
                                                ];
                                            @endphp
                                            <span class="badge bg-{{ $statusColors[$item->status] ?? 'secondary' }}">
                                                {{ __(ucfirst($item->status)) }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button wire:click="editItem('{{ $item->id }}')"
                                                        class="btn btn-sm btn-outline-primary" title="{{ __('Edit') }}">
                                                    <i class="ti ti-edit"></i>
                                                </button>
                                                @if($item->status === 'found')
                                                    <button wire:click="updateItemStatus('{{ $item->id }}', 'claimed')"
                                                            class="btn btn-sm btn-outline-success" title="{{ __('Mark as Claimed') }}">
                                                        <i class="ti ti-check"></i>
                                                    </button>
                                                @endif
                                                <button wire:click="deleteItem('{{ $item->id }}')"
                                                        onclick="return confirm(@js(__('Are you sure you want to delete this item?')))"
                                                        class="btn btn-sm btn-outline-danger" title="{{ __('Delete') }}">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <i class="ti ti-inbox-off fs-1 text-muted"></i>
                                            <p class="text-muted mt-2">{{ __('No items found') }}</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="mt-3">
                        {{ $items->links() }}
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="ti ti-inbox-off fs-1 text-muted"></i>
                        <h5 class="mt-3">{{ __('No Lost & Found Items') }}</h5>
                        <p class="text-muted">{{ __('Start logging found items to track and return them to guests') }}</p>
                        <button wire:click="openModal" class="btn btn-primary mt-2">
                            <i class="ti ti-plus me-1"></i> {{ __('Log First Item') }}
                        </button>
                    </div>

                    <!-- Information Cards -->
                    <div class="row g-3 mt-4">
                        <div class="col-12">
                            <h6 class="text-primary mb-3">{{ __('Common Lost & Found Categories') }}:</h6>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-start">
                                <div class="avatar bg-primary text-white me-3">
                                    <i class="ti ti-device-mobile"></i>
                                </div>
                                <div>
                                    <h6>{{ __('Electronics') }}</h6>
                                    <small class="text-muted">{{ __('Phones, chargers, laptops, cameras, headphones') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-start">
                                <div class="avatar bg-info text-white me-3">
                                    <i class="ti ti-shirt"></i>
                                </div>
                                <div>
                                    <h6>{{ __('Clothing') }}</h6>
                                    <small class="text-muted">{{ __('Jackets, hats, scarves, shoes, accessories') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-start">
                                <div class="avatar bg-warning text-white me-3">
                                    <i class="ti ti-diamond"></i>
                                </div>
                                <div>
                                    <h6>{{ __('Jewelry') }}</h6>
                                    <small class="text-muted">{{ __('Rings, necklaces, watches, bracelets') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-start">
                                <div class="avatar bg-danger text-white me-3">
                                    <i class="ti ti-file-text"></i>
                                </div>
                                <div>
                                    <h6>{{ __('Documents') }}</h6>
                                    <small class="text-muted">{{ __('Passports, IDs, credit cards, tickets') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-start">
                                <div class="avatar bg-success text-white me-3">
                                    <i class="ti ti-briefcase"></i>
                                </div>
                                <div>
                                    <h6>{{ __('Personal Items') }}</h6>
                                    <small class="text-muted">{{ __('Keys, wallets, sunglasses, books') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-start">
                                <div class="avatar bg-secondary text-white me-3">
                                    <i class="ti ti-luggage"></i>
                                </div>
                                <div>
                                    <h6>{{ __('Luggage') }}</h6>
                                    <small class="text-muted">{{ __('Suitcases, bags, backpacks') }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Information Panel -->
        <div class="card shadow-sm mt-4">
            <div class="card-body">
                <h6 class="text-primary mb-3"><i class="ti ti-info-circle me-2"></i>{{ __('Lost & Found Best Practices') }}</h6>
                <div class="row">
                    <div class="col-md-6">
                        <ul class="mb-0">
                            <li>{{ __('Log items immediately when found') }}</li>
                            <li>{{ __('Take photos of valuable items') }}</li>
                            <li>{{ __('Record exact location and date found') }}</li>
                            <li>{{ __('Link to guest profile when possible') }}</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <ul class="mb-0">
                            <li>{{ __('Store items securely in designated area') }}</li>
                            <li>{{ __('Contact guests about valuable items') }}</li>
                            <li>{{ __('Follow local laws for item disposal') }}</li>
                            <li>{{ __('Maintain items for minimum 90 days') }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="ti ti-bed fs-1 text-muted"></i>
                <h5 class="mt-3">{{ __('No Hotel Selected') }}</h5>
                <p class="text-muted">{{ __('Please select a hotel to manage lost & found items') }}</p>
            </div>
        </div>
    @endif

    <!-- Log Item Modal -->
    @if($showModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-{{ $editMode ? 'edit' : 'plus' }} me-2"></i>
                            {{ $editMode ? __('Edit') : __('Log') }} {{ __('Lost & Found Item') }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <form wire:submit.prevent="save">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Category') }} <span class="text-danger">*</span></label>
                                    <select wire:model="category" class="form-select @error('category') is-invalid @enderror">
                                        <option value="electronics">📱 {{ __('Electronics') }}</option>
                                        <option value="clothing">👕 {{ __('Clothing') }}</option>
                                        <option value="jewelry">💍 {{ __('Jewelry') }}</option>
                                        <option value="documents">📄 {{ __('Documents') }}</option>
                                        <option value="personal_items">🔑 {{ __('Personal Items') }}</option>
                                        <option value="luggage">🧳 {{ __('Luggage') }}</option>
                                        <option value="other">📦 {{ __('Other') }}</option>
                                    </select>
                                    @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Item Name') }} <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="item_name" class="form-control @error('item_name') is-invalid @enderror" placeholder="{{ __('e.g., iPhone 13 Pro') }}">
                                    @error('item_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label">{{ __('Description') }} <span class="text-danger">*</span></label>
                                    <textarea wire:model="description" class="form-control @error('description') is-invalid @enderror" rows="3" placeholder="{{ __('Detailed description of the item, color, brand, distinctive features...') }}"></textarea>
                                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Date Found') }} <span class="text-danger">*</span></label>
                                    <input type="date" wire:model="found_date" class="form-control @error('found_date') is-invalid @enderror">
                                    @error('found_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Location Found') }} <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="found_location" class="form-control @error('found_location') is-invalid @enderror" placeholder="{{ __('e.g., Room 205, Lobby, Restaurant') }}">
                                    @error('found_location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Room (if applicable)') }}</label>
                                    <select wire:model="room_id" class="form-select">
                                        <option value="">-- {{ __('Not in a room') }} --</option>
                                        @foreach($rooms as $room)
                                            <option value="{{ $room->id }}">{{ __('Room') }} {{ $room->number }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Associated Guest (if known)') }}</label>
                                    <select wire:model="guest_id" class="form-select">
                                        <option value="">-- {{ __('Unknown Guest') }} --</option>
                                        @foreach($guests as $guest)
                                            <option value="{{ $guest->id }}">{{ $guest->full_name }} - {{ $guest->email }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Status') }} <span class="text-danger">*</span></label>
                                    <select wire:model="status" class="form-select @error('status') is-invalid @enderror">
                                        <option value="found">🔍 {{ __('Found - Unclaimed') }}</option>
                                        <option value="claimed">✅ {{ __('Claimed - Returned to owner') }}</option>
                                        <option value="disposed">🗑️ {{ __('Disposed') }}</option>
                                        <option value="donated">❤️ {{ __('Donated') }}</option>
                                    </select>
                                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Photo of Item') }}</label>
                                    <input type="file" wire:model="photo" class="form-control @error('photo') is-invalid @enderror" accept=".jpg,.jpeg,.png,.pdf">
                                    @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <small class="text-muted">{{ __('Max 5MB (JPG, PNG, PDF)') }}</small>

                                    @if($photo)
                                        <div class="mt-2 alert alert-success">
                                            <i class="ti ti-check me-2"></i>
                                            {{ __('File selected') }}: {{ $photo->getClientOriginalName() }}
                                        </div>
                                    @endif
                                </div>

                                <div class="col-12">
                                    <label class="form-label">{{ __('Internal Notes') }}</label>
                                    <textarea wire:model="notes" class="form-control" rows="2" placeholder="{{ __('Any additional notes for staff...') }}"></textarea>
                                </div>
                            </div>

                            <div class="alert alert-info mt-3">
                                <i class="ti ti-info-circle me-2"></i>
                                <small><strong>{{ __('Tip') }}:</strong> {{ __('Take a photo and record all distinctive features to help identify the rightful owner.') }}</small>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">
                            <i class="ti ti-x me-1"></i> {{ __('Cancel') }}
                        </button>
                        <button type="button" class="btn btn-primary" wire:click="save">
                            <i class="ti ti-device-floppy me-1"></i> {{ $editMode ? __('Update') : __('Log') }} {{ __('Item') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
