<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">{{ __('Expenses') }}</h4>
            <p class="text-muted mb-0">{{ __('Manage your business expenses') }}</p>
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

    <!-- Summary Cards -->
    <div class="row g-3 mb-4" data-print-area>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 opacity-75">{{ __('Total Expenses') }}</p>
                            <h3 class="mb-0">{{ number_format($totalExpenses) }}</h3>
                        </div>
                        <div class="bg-white bg-opacity-25 rounded-circle p-3">
                            <i class="ti ti-receipt fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 opacity-75">{{ __('Total Amount') }}</p>
                            <h3 class="mb-0">TZS {{ number_format($totalAmount) }}</h3>
                        </div>
                        <div class="bg-white bg-opacity-25 rounded-circle p-3">
                            <i class="ti ti-currency-dollar fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 opacity-75">{{ __('Total Paid') }}</p>
                            <h3 class="mb-0">TZS {{ number_format($totalPaid) }}</h3>
                        </div>
                        <div class="bg-white bg-opacity-25 rounded-circle p-3">
                            <i class="ti ti-check fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 opacity-75">{{ __('Total Pending') }}</p>
                            <h3 class="mb-0">TZS {{ number_format($totalPending) }}</h3>
                        </div>
                        <div class="bg-white bg-opacity-25 rounded-circle p-3">
                            <i class="ti ti-clock fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
            <h6 class="mb-0 text-primary"><i class="ti ti-filter me-2"></i>{{ __('Filters') }}</h6>
            <div class="d-flex align-items-center gap-2">
                <span wire:loading.delay class="spinner-border spinner-border-sm text-primary" aria-label="{{ __('Loading') }}"></span>
                <button type="button" wire:click="clearFilters" class="btn btn-sm btn-outline-secondary">
                    <i class="ti ti-filter-off me-1"></i> {{ __('Clear filters') }}
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label small" for="selectedBusiness">{{ __('Business Location') }}</label>
                    <select id="selectedBusiness" wire:model.live="selectedBusiness" class="form-select">
                        @if(count($businesses) !== 1)
                            <option value="">{{ __('All locations') }}</option>
                        @endif
                        @foreach($businesses as $id => $name)
                            <option value="{{ $id }}" wire:key="location-option-{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label small" for="expenseForFilter">{{ __('Expense for') }}</label>
                    <select id="expenseForFilter" wire:key="expenseForFilter-{{ $selectedBusiness }}" wire:model.live="expenseForFilter" class="form-select">
                        <option value="">{{ __('All') }}</option>
                        @foreach($staffs as $id => $name)
                            <option value="{{ $id }}" wire:key="expenseForFilter-option-{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label small" for="contactFilter">{{ __('Contact') }}</label>
                    <select id="contactFilter" wire:key="contactFilter-{{ $selectedBusiness }}" wire:model.live="contactFilter" class="form-select">
                        <option value="">{{ __('All') }}</option>
                        @foreach($suppliers as $id => $name)
                            <option value="{{ $id }}" wire:key="contactFilter-option-{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label small" for="categoryFilter">{{ __('Expense Category') }}</label>
                    <select id="categoryFilter" wire:key="categoryFilter-{{ $selectedBusiness }}" wire:model.live="categoryFilter" class="form-select">
                        <option value="">{{ __('All') }}</option>
                        @foreach($categories as $id => $name)
                            <option value="{{ $id }}" wire:key="categoryFilter-option-{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label small" for="subcategoryFilter">{{ __('Sub category') }}</label>
                    <select id="subcategoryFilter" wire:key="subcategoryFilter-{{ $selectedBusiness }}-{{ $categoryFilter }}" wire:model.live="subcategoryFilter" class="form-select">
                        <option value="">{{ __('All') }}</option>
                        @foreach($subcategories as $id => $name)
                            <option value="{{ $id }}" wire:key="subcategoryFilter-option-{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label small" for="paymentStatusFilter">{{ __('Payment Status') }}</label>
                    <select id="paymentStatusFilter" wire:key="paymentStatusFilter" wire:model.live="paymentStatusFilter" class="form-select">
                        <option value="">{{ __('All') }}</option>
                        @foreach(['paid' => __('Paid'), 'partial' => __('Partial'), 'pending' => __('Pending')] as $id => $name)
                            <option value="{{ $id }}" wire:key="paymentStatusFilter-option-{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label small" for="dateFrom">{{ __('From') }}</label>
                    <input type="date" id="dateFrom" wire:model.live="dateFrom" max="{{ $dateTo }}" class="form-control">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label small" for="dateTo">{{ __('To') }}</label>
                    <input type="date" id="dateTo" wire:model.live="dateTo" min="{{ $dateFrom }}" class="form-control">
                </div>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="card border-0 shadow-sm" data-print-area>
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ __('All expenses') }}</h5>
            <button wire:click="openModal" class="btn btn-primary">
                <i class="ti ti-plus me-1"></i> {{ __('Add') }}
            </button>
        </div>
        <div class="card-body">
            <!-- Table Controls -->
            <div class="row g-3 mb-3 align-items-end" data-print-exclude>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('Show') }}</label>
                    <select wire:model.live="perPage" class="form-select">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <div class="btn-group btn-group-sm">
                        <x-print.button :title="__('Expenses')" :business="$selectedBusiness" all class="btn btn-outline-secondary" :meta="[
                            'Period' => $dateFrom || $dateTo ? ($dateFrom ? \Carbon\Carbon::parse($dateFrom)->translatedFormat('d M Y') : __('Start')).' – '.($dateTo ? \Carbon\Carbon::parse($dateTo)->translatedFormat('d M Y') : __('Today')) : __('All dates'),
                            'Location' => $selectedBusiness ? null : __('All locations'),
                            'Category' => $categories[$categoryFilter] ?? null,
                            'Payment' => $paymentStatusFilter ? ucfirst($paymentStatusFilter) : null,
                            'Search' => $search,
                        ]" />
                    </div>
                </div>
                <div class="col-md-4">
                    <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search...') }}">
                </div>
            </div>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Action') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Reference No') }}</th>
                            <th>{{ __('Recurring') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Sub category') }}</th>
                            <th>{{ __('Location') }}</th>
                            <th>{{ __('Payment Status') }}</th>
                            <th>{{ __('Tax') }}</th>
                            <th class="text-end">{{ __('Total amount') }}</th>
                            <th class="text-end">{{ __('Payment due') }}</th>
                            <th>{{ __('Expense for') }}</th>
                            <th>{{ __('Contact') }}</th>
                            <th>{{ __('Note') }}</th>
                            <th>{{ __('Added By') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $expense)
                            <tr wire:key="expense-{{ $expense->id }}">
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-info dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            {{ __('Actions') }}
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <button class="dropdown-item" wire:click="edit('{{ $expense->id }}')">
                                                    <i class="ti ti-edit me-2"></i> {{ __('Edit') }}
                                                </button>
                                            </li>
                                            @if($expense->payment_status !== 'paid')
                                                <li>
                                                    <button class="dropdown-item text-success" wire:click="markAsPaid('{{ $expense->id }}')">
                                                        <i class="ti ti-check me-2"></i> {{ __('Mark as Paid') }}
                                                    </button>
                                                </li>
                                            @endif
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <button class="dropdown-item text-danger" wire:click="delete('{{ $expense->id }}')" wire:confirm="{{ __('Are you sure you want to delete this expense?') }}">
                                                    <i class="ti ti-trash me-2"></i> {{ __('Delete') }}
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td>{{ $expense->expense_date->format('m/d/Y') }}<br><small class="text-muted">{{ $expense->created_at->format('H:i') }}</small></td>
                                <td><span class="fw-medium">{{ $expense->reference_no }}</span></td>
                                <td>{{ $expense->recurring_display }}</td>
                                <td>{{ $expense->category?->name ?? '-' }}</td>
                                <td>{{ $expense->subcategory?->name ?? '-' }}</td>
                                <td>{{ $expense->business?->name ?? '-' }}</td>
                                <td>
                                    <span class="badge bg-{{ $expense->payment_status_badge_class }}">
                                        {{ __(ucfirst($expense->payment_status)) }}
                                    </span>
                                </td>
                                <td>TZS {{ number_format($expense->tax_amount, 2) }}</td>
                                <td class="text-end fw-bold">TZS {{ number_format($expense->total_amount, 2) }}</td>
                                <td class="text-end">TZS {{ number_format($expense->payment_due, 2) }}</td>
                                <td>{{ $expense->expense_for_display }}</td>
                                <td>{{ $expense->contact_display }}</td>
                                <td><small>{{ Str::limit($expense->expense_note, 30) }}</small></td>
                                <td>{{ $expense->added_by_display }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="15" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="ti ti-receipt-off fs-1 d-block mb-2"></i>
                                        {{ __('No expenses found') }}
                                        <br>
                                        <button wire:click="openModal" class="btn btn-primary btn-sm mt-2">
                                            <i class="ti ti-plus me-1"></i> {{ __('Add Expense') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($expenses instanceof \Illuminate\Pagination\LengthAwarePaginator && $expenses->count() > 0)
                        <tfoot class="table-dark">
                            <tr>
                                <td colspan="7" class="text-end fw-bold">{{ __('Total') }}:</td>
                                <td>{{ __('Paid') }} - {{ $paidCount }}</td>
                                <td></td>
                                <td class="text-end fw-bold">TZS {{ number_format($grandTotal, 2) }}</td>
                                <td class="text-end fw-bold">TZS {{ number_format($grandPaymentDue, 2) }}</td>
                                <td colspan="4"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <!-- Pagination -->
        @if($expenses instanceof \Illuminate\Pagination\LengthAwarePaginator && $expenses->hasPages())
            <div class="card-footer bg-transparent d-flex justify-content-between align-items-center" data-print-exclude>
                <div class="text-muted small">
                    {{ __('Showing :first_item to :last_item of :count entries', ['first_item' => $expenses->firstItem(), 'last_item' => $expenses->lastItem(), 'count' => $expenses->total()]) }}
                </div>
                {{ $expenses->links() }}
            </div>
        @endif
    </div>

    <!-- Add/Edit Expense Modal -->
    @if($showModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-receipt me-2"></i>
                            {{ $editingId ? __('Edit Expense') : __('Add Expense') }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="expenseLocation">{{ __('Business Location') }} <span class="text-danger">*</span></label>
                                <select id="expenseLocation" wire:model.live="business_id" class="form-select @error('business_id') is-invalid @enderror">
                                    <option value="">{{ __('Select location') }}</option>
                                    @foreach($formBusinesses as $id => $name)
                                        <option value="{{ $id }}" wire:key="form-location-{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                @error('business_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Expense Date') }} <span class="text-danger">*</span></label>
                                <input type="date" wire:model="expense_date" class="form-control @error('expense_date') is-invalid @enderror">
                                @error('expense_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Reference No') }}</label>
                                <input type="text" wire:model="reference_no" class="form-control" placeholder="{{ __('Auto-generated if empty') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Expense Category') }}</label>
                                <select wire:key="form-category-{{ $business_id }}" wire:model.live="category_id" class="form-select">
                                    <option value="">{{ __('Select Category') }}</option>
                                    @foreach($formCategories as $id => $name)
                                        <option value="{{ $id }}" wire:key="form-category-{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Sub Category') }}</label>
                                <select wire:key="form-subcategory-{{ $business_id }}-{{ $category_id }}" wire:model="subcategory_id" class="form-select">
                                    <option value="">{{ __('Select Sub Category') }}</option>
                                    @foreach($formSubcategories as $id => $name)
                                        <option value="{{ $id }}" wire:key="form-subcategory-{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Total Amount') }} <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">TZS</span>
                                    <input type="number" wire:model="total_amount" class="form-control @error('total_amount') is-invalid @enderror" placeholder="0.00" step="0.01">
                                </div>
                                @error('total_amount')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Tax Amount') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text">TZS</span>
                                    <input type="number" wire:model="tax_amount" class="form-control" placeholder="0.00" step="0.01">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Payment Status') }} <span class="text-danger">*</span></label>
                                <select wire:model="payment_status" class="form-select @error('payment_status') is-invalid @enderror">
                                    <option value="pending">{{ __('Pending') }}</option>
                                    <option value="partial">{{ __('Partial') }}</option>
                                    <option value="paid">{{ __('Paid') }}</option>
                                </select>
                                @error('payment_status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Expense For (Staff)') }}</label>
                                <select wire:key="form-staff-{{ $business_id }}" wire:model="expense_for_id" class="form-select">
                                    <option value="">{{ __('Select Staff') }}</option>
                                    @foreach($formStaffs as $id => $name)
                                        <option value="{{ $id }}" wire:key="form-staff-{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" wire:model="expense_for" class="form-control mt-2" placeholder="{{ __('Or enter name manually') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Contact (Supplier)') }}</label>
                                <select wire:key="form-supplier-{{ $business_id }}" wire:model="contact_id" class="form-select">
                                    <option value="">{{ __('Select Supplier') }}</option>
                                    @foreach($formSuppliers as $id => $name)
                                        <option value="{{ $id }}" wire:key="form-supplier-{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" wire:model="contact" class="form-control mt-2" placeholder="{{ __('Or enter contact manually') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('Expense Note') }}</label>
                                <textarea wire:model="expense_note" class="form-control" rows="2" placeholder="{{ __('Enter expense details...') }}"></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input type="checkbox" wire:model.live="is_recurring" class="form-check-input" id="is_recurring">
                                    <label class="form-check-label" for="is_recurring">{{ __('This is a recurring expense') }}</label>
                                </div>
                            </div>
                            @if($is_recurring)
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Recurring Interval') }}</label>
                                    <select wire:model="recurring_interval" class="form-select">
                                        <option value="">{{ __('Select Interval') }}</option>
                                        <option value="daily">{{ __('Daily') }}</option>
                                        <option value="weekly">{{ __('Weekly') }}</option>
                                        <option value="monthly">{{ __('Monthly') }}</option>
                                        <option value="yearly">{{ __('Yearly') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Number of Occurrences') }}</label>
                                    <input type="number" wire:model="recurring_count" class="form-control" placeholder="{{ __('Leave empty for unlimited') }}">
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-primary" wire:click="save">
                            <i class="ti ti-device-floppy me-1"></i>
                            {{ $editingId ? __('Update') : __('Save') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
