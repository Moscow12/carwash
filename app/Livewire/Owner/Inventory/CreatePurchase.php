<?php

namespace App\Livewire\Owner\Inventory;

use App\Support\FriendlyError;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Business;
use App\Models\PosOutlet;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\suplier;
use App\Models\items;
use App\Models\unit;
use App\Models\TaxRate;
use App\Models\item_balance;
use App\Models\ItemBatch;
use App\Services\Stock\BatchStock;

#[Layout('components.layouts.app-owner')]
class CreatePurchase extends Component
{
    public $selectedBusiness = null;
    public $selectedOutlet = null;

    // Create Purchase Order Properties
    public $supplierId = '';
    public $poNumber = '';
    public $orderDate;
    public $expectedDate;
    public $status = 'draft';
    public $notes = '';

    // Purchase Items (array of items)
    public $purchaseItems = [];

    // Global item search
    public $itemSearch = '';
    public $showItemSearchDropdown = false;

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

        $this->orderDate = now()->format('Y-m-d');
        $this->expectedDate = now()->addDays(7)->format('Y-m-d'); // Default 7 days from now
    }

    // Purchase Item Management
    public function addItemToList($itemId)
    {
        try {
            $item = items::with('unit')->find($itemId);

            if (!$item) {
                $this->dispatch('alert', [
                    'type' => 'error',
                    'message' => __('Item not found.')
                ]);
                return;
            }

            // Check if item already exists in the list (batch-tracked items can arrive in several batches)
            foreach ($this->purchaseItems as $existingItem) {
                if (! $item->track_batch && $existingItem['item_id'] == $itemId) {
                    $this->dispatch('alert', [
                        'type' => 'warning',
                        'message' => __('Item ":item" is already in the list.', ['item' => $item->name])
                    ]);
                    return;
                }
            }

            $this->purchaseItems[] = [
                'item_id' => $item->id,
                'item_name' => $item->name,
                'track_batch' => (bool) $item->track_batch,
                'batch_no' => '',
                'expiry_date' => '',
                'unit_id' => $item->unit_id ?? '',
                'quantity_ordered' => 1,
                'quantity_received' => 0,
                'unit_cost' => $item->cost_price ?? $item->selling_price ?? 0,
                'tax_rate_id' => '',
                'tax_amount' => 0,
                'subtotal' => 0,
                'notes' => '',
            ];

            $index = count($this->purchaseItems) - 1;
            $this->calculateItemSubtotal($index);

            // Clear search
            $this->itemSearch = '';
            $this->showItemSearchDropdown = false;

            $this->dispatch('alert', [
                'type' => 'success',
                'message' => __('Item ":item" added successfully!', ['item' => $item->name])
            ]);

        } catch (\Exception $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => __('Error adding item: :error', ['error' => FriendlyError::message($e)])
            ]);
        }
    }

    public function removePurchaseItemRow($index)
    {
        unset($this->purchaseItems[$index]);
        $this->purchaseItems = array_values($this->purchaseItems);
    }

    public function updatedItemSearch()
    {
        // Show dropdown when user types
        if (!empty($this->itemSearch)) {
            $this->showItemSearchDropdown = true;
        } else {
            $this->showItemSearchDropdown = false;
        }
    }

    public function focusItemSearch()
    {
        // Show dropdown on focus if there's a search term
        if (!empty($this->itemSearch)) {
            $this->showItemSearchDropdown = true;
        }
    }

    public function hideItemSearchDropdown()
    {
        $this->showItemSearchDropdown = false;
    }

    public function getSearchedItemsProperty()
    {
        if (!$this->selectedBusiness || empty($this->itemSearch)) {
            return collect();
        }

        $query = items::where('business_id', $this->selectedBusiness)
                     ->where('status', 'active')
                     ->where('type', 'product')
                     ->where('product_stock', 'yes');

        $query->where(function($q) {
            $q->where('name', 'like', '%' . $this->itemSearch . '%')
              ->orWhere('barcode', 'like', '%' . $this->itemSearch . '%');
        });

        return $query->select('id', 'name', 'barcode', 'selling_price', 'cost_price', 'unit_id')
                    ->orderBy('name')
                    ->limit(20)
                    ->get();
    }

    public function calculateItemSubtotal($index)
    {
        if (!isset($this->purchaseItems[$index])) return;

        $item = &$this->purchaseItems[$index];
        $quantity = floatval($item['quantity_ordered'] ?? 0);
        $unitCost = floatval($item['unit_cost'] ?? 0);

        $itemTotal = $quantity * $unitCost;

        // Calculate tax if tax rate selected
        $taxAmount = 0;
        if (!empty($item['tax_rate_id'])) {
            $taxRate = TaxRate::find($item['tax_rate_id']);
            if ($taxRate) {
                $taxAmount = $itemTotal * ($taxRate->rate / 100);
            }
        }

        $item['tax_amount'] = round($taxAmount, 2);
        $item['subtotal'] = round($itemTotal + $taxAmount, 2);
    }

    public function getTotalAmountProperty()
    {
        return collect($this->purchaseItems)->sum('subtotal');
    }

    public function getSubtotalProperty()
    {
        return collect($this->purchaseItems)->sum(function($item) {
            return ($item['quantity_ordered'] ?? 0) * ($item['unit_cost'] ?? 0);
        });
    }

    public function getTotalTaxProperty()
    {
        return collect($this->purchaseItems)->sum('tax_amount');
    }

    public function createPurchase()
    {
        // Shops and pharmacies have no outlets; only businesses that have them must choose one
        if (!$this->selectedBusiness || (!$this->selectedOutlet && PosOutlet::where('business_id', $this->selectedBusiness)->exists())) {
            session()->flash('error', __('Please select a business and outlet first.'));
            return;
        }

        if (empty($this->purchaseItems)) {
            session()->flash('error', __('Please add at least one item to the purchase order.'));
            return;
        }

        $this->validate([
            'supplierId' => 'required|exists:supliers,id',
            'orderDate' => 'required|date',
            'expectedDate' => 'nullable|date|after_or_equal:orderDate',
            'status' => 'required|in:draft,submitted,approved,partially_received,received,cancelled',
            'purchaseItems' => 'required|array|min:1',
            'purchaseItems.*.item_id' => 'required|exists:items,id',
            'purchaseItems.*.quantity_ordered' => 'required|numeric|min:0.001',
            'purchaseItems.*.unit_cost' => 'required|numeric|min:0',
        ], [
            'supplierId.required' => __('Please select a supplier.'),
            'orderDate.required' => __('Order date is required.'),
            'expectedDate.after_or_equal' => __('Expected date must be on or after the order date.'),
            'purchaseItems.required' => __('Please add at least one item.'),
            'purchaseItems.*.item_id.required' => __('Please select an item for each row.'),
            'purchaseItems.*.quantity_ordered.required' => __('Quantity is required.'),
            'purchaseItems.*.unit_cost.required' => __('Unit cost is required.'),
        ]);

        $trackedItems = items::where('business_id', $this->selectedBusiness)->where('track_batch', true)
            ->whereIn('id', array_column($this->purchaseItems, 'item_id'))->get()->keyBy('id');

        foreach ($this->purchaseItems as $index => $row) {
            if ($trackedItems->has($row['item_id'])) {
                $required = $this->status === 'received' ? 'required' : 'nullable';
                $this->validate([
                    "purchaseItems.{$index}.batch_no" => [$required, 'string', 'max:60'],
                    "purchaseItems.{$index}.expiry_date" => [$required, 'date_format:Y-m-d'],
                ], [
                    "purchaseItems.{$index}.batch_no.required" => __('Enter the batch number.'),
                    "purchaseItems.{$index}.expiry_date.required" => __('Enter the expiry date.'),
                ]);
            }
        }

        DB::beginTransaction();
        try {
            // Calculate totals
            $subtotal = 0;
            $taxTotal = 0;

            foreach ($this->purchaseItems as $item) {
                $itemSubtotal = ($item['quantity_ordered'] * $item['unit_cost']);
                $subtotal += $itemSubtotal;
                $taxTotal += $item['tax_amount'] ?? 0;
            }

            $totalAmount = $subtotal + $taxTotal;

            // Create purchase order
            $purchaseOrder = PurchaseOrder::create([
                'business_id' => $this->selectedBusiness,
                'outlet_id' => $this->selectedOutlet ?: null,
                'supplier_id' => $this->supplierId,
                'po_number' => $this->poNumber ?: 'PO-' . now()->format('YmdHis'),
                'order_date' => $this->orderDate,
                'expected_date' => $this->expectedDate,
                'subtotal' => $subtotal,
                'tax_amount' => $taxTotal,
                'total_amount' => $totalAmount,
                'status' => $this->status,
                'notes' => $this->notes,
                'requested_by' => Auth::id(),
            ]);

            // Create purchase order items
            foreach ($this->purchaseItems as $item) {
                if (empty($item['item_id'])) continue;

                // Determine quantity_received based on status
                $quantityReceived = ($this->status === 'received') ? $item['quantity_ordered'] : 0;

                PurchaseOrderItem::create([
                    'purchase_order_id' => $purchaseOrder->id,
                    'item_id' => $item['item_id'],
                    'batch_no' => $trackedItems->has($item['item_id']) ? (ItemBatch::normalizeNumber($item['batch_no'] ?? '') ?: null) : null,
                    'expiry_date' => $trackedItems->has($item['item_id']) ? (($item['expiry_date'] ?? '') ?: null) : null,
                    'unit_id' => $item['unit_id'] ?: null,
                    'quantity_ordered' => $item['quantity_ordered'],
                    'quantity_received' => $quantityReceived,
                    'unit_cost' => $item['unit_cost'],
                    'tax_rate_id' => $item['tax_rate_id'] ?: null,
                    'tax_amount' => $item['tax_amount'] ?? 0,
                    'subtotal' => $item['subtotal'],
                    'notes' => $item['notes'] ?? '',
                ]);

                // Update stock if status is received
                if ($this->status === 'received' && $tracked = $trackedItems->get($item['item_id'])) {
                    app(BatchStock::class)->receive($tracked, (float) $item['quantity_ordered'], $item['batch_no'], $item['expiry_date'],
                        ['outlet_id' => $purchaseOrder->outlet_id, 'invoice_number' => $purchaseOrder->po_number], (float) $item['unit_cost'], $this->supplierId);
                } elseif ($this->status === 'received') {
                    try {
                        // Get current stock balance
                        $lastBalance = item_balance::where('item_id', $item['item_id'])
                            ->where('business_id', $this->selectedBusiness)
                            ->newest()
                            ->first();

                        $previousBalance = $lastBalance ? (float) $lastBalance->current_balance : 0;
                        $newBalance = $previousBalance + $item['quantity_ordered'];

                        // Create item balance record
                        item_balance::create([
                            'item_id' => $item['item_id'],
                            'user_id' => Auth::id(),
                            'business_id' => $this->selectedBusiness,
                            'outlet_id' => $this->selectedOutlet ?: null,
                            'order_id' => null,
                            'previous_balance' => $previousBalance,
                            'current_balance' => $newBalance,
                            'quantity_changed' => $item['quantity_ordered'],
                            'quantity_ml' => 0,
                            'stock_type' => 'in',
                            'stransaction_type' => 'purchase',
                            'movement_reason' => 'normal',
                            'invoice_number' => $purchaseOrder->po_number,
                        ]);

                        Log::info('Item balance created for item: ' . $item['item_id'] . ', New balance: ' . $newBalance);
                    } catch (\Exception $e) {
                        throw $e; // Re-throw to trigger rollback
                    }
                }
            }

            DB::commit();

            session()->flash('message', __('Purchase order created successfully.'));
            return redirect()->route('owner.inventory.purchases');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __('Error creating purchase order: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    public function cancel()
    {
        return redirect()->route('owner.inventory.purchases');
    }

    public function render()
    {
        $businesses = Business::where('owner_id', Auth::id())->active()->get();

        $outlets = collect();
        $suppliers = collect();
        $units = collect();
        $taxRates = collect();

        if ($this->selectedBusiness) {
            $outlets = PosOutlet::where('business_id', $this->selectedBusiness)->get();
            $suppliers = suplier::where('business_id', $this->selectedBusiness)->orderBy('name')->get();
            $taxRates = TaxRate::where('business_id', $this->selectedBusiness)->where('status', 'active')->get();
            $units = unit::orderBy('name')->get();
        }

        return view('livewire.owner.inventory.create-purchase', [
            'businesses' => $businesses,
            'outlets' => $outlets,
            'suppliers' => $suppliers,
            'units' => $units,
            'taxRates' => $taxRates,
        ]);
    }
}
