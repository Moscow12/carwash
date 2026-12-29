<?php

namespace App\Livewire\Owner\Sales;

use App\Support\FriendlyError;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use App\Models\CarwashSetting;
use App\Models\sales;
use App\Models\sales_item;
use App\Models\sales_payments;
use App\Models\items;
use App\Models\category;
use App\Models\customers;
use App\Models\staffs;
use App\Models\payment_method;
use App\Models\item_balance;
use App\Models\Business;
use App\Models\ItemBatch;
use App\Services\Stock\BatchStock;
use App\Services\Stock\StockException;
use App\Services\Sms\SaleSmsNotifier;
use App\Traits\HasBusinessAccess;

#[Layout('components.layouts.app-owner')]
class Posscreen extends Component
{
    use HasBusinessAccess;

    // Business selection
    public $selectedBusiness = '';
    #[Locked]
    public $ownerBusinesses = [];

    /** Pharmacies can also search the shelf by batch number. */
    #[Locked]
    public $isPharmacy = false;

    // Product filters
    public $search = '';
    public $selectedCategory = '';

    // Cart
    // Locked: prices only change through savePrice() and the discount rules, never straight from the browser
    #[Locked]
    public $cart = [];
    #[Locked]
    public $cartSubtotal = 0;
    #[Locked]
    public $cartTotal = 0;
    /** Discount on the whole sale; cuts on single prices are kept on their lines. */
    #[Locked]
    public $cartDiscount = 0;
    public $cartItemsCount = 0;

    // Price of one line
    public $editingPrice = '';
    public $newPrice = '';

    // Discount on the whole sale
    public $showDiscount = false;
    public $discountType = 'amount'; // amount or percent
    public $discountValue = '';
    #[Locked]
    public $discountLimited = false;
    private ?float $maxDiscount = null;

    // Customer
    public $customer_id = '';
    public $customerSearch = '';
    public $showCustomerModal = false;
    public $newCustomerName = '';
    public $newCustomerPhone = '';
    public $newCustomerEmail = '';

    // Staff (for services)
    public $selectedStaff = '';

    /** Staff record of the logged-in user for the selected business, used as the default. */
    #[Locked]
    public $defaultStaffId = '';

    /** Day the sale is recorded under (Y-m-d). Empty means today. Kept between sales so a past day can be entered in one go. */
    public $saleDate = '';

    // Payment - Multiple Payment Support
    public $showPaymentModal = false;
    public $paymentType = 'cash'; // cash, card, credit, multiple
    public $paymentRows = [];
    public $sellNote = '';
    public $staffNote = '';

    // Legacy single payment (kept for backward compatibility)
    public $paymentAmount = 0;
    public $paymentMethodId = '';
    public $paymentNote = '';

    // Plate number for services
    public $plateNumber = '';
    public $showPlateModal = false;
    #[Locked]
    public $currentItemForPlate = null;

    // Data collections
    // Locked: prices, staff and payment methods are taken from these lists when selling
    #[Locked]
    public $availableItems = [];
    #[Locked]
    public $availableCategories = [];
    #[Locked]
    public $availableStaffs = [];
    #[Locked]
    public $availablePaymentMethods = [];

    // Recent sales
    public $showRecentModal = false;
    public $recentSales = [];

    // Receipt
    public $showReceiptModal = false;
    public $lastSale = null;
    public $lastSaleItems = [];
    public $lastSalePayments = [];
    public $businessInfo = null;
    public $businessSettings = null;

    // Barcode Scanner
    public $showScannerModal = false;
    public $scannerActive = false;

    public function mount()
    {
        $this->ownerBusinesses = Auth::user()->assignedBusinesses()
            ->active()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        if (!empty($this->ownerBusinesses)) {
            $this->selectedBusiness = array_key_first($this->ownerBusinesses);
            $this->loadData();
        }
    }

    /** Access can be taken away while the screen is open, so check it on every request. */
    public function hydrate(): void
    {
        if ($this->selectedBusiness) {
            $this->authorizeBusiness($this->selectedBusiness);
        }
    }

    public function updatedSelectedBusiness()
    {
        abort_unless(is_string($this->selectedBusiness) && array_key_exists($this->selectedBusiness, $this->ownerBusinesses), 403);

        $this->maxDiscount = null;
        $this->loadData();
        $this->clearCart();
        $this->saleDate = '';
    }

    public function updatedSaleDate(): void
    {
        if ($this->saleDate === today()->toDateString()) {
            $this->saleDate = '';
        }
    }

    public function backdateSale(): void
    {
        $this->saleDate = today()->subDay()->toDateString();
    }

    public function useToday(): void
    {
        $this->saleDate = '';
    }

    /**
     * When the sale happened, or null when the chosen date is not a real past day.
     * Past days are saved at noon, so they stay on the same day in the business's timezone.
     */
    private function saleMoment(): ?Carbon
    {
        if (blank($this->saleDate)) {
            return now();
        }

        $valid = Validator::make(['date' => $this->saleDate], [
            'date' => ['bail', 'string', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
        ])->passes();

        if (! $valid) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $this->saleDate);

        return $date->isToday() ? now() : $date->setTime(12, 0);
    }

    public function updatedSearch()
    {
        $this->loadItems();
    }

    public function updatedSelectedCategory()
    {
        $this->loadItems();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->selectedCategory = '';
        $this->loadItems();
    }

    public function loadData()
    {
        if (!$this->selectedBusiness) return;

        $this->isPharmacy = (bool) Business::find($this->selectedBusiness)?->isPharmacy();
        $this->loadItems();
        $this->loadCategories();
        $this->loadStaffs();
        $this->loadPaymentMethods();
    }

    public function loadItems()
    {
        if (!$this->selectedBusiness) {
            $this->availableItems = [];
            return;
        }

        $this->availableItems = items::where('business_id', $this->selectedBusiness)
            ->where('status', 'active')
            ->when($this->selectedCategory, fn($q) => $q->where('category_id', $this->selectedCategory))
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                ->when($this->isPharmacy, fn ($q) => $q->orWhereHas('batches', fn ($batch) => $batch->sellable()
                    ->where('batch_no', 'like', ItemBatch::normalizeNumber($this->search).'%')))))
            ->orderBy('name')
            ->with('unit:id,name,symbol,allow_decimal')
            ->get([
                'id',
                'unit_id',
                'name',
                'selling_price',
                'type',
                'require_plate_number',
                'commission',
                'commission_type',
                'image',
                'product_stock',
                'track_batch',
            ])
            ->toArray();
    }

    public function loadCategories()
    {
        $this->availableCategories = category::where('business_id', $this->selectedBusiness)
            ->where('status', 'active')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    /**
     * Customers matching the search box (name or phone), with what each still owes.
     *
     * @return \Illuminate\Support\Collection<int, array{id: string, name: string, phone: ?string, balance: float, invoices: int}>
     */
    #[Computed]
    public function customerResults(): \Illuminate\Support\Collection
    {
        $term = trim($this->customerSearch);

        if ($term === '' || ! $this->selectedBusiness) {
            return collect();
        }

        $customers = customers::where('business_id', $this->selectedBusiness)
            ->where('status', 'active')
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            })
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'phone']);

        $balances = $this->customerBalances($customers->pluck('id')->all());

        return $customers->map(fn ($customer) => [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            ...($balances[$customer->id] ?? ['balance' => 0.0, 'invoices' => 0]),
        ]);
    }

    /**
     * The selected customer with their pending balance, or null for a walk-in sale.
     *
     * @return array{id: string, name: string, phone: ?string, balance: float, invoices: int}|null
     */
    #[Computed]
    public function selectedCustomer(): ?array
    {
        if (! $this->customer_id) {
            return null;
        }

        $customer = customers::where('business_id', $this->selectedBusiness)->find($this->customer_id, ['id', 'name', 'phone']);

        if (! $customer) {
            return null;
        }

        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            ...($this->customerBalances([$customer->id])[$customer->id] ?? ['balance' => 0.0, 'invoices' => 0]),
        ];
    }

    /**
     * Outstanding amount (total minus payments) on each customer's unpaid and partly paid sales.
     *
     * @param  array<int, string>  $customerIds
     * @return array<string, array{balance: float, invoices: int}>
     */
    private function customerBalances(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        return sales::whereIn('customer_id', $customerIds)
            ->where('business_id', $this->selectedBusiness)
            ->where('sale_status', '!=', 'canceled')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->withSum('payments', 'amount')
            ->get(['id', 'customer_id', 'total_amount'])
            ->groupBy('customer_id')
            ->map(function ($customerSales) {
                $outstanding = $customerSales->map(fn ($sale) => max(0, (float) $sale->total_amount - (float) $sale->payments_sum_amount));

                return [
                    'balance' => round($outstanding->sum(), 2),
                    'invoices' => $outstanding->filter(fn ($amount) => $amount > 0)->count(),
                ];
            })
            ->all();
    }

    public function selectCustomer(string $customerId): void
    {
        $exists = customers::where('business_id', $this->selectedBusiness)->whereKey($customerId)->exists();

        if (! $exists) {
            session()->flash('error', __('Customer not found.'));
            return;
        }

        $this->customer_id = $customerId;
        $this->customerSearch = '';
    }

    /**
     * Enter in the search box picks the first match.
     */
    public function selectFirstCustomer(): void
    {
        $first = $this->customerResults->first();

        if ($first) {
            $this->selectCustomer($first['id']);
        }
    }

    public function clearCustomer(): void
    {
        $this->customer_id = '';
        $this->customerSearch = '';
    }

    public function loadStaffs()
    {
        $userStaff = $this->resolveLoggedInStaff();

        $this->availableStaffs = staffs::where('business_id', $this->selectedBusiness)
            ->where('status', 'active')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        $this->defaultStaffId = $userStaff && $userStaff->status === 'active' ? $userStaff->id : '';
        $this->selectedStaff = $this->defaultStaffId ?: (string) (array_key_first($this->availableStaffs) ?? '');
    }

    /**
     * Find the logged-in user's staff record for the selected business, creating one when missing.
     * An existing inactive record is returned as-is so a disabled staff member is not re-enabled.
     */
    private function resolveLoggedInStaff(): ?staffs
    {
        $user = Auth::user();

        $existing = staffs::where('business_id', $this->selectedBusiness)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        return staffs::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? '',
            'position' => ucfirst((string) $user->role),
            'status' => 'active',
            'business_id' => $this->selectedBusiness,
        ]);
    }

    public function loadPaymentMethods()
    {
        $this->availablePaymentMethods = payment_method::where('business_id', $this->selectedBusiness)
            ->where('status', 'active')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    // Cart management
    public function addToCart($itemId)
    {
        $item = collect($this->availableItems)->firstWhere('id', $itemId);
        if (!$item) return;

        // Check if item requires plate number
        if ($item['require_plate_number'] === 'yes') {
            $this->currentItemForPlate = $item;
            $this->showPlateModal = true;
            return;
        }

        $this->addItemToCart($item, null, $this->searchedBatch($item));
    }

    public function addItemWithPlate()
    {
        if (!$this->currentItemForPlate || !$this->plateNumber) {
            session()->flash('error', __('Please enter plate number.'));
            return;
        }

        $this->addItemToCart($this->currentItemForPlate, $this->plateNumber);
        $this->plateNumber = '';
        $this->currentItemForPlate = null;
        $this->showPlateModal = false;
    }

    public function closePlateModal()
    {
        $this->showPlateModal = false;
        $this->plateNumber = '';
        $this->currentItemForPlate = null;
    }

    private function addItemToCart($item, $plateNumber = null, ?string $batchId = null)
    {
        $cartKey = $item['id'] . ($plateNumber ? '-' . $plateNumber : '');
        $quantity = 1;

        if ($item['track_batch'] ?? false) {
            $batchId ??= $this->cart[$cartKey]['batch_id'] ?? null;

            // The last half litre can still be sold when the unit allows parts
            $left = (float) $this->batchChoices($item['id'], $batchId)->sum('quantity');
            if (! isset($this->cart[$cartKey]) && $left > 0 && ($item['unit']['allow_decimal'] ?? false)) {
                $quantity = min(1, $left);
            }

            if (! $this->batchesCover($item['id'], $item['name'], ($this->cart[$cartKey]['quantity'] ?? 0) + $quantity, $batchId)) {
                return;
            }
        }

        // Check if item already in cart
        if (isset($this->cart[$cartKey])) {
            $this->cart[$cartKey]['quantity'] = round($this->cart[$cartKey]['quantity'] + 1, 3);
        } else {
            $this->cart[$cartKey] = [
                'id' => $item['id'],
                'name' => $item['name'],
                'price' => (float) $item['selling_price'],
                'list_price' => (float) $item['selling_price'],
                'quantity' => $quantity,
                'sold_in_parts' => (bool) ($item['unit']['allow_decimal'] ?? false),
                'unit' => ($item['unit']['symbol'] ?? '') ?: ($item['unit']['name'] ?? ''),
                'type' => $item['type'],
                'plate_number' => $plateNumber,
                'commission' => $item['commission'] ?? 0,
                'commission_type' => $item['commission_type'] ?? 'fixed',
                'require_plate_number' => $item['require_plate_number'],
                'track_batch' => (bool) ($item['track_batch'] ?? false),
            ];
        }

        if ($item['track_batch'] ?? false) {
            $this->cart[$cartKey]['batch_id'] = $batchId;
        }

        $this->calculateTotals();
    }

    /**
     * Unexpired batches of the batch-tracked items on screen and in the cart, in the order they will be dispensed.
     *
     * @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, ItemBatch>>
     */
    #[Computed]
    public function sellableBatches(): \Illuminate\Support\Collection
    {
        $tracked = collect($this->availableItems)->concat($this->cart)->where('track_batch', true)->pluck('id')->unique();

        return $tracked->isEmpty() ? collect() : ItemBatch::sellable()
            ->where('business_id', $this->selectedBusiness)
            ->whereIn('item_id', $tracked)
            ->dispensingOrder(BatchStock::methodFor($this->selectedBusiness))
            ->get()
            ->groupBy('item_id');
    }

    /**
     * The batches a cart line will be dispensed from, as they stand now.
     *
     * @return array<int, array{batch: ItemBatch, quantity: float}>
     */
    public function batchPlan(array $line): array
    {
        return BatchStock::allocate($this->batchChoices($line['id'], $line['batch_id'] ?? null), (float) $line['quantity']);
    }

    private function batchChoices(string $itemId, ?string $batchId): \Illuminate\Support\Collection
    {
        return $this->sellableBatches->get($itemId, collect())->when($batchId, fn ($batches) => $batches->where('id', $batchId));
    }

    /** Says why and returns false when there is not enough unexpired stock (in the chosen batch). */
    private function batchesCover(string $itemId, string $name, float $quantity, ?string $batchId): bool
    {
        $available = round((float) $this->batchChoices($itemId, $batchId)->sum('quantity'), 3);

        if ($quantity <= $available) {
            return true;
        }

        session()->flash('error', $available > 0
            ? __('Only :quantity of :item can be dispensed from unexpired stock.', ['quantity' => $available, 'item' => $name])
            : __(':item has no unexpired stock to dispense.', ['item' => $name]));

        return false;
    }

    /** The batch whose number was typed in the search box, so tapping the item dispenses that batch. */
    private function searchedBatch(array $item): ?string
    {
        $number = ItemBatch::normalizeNumber($this->search);

        return $this->isPharmacy && $number !== '' && ($item['track_batch'] ?? false)
            ? $this->sellableBatches->get($item['id'], collect())->firstWhere('batch_no', $number)?->id
            : null;
    }

    /** Dispense a line from one batch; an empty choice goes back to the automatic order. */
    public function selectBatch(string $cartKey, ?string $batchId): void
    {
        $line = $this->cart[$cartKey] ?? null;

        if (! $line || ! ($line['track_batch'] ?? false)) {
            return;
        }

        $batchId = $batchId ?: null;
        $left = (float) $this->batchChoices($line['id'], $batchId)->sum('quantity');

        if ($left <= 0) {
            session()->flash('error', __('This batch can no longer be dispensed.'));

            return;
        }

        $this->cart[$cartKey]['batch_id'] = $batchId;

        if ($line['quantity'] > $left) {
            $this->cart[$cartKey]['quantity'] = $left;
            session()->flash('error', __('Quantity lowered to :quantity, all that is left of this batch.', ['quantity' => $left]));
        }

        $this->calculateTotals();
    }

    /**
     * Set how much of a line is sold: whole numbers, or parts (0.25) when the item's unit allows it.
     * Returns the quantity now in the cart, so a refused one can be put back in the box.
     */
    public function updateQuantity($cartKey, $quantity)
    {
        if (! isset($this->cart[$cartKey])) {
            return null;
        }

        $line = $this->cart[$cartKey];

        if (filled($quantity) && (! is_numeric($quantity) || (float) $quantity > 999999999)) {
            session()->flash('error', __('Enter a valid quantity.'));

            return $line['quantity'];
        }

        $quantity = round((float) $quantity, 3); // stock is kept to 3 decimals

        if ($quantity <= 0) {
            $this->removeFromCart($cartKey);

            return null;
        }

        if (! ($line['sold_in_parts'] ?? false) && floor($quantity) !== $quantity) {
            session()->flash('error', __(':item is sold in whole numbers only.', ['item' => $line['name']]));

            return $line['quantity'];
        }

        if (($line['track_batch'] ?? false) && ! $this->batchesCover($line['id'], $line['name'], $quantity, $line['batch_id'] ?? null)) {
            return $line['quantity'];
        }

        $this->cart[$cartKey]['quantity'] = $quantity;
        $this->calculateTotals();

        return $quantity;
    }

    public function incrementQuantity($cartKey)
    {
        if (isset($this->cart[$cartKey])) {
            $this->updateQuantity($cartKey, $this->cart[$cartKey]['quantity'] + 1);
        }
    }

    public function decrementQuantity($cartKey)
    {
        if (isset($this->cart[$cartKey])) {
            if ($this->cart[$cartKey]['quantity'] > 1) {
                $this->cart[$cartKey]['quantity'] = round($this->cart[$cartKey]['quantity'] - 1, 3);
            } else {
                unset($this->cart[$cartKey]);
            }
            $this->calculateTotals();
        }
    }

    public function removeFromCart($cartKey)
    {
        if (isset($this->cart[$cartKey])) {
            unset($this->cart[$cartKey]);
            $this->calculateTotals();
        }
    }

    public function clearCart()
    {
        $this->cart = [];
        $this->cancelPrice();
        $this->calculateTotals();
        $this->customer_id = '';
        $this->customerSearch = '';
        $this->selectedStaff = $this->defaultStaffId ?: (string) (array_key_first($this->availableStaffs) ?? '');
    }

    private function calculateTotals()
    {
        $subtotal = $priceCuts = 0.0;
        $itemsCount = 0;

        foreach ($this->cart as $item) {
            $subtotal += $this->fullPrice($item) * $item['quantity'];
            $priceCuts += ($this->fullPrice($item) - $item['price']) * $item['quantity'];
            $itemsCount += ($item['sold_in_parts'] ?? false) ? 1 : $item['quantity']; // 0.25 kg of sugar is one item
        }

        if ($this->cart === []) {
            $this->resetDiscount(); // never carry a discount over to the next customer
        }

        $value = is_numeric($this->discountValue) ? max(0, (float) $this->discountValue) : 0.0;
        $asked = $this->discountType === 'percent' ? round(($subtotal - $priceCuts) * $value / 100) : round($value, 2);
        $allowed = max(0, min($subtotal - $priceCuts, $subtotal * $this->maxDiscountPercent() / 100 - $priceCuts));

        $this->cartDiscount = min($asked, round($allowed, 2));
        $this->discountLimited = $asked > $this->cartDiscount;
        $this->cartSubtotal = $subtotal;
        $this->cartTotal = round($subtotal - $priceCuts - $this->cartDiscount, 2);
        $this->cartItemsCount = $itemsCount;
    }

    /** Price before any cut: the item's own price, or the charged one when it was raised. */
    private function fullPrice(array $line): float
    {
        return max((float) $line['list_price'], (float) $line['price']);
    }

    /** Biggest discount the business settings allow, in percent. 0 when discounts are switched off. */
    public function maxDiscountPercent(): float
    {
        return $this->maxDiscount ??= $this->loadMaxDiscount();
    }

    private function loadMaxDiscount(): float
    {
        $settings = CarwashSetting::where('business_id', $this->selectedBusiness)->first(['allow_discount', 'pos_enable_discount', 'max_discount_percent']);

        if (($settings?->allow_discount ?? true) === false || ($settings?->pos_enable_discount ?? true) === false) {
            return 0.0;
        }

        return min(100, max(0, (float) ($settings?->max_discount_percent ?? 100)));
    }

    public function editPrice(string $cartKey): void
    {
        if (isset($this->cart[$cartKey])) {
            $this->resetValidation('newPrice');
            $this->editingPrice = $cartKey;
            $this->showDiscount = false; // leave room for the price; the discount itself stays
            $this->newPrice = (string) ((float) $this->cart[$cartKey]['price']);
        }
    }

    public function cancelPrice(): void
    {
        $this->editingPrice = '';
        $this->newPrice = '';
        $this->resetValidation('newPrice');
    }

    /** Charge another price for this line, on this sale only. */
    public function savePrice(): void
    {
        if (! isset($this->cart[$this->editingPrice])) {
            $this->cancelPrice();

            return;
        }

        $listPrice = (float) $this->cart[$this->editingPrice]['list_price'];
        $lowest = round($listPrice * (1 - $this->maxDiscountPercent() / 100), 2);

        $this->validate(['newPrice' => ['required', 'numeric', 'min:'.$lowest, 'max:999999999']], [
            'newPrice.required' => __('Enter a price.'),
            'newPrice.numeric' => __('Enter a price.'),
            'newPrice.min' => __('The lowest price allowed is TZS :price.', ['price' => number_format($lowest, 0)]),
            'newPrice.max' => __('This price is too high.'),
        ]);

        $this->cart[$this->editingPrice]['price'] = round((float) $this->newPrice, 2);
        $this->cancelPrice();
        $this->calculateTotals();
    }

    public function resetPrice(string $cartKey): void
    {
        if (isset($this->cart[$cartKey])) {
            $this->cart[$cartKey]['price'] = $this->cart[$cartKey]['list_price'];
            $this->cancelPrice();
            $this->calculateTotals();
        }
    }

    public function updatedDiscountValue(): void
    {
        $this->calculateTotals();
    }

    /** 500 shillings must not turn into 500 percent. */
    public function updatedDiscountType(): void
    {
        $this->discountValue = '';
        $this->calculateTotals();
    }

    public function removeDiscount(): void
    {
        $this->resetDiscount();
        $this->calculateTotals();
    }

    private function resetDiscount(): void
    {
        $this->showDiscount = false;
        $this->discountType = 'amount';
        $this->discountValue = '';
    }

    /**
     * What to store for each cart line. Reports read discounts from the lines, so a discount
     * on the whole sale is shared between them by value; the shares add up to it exactly.
     *
     * @return array<string, array{price: float, discount: float}>
     */
    private function pricedLines(): array
    {
        $net = collect($this->cart)->sum(fn ($line) => $line['price'] * $line['quantity']);
        $netSoFar = $sharedSoFar = 0.0;
        $lines = [];

        foreach ($this->cart as $key => $line) {
            $netSoFar += $line['price'] * $line['quantity'];
            $shared = $net > 0 ? round($this->cartDiscount * $netSoFar / $net, 2) : 0.0;

            $lines[$key] = [
                'price' => $this->fullPrice($line),
                'discount' => round(($this->fullPrice($line) - $line['price']) * $line['quantity'] + $shared - $sharedSoFar, 2),
            ];
            $sharedSoFar = $shared;
        }

        return $lines;
    }

    // Customer management
    public function openCustomerModal()
    {
        $this->resetCustomerForm();

        // Carry over what was typed in the customer search: digits become the phone, anything else the name
        $typed = trim($this->customerSearch);
        if ($typed !== '') {
            preg_match('/^[\d\s+()-]+$/', $typed) ? $this->newCustomerPhone = $typed : $this->newCustomerName = $typed;
        }

        $this->showCustomerModal = true;
    }

    public function closeCustomerModal()
    {
        $this->showCustomerModal = false;
        $this->resetCustomerForm();
    }

    public function resetCustomerForm()
    {
        $this->newCustomerName = '';
        $this->newCustomerPhone = '';
        $this->newCustomerEmail = '';
    }

    public function saveCustomer()
    {
        $this->validate([
            'newCustomerName' => 'required|min:2',
            'newCustomerPhone' => 'required|min:10',
            'newCustomerEmail' => 'nullable|email',
        ]);

        try {
            $customer = customers::create([
                'name' => $this->newCustomerName,
                'phone' => $this->newCustomerPhone,
                'email' => $this->newCustomerEmail ?: null,
                'business_id' => $this->selectedBusiness,
                'user_id' => Auth::id(),
                'status' => 'active',
            ]);

            $this->customer_id = $customer->id;
            $this->customerSearch = '';
            $this->closeCustomerModal();
            session()->flash('message', __('Customer added successfully.'));
        } catch (\Exception $e) {
            report($e);
            session()->flash('error', __('Error adding customer.'));
        }
    }

    // Payment processing
    public function quickCashOut()
    {
        if (empty($this->cart)) {
            session()->flash('error', __('Cart is empty.'));
            return;
        }

        // Get default cash payment method
        $defaultMethodId = '';
        foreach ($this->availablePaymentMethods as $id => $name) {
            if (stripos($name, 'cash') !== false) {
                $defaultMethodId = $id;
                break;
            }
        }

        // Fallback to first available method if cash not found
        if (!$defaultMethodId && !empty($this->availablePaymentMethods)) {
            $defaultMethodId = array_key_first($this->availablePaymentMethods);
        }

        if (!$defaultMethodId) {
            session()->flash('error', __('No payment method available.'));
            return;
        }

        // Set up payment for full amount with cash
        $this->paymentType = 'cash';
        $this->paymentRows = [
            [
                'amount' => $this->cartTotal,
                'payment_method_id' => $defaultMethodId,
                'note' => '',
            ]
        ];
        $this->sellNote = '';
        $this->staffNote = '';

        // Process the sale directly
        $this->processSale();
    }

    public function openPaymentModal($type = 'cash')
    {
        if (empty($this->cart)) {
            session()->flash('error', __('Cart is empty.'));
            return;
        }

        $this->paymentType = $type;
        $this->showPaymentModal = true;
        $this->sellNote = '';
        $this->staffNote = '';

        // Get default payment method based on type
        $defaultMethodId = '';
        if ($type === 'cash') {
            foreach ($this->availablePaymentMethods as $id => $name) {
                if (stripos($name, 'cash') !== false) {
                    $defaultMethodId = $id;
                    break;
                }
            }
        } elseif ($type === 'card') {
            foreach ($this->availablePaymentMethods as $id => $name) {
                if (stripos($name, 'card') !== false) {
                    $defaultMethodId = $id;
                    break;
                }
            }
        }

        // Fallback to first available method
        if (!$defaultMethodId && !empty($this->availablePaymentMethods)) {
            $defaultMethodId = array_key_first($this->availablePaymentMethods);
        }

        // Initialize payment rows
        $this->paymentRows = [
            [
                'amount' => $this->cartTotal,
                'payment_method_id' => $defaultMethodId,
                'note' => '',
            ]
        ];

        // Legacy support
        $this->paymentAmount = $this->cartTotal;
        $this->paymentMethodId = $defaultMethodId;
    }

    public function closePaymentModal()
    {
        $this->showPaymentModal = false;
        $this->paymentRows = [];
        $this->sellNote = '';
        $this->staffNote = '';
        $this->paymentAmount = 0;
        $this->paymentMethodId = '';
        $this->paymentNote = '';
    }

    // Multiple Payment Row Management
    public function addPaymentRow()
    {
        $defaultMethodId = !empty($this->availablePaymentMethods)
            ? array_key_first($this->availablePaymentMethods)
            : '';
        $this->paymentRows[] = [
            'amount' => 0,
            'payment_method_id' => $defaultMethodId,
            'note' => '',
        ];
    }

    public function removePaymentRow($index)
    {
        if (count($this->paymentRows) > 1) {
            unset($this->paymentRows[$index]);
            $this->paymentRows = array_values($this->paymentRows);
        }
    }

    public function getTotalPayingProperty()
    {
        return collect($this->paymentRows)->sum('amount');
    }

    public function getChangeReturnProperty()
    {
        $totalPaying = $this->totalPaying;
        return $totalPaying > $this->cartTotal ? $totalPaying - $this->cartTotal : 0;
    }

    public function getBalanceDueProperty()
    {
        $totalPaying = $this->totalPaying;
        return $this->cartTotal > $totalPaying ? $this->cartTotal - $totalPaying : 0;
    }

    public function processSale()
    {
        if (empty($this->cart)) {
            session()->flash('error', __('Cart is empty.'));
            return;
        }

        if (! array_key_exists($this->selectedStaff, $this->availableStaffs)) {
            session()->flash('error', __('Please select who is serving this sale.'));
            return;
        }

        if ($this->paymentType === 'credit' && ! $this->selectedCustomer) {
            session()->flash('error', __('Select a customer for a credit sale, so the balance is recorded against them.'));
            return;
        }

        $saleMoment = $this->saleMoment();

        if (! $saleMoment) {
            session()->flash('error', __('Choose a valid sale date. It cannot be in the future.'));
            return;
        }

        // Settings may have changed since the cart was filled
        $this->calculateTotals();

        if ($this->paymentType !== 'credit') {
            foreach ($this->paymentRows as $row) {
                if ((float) ($row['amount'] ?? 0) > 0 && ! array_key_exists($row['payment_method_id'] ?? '', $this->availablePaymentMethods)) {
                    session()->flash('error', __('Please select a valid payment method.'));
                    return;
                }
            }
        }

        // Validate payment rows (a sale discounted to zero has nothing to pay)
        if ($this->paymentType !== 'credit' && $this->cartTotal > 0) {
            $hasValidPayment = false;
            foreach ($this->paymentRows as $row) {
                if (!empty($row['payment_method_id']) && (float)$row['amount'] > 0) {
                    $hasValidPayment = true;
                    break;
                }
            }
            if (!$hasValidPayment) {
                session()->flash('error', __('Please add at least one valid payment.'));
                return;
            }
        }

        DB::beginTransaction();
        try {
            $batchStock = app(BatchStock::class);
            $batchStock->lock(array_column($this->cart, 'id'));

            // Calculate payment status
            $totalPaying = $this->totalPaying;
            $balanceDue = $this->balanceDue;

            $paymentStatus = 'paid';
            if ($this->paymentType === 'credit' && $this->cartTotal > 0) {
                $paymentStatus = 'unpaid';
            } elseif ($balanceDue > 0) {
                $paymentStatus = 'partial';
            }

            // Combine notes
            $combinedNotes = '';
            if ($this->sellNote) {
                $combinedNotes .= 'Sale Note: ' . $this->sellNote;
            }
            if ($this->staffNote) {
                $combinedNotes .= ($combinedNotes ? ' | ' : '') . 'Staff Note: ' . $this->staffNote;
            }

            $lines = $this->pricedLines();

            // Create sale
            $sale = sales::create([
                'business_id' => $this->selectedBusiness,
                'sale_status' => 'completed',
                'sale_type' => 'in-store',
                'sale_date' => $saleMoment,
                'payment_date' => $saleMoment,
                'payment_type' => $this->paymentType === 'credit' ? 'credit' : 'cash',
                'customer_id' => $this->selectedCustomer['id'] ?? null,
                'user_id' => Auth::id(),
                'subtotal' => $this->cartSubtotal,
                'discount_amount' => round(array_sum(array_column($lines, 'discount')), 2),
                'total_amount' => $this->cartTotal,
                'payment_status' => $paymentStatus,
                'notes' => $combinedNotes ?: null,
            ]);

            // Create sale items
            foreach ($this->cart as $cartKey => $cartItem) {
                $saleItem = sales_item::create([
                    'sale_id' => $sale->id,
                    'item_id' => $cartItem['id'],
                    'staff_id' => $this->selectedStaff ?: null,
                    'date' => $saleMoment,
                    'plate_number' => $cartItem['plate_number'] ?? null,
                    'discount' => $lines[$cartKey]['discount'],
                    'commission' => $cartItem['commission'] ?? 0,
                    'price' => $lines[$cartKey]['price'],
                    'quantity' => $cartItem['quantity'],
                ]);

                // Update stock for products
                $item = items::find($cartItem['id']);
                if ($item && $item->type === 'product' && $item->product_stock === 'yes') {
                    if ($item->track_batch) {
                        $batchStock->dispense($saleItem, $item, (float) $cartItem['quantity'], $cartItem['batch_id'] ?? null);
                    } else {
                        $this->updateItemBalance($cartItem['id'], -$cartItem['quantity'], 'sale');
                    }
                }
            }

            // Create payment records for each payment row (if not credit)
            if ($this->paymentType !== 'credit') {
                foreach ($this->paymentRows as $paymentRow) {
                    $amount = (float) ($paymentRow['amount'] ?? 0);
                    $methodId = $paymentRow['payment_method_id'] ?? '';

                    if ($amount > 0 && $methodId) {
                        sales_payments::create([
                            'sale_id' => $sale->id,
                            'user_id' => Auth::id(),
                            'amount' => $amount,
                            'payment_date' => $saleMoment,
                            'payment_method_id' => $methodId,
                            'notes' => $paymentRow['note'] ?? null,
                        ]);
                    }
                }
            }

            DB::commit();
            unset($this->sellableBatches);

            app(SaleSmsNotifier::class)->saleCompleted($sale);

            // Load sale data for receipt
            $this->showReceipt($sale->id);

            $this->closePaymentModal();
            $this->clearCart();

            $statusMsg = $paymentStatus === 'partial' ? ' (Partial Payment)' : '';
            session()->flash('message', __('Sale completed successfully!:status_msg Invoice: :invoice_number', ['status_msg' => $statusMsg, 'invoice_number' => $sale->invoice_number]));
        } catch (StockException $e) {
            DB::rollBack();
            unset($this->sellableBatches); // someone else sold it first: show what is really left
            session()->flash('error', $e->getMessage());
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            $errorMessage = $this->getCustomErrorMessage($e);
            session()->flash('error', $errorMessage);
            report($e);
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __('An error occurred while processing the sale: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    private function getCustomErrorMessage(\Illuminate\Database\QueryException $e): string
    {
        // Only the database's own words: the full message also holds the query, which names every column
        $message = $e->getPrevious()?->getMessage() ?? '';

        // Check for common database errors and return user-friendly messages
        if (str_contains($message, 'customer_id')) {
            return __('Please select a customer or ensure customer data is valid.');
        }
        if (str_contains($message, 'staff_id')) {
            return __('Please select a valid staff member.');
        }
        if (str_contains($message, 'item_id')) {
            return __('One or more items in your cart are invalid. Please refresh and try again.');
        }
        if (str_contains($message, 'payment_method_id')) {
            return __('Please select a valid payment method.');
        }
        if (str_contains($message, 'business_id')) {
            return __('Please select a business first.');
        }
        if (str_contains($message, 'Duplicate entry')) {
            return __('This transaction appears to be a duplicate. Please refresh the page.');
        }
        if (str_contains($message, 'cannot be null')) {
            return __('Please fill in all required fields.');
        }

        return __('An error occurred while processing the sale. Please check your inputs and try again.');
    }

    private function updateItemBalance($itemId, $quantity, $transactionType)
    {
        $lastBalance = item_balance::where('item_id', $itemId)
            ->where('business_id', $this->selectedBusiness)
            ->newest()
            ->first();

        $previousBalance = $lastBalance ? $lastBalance->current_balance : 0;
        $newBalance = $previousBalance + $quantity;

        item_balance::create([
            'item_id' => $itemId,
            'user_id' => Auth::id(),
            'business_id' => $this->selectedBusiness,
            'previous_balance' => $previousBalance,
            'current_balance' => $newBalance,
            'quantity_changed' => abs($quantity),
            'stock_type' => $quantity >= 0 ? 'in' : 'out',
            'stransaction_type' => $transactionType,
            'invoice_number' => item_balance::generateInvoiceNumber(),
        ]);
    }

    // Recent sales
    public function openRecentModal()
    {
        $this->recentSales = sales::where('business_id', $this->selectedBusiness)
            ->with(['customer:id,name,phone', 'user:id,name'])
            ->latest()
            ->take(10)
            ->get(['id', 'sale_date', 'total_amount', 'payment_status', 'customer_id', 'user_id'])
            ->toArray();

        $this->showRecentModal = true;
    }

    public function closeRecentModal()
    {
        $this->showRecentModal = false;
        $this->recentSales = [];
    }

    // Receipt methods
    public function showReceipt($saleId)
    {
        $sale = sales::with(['customer', 'user', 'items.item.unit', 'items.dispensed.batch', 'payments.paymentMethod', 'business.settings'])
            ->where('business_id', $this->selectedBusiness)
            ->find($saleId);

        if (!$sale) return;

        $this->lastSale = $sale->toArray();
        $this->lastSaleItems = $sale->items->toArray();
        $this->lastSalePayments = $sale->payments->toArray();
        $this->businessInfo = $sale->business ? $sale->business->toArray() : null;
        $this->businessSettings = $sale->business && $sale->business->settings ? $sale->business->settings->toArray() : null;
        $this->showReceiptModal = true;
    }

    public function closeReceiptModal()
    {
        $this->showReceiptModal = false;
        $this->lastSale = null;
        $this->lastSaleItems = [];
        $this->lastSalePayments = [];
        $this->businessInfo = null;
        $this->businessSettings = null;
    }

    public function printReceipt()
    {
        $this->dispatch('printReceipt');
    }

    // Barcode Scanner Methods
    public function openScanner()
    {
        $this->showScannerModal = true;
        $this->scannerActive = true;
        $this->dispatch('start-scanner');
    }

    public function closeScanner()
    {
        $this->showScannerModal = false;
        $this->scannerActive = false;
        $this->dispatch('stop-scanner');
    }

    #[On('barcode-scanned')]
    public function handleBarcodeScanned($code)
    {
        if (!$this->selectedBusiness || !$code) {
            return;
        }

        // Search for item by barcode
        $item = items::where('business_id', $this->selectedBusiness)
            ->where('status', 'active')
            ->where('barcode', $code)
            ->with('unit:id,name,symbol,allow_decimal')
            ->first([
                'id',
                'unit_id',
                'name',
                'selling_price',
                'type',
                'require_plate_number',
                'commission',
                'commission_type',
                'image',
                'product_stock',
                'track_batch',
            ]);

        if ($item) {
            // Check if item requires plate number
            if ($item->require_plate_number === 'yes') {
                $this->currentItemForPlate = $item->toArray();
                $this->showPlateModal = true;
                $this->closeScanner();
            } else {
                // Check if item already in cart to show appropriate message
                $cartKey = $item->id;
                $isExisting = isset($this->cart[$cartKey]);

                $this->addItemToCart($item->toArray());

                if ($isExisting) {
                    $quantity = $this->cart[$cartKey]['quantity'];
                    session()->flash('message', __('Item quantity updated: :item (Qty: :quantity)', ['item' => $item->name, 'quantity' => $quantity]));
                } else {
                    session()->flash('message', __('Item added: :item', ['item' => $item->name]));
                }

                // Close scanner after successful scan
                $this->closeScanner();
            }
        } else {
            session()->flash('error', __('Item not found with barcode: :code', ['code' => $code]));
            // Don't close scanner on error so user can try again
        }
    }

    public function render()
    {
        return view('livewire.owner.sales.posscreen');
    }
}
