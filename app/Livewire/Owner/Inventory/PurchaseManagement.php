<?php

namespace App\Livewire\Owner\Inventory;

use App\Support\FriendlyError;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Business;
use App\Models\PosOutlet;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\items;
use App\Models\suplier;
use App\Models\item_balance;
use App\Models\ItemBatch;
use App\Services\Stock\BatchStock;

#[Layout('components.layouts.app-owner')]
class PurchaseManagement extends Component
{
    use WithPagination;

    public $selectedBusiness = null;
    public $selectedOutlet = null;
    public $search = '';
    public $statusFilter = 'all'; // all, draft, submitted, approved, partially_received, received, cancelled

    // Modals
    public $showViewModal = false;

    // Batch number and expiry date of each delivered medicine, asked when an order is received
    public $receivingOrderId = null;
    public $receiveBatches = []; // order line id => ['name', 'quantity', 'batch_no', 'expiry_date']

    // Viewing Purchase Order
    public $viewingPurchaseOrder = null;

    public function mount()
    {
        $businesses = Business::where('owner_id', Auth::id())->active()->get();

        if ($businesses->count() > 0) {
            $this->selectedBusiness = $businesses->first()->id;

            $outlet = PosOutlet::where('business_id', $this->selectedBusiness)->first();
            if ($outlet) {
                $this->selectedOutlet = $outlet->id;
            }
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    // View Purchase Order
    public function viewPurchaseOrder($purchaseOrderId)
    {
        $this->viewingPurchaseOrder = PurchaseOrder::with([
            'items.item',
            'items.unit',
            'items.taxRate',
            'supplier',
            'requestedBy',
            'approvedBy'
        ])->find($purchaseOrderId);

        if (!$this->viewingPurchaseOrder) {
            session()->flash('error', __('Purchase order not found.'));
            return;
        }

        $this->showViewModal = true;
    }

    public function closeViewModal()
    {
        $this->showViewModal = false;
        $this->viewingPurchaseOrder = null;
    }

    public function closeReceiveModal()
    {
        $this->reset(['receivingOrderId', 'receiveBatches']);
        $this->resetValidation();
    }

    /** Save the batches read off the delivery, then receive the order. */
    public function receiveWithBatches()
    {
        $order = PurchaseOrder::with('items')->whereIn('business_id', Business::where('owner_id', Auth::id())->pluck('id'))->find($this->receivingOrderId);

        if (! $order) {
            $this->closeReceiveModal();

            return;
        }

        $this->validate([
            'receiveBatches.*.batch_no' => 'required|string|max:60',
            'receiveBatches.*.expiry_date' => 'required|date_format:Y-m-d|after_or_equal:today',
        ], [
            'receiveBatches.*.batch_no.required' => __('Enter the batch number.'),
            'receiveBatches.*.expiry_date.required' => __('Enter the expiry date.'),
            'receiveBatches.*.expiry_date.after_or_equal' => __('This batch has already expired.'),
        ]);

        foreach ($order->items->whereIn('id', array_keys($this->receiveBatches)) as $line) {
            $line->update([
                'batch_no' => ItemBatch::normalizeNumber($this->receiveBatches[$line->id]['batch_no']),
                'expiry_date' => $this->receiveBatches[$line->id]['expiry_date'],
            ]);
        }

        $this->closeReceiveModal();
        $this->updatePurchaseOrderStatus($order->id, 'received');
    }

    public function updatePurchaseOrderStatus($purchaseOrderId, $status)
    {
        $purchaseOrder = PurchaseOrder::with('items.item')->find($purchaseOrderId);

        if (!$purchaseOrder) {
            session()->flash('error', __('Purchase order not found.'));
            return;
        }

        if ($status === 'received' && $purchaseOrder->status !== 'received') {
            $tracked = $purchaseOrder->items->filter(fn ($line) => $line->item?->track_batch);

            if ($tracked->contains(fn ($line) => blank($line->batch_no) || ! $line->expiry_date)) {
                $this->receivingOrderId = $purchaseOrder->id;
                $this->receiveBatches = $tracked->mapWithKeys(fn ($line) => [$line->id => [
                    'name' => $line->item->name,
                    'quantity' => (float) $line->quantity_ordered,
                    'batch_no' => $line->batch_no ?? '',
                    'expiry_date' => $line->expiry_date?->format('Y-m-d') ?? '',
                ]])->all();

                return;
            }
        }

        DB::beginTransaction();
        try {
            $oldStatus = $purchaseOrder->status;
            $purchaseOrder->status = $status;

            // Auto-approve if status is changed to approved
            if ($status === 'approved' && $oldStatus !== 'approved') {
                $purchaseOrder->approved_by = Auth::id();
                $purchaseOrder->approved_at = now();
            }

            $purchaseOrder->save();

            // Update stock if status changed to received
            if ($status === 'received' && $oldStatus !== 'received') {
                foreach ($purchaseOrder->items as $item) {
                    if ($item->item?->track_batch) {
                        app(BatchStock::class)->receive($item->item, (float) $item->quantity_ordered, $item->batch_no, $item->expiry_date,
                            ['outlet_id' => $purchaseOrder->outlet_id, 'invoice_number' => $purchaseOrder->po_number], (float) $item->unit_cost, $purchaseOrder->supplier_id);
                        $item->update(['quantity_received' => $item->quantity_ordered]);

                        continue;
                    }

                    // Get current stock balance
                    $lastBalance = item_balance::where('item_id', $item->item_id)
                        ->where('business_id', $purchaseOrder->business_id)
                        ->newest()
                        ->first();

                    $previousBalance = $lastBalance ? (float) $lastBalance->current_balance : 0;
                    $newBalance = $previousBalance + $item->quantity_ordered;

                    // Create item balance record
                    item_balance::create([
                        'item_id' => $item->item_id,
                        'user_id' => Auth::id(),
                        'business_id' => $purchaseOrder->business_id,
                        'outlet_id' => $purchaseOrder->outlet_id,
                        'order_id' => null,
                        'previous_balance' => $previousBalance,
                        'current_balance' => $newBalance,
                        'quantity_changed' => $item->quantity_ordered,
                        'quantity_ml' => 0,
                        'stock_type' => 'in',
                        'stransaction_type' => 'purchase',
                        'movement_reason' => 'normal',
                        'invoice_number' => $purchaseOrder->po_number,
                    ]);

                    // Update quantity_received
                    $item->quantity_received = $item->quantity_ordered;
                    $item->save();
                }
            }

            // Reverse stock if status changed from received to something else
            if ($oldStatus === 'received' && $status !== 'received') {
                foreach ($purchaseOrder->items as $item) {
                    if ($item->quantity_received > 0 && $item->item?->track_batch) {
                        app(BatchStock::class)->adjust($item->item, $item->batch_no, -(float) $item->quantity_received,
                            ['outlet_id' => $purchaseOrder->outlet_id, 'movement_reason' => 'void', 'invoice_number' => $purchaseOrder->po_number]);
                        $item->update(['quantity_received' => 0]);
                    } elseif ($item->quantity_received > 0) {
                        // Get current stock balance
                        $lastBalance = item_balance::where('item_id', $item->item_id)
                            ->where('business_id', $purchaseOrder->business_id)
                            ->newest()
                            ->first();

                        $previousBalance = $lastBalance ? (float) $lastBalance->current_balance : 0;
                        $newBalance = $previousBalance - $item->quantity_received;

                        // Create reversal item balance record
                        item_balance::create([
                            'item_id' => $item->item_id,
                            'user_id' => Auth::id(),
                            'business_id' => $purchaseOrder->business_id,
                            'outlet_id' => $purchaseOrder->outlet_id,
                            'order_id' => null,
                            'previous_balance' => $previousBalance,
                            'current_balance' => $newBalance,
                            'quantity_changed' => -$item->quantity_received,
                            'quantity_ml' => 0,
                            'stock_type' => 'out',
                            'stransaction_type' => 'adjustment',
                            'movement_reason' => 'void',
                            'invoice_number' => $purchaseOrder->po_number,
                        ]);

                        // Reset quantity_received
                        $item->quantity_received = 0;
                        $item->save();
                    }
                }
            }

            DB::commit();

            session()->flash('message', __('Purchase order status updated successfully.'));
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __('Error updating status: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    public function deletePurchaseOrder($purchaseOrderId)
    {
        $purchaseOrder = PurchaseOrder::find($purchaseOrderId);

        if (!$purchaseOrder) {
            session()->flash('error', __('Purchase order not found.'));
            return;
        }

        // Prevent deletion if already received or partially received
        if (in_array($purchaseOrder->status, ['received', 'partially_received'])) {
            session()->flash('error', __('Cannot delete a purchase order that has items received.'));
            return;
        }

        DB::beginTransaction();
        try {
            // Delete items first
            PurchaseOrderItem::where('purchase_order_id', $purchaseOrderId)->delete();

            // Delete purchase order
            $purchaseOrder->delete();

            DB::commit();

            session()->flash('message', __('Purchase order deleted successfully.'));
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __('Error deleting purchase order: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    public function render()
    {
        $businesses = Business::where('owner_id', Auth::id())->active()->get();

        $outlets = collect();

        if ($this->selectedBusiness) {
            $outlets = PosOutlet::where('business_id', $this->selectedBusiness)->get();
        }

        // Initialize purchase orders query
        if ($this->selectedOutlet || ($this->selectedBusiness && $outlets->isEmpty())) {
            $query = PurchaseOrder::where('business_id', $this->selectedBusiness)
                ->when($this->selectedOutlet && $outlets->isNotEmpty(), fn ($query) => $query->where('outlet_id', $this->selectedOutlet))
                ->with(['supplier', 'items', 'requestedBy']);

            if ($this->search) {
                $query->where(function($q) {
                    $q->where('po_number', 'like', '%' . $this->search . '%')
                      ->orWhereHas('supplier', function($subQ) {
                          $subQ->where('name', 'like', '%' . $this->search . '%');
                      });
                });
            }

            if ($this->statusFilter !== 'all') {
                $query->where('status', $this->statusFilter);
            }

            $purchaseOrders = $query->orderByDesc('created_at')->paginate(20);
        } else {
            // Return empty paginator when no outlet selected
            $purchaseOrders = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        return view('livewire.owner.inventory.purchase-management', [
            'businesses' => $businesses,
            'outlets' => $outlets,
            'purchaseOrders' => $purchaseOrders,
        ]);
    }
}
