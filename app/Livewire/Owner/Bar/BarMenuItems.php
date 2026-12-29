<?php

namespace App\Livewire\Owner\Bar;

use App\Support\FriendlyError;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Business;
use App\Models\PosOutlet;
use App\Models\MenuItem;
use App\Models\MenuCategory;
use App\Models\items;
use App\Models\PosOrderItem;
use App\Models\item_balance;

#[Layout('components.layouts.app-owner')]
class BarMenuItems extends Component
{
    use WithPagination, WithFileUploads;

    public $selectedBusiness = null;
    public $selectedOutlet = null;
    public $search = '';
    public $selectedCategory = '';

    // Modal states
    public $showCreateModal = false;
    public $showEditModal = false;
    public $showDeleteModal = false;
    public $showLinkStockModal = false;
    public $showCreateStockModal = false;
    public $showUpdateStockModal = false;
    public $editingItem = null;
    public $deletingItem = null;
    public $linkingItem = null;
    public $updatingStockItem = null;
    public $transactionCount = 0;

    // Link stock properties
    public $linkStockItemId = '';

    // Create stock item properties
    public $newStockName = '';
    public $newStockQty = 0;
    public $newStockUnitId = '';
    public $newStockCostPrice = 0;
    public $newStockReorderLevel = 10;

    // Update stock properties
    public $updateStockQty = 0;
    public $updateStockAction = 'add'; // add or subtract
    public $updateStockNotes = '';

    // Create form properties
    public $createName = '';
    public $createDescription = '';
    public $createCategoryId = '';
    public $createPrice = 0;
    public $createCostPrice = 0;
    public $createItemId = '';
    public $createIsAvailable = true;
    public $createIsVegetarian = false;
    public $createIsVegan = false;
    public $createPrepTimeMins = null;
    public $createImage;
    public $createIsPublished = false;

    // Edit form properties
    public $editName = '';
    public $editDescription = '';
    public $editCategoryId = '';
    public $editPrice = 0;
    public $editCostPrice = 0;
    public $editItemId = '';
    public $editIsAvailable = true;
    public $editIsVegetarian = false;
    public $editIsVegan = false;
    public $editPrepTimeMins = null;
    public $editImage;
    public $editExistingImage = null;
    public $editIsPublished = false;

    public function mount()
    {
        $businesses = Business::where('owner_id', Auth::id())
            ->active()
            ->whereIn('type', ['hotel', 'restaurant', 'bar'])
            ->get();

        if ($businesses->count() > 0) {
            $this->selectedBusiness = $businesses->first()->id;

            // Get first bar outlet
            $barOutlet = PosOutlet::where('business_id', $this->selectedBusiness)
                ->where('type', 'bar')
                ->first();

            if ($barOutlet) {
                $this->selectedOutlet = $barOutlet->id;
            }
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingSelectedCategory()
    {
        $this->resetPage();
    }

    // Create Menu Item Methods
    public function openCreateModal()
    {
        if (!$this->selectedOutlet) {
            session()->flash('error', __('Please select an outlet first.'));
            return;
        }

        $this->resetCreateForm();
        $this->showCreateModal = true;
    }

    public function closeCreateModal()
    {
        $this->showCreateModal = false;
        $this->resetCreateForm();
    }

    private function resetCreateForm()
    {
        $this->createName = '';
        $this->createDescription = '';
        $this->createCategoryId = '';
        $this->createPrice = 0;
        $this->createCostPrice = 0;
        $this->createItemId = '';
        $this->createIsAvailable = true;
        $this->createIsVegetarian = false;
        $this->createIsVegan = false;
        $this->createPrepTimeMins = null;
        $this->createImage = null;
        $this->createIsPublished = false;
    }

    public function createMenuItem()
    {
        if (!$this->selectedOutlet) {
            session()->flash('error', __('Please select an outlet.'));
            return;
        }

        $this->validate([
            'createName' => 'required|max:150',
            'createCategoryId' => 'required|exists:menu_categories,id',
            'createPrice' => 'required|numeric|min:0',
            'createCostPrice' => 'nullable|numeric|min:0',
            'createItemId' => 'nullable|exists:items,id',
            'createPrepTimeMins' => 'nullable|integer|min:1|max:999',
            'createImage' => 'nullable|image|max:4096',
        ], [
            'createName.required' => __('Menu item name is required.'),
            'createCategoryId.required' => __('Category is required.'),
            'createPrice.required' => __('Price is required.'),
            'createPrice.min' => __('Price must be greater than or equal to 0.'),
        ]);

        try {
            MenuItem::create([
                'outlet_id' => $this->selectedOutlet,
                'name' => $this->createName,
                'description' => $this->createDescription,
                'category_id' => $this->createCategoryId,
                'price' => $this->createPrice,
                'cost_price' => $this->createCostPrice ?: null,
                'item_id' => $this->createItemId ?: null,
                'is_available' => $this->createIsAvailable,
                'is_vegetarian' => $this->createIsVegetarian,
                'is_vegan' => $this->createIsVegan,
                'prep_time_mins' => $this->createPrepTimeMins,
                'image' => $this->createImage ? $this->createImage->store('menu-items', 'public') : null,
                'is_published' => (bool) $this->createIsPublished,
                'status' => 'active', // New items are active by default
            ]);

            session()->flash('message', __('Menu item created successfully.'));
            $this->closeCreateModal();
            $this->resetPage(); // Refresh the list
        } catch (\Exception $e) {
            session()->flash('error', __('Error creating menu item: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    // Edit Menu Item Methods
    public function openEditModal($itemId)
    {
        $item = MenuItem::with(['category', 'item'])->find($itemId);

        if (!$item) {
            session()->flash('error', __('Menu item not found.'));
            return;
        }

        $this->editingItem = $item;
        $this->editName = $item->name;
        $this->editDescription = $item->description ?? '';
        $this->editCategoryId = $item->category_id;
        $this->editPrice = $item->price;
        $this->editCostPrice = $item->cost_price ?? 0;
        $this->editItemId = $item->item_id ?? '';
        $this->editIsAvailable = $item->is_available;
        $this->editIsVegetarian = $item->is_vegetarian;
        $this->editIsVegan = $item->is_vegan;
        $this->editPrepTimeMins = $item->prep_time_mins;
        $this->editExistingImage = $item->image;
        $this->editImage = null;
        $this->editIsPublished = (bool) $item->is_published;

        $this->showEditModal = true;
    }

    public function closeEditModal()
    {
        $this->showEditModal = false;
        $this->editingItem = null;
        $this->reset([
            'editName',
            'editDescription',
            'editCategoryId',
            'editPrice',
            'editCostPrice',
            'editItemId',
            'editIsAvailable',
            'editIsVegetarian',
            'editIsVegan',
            'editPrepTimeMins',
            'editImage',
            'editExistingImage',
            'editIsPublished',
        ]);
    }

    public function updateMenuItem()
    {
        $this->validate([
            'editName' => 'required|max:150',
            'editCategoryId' => 'required|exists:menu_categories,id',
            'editPrice' => 'required|numeric|min:0',
            'editCostPrice' => 'nullable|numeric|min:0',
            'editItemId' => 'nullable|exists:items,id',
            'editPrepTimeMins' => 'nullable|integer|min:1|max:999',
            'editImage' => 'nullable|image|max:4096',
        ], [
            'editName.required' => __('Menu item name is required.'),
            'editCategoryId.required' => __('Category is required.'),
            'editPrice.required' => __('Price is required.'),
            'editPrice.min' => __('Price must be greater than or equal to 0.'),
        ]);

        try {
            $payload = [
                'name' => $this->editName,
                'description' => $this->editDescription,
                'category_id' => $this->editCategoryId,
                'price' => $this->editPrice,
                'cost_price' => $this->editCostPrice ?: null,
                'item_id' => $this->editItemId ?: null,
                'is_available' => $this->editIsAvailable,
                'is_vegetarian' => $this->editIsVegetarian,
                'is_vegan' => $this->editIsVegan,
                'prep_time_mins' => $this->editPrepTimeMins,
                'is_published' => (bool) $this->editIsPublished,
            ];

            // Replace photo if a new one was uploaded.
            if ($this->editImage) {
                if ($this->editExistingImage) {
                    Storage::disk('public')->delete($this->editExistingImage);
                }
                $payload['image'] = $this->editImage->store('menu-items', 'public');
            }

            $this->editingItem->update($payload);

            session()->flash('message', __('Menu item updated successfully.'));
            $this->closeEditModal();
        } catch (\Exception $e) {
            session()->flash('error', __('Error updating menu item: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    public function toggleStatus($itemId)
    {
        try {
            $item = MenuItem::find($itemId);

            if (!$item) {
                session()->flash('error', __('Menu item not found.'));
                return;
            }

            $newStatus = $item->status === 'active' ? 'inactive' : 'active';
            $item->update(['status' => $newStatus]);

            session()->flash('message', __('Menu item status updated to :new_status.', ['new_status' => $newStatus]));
        } catch (\Exception $e) {
            session()->flash('error', __('Error updating status: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    public function togglePublish($itemId)
    {
        $item = MenuItem::find($itemId);

        if (!$item) {
            session()->flash('error', __('Menu item not found.'));
            return;
        }

        $item->update(['is_published' => ! $item->is_published]);
        session()->flash('message', $item->is_published
            ? __('Menu item published to the marketplace.')
            : __('Menu item unpublished from the marketplace.'));
    }

    public function openDeleteModal($itemId)
    {
        $item = MenuItem::find($itemId);

        if (!$item) {
            session()->flash('error', __('Menu item not found.'));
            return;
        }

        // Check if item has been used in transactions
        $this->transactionCount = PosOrderItem::where('menu_item_id', $itemId)->count();
        $this->deletingItem = $item;
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal()
    {
        $this->showDeleteModal = false;
        $this->deletingItem = null;
        $this->transactionCount = 0;
    }

    public function deleteMenuItem()
    {
        if (!$this->deletingItem) {
            session()->flash('error', __('No item selected for deletion.'));
            return;
        }

        // Double-check transactions
        if ($this->transactionCount > 0) {
            session()->flash('error', __('Cannot delete menu item with transaction history. Please deactivate it instead.'));
            $this->closeDeleteModal();
            return;
        }

        try {
            $itemName = $this->deletingItem->name;
            $this->deletingItem->delete();

            session()->flash('message', __('Menu item \':item_name\' deleted successfully.', ['item_name' => $itemName]));
            $this->closeDeleteModal();
        } catch (\Exception $e) {
            session()->flash('error', __('Error deleting menu item: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    // Link Stock Methods
    public function openLinkStockModal($itemId)
    {
        $item = MenuItem::with('item')->find($itemId);

        if (!$item) {
            session()->flash('error', __('Menu item not found.'));
            return;
        }

        $this->linkingItem = $item;
        $this->linkStockItemId = $item->item_id ?? '';
        $this->showLinkStockModal = true;
    }

    public function closeLinkStockModal()
    {
        $this->showLinkStockModal = false;
        $this->linkingItem = null;
        $this->linkStockItemId = '';
    }

    public function updateStockLink()
    {
        if (!$this->linkingItem) {
            session()->flash('error', __('No menu item selected.'));
            return;
        }

        $this->validate([
            'linkStockItemId' => 'nullable|exists:items,id',
        ]);

        try {
            $this->linkingItem->update([
                'item_id' => $this->linkStockItemId ?: null,
            ]);

            if ($this->linkStockItemId) {
                $stockItem = items::find($this->linkStockItemId);
                session()->flash('message', __('Menu item linked to \':stock_item\' successfully.', ['stock_item' => $stockItem->name]));
            } else {
                session()->flash('message', __('Stock link removed successfully.'));
            }

            $this->closeLinkStockModal();
        } catch (\Exception $e) {
            session()->flash('error', __('Error updating stock link: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    public function unlinkStock($itemId)
    {
        try {
            $item = MenuItem::find($itemId);

            if (!$item) {
                session()->flash('error', __('Menu item not found.'));
                return;
            }

            $item->update(['item_id' => null]);
            session()->flash('message', __('Stock link removed successfully.'));
        } catch (\Exception $e) {
            session()->flash('error', __('Error removing stock link: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    // Create Stock Item Methods
    public function openCreateStockModal()
    {
        if (!$this->selectedBusiness) {
            session()->flash('error', __('Please select a business first.'));
            return;
        }

        $this->resetCreateStockForm();
        $this->showCreateStockModal = true;
    }

    public function closeCreateStockModal()
    {
        $this->showCreateStockModal = false;
        $this->resetCreateStockForm();
    }

    private function resetCreateStockForm()
    {
        $this->newStockName = '';
        $this->newStockQty = 0;
        $this->newStockUnitId = '';
        $this->newStockCostPrice = 0;
        $this->newStockReorderLevel = 10;
    }

    public function createStockItem()
    {
        if (!$this->selectedBusiness) {
            session()->flash('error', __('Please select a business.'));
            return;
        }

        $this->validate([
            'newStockName' => 'required|max:255',
            'newStockQty' => 'required|numeric|min:0',
            'newStockUnitId' => 'nullable|exists:units,id',
            'newStockCostPrice' => 'nullable|numeric|min:0',
            'newStockReorderLevel' => 'nullable|integer|min:0',
        ], [
            'newStockName.required' => __('Stock item name is required.'),
            'newStockQty.required' => __('Quantity is required.'),
            'newStockQty.min' => __('Quantity must be greater than or equal to 0.'),
        ]);

        DB::beginTransaction();
        try {
            // Get first category for this business
            $categoryId = DB::table('categories')
                ->where('business_id', $this->selectedBusiness)
                ->value('id');

            if (!$categoryId) {
                session()->flash('error', __('No category found for this business. Please create a category first.'));
                return;
            }

            // Get first unit if not selected
            if (!$this->newStockUnitId) {
                $this->newStockUnitId = DB::table('units')->value('id');
                if (!$this->newStockUnitId) {
                    session()->flash('error', __('No units found. Please create a unit first.'));
                    return;
                }
            }

            $newItem = items::create([
                'business_id' => $this->selectedBusiness,
                'outlet_id' => $this->selectedOutlet,
                'name' => $this->newStockName,
                'description' => $this->newStockName,
                'type' => 'product',
                'product_stock' => 'yes',
                'unit_id' => $this->newStockUnitId,
                'cost_price' => $this->newStockCostPrice ?: 0,
                'selling_price' => $this->newStockCostPrice ?: 0,
                'category_id' => $categoryId,
                'status' => 'active',
            ]);

            // Create initial stock balance record
            if ($this->newStockQty > 0) {
                item_balance::create([
                    'item_id' => $newItem->id,
                    'user_id' => Auth::id(),
                    'business_id' => $this->selectedBusiness,
                    'outlet_id' => $this->selectedOutlet,
                    'order_id' => null,
                    'previous_balance' => 0,
                    'current_balance' => $this->newStockQty,
                    'quantity_changed' => $this->newStockQty,
                    'quantity_ml' => 0,
                    'movement_reason' => 'opening_count',
                    'stock_type' => 'in',
                    'stransaction_type' => 'initial_stock',
                    'invoice_number' => 'INIT-' . date('YmdHis'),
                ]);
            }

            DB::commit();

            // Auto-select the newly created item
            $this->linkStockItemId = $newItem->id;

            session()->flash('message', __('Stock item \':new_stock_name\' created successfully with initial stock of :new_stock_qty.', ['new_stock_name' => $this->newStockName, 'new_stock_qty' => $this->newStockQty]));
            $this->closeCreateStockModal();
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __('Error creating stock item: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    // Update Stock Methods
    public function openUpdateStockModal($itemId)
    {
        $item = MenuItem::with('item')->find($itemId);

        if (!$item) {
            session()->flash('error', __('Menu item not found.'));
            return;
        }

        if (!$item->item_id) {
            session()->flash('error', __('This menu item is not linked to any stock item.'));
            return;
        }

        $this->updatingStockItem = $item;
        $this->updateStockQty = 0;
        $this->updateStockAction = 'add';
        $this->updateStockNotes = '';
        $this->showUpdateStockModal = true;
    }

    public function closeUpdateStockModal()
    {
        $this->showUpdateStockModal = false;
        $this->updatingStockItem = null;
        $this->reset(['updateStockQty', 'updateStockAction', 'updateStockNotes']);
    }

    public function updateStock()
    {
        if (!$this->updatingStockItem || !$this->updatingStockItem->item) {
            session()->flash('error', __('No stock item selected.'));
            return;
        }

        $this->validate([
            'updateStockQty' => 'required|numeric|min:0.01',
            'updateStockAction' => 'required|in:add,subtract',
        ], [
            'updateStockQty.required' => __('Quantity is required.'),
            'updateStockQty.min' => __('Quantity must be greater than 0.'),
        ]);

        DB::beginTransaction();
        try {
            $stockItem = $this->updatingStockItem->item;

            // Get current quantity from item_balance
            $currentQty = $this->getCurrentStock($stockItem->id);

            if ($this->updateStockAction === 'add') {
                $newQty = $currentQty + $this->updateStockQty;
            } else {
                $newQty = $currentQty - $this->updateStockQty;
                if ($newQty < 0) {
                    session()->flash('error', __('Cannot subtract more than current stock quantity.'));
                    DB::rollBack();
                    return;
                }
            }

            // Record in item_balance
            item_balance::create([
                'item_id' => $stockItem->id,
                'user_id' => Auth::id(),
                'business_id' => $this->selectedBusiness,
                'outlet_id' => $this->selectedOutlet,
                'order_id' => null,
                'previous_balance' => $currentQty,
                'current_balance' => $newQty,
                'quantity_changed' => $this->updateStockAction === 'add' ? $this->updateStockQty : -$this->updateStockQty,
                'quantity_ml' => 0,
                'movement_reason' => 'normal',
                'stock_type' => $this->updateStockAction === 'add' ? 'in' : 'out',
                'stransaction_type' => 'adjustment',
                'invoice_number' => 'ADJ-' . date('YmdHis'),
            ]);

            DB::commit();

            $unitName = $stockItem->unit ? $stockItem->unit->name : 'pcs';
            session()->flash('message', __('Stock updated successfully. New quantity: :new_qty :unit_name', ['new_qty' => number_format($newQty, 2), 'unit_name' => $unitName]));
            $this->closeUpdateStockModal();

            // Reset the page to refresh the data
            $this->resetPage();
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __('Error updating stock: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    // Helper method to get current stock from item_balance
    public function getCurrentStock($itemId)
    {
        if (!$itemId || !$this->selectedBusiness) {
            return 0;
        }

        $lastBalance = item_balance::where('item_id', $itemId)
            ->where('business_id', $this->selectedBusiness)
            ->latest('created_at')
            ->first();

        return $lastBalance ? (float) $lastBalance->current_balance : 0;
    }

    public function render()
    {
        $businesses = Business::where('owner_id', Auth::id())
            ->active()
            ->whereIn('type', ['hotel', 'restaurant', 'bar'])
            ->get();

        $outlets = collect();
        $menuItems = collect();
        $categories = collect();

        if ($this->selectedBusiness) {
            $outlets = PosOutlet::where('business_id', $this->selectedBusiness)
                ->where('type', 'bar')
                ->get();
        }

        if ($this->selectedOutlet) {
            // Load categories for filter
            $categories = MenuCategory::where('outlet_id', $this->selectedOutlet)
                ->where('status', 'active')
                ->orderBy('display_order')
                ->orderBy('name')
                ->get();

            // Menu Items Query
            $menuItemQuery = MenuItem::where('outlet_id', $this->selectedOutlet);

            if ($this->search) {
                $menuItemQuery->where('name', 'like', '%' . $this->search . '%');
            }

            if ($this->selectedCategory) {
                $menuItemQuery->where('category_id', $this->selectedCategory);
            }

            $menuItems = $menuItemQuery->with(['category', 'item.unit'])
                ->orderBy('category_id')
                ->orderBy('name')
                ->paginate(20);
        }

        // Load stock items for dropdown with current balances
        $stockItems = collect();
        if ($this->selectedBusiness) {
            $stockItems = items::where('business_id', $this->selectedBusiness)
                ->where('type', 'product')
                ->where('product_stock', 'yes')
                ->with('unit')
                ->orderBy('name')
                ->get();

            // Get latest balances for all stock items
            $itemIds = $stockItems->pluck('id')->toArray();
            $latestBalances = item_balance::whereIn('item_id', $itemIds)
                ->where('business_id', $this->selectedBusiness)
                ->orderBy('created_at', 'desc')
                ->get()
                ->unique('item_id')
                ->keyBy('item_id');

            // Attach current_stock to each item
            $stockItems->each(function($item) use ($latestBalances) {
                $balance = $latestBalances->get($item->id);
                $item->current_stock = $balance ? (float) $balance->current_balance : 0;
            });
        }

        // Load units for create stock modal
        $units = collect();
        if ($this->selectedBusiness) {
            $units = DB::table('units')->orderBy('name')->get();
        }

        return view('livewire.owner.bar.bar-menu-items', [
            'businesses' => $businesses,
            'outlets' => $outlets,
            'menuItems' => $menuItems,
            'categories' => $categories,
            'stockItems' => $stockItems,
            'units' => $units,
        ]);
    }
}
