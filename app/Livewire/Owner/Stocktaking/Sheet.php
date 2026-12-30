<?php

namespace App\Livewire\Owner\Stocktaking;

use App\Models\item_balance;
use App\Models\ItemBatch;
use App\Models\items;
use App\Models\Stock;
use App\Models\StockItem;
use App\Services\Stock\BatchStock;
use App\Services\Stock\StockException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app-owner')]
class Sheet extends Component
{
    #[Locked]
    public ?string $stockId = null;

    #[Url(as: 'business')]
    public $business_id = '';

    public $ownerBusinesses = [];

    public $search = '';

    public $sortDirection = 'asc';

    /** @var array<string, string|null> item_id => counted quantity; for an item with batches: what was found without a batch */
    public $counts = [];

    /** @var array<string, string|null> item_id => new buying price; blank keeps the current one */
    public $prices = [];

    /** @var array<string, string|null> batch id => counted quantity */
    public $batchCounts = [];

    /** @var array<string, string|null> batch id => new buying price */
    public $batchPrices = [];

    /** @var array<string, array<int, array{batch_no?: string, expiry_date?: string, quantity?: string, price?: string}>> item_id => batches found that the system does not have in stock */
    public $newBatches = [];

    public $notes = '';

    #[Locked]
    public bool $isReadOnly = false;

    public ?string $referenceNo = null;

    public function mount(?Stock $stock = null): void
    {
        $this->ownerBusinesses = Auth::user()->assignedBusinesses()->activeOr($stock?->business_id)->orderBy('name')->get();
        $businessIds = $this->ownerBusinesses->pluck('id');

        if ($stock?->exists) {
            abort_unless($businessIds->contains($stock->business_id), 403);

            $this->business_id = $stock->business_id;
            $this->loadStock($stock);

            return;
        }

        if (! $businessIds->contains($this->business_id)) {
            $this->business_id = $businessIds->first() ?? '';
        }

        $this->loadOpenDraft();
    }

    public function updatedBusinessId(): void
    {
        if ($this->isReadOnly || ! $this->ownerBusinesses->pluck('id')->contains($this->business_id)) {
            return;
        }

        $this->reset(['stockId', 'counts', 'prices', 'batchCounts', 'batchPrices', 'newBatches', 'notes', 'referenceNo']);
        $this->loadOpenDraft();
    }

    public function toggleSort(): void
    {
        $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
    }

    /** Staff may only change what an item costs when they may edit items. */
    public function canSetPrice(): bool
    {
        return Auth::user()->can('edit_item');
    }

    public function addBatch(string $itemId): void
    {
        // An item without any batch already shows one empty line
        $rows = $this->newBatches[$itemId] ?? [];
        $showsEmptyLine = $rows === [] && $this->listedBatches([$itemId])->isEmpty();
        $this->newBatches[$itemId] = [...array_values($rows), ...($showsEmptyLine ? [[]] : []), []];
    }

    public function removeBatch(string $itemId, int $index): void
    {
        unset($this->newBatches[$itemId][$index]);
        $this->newBatches[$itemId] = array_values($this->newBatches[$itemId] ?? []);
        $this->resetValidation();
    }

    public function saveDraft(): void
    {
        if (! $this->ensureEditable()) {
            return;
        }

        $this->validateCounts();

        $isNew = $this->stockId === null;
        $stock = DB::transaction(fn () => $this->persistDraft());

        session()->flash('message', __('Draft saved. Item balances will update once the stock count is approved.'));

        if ($isNew) {
            $this->redirectRoute('owner.stocktaking.sheet', ['stock' => $stock->id]);
        }
    }

    public function approve(): void
    {
        if (! $this->ensureEditable()) {
            return;
        }

        $this->validateCounts();

        if ($this->enteredLines()->isEmpty()) {
            session()->flash('error', __('Enter at least one counted quantity before approving.'));

            return;
        }

        try {
            DB::transaction(function () {
                $stock = $this->persistDraft();
                $lines = $stock->items()->get();
                $batches = app(BatchStock::class);
                $batches->lock($lines->pluck('item_id')->all());
                $products = items::whereIn('id', $lines->pluck('item_id'))->get()->keyBy('id');

                // Batches first: they take their part of the stock that had no batch, and what is left is compared after that
                foreach ($lines->sortBy(fn ($line) => $line->batch_no === '') as $line) {
                    $this->post($line, $products[$line->item_id], $stock, $batches);
                }

                $this->updateItemPrices($lines, $products);
                $stock->update(['status' => 'approved', 'approved_by' => Auth::id(), 'approved_at' => now()]);
            });
        } catch (StockException $e) {
            $this->addError('newBatches', $e->getMessage());

            return;
        }

        session()->flash('message', __('Stock count approved and item balances updated.'));
        $this->redirectRoute('owner.stocktaking');
    }

    /** Bring the live balance of one line to what was counted. */
    private function post(StockItem $line, items $item, Stock $stock, BatchStock $batches): void
    {
        $counted = (float) $line->current_balance;
        $ledger = ['movement_reason' => 'closing_count', 'invoice_number' => $stock->reference_no];

        if ($line->batch_no !== '') {
            $result = $batches->count($item, $line->batch_no, $line->expiry_date, $counted, $line->cost_price === null ? null : (float) $line->cost_price, $ledger);
            $line->update(['previous_balance' => $result['previous'], 'variance' => $result['variance']]);

            return;
        }

        $previous = $item->track_batch ? $batches->unassigned($item) : ($this->latestBalances([$item->id])[$item->id] ?? 0.0);
        $variance = round($counted - $previous, 3);
        $line->update(['previous_balance' => $previous, 'variance' => $variance]);

        if ($item->track_batch) {
            $batches->adjust($item, null, $variance, $ledger);
        } elseif ($variance != 0) {
            item_balance::create($ledger + [
                'item_id' => $item->id,
                'user_id' => Auth::id(),
                'business_id' => $stock->business_id,
                'previous_balance' => $previous,
                'current_balance' => $counted,
                'quantity_changed' => $variance,
                'stock_type' => $variance > 0 ? 'in' : 'out',
                'stransaction_type' => 'adjustment',
            ]);
        }
    }

    /** The item gets the new buying price, unless its batches were given different ones: then each batch keeps its own. */
    private function updateItemPrices(Collection $lines, Collection $products): void
    {
        foreach ($lines->whereNotNull('cost_price')->groupBy('item_id') as $itemId => $priced) {
            if ($priced->pluck('cost_price')->unique()->count() === 1) {
                $products[$itemId]->update(['cost_price' => $priced->first()->cost_price]);
            }
        }
    }

    private function loadStock(Stock $stock): void
    {
        $this->stockId = $stock->id;
        $this->referenceNo = $stock->reference_no;
        $this->notes = $stock->notes ?? '';
        $this->isReadOnly = ! $stock->isDraft();

        if ($this->isReadOnly) {
            return; // shown from the saved lines
        }

        $lines = $stock->items()->get();
        $batchIds = ItemBatch::whereIn('item_id', $lines->pluck('item_id'))->get(['id', 'item_id', 'batch_no'])
            ->mapWithKeys(fn ($batch) => [$batch->item_id.'|'.$batch->batch_no => $batch->id]);

        foreach ($lines as $line) {
            $quantity = $this->formatQuantity((float) $line->current_balance);
            $price = $line->cost_price === null ? '' : $this->formatQuantity((float) $line->cost_price);

            if ($line->batch_no === '') {
                $this->counts[$line->item_id] = $quantity;
                $this->prices[$line->item_id] = $price;
            } elseif ($batchId = $batchIds[$line->item_id.'|'.$line->batch_no] ?? null) {
                $this->batchCounts[$batchId] = $quantity;
                $this->batchPrices[$batchId] = $price;
            } else {
                $this->newBatches[$line->item_id][] = ['batch_no' => $line->batch_no, 'expiry_date' => $line->expiry_date?->toDateString(), 'quantity' => $quantity, 'price' => $price];
            }
        }
    }

    private function loadOpenDraft(): void
    {
        if (! $this->business_id) {
            return;
        }

        $draft = Stock::draft()->where('business_id', $this->business_id)->latest()->first();

        if ($draft) {
            $this->loadStock($draft);
        }
    }

    private function ensureEditable(): bool
    {
        if (! $this->ownerBusinesses->pluck('id')->contains($this->business_id)) {
            session()->flash('error', __('Invalid business selected.'));

            return false;
        }

        if ($this->isReadOnly || ($this->stockId && ! Stock::draft()->whereKey($this->stockId)->exists())) {
            session()->flash('error', __('This stock count has already been approved and can no longer be changed.'));

            return false;
        }

        return true;
    }

    private function validateCounts(): void
    {
        $number = ['nullable', 'numeric', 'min:0', 'max:99999999'];
        $this->validate([
            'counts.*' => $number,
            'batchCounts.*' => $number,
            'newBatches.*.*.quantity' => $number,
            'prices.*' => $number,
            'batchPrices.*' => $number,
            'newBatches.*.*.price' => $number,
            'newBatches.*.*.batch_no' => ['nullable', 'string', 'max:60'],
            'newBatches.*.*.expiry_date' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'counts.*.numeric' => __('Counted quantity must be a number.'),
            'counts.*.min' => __('Counted quantity cannot be negative.'),
            'batchCounts.*.numeric' => __('Counted quantity must be a number.'),
            'batchCounts.*.min' => __('Counted quantity cannot be negative.'),
            'newBatches.*.*.quantity.numeric' => __('Counted quantity must be a number.'),
            'newBatches.*.*.quantity.min' => __('Counted quantity cannot be negative.'),
            'prices.*.*' => __('Buying price must be a number that is not negative.'),
            'batchPrices.*.*' => __('Buying price must be a number that is not negative.'),
            'newBatches.*.*.price.*' => __('Buying price must be a number that is not negative.'),
        ]);

        $errors = [...$this->pricesWithoutCount(), ...$this->incompleteBatches()];

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @return array<string, string> */
    private function pricesWithoutCount(): array
    {
        $errors = [];
        foreach (['prices' => 'counts', 'batchPrices' => 'batchCounts'] as $prices => $counts) {
            foreach ($this->canSetPrice() ? $this->{$prices} : [] as $id => $price) {
                if (filled($price) && blank($this->{$counts}[$id] ?? null)) {
                    $errors["{$counts}.{$id}"] = __('Enter the counted quantity together with the buying price.');
                }
            }
        }

        return $errors;
    }

    /** Every new batch needs a number, an expiry date and a quantity, and may not be listed twice. @return array<string, string> */
    private function incompleteBatches(): array
    {
        $errors = [];
        $products = $this->productsQuery()->where('track_batch', true)->whereIn('id', array_keys($this->newBatches))->pluck('name', 'id');
        $known = ItemBatch::whereIn('item_id', $products->keys())->get()->groupBy('item_id');

        foreach ($products as $itemId => $name) {
            $seen = [];
            foreach ($this->newBatches[$itemId] as $index => $row) {
                $batchNo = ItemBatch::normalizeNumber($row['batch_no'] ?? '');
                $expiry = $row['expiry_date'] ?? '';
                $path = "newBatches.{$itemId}.{$index}";

                if (blank($batchNo) && blank($expiry) && blank($row['quantity'] ?? null) && blank($row['price'] ?? null)) {
                    continue;
                }

                $batch = $known->get($itemId)?->firstWhere('batch_no', $batchNo);

                if (blank($batchNo)) {
                    $errors["{$path}.batch_no"] = __(':item: enter the batch number.', ['item' => $name]);
                } elseif (in_array($batchNo, $seen, true) || ($batch && ($batch->quantity > 0 || filled($this->batchCounts[$batch->id] ?? null)))) {
                    $errors["{$path}.batch_no"] = __(':item: batch :batch is already on the list. Count it there.', ['item' => $name, 'batch' => $batchNo]);
                }

                if (blank($expiry)) {
                    $errors["{$path}.expiry_date"] = __(':item: enter the expiry date.', ['item' => $name]);
                } elseif ($batch && $batch->expiry_date->toDateString() !== $expiry) {
                    $errors["{$path}.expiry_date"] = __('Batch :batch of :item is already saved with expiry date :date.', ['batch' => $batchNo, 'item' => $name, 'date' => $batch->expiry_date->format('d/m/Y')]);
                } elseif ($expiry < today()->toDateString()) {
                    $errors["{$path}.expiry_date"] = __(':item: batch :batch has expired. Remove it from the shelf and leave it out of the count.', ['item' => $name, 'batch' => $batchNo]);
                }

                if (! ((float) ($row['quantity'] ?? 0) > 0)) {
                    $errors["{$path}.quantity"] = __(':item: enter how many you counted.', ['item' => $name]);
                }

                $seen[] = $batchNo;
            }
        }

        return $errors;
    }

    /**
     * Everything the user actually filled in, limited to this business's active products.
     *
     * @return Collection<int, array{item_id: string, batch_no: string, expiry_date: ?string, quantity: float, price: ?float}>
     */
    private function enteredLines(): Collection
    {
        $products = $this->productsQuery()->pluck('track_batch', 'id');
        $batches = ItemBatch::whereIn('id', array_keys($this->batchCounts))->where('business_id', $this->business_id)->get()->keyBy('id');
        $line = fn ($itemId, $batchNo, $expiry, $quantity, $price) => [
            'item_id' => $itemId, 'batch_no' => $batchNo, 'expiry_date' => $expiry,
            'quantity' => round((float) $quantity, 3), 'price' => blank($price) ? null : round((float) $price, 2),
        ];

        $lines = collect();
        foreach ($this->counts as $itemId => $quantity) {
            if (filled($quantity) && isset($products[$itemId])) {
                $lines[] = $line($itemId, '', null, $quantity, $this->prices[$itemId] ?? null);
            }
        }
        foreach ($this->batchCounts as $batchId => $quantity) {
            if (filled($quantity) && ($batch = $batches->get($batchId)) && ($products[$batch->item_id] ?? false)) {
                $lines[] = $line($batch->item_id, $batch->batch_no, $batch->expiry_date->toDateString(), $quantity, $this->batchPrices[$batchId] ?? null);
            }
        }
        foreach ($this->newBatches as $itemId => $rows) {
            foreach ($products[$itemId] ?? false ? $rows : [] as $row) {
                if (filled($row['quantity'] ?? null)) {
                    $lines[] = $line($itemId, ItemBatch::normalizeNumber($row['batch_no'] ?? ''), $row['expiry_date'] ?? null, $row['quantity'], $row['price'] ?? null);
                }
            }
        }

        if (! $this->canSetPrice()) {
            // Keep the prices a colleague saved in this draft; anything else sent by the browser does not count
            $saved = $this->stockId ? StockItem::where('stock_id', $this->stockId)->get()->mapWithKeys(fn ($item) => [$item->item_id.'|'.$item->batch_no => $item->cost_price]) : collect();
            $lines = $lines->map(fn ($entry) => ['price' => $saved[$entry['item_id'].'|'.$entry['batch_no']] ?? null] + $entry);
        }

        return $lines;
    }

    /**
     * Create or update the draft and sync its lines with the entered counts.
     */
    private function persistDraft(): Stock
    {
        $stock = $this->stockId
            ? Stock::draft()->whereKey($this->stockId)->lockForUpdate()->firstOrFail()
            : Stock::create([
                'business_id' => $this->business_id,
                'reference_no' => Stock::generateReferenceNo($this->business_id),
                'stock_date' => now()->toDateString(),
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);

        $stock->update(['notes' => $this->notes !== '' ? $this->notes : null]);

        $entered = $this->enteredLines();
        $itemIds = $entered->pluck('item_id')->unique()->all();
        $balances = $this->latestBalances($itemIds);
        $batches = ItemBatch::whereIn('item_id', $itemIds)->get(['item_id', 'batch_no', 'quantity'])->groupBy('item_id');

        $stock->items()->delete();
        foreach ($entered as $line) {
            $ofItem = $batches->get($line['item_id'], collect());
            $previous = $line['batch_no'] === ''
                ? round(($balances[$line['item_id']] ?? 0.0) - $ofItem->sum('quantity'), 3)
                : (float) $ofItem->firstWhere('batch_no', $line['batch_no'])?->quantity;

            $stock->items()->create([
                'item_id' => $line['item_id'],
                'batch_no' => $line['batch_no'],
                'expiry_date' => $line['expiry_date'],
                'previous_balance' => $previous,
                'current_balance' => $line['quantity'],
                'variance' => round($line['quantity'] - $previous, 3),
                'cost_price' => $line['price'],
            ]);
        }

        $this->stockId = $stock->id;
        $this->referenceNo = $stock->reference_no;

        return $stock;
    }

    /**
     * Latest ledger balance per item for the selected business.
     *
     * @param  array<int, string>  $itemIds
     * @return array<string, float>
     */
    private function latestBalances(array $itemIds): array
    {
        if (empty($itemIds)) {
            return [];
        }

        return item_balance::whereIn('item_id', $itemIds)
            ->where('business_id', $this->business_id)
            ->newest()
            ->get(['item_id', 'current_balance', 'created_at'])
            ->unique('item_id')
            ->mapWithKeys(fn ($balance) => [$balance->item_id => (float) $balance->current_balance])
            ->all();
    }

    private function productsQuery()
    {
        return items::query()
            ->active()
            ->products()
            ->where('business_id', $this->business_id);
    }

    private function formatQuantity(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }

    /** Batches in stock, plus finished ones that were counted in this draft. */
    private function listedBatches(array $itemIds): Collection
    {
        return ItemBatch::whereIn('item_id', $itemIds)->where('business_id', $this->business_id)
            ->where(fn ($query) => $query->where('quantity', '>', 0)->orWhereIn('id', array_keys(array_filter($this->batchCounts, 'filled'))))
            ->orderBy('expiry_date')->orderBy('batch_no')
            ->get();
    }

    public function render()
    {
        $stock = $this->stockId ? Stock::with('approvedBy:id,name')->find($this->stockId) : null;
        $savedLines = $this->isReadOnly && $stock ? $stock->items()->orderBy('expiry_date')->orderBy('batch_no')->get()->groupBy('item_id') : collect();
        $search = trim((string) $this->search);

        // An approved count shows what was counted then, also when an item was switched off later
        $products = ($this->isReadOnly ? items::withTrashed()->whereIn('id', $savedLines->keys()) : $this->productsQuery())
            ->with(['category:id,name', 'unit:id,name'])
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('barcode', $search)
                ->orWhereIn('id', $this->isReadOnly
                    ? StockItem::select('item_id')->where('stock_id', $this->stockId)->where('batch_no', 'like', '%'.ItemBatch::normalizeNumber($search).'%')
                    : ItemBatch::select('item_id')->where('business_id', $this->business_id)->where('quantity', '>', 0)->where('batch_no', 'like', '%'.ItemBatch::normalizeNumber($search).'%'))))
            ->orderBy('name', $this->sortDirection === 'desc' ? 'desc' : 'asc')
            ->get(['id', 'name', 'category_id', 'unit_id', 'cost_price', 'track_batch']);

        $balances = $this->isReadOnly ? [] : $this->latestBalances($products->pluck('id')->all());
        $batches = $this->isReadOnly ? collect() : $this->listedBatches($products->where('track_batch', true)->pluck('id')->all())->groupBy('item_id');

        if ($this->isReadOnly) {
            $total = $counted = $savedLines->count();
        } else {
            $total = $this->business_id ? $this->productsQuery()->count() : 0;
            $counted = $this->business_id ? $this->enteredLines()->pluck('item_id')->unique()->count() : 0;
        }

        return view('livewire.owner.stocktaking.sheet', [
            'products' => $products,
            'balances' => $balances,
            'batches' => $batches,
            'savedLines' => $savedLines,
            'hasBatchItems' => $this->isReadOnly ? $savedLines->flatten()->contains(fn ($line) => $line->batch_no !== '') : $products->contains('track_batch', true),
            'showPrice' => $this->canSetPrice(),
            'stock' => $stock,
            'summary' => ['total' => $total, 'counted' => $counted, 'remaining' => max($total - $counted, 0)],
        ]);
    }
}
