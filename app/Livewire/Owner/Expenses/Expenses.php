<?php

namespace App\Livewire\Owner\Expenses;

use App\Support\FriendlyError;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Traits\HasBusinessAccess;
use App\Traits\WithPrintMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\expenses as ExpenseModel;
use App\Models\expense_category;
use App\Models\staffs;
use App\Models\suplier;
use Carbon\Carbon;

#[Layout('components.layouts.app-owner')]
class Expenses extends Component
{
    use HasBusinessAccess, WithPagination, WithPrintMode;

    // Filters; an empty business means all of the user's locations
    public $selectedBusiness = '';
    public $categoryFilter = '';
    public $subcategoryFilter = '';
    public $paymentStatusFilter = '';
    public $expenseForFilter = '';
    public $contactFilter = '';
    public $dateFrom = '';
    public $dateTo = '';
    public $search = '';
    public $perPage = 25;

    // Modal state
    public $showModal = false;
    public $editingId = null;

    // Form fields
    public $business_id = '';
    public $expense_date = '';
    public $reference_no = '';
    public $category_id = '';
    public $subcategory_id = '';
    public $total_amount = '';
    public $tax_amount = 0;
    public $payment_status = 'pending';
    public $expense_for = '';
    public $expense_for_id = '';
    public $contact = '';
    public $contact_id = '';
    public $expense_note = '';
    public $is_recurring = false;
    public $recurring_interval = '';
    public $recurring_count = '';

    // Stats
    public $totalExpenses = 0;
    public $totalAmount = 0;
    public $totalPaid = 0;
    public $totalPending = 0;

    public function mount()
    {
        // With a single location there is nothing to choose between
        $businessIds = array_keys($this->selectableBusinesses());
        if (count($businessIds) === 1) {
            $this->selectedBusiness = $businessIds[0];
        }

        $this->setDefaultDates();
        $this->expense_date = Carbon::now()->format('Y-m-d');
    }

    /** The current year. */
    private function setDefaultDates(): void
    {
        $this->dateFrom = Carbon::now()->startOfYear()->format('Y-m-d');
        $this->dateTo = Carbon::now()->endOfYear()->format('Y-m-d');
    }

    /**
     * Any filter change goes back to page 1; otherwise a shorter list can look empty.
     */
    public function updated($property)
    {
        $filters = ['selectedBusiness', 'categoryFilter', 'subcategoryFilter', 'paymentStatusFilter', 'expenseForFilter', 'contactFilter', 'dateFrom', 'dateTo', 'search', 'perPage'];

        if (in_array($property, $filters, true)) {
            $this->resetPage();
        }
    }

    public function updatedSelectedBusiness()
    {
        if ($this->selectedBusiness) {
            $this->authorizeBusiness($this->selectedBusiness);
        }

        // These lists belong to a location, so a choice from the previous one no longer applies
        $this->reset('categoryFilter', 'subcategoryFilter', 'expenseForFilter', 'contactFilter');
    }

    public function updatedCategoryFilter()
    {
        $this->subcategoryFilter = '';
    }

    public function clearFilters(): void
    {
        $this->reset('categoryFilter', 'subcategoryFilter', 'paymentStatusFilter', 'expenseForFilter', 'contactFilter', 'search');
        if (count($this->selectableBusinesses()) > 1) {
            $this->selectedBusiness = '';
        }
        $this->setDefaultDates();
        $this->resetPage();
    }

    /** Location chosen in the add/edit form. */
    public function updatedBusinessId(): void
    {
        if ($this->business_id) {
            $this->authorizeBusiness($this->business_id);
        }

        $this->category_id = '';
        $this->subcategory_id = '';
        $this->expense_for_id = '';
        $this->contact_id = '';

        if (! $this->editingId) {
            $this->reference_no = $this->business_id ? ExpenseModel::generateReferenceNo($this->business_id) : '';
        }
    }

    public function updatedCategoryId(): void
    {
        $this->subcategory_id = '';
    }

    /**
     * The businesses the filters cover: the chosen one, or all the user may see.
     *
     * @return array<int, string>
     */
    private function filteredBusinessIds(): array
    {
        $businessIds = $this->getAccessibleBusinessIds();

        return $this->selectedBusiness ? array_values(array_intersect($businessIds, [$this->selectedBusiness])) : $businessIds;
    }

    /** Expenses the user may open or change, whatever the filters say. */
    private function accessibleExpenses(): Builder
    {
        return ExpenseModel::whereIn('business_id', $this->getAccessibleBusinessIds());
    }

    /** Expenses matching every filter; the table, the totals and the cards all use it. */
    private function filteredExpenses(): Builder
    {
        return ExpenseModel::whereIn('business_id', $this->filteredBusinessIds())
            ->when($this->categoryFilter, fn ($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->subcategoryFilter, fn ($q) => $q->where('subcategory_id', $this->subcategoryFilter))
            ->when($this->paymentStatusFilter, fn ($q) => $q->where('payment_status', $this->paymentStatusFilter))
            ->when($this->expenseForFilter, fn ($q) => $q->where('expense_for_id', $this->expenseForFilter))
            ->when($this->contactFilter, fn ($q) => $q->where('contact_id', $this->contactFilter))
            ->when($this->dateFrom, fn ($q) => $q->whereDate('expense_date', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->whereDate('expense_date', '<=', $this->dateTo))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($query) => $query
                    ->where('reference_no', 'like', $term)
                    ->orWhere('expense_note', 'like', $term)
                    ->orWhere('expense_for', 'like', $term)
                    ->orWhere('contact', 'like', $term)
                    ->orWhereHas('expenseForStaff', fn ($staff) => $staff->where('name', 'like', $term))
                    ->orWhereHas('contactSupplier', fn ($supplier) => $supplier->where('name', 'like', $term)));
            });
    }

    public function updatedIsRecurring()
    {
        if (!$this->is_recurring) {
            $this->recurring_interval = '';
            $this->recurring_count = '';
        }
    }

    public function loadStats()
    {
        $query = $this->filteredExpenses();

        $this->totalExpenses = (clone $query)->count();
        $this->totalAmount = (clone $query)->sum('total_amount');
        $this->totalPaid = (clone $query)->paid()->sum('total_amount');
        $this->totalPending = (clone $query)->where('payment_status', '!=', 'paid')->sum('payment_due');
    }

    public function openModal()
    {
        $this->resetForm();
        $this->expense_date = Carbon::now()->format('Y-m-d');
        $this->business_id = $this->selectedBusiness;
        if ($this->business_id) {
            $this->reference_no = ExpenseModel::generateReferenceNo($this->business_id);
        }
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->editingId = null;
        $this->business_id = '';
        $this->expense_date = Carbon::now()->format('Y-m-d');
        $this->reference_no = '';
        $this->category_id = '';
        $this->subcategory_id = '';
        $this->total_amount = '';
        $this->tax_amount = 0;
        $this->payment_status = 'pending';
        $this->expense_for = '';
        $this->expense_for_id = '';
        $this->contact = '';
        $this->contact_id = '';
        $this->expense_note = '';
        $this->is_recurring = false;
        $this->recurring_interval = '';
        $this->recurring_count = '';
        $this->resetValidation();
    }

    public function edit($id)
    {
        $expense = $this->accessibleExpenses()->find($id);
        if ($expense) {
            $this->editingId = $id;
            $this->business_id = $expense->business_id;
            $this->expense_date = $expense->expense_date->format('Y-m-d');
            $this->reference_no = $expense->reference_no;
            $this->category_id = $expense->category_id ?? '';
            $this->subcategory_id = $expense->subcategory_id ?? '';
            $this->total_amount = $expense->total_amount;
            $this->tax_amount = $expense->tax_amount;
            $this->payment_status = $expense->payment_status;
            $this->expense_for = $expense->expense_for ?? '';
            $this->expense_for_id = $expense->expense_for_id ?? '';
            $this->contact = $expense->contact ?? '';
            $this->contact_id = $expense->contact_id ?? '';
            $this->expense_note = $expense->expense_note ?? '';
            $this->is_recurring = $expense->is_recurring;
            $this->recurring_interval = $expense->recurring_interval ?? '';
            $this->recurring_count = $expense->recurring_count ?? '';
            $this->showModal = true;
        }
    }

    public function save()
    {
        // Everything picked in the form must belong to the chosen location
        $inLocation = fn (string $table) => ['nullable', Rule::exists($table, 'id')->where('business_id', $this->business_id)];

        $this->validate([
            'business_id' => ['required', Rule::in($this->getAccessibleBusinessIds())],
            'expense_date' => 'required|date',
            'total_amount' => 'required|numeric|min:0',
            'payment_status' => 'required|in:pending,partial,paid',
            'category_id' => $inLocation('expense_categories'),
            'subcategory_id' => $inLocation('expense_categories'),
            'expense_for_id' => $inLocation('staffs'),
            'contact_id' => $inLocation('supliers'),
        ], [
            'business_id.required' => __('Choose a business location.'),
            'business_id.in' => __('Choose a business location from the list.'),
        ]);

        try {
            $paymentDue = $this->payment_status === 'paid' ? 0 : $this->total_amount;
            if ($this->payment_status === 'partial') {
                $paymentDue = $this->total_amount / 2; // Default to half for partial
            }

            $data = [
                'expense_date' => $this->expense_date,
                'reference_no' => $this->reference_no ?: ExpenseModel::generateReferenceNo($this->business_id),
                'business_id' => $this->business_id,
                'category_id' => $this->category_id ?: null,
                'subcategory_id' => $this->subcategory_id ?: null,
                'total_amount' => $this->total_amount,
                'tax_amount' => $this->tax_amount ?: 0,
                'payment_due' => $paymentDue,
                'payment_status' => $this->payment_status,
                'expense_for' => $this->expense_for ?: null,
                'expense_for_id' => $this->expense_for_id ?: null,
                'contact' => $this->contact ?: null,
                'contact_id' => $this->contact_id ?: null,
                'expense_note' => $this->expense_note ?: null,
                'is_recurring' => $this->is_recurring,
                'recurring_interval' => $this->is_recurring ? $this->recurring_interval : null,
                'recurring_count' => $this->is_recurring ? $this->recurring_count : null,
            ];

            if ($this->editingId) {
                $expense = $this->accessibleExpenses()->find($this->editingId);
                if ($expense) {
                    $expense->update($data);
                    session()->flash('message', __('Expense updated successfully.'));
                }
            } else {
                $data['added_by'] = Auth::id();
                ExpenseModel::create($data);
                session()->flash('message', __('Expense added successfully.'));
            }

            $this->closeModal();
            $this->loadStats();
        } catch (\Exception $e) {
            session()->flash('error', __('Error saving expense: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    public function delete($id)
    {
        try {
            $expense = $this->accessibleExpenses()->find($id);
            if ($expense) {
                $expense->delete();
                $this->loadStats();
                session()->flash('message', __('Expense deleted successfully.'));
            }
        } catch (\Exception $e) {
            session()->flash('error', __('Error deleting expense: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    public function markAsPaid($id)
    {
        $expense = $this->accessibleExpenses()->find($id);
        if ($expense) {
            $expense->update([
                'payment_status' => 'paid',
                'payment_due' => 0,
            ]);
            $this->loadStats();
            session()->flash('message', __('Expense marked as paid.'));
        }
    }

    /**
     * Turn records into id => name. When several locations are listed together,
     * the location is added so same-named entries can be told apart.
     *
     * @return array<string, string>
     */
    private function options(Builder $query, array $businessIds): array
    {
        $rows = $query->whereIn('business_id', $businessIds)->orderBy('name')->get();
        $names = count($businessIds) > 1 ? $this->getAccessibleBusinesses()->pluck('name', 'id') : null;

        return $rows->mapWithKeys(fn ($row) => [
            $row->id => $row->name.($names ? ' ('.($names[$row->business_id] ?? '-').')' : ''),
        ])->all();
    }

    private function subcategoriesOf(string $categoryId): Builder
    {
        return expense_category::query()->subCategories()->active()->when($categoryId, fn ($q) => $q->where('parent_id', $categoryId));
    }

    public function render()
    {
        $this->loadStats();

        $filterIds = $this->filteredBusinessIds();
        $formIds = $this->showModal && $this->business_id ? array_values(array_intersect($this->getAccessibleBusinessIds(), [$this->business_id])) : [];

        $query = $this->filteredExpenses();
        $paidCount = (clone $query)->paid()->count();
        $grandPaymentDue = (clone $query)->sum('payment_due');

        $expenses = $this->paginateForPrint($query
            ->with(['category', 'subcategory', 'business', 'addedByUser', 'expenseForStaff', 'contactSupplier'])
            ->orderBy('expense_date', 'desc')
            ->orderBy('created_at', 'desc'));

        return view('livewire.owner.expenses.expenses', [
            'expenses' => $expenses,
            'businesses' => $this->selectableBusinesses(),
            'formBusinesses' => $this->selectableBusinesses($this->editingId ? $this->business_id : null),
            // Filter lists
            'categories' => $this->options(expense_category::query()->parentCategories()->active(), $filterIds),
            'subcategories' => $this->options($this->subcategoriesOf((string) $this->categoryFilter), $filterIds),
            'staffs' => $this->options(staffs::query()->active(), $filterIds),
            'suppliers' => $this->options(suplier::query()->active(), $filterIds),
            // Add/edit form lists, for the location chosen in the form
            'formCategories' => $this->options(expense_category::query()->parentCategories()->active(), $formIds),
            'formSubcategories' => $this->category_id ? $this->options($this->subcategoriesOf((string) $this->category_id), $formIds) : [],
            'formStaffs' => $this->options(staffs::query()->active(), $formIds),
            'formSuppliers' => $this->options(suplier::query()->active(), $formIds),
            'paidCount' => $paidCount,
            'grandTotal' => $this->totalAmount,
            'grandPaymentDue' => $grandPaymentDue,
        ]);
    }
}
