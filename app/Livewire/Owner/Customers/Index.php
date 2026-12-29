<?php

namespace App\Livewire\Owner\Customers;

use App\Support\FriendlyError;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use App\Models\customers;
use App\Traits\HasBusinessAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

#[Layout('components.layouts.app-owner')]
class Index extends Component
{
    use HasBusinessAccess, WithPagination;

    public $search = '';
    public $selectedBusiness = '';
    public $statusFilter = '';
    public $debtOnly = false;

    /** Ids of the ticked customers. */
    public array $selected = [];

    // Modal state
    public $showModal = false;
    public $editingId = null;

    // Form fields
    public $name = '';
    public $phone = '';
    public $email = '';
    public $address = '';
    public $status = 'active';
    public $business_id = '';

    // Summary stats
    public $totalCustomers = 0;
    public $activeCustomers = 0;
    public $owingCustomers = 0;
    public $totalDebt = 0;

    public function mount()
    {
        $businessIds = array_keys($this->selectableBusinesses());
        if (count($businessIds) === 1) {
            $this->selectedBusiness = $businessIds[0];
        }
        $this->business_id = $this->selectedBusiness;
    }

    /**
     * A changed filter starts again on page 1 with nothing ticked, so nobody hidden from view gets a message.
     */
    public function updated($property): void
    {
        if (in_array($property, ['search', 'selectedBusiness', 'statusFilter', 'debtOnly'], true)) {
            $this->resetPage();
            $this->selected = [];
        }
    }

    public function updatedSelectedBusiness()
    {
        if ($this->selectedBusiness) {
            $this->authorizeBusiness($this->selectedBusiness);
        }

        $this->business_id = $this->selectedBusiness;
    }

    /** Customers of the user's businesses, whatever the filters say. */
    private function accessibleCustomers(): Builder
    {
        return customers::whereIn('business_id', $this->getAccessibleBusinessIds());
    }

    private function businessCustomers(): Builder
    {
        return $this->accessibleCustomers()->when($this->selectedBusiness, fn ($q) => $q->where('business_id', $this->selectedBusiness));
    }

    private function filteredCustomers(): Builder
    {
        return $this->businessCustomers()
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->debtOnly, fn ($q) => $q->owing())
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('phone', 'like', $term)->orWhere('email', 'like', $term));
            });
    }

    /** Everyone matching the filters. Inactive customers are only included when that status is chosen. */
    private function messageableCustomers(): Builder
    {
        return $this->filteredCustomers()->when(! $this->statusFilter, fn ($q) => $q->active());
    }

    public function selectAll(): void
    {
        $this->selected = $this->messageableCustomers()->pluck('id')->all();
    }

    public function togglePage(array $ids, bool $checked): void
    {
        $this->selected = array_values($checked ? array_unique([...$this->selected, ...$ids]) : array_diff($this->selected, $ids));
    }

    /** Also runs after sending, so the same people aren't messaged again by accident. */
    #[On('sms-finished')]
    public function clearSelection(): void
    {
        $this->selected = [];
    }

    public function messageSelected(): void
    {
        if ($this->selected !== []) {
            $this->dispatch('compose-sms', ids: array_values($this->selected));
        }
    }

    public function messageAll(): void
    {
        $this->selectAll();
        $this->messageSelected();
    }

    public function remindDebtors(): void
    {
        $ids = $this->businessCustomers()->active()->owing()->pluck('id')->all();

        if ($ids !== []) {
            $this->dispatch('compose-sms', ids: $ids, preset: 'debt');
        }
    }

    public function loadStats()
    {
        $stats = DB::query()
            ->fromSub($this->businessCustomers()->withDebt()->toBase(), 'c')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN debt > 0 THEN 1 ELSE 0 END) as owing, SUM(debt) as debt")
            ->first();

        $this->totalCustomers = (int) $stats->total;
        $this->activeCustomers = (int) $stats->active;
        $this->owingCustomers = (int) $stats->owing;
        $this->totalDebt = (float) $stats->debt;
    }

    public function openModal()
    {
        $this->resetForm();
        $this->business_id = $this->selectedBusiness;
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
        $this->name = '';
        $this->phone = '';
        $this->email = '';
        $this->address = '';
        $this->status = 'active';
        $this->business_id = $this->selectedBusiness;
        $this->resetValidation();
    }

    public function edit($id)
    {
        $customer = $this->accessibleCustomers()->find($id);
        if ($customer) {
            $this->editingId = $id;
            $this->name = $customer->name;
            $this->phone = $customer->phone;
            $this->email = $customer->email ?? '';
            $this->address = $customer->address ?? '';
            $this->status = $customer->status;
            $this->business_id = $customer->business_id;
            $this->showModal = true;
        }
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|min:2',
            'phone' => 'required|min:10',
            'email' => 'nullable|email',
            'business_id' => ['required', Rule::in($this->getAccessibleBusinessIds())],
            'status' => 'required|in:active,inactive',
        ], [
            'business_id.required' => __('Choose a business.'),
            'business_id.in' => __('Choose a business from the list.'),
        ]);

        try {
            $data = [
                'name' => $this->name,
                'phone' => $this->phone,
                'email' => $this->email ?: null,
                'address' => $this->address ?: null,
                'status' => $this->status,
                'business_id' => $this->business_id,
                'user_id' => Auth::id(),
            ];

            if ($this->editingId) {
                $customer = $this->accessibleCustomers()->find($this->editingId);
                if ($customer) {
                    unset($data['user_id']); // Don't update user_id on edit
                    $customer->update($data);
                    session()->flash('message', __('Customer updated successfully.'));
                }
            } else {
                customers::create($data);
                session()->flash('message', __('Customer added successfully.'));
            }

            $this->closeModal();
            $this->loadStats();
        } catch (\Exception $e) {
            session()->flash('error', __('Error saving customer: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    public function toggleStatus($id)
    {
        $customer = $this->accessibleCustomers()->find($id);
        if ($customer) {
            $customer->update([
                'status' => $customer->status === 'active' ? 'inactive' : 'active',
            ]);
            $this->loadStats();
            session()->flash('message', __('Customer status updated.'));
        }
    }

    public function delete($id)
    {
        try {
            $customer = $this->accessibleCustomers()->find($id);
            if ($customer) {
                if ($customer->hasTransactions()) {
                    session()->flash('error', __(':customer has transactions and can\'t be deleted. Deactivate them instead.', ['customer' => $customer->name]));
                    return;
                }
                $customer->delete();
                $this->selected = array_values(array_diff($this->selected, [$id]));
                $this->loadStats();
                session()->flash('message', __('Customer deleted successfully.'));
            }
        } catch (\Exception $e) {
            report($e);
            session()->flash('error', __('Cannot delete customer. They may have associated records.'));
        }
    }

    public function render()
    {
        $this->loadStats();

        return view('livewire.owner.customers.index', [
            'customers' => $this->filteredCustomers()->withDebt()->withHasTransactions()->with('business')->orderBy('name')->paginate(15),
            'messageableCount' => $this->messageableCustomers()->count(),
            'businesses' => $this->selectableBusinesses(),
            'formBusinesses' => $this->selectableBusinesses($this->editingId ? $this->business_id : null),
        ]);
    }
}
