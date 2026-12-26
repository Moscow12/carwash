<?php

namespace App\Livewire\Owner\Purchases;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\purchase;
use App\Models\items;
use App\Models\suplier;
use App\Models\item_balance;
use App\Traits\HasBusinessAccess;

#[Layout('components.layouts.app-owner')]
class Index extends Component
{
    use HasBusinessAccess, WithPagination;

    protected $paginationTheme = 'bootstrap';

    // Filters
    public $search = '';
    public $selectedBusiness = '';
    public $purchaseStatusFilter = '';
    public $paymentStatusFilter = '';

    // Modal states
    public $showModal = false;
    public $editMode = false;
    public $purchaseId = null;

    // Form fields
    #[Rule('required|exists:items,id')]
    public $item_id = '';

    #[Rule('required|exists:supliers,id')]
    public $supplier_id = '';

    #[Rule('required|numeric|min:0.01')]
    public $quantity = '';

    #[Rule('required|numeric|min:0')]
    public $price = '';

    public $discount = '';

    #[Rule('required|in:paid,unpaid,pending,refunded,canceled')]
    public $payment_status = 'unpaid';

    #[Rule('required|in:received,pending,canceled')]
    public $purchase_status = 'pending';

    public $notes = '';

    // Data
    public $ownerBusinesses = [];
    public $availableItems = [];
    public $availableSuppliers = [];

    public function mount()
    {
        $this->ownerBusinesses = Auth::user()->assignedBusinesses()->active()->orderBy('name')->get();

        $firstBusiness = $this->ownerBusinesses->first();
        if ($firstBusiness) {
            $this->selectedBusiness = $firstBusiness->id;
            $this->loadItems();
        }
    }

    public function updatedSelectedBusiness()
    {
        if ($this->selectedBusiness) {
            $this->authorizeBusiness($this->selectedBusiness);
        }

        $this->loadItems();
        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPurchaseStatusFilter()
    {
        $this->resetPage();
    }

    public function updatingPaymentStatusFilter()
    {
        $this->resetPage();
    }

    public function loadItems()
    {
        if ($this->selectedBusiness) {
            $this->availableItems = items::where('business_id', $this->selectedBusiness)
                ->where('type', 'product')
                ->where('status', 'active')
                ->orderBy('name')
                ->get();
            $this->availableSuppliers = suplier::where('business_id', $this->selectedBusiness)->orderBy('name')->get();
        } else {
            $this->availableItems = [];
            $this->availableSuppliers = [];
        }
    }

    /** A purchase of one of the user's own businesses; ids come from the browser. */
    private function findPurchase($id): ?purchase
    {
        return purchase::whereIn('business_id', $this->getAccessibleBusinessIds())->find($id);
    }

    // Modal actions
    public function openAddModal()
    {
        $this->resetForm();
        $this->editMode = false;
        $this->showModal = true;
    }

    public function openEditModal($id)
    {
        $purchase = $this->findPurchase($id);
        if (!$purchase) return;

        // The item and supplier lists must be those of the purchase's own business
        $this->selectedBusiness = $purchase->business_id;
        $this->loadItems();

        $this->purchaseId = $id;
        $this->item_id = $purchase->item_id;
        $this->supplier_id = $purchase->supplier_id;
        $this->quantity = $purchase->quantity;
        $this->price = $purchase->price;
        $this->discount = $purchase->discount;
        $this->payment_status = $purchase->payment_status;
        $this->purchase_status = $purchase->purchase_status;
        $this->notes = $purchase->notes;
        $this->editMode = true;
        $this->showModal = true;
    }

    public function savePurchase()
    {
        $this->validate([
            'item_id' => 'required|exists:items,id',
            'supplier_id' => 'required|exists:supliers,id',
            'quantity' => 'required|numeric|min:0.01',
            'price' => 'required|numeric|min:0',
            'payment_status' => 'required|in:paid,unpaid,pending,refunded,canceled',
            'purchase_status' => 'required|in:received,pending,canceled',
        ]);

        $this->authorizeBusiness($this->selectedBusiness);

        // Verify item belongs to selected business
        $item = items::where('id', $this->item_id)
            ->where('business_id', $this->selectedBusiness)
            ->first();

        if (!$item) {
            session()->flash('error', __('Invalid item selected.'));
            return;
        }

        if (! suplier::where('business_id', $this->selectedBusiness)->whereKey($this->supplier_id)->exists()) {
            $this->addError('supplier_id', __('Choose a supplier of this business.'));
            return;
        }

        $editing = $this->editMode ? $this->findPurchase($this->purchaseId) : null;
        abort_if($this->editMode && $editing?->business_id !== $this->selectedBusiness, 403);

        DB::beginTransaction();
        try {
            if ($editing) {
                $purchase = $editing;
                $previousStatus = $purchase->purchase_status;
                $previousQuantity = $purchase->quantity;

                $purchase->update([
                    'item_id' => $this->item_id,
                    'supplier_id' => $this->supplier_id,
                    'quantity' => $this->quantity,
                    'price' => $this->price,
                    'discount' => $this->discount ?: null,
                    'payment_status' => $this->payment_status,
                    'purchase_status' => $this->purchase_status,
                    'notes' => $this->notes,
                ]);

                // Handle item balance updates
                if ($previousStatus !== 'received' && $this->purchase_status === 'received') {
                    $this->updateItemBalance($this->item_id, $this->quantity, 'purchase');
                } elseif ($previousStatus === 'received' && $this->purchase_status !== 'received') {
                    $this->updateItemBalance($this->item_id, -$previousQuantity, 'adjustment');
                } elseif ($previousStatus === 'received' && $this->purchase_status === 'received' && $previousQuantity != $this->quantity) {
                    $difference = $this->quantity - $previousQuantity;
                    $this->updateItemBalance($this->item_id, $difference, 'adjustment');
                }

                session()->flash('message', __('Purchase updated successfully.'));
            } else {
                $purchase = purchase::create([
                    'item_id' => $this->item_id,
                    'user_id' => Auth::id(),
                    'supplier_id' => $this->supplier_id,
                    'business_id' => $this->selectedBusiness,
                    'quantity' => $this->quantity,
                    'price' => $this->price,
                    'discount' => $this->discount ?: null,
                    'payment_status' => $this->payment_status,
                    'purchase_status' => $this->purchase_status,
                    'notes' => $this->notes,
                ]);

                // Update item balance if received
                if ($this->purchase_status === 'received') {
                    $this->updateItemBalance($this->item_id, $this->quantity, 'purchase');
                }

                session()->flash('message', __('Purchase created successfully.'));
            }

            DB::commit();
            $this->closeModal();
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __('Error saving purchase: :error', ['error' => $e->getMessage()]));
        }
    }

    private function updateItemBalance($itemId, $quantity, $transactionType)
    {
        $lastBalance = item_balance::where('item_id', $itemId)
            ->where('business_id', $this->selectedBusiness)
            ->latest()
            ->first();

        $previousBalance = $lastBalance ? $lastBalance->current_balance : 0;
        $newBalance = $previousBalance + $quantity;

        item_balance::create([
            'item_id' => $itemId,
            'user_id' => Auth::id(),
            'business_id' => $this->selectedBusiness,
            'previous_balance' => $previousBalance,
            'current_balance' => $newBalance,
            'quantity_changed' => $quantity,
            'stock_type' => $quantity >= 0 ? 'in' : 'out',
            'stransaction_type' => $transactionType,
            'invoice_number' => item_balance::generateInvoiceNumber(),
        ]);
    }

    public function deletePurchase($id)
    {
        $purchase = $this->findPurchase($id);
        if (!$purchase) return;

        DB::beginTransaction();
        try {
            // Reverse balance if was received
            if ($purchase->purchase_status === 'received') {
                $this->selectedBusiness = $purchase->business_id;
                $this->updateItemBalance($purchase->item_id, -$purchase->quantity, 'adjustment');
            }

            $purchase->delete();
            DB::commit();
            session()->flash('message', __('Purchase deleted successfully.'));
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __('Error deleting purchase.'));
        }
    }

    public function updatePurchaseStatus($id, $status)
    {
        $purchase = $this->findPurchase($id);
        if (!$purchase) return;

        $previousStatus = $purchase->purchase_status;

        DB::beginTransaction();
        try {
            $purchase->update(['purchase_status' => $status]);

            // Handle balance updates
            if ($previousStatus !== 'received' && $status === 'received') {
                $this->selectedBusiness = $purchase->business_id;
                $this->updateItemBalance($purchase->item_id, $purchase->quantity, 'purchase');
            } elseif ($previousStatus === 'received' && $status !== 'received') {
                $this->selectedBusiness = $purchase->business_id;
                $this->updateItemBalance($purchase->item_id, -$purchase->quantity, 'adjustment');
            }

            DB::commit();
            session()->flash('message', __('Purchase status updated.'));
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __('Error updating status.'));
        }
    }

    public function updatePaymentStatus($id, $status)
    {
        $purchase = $this->findPurchase($id);
        if (!$purchase) return;

        $purchase->update(['payment_status' => $status]);
        session()->flash('message', __('Payment status updated.'));
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->reset(['item_id', 'supplier_id', 'quantity', 'price', 'discount', 'notes', 'purchaseId', 'editMode']);
        $this->payment_status = 'unpaid';
        $this->purchase_status = 'pending';
        $this->resetValidation();
    }

    public function getItemBalance($itemId)
    {
        $lastBalance = item_balance::where('item_id', $itemId)
            ->where('business_id', $this->selectedBusiness)
            ->latest()
            ->first();

        return $lastBalance ? $lastBalance->current_balance : 0;
    }

    public function render()
    {
        $businessIds = Auth::user()->assignedBusinesses()->pluck('id');

        $purchases = purchase::whereIn('business_id', $businessIds)
            ->when($this->selectedBusiness, fn($q) => $q->where('business_id', $this->selectedBusiness))
            ->when($this->purchaseStatusFilter, fn($q) => $q->where('purchase_status', $this->purchaseStatusFilter))
            ->when($this->paymentStatusFilter, fn($q) => $q->where('payment_status', $this->paymentStatusFilter))
            ->when($this->search, function ($q) {
                $q->where(function($query) {
                    $query->whereHas('item', fn($q) => $q->where('name', 'like', "%{$this->search}%"))
                          ->orWhereHas('supplier', fn($q) => $q->where('name', 'like', "%{$this->search}%"));
                });
            })
            ->with(['business', 'item', 'supplier', 'user'])
            ->latest()
            ->paginate(10);

        // Summary stats
        $baseQuery = purchase::whereIn('business_id', $businessIds)
            ->when($this->selectedBusiness, fn($q) => $q->where('business_id', $this->selectedBusiness));

        $stats = [
            // Purchase Status
            'total' => (clone $baseQuery)->count(),
            'received' => (clone $baseQuery)->received()->count(),
            'pending' => (clone $baseQuery)->pending()->count(),
            'canceled' => (clone $baseQuery)->canceled()->count(),
            // Payment Status
            'paid' => (clone $baseQuery)->paid()->count(),
            'unpaid' => (clone $baseQuery)->unpaid()->count(),
            // Values
            'total_value' => (clone $baseQuery)->received()
                ->sum(DB::raw('quantity * price - COALESCE(discount, 0)')),
            'unpaid_value' => (clone $baseQuery)->received()->unpaid()
                ->sum(DB::raw('quantity * price - COALESCE(discount, 0)')),
            'paid_value' => (clone $baseQuery)->received()->paid()
                ->sum(DB::raw('quantity * price - COALESCE(discount, 0)')),
        ];

        return view('livewire.owner.purchases.index', [
            'purchases' => $purchases,
            'stats' => $stats,
        ]);
    }
}
