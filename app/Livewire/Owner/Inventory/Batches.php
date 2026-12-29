<?php

namespace App\Livewire\Owner\Inventory;

use App\Models\CarwashSetting;
use App\Models\item_balance;
use App\Models\ItemBatch;
use App\Models\items;
use App\Services\Stock\BatchStock;
use App\Services\Stock\StockException;
use App\Traits\HasBusinessAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Stock of batch-tracked items per batch: what expires when, new batches, counts and write-offs. */
#[Layout('components.layouts.app-owner')]
class Batches extends Component
{
    use HasBusinessAccess, WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(as: 'business')]
    public $business_id = '';

    #[Url]
    public $search = '';

    /** '' (in stock), expired, expiring or empty */
    #[Url]
    public $filter = '';

    #[Locked]
    public $businesses = [];

    // Add stock in a batch
    public $showAdd = false;
    public $item_id = '';
    public $batch_no = '';
    public $expiry_date = '';
    public $quantity = '';

    /** Name the batch of stock that is already in the balance, instead of adding new stock. */
    public $already_counted = false;

    // Correct or write off one batch
    #[Locked]
    public $adjustingId = null;
    public $new_quantity = '';
    public $reason = 'closing_count';

    public function mount(): void
    {
        $this->businesses = $this->getAccessibleBusinesses()->active()->orderBy('name')->get(['id', 'name', 'type'])
            ->sortByDesc(fn ($business) => $business->isPharmacy())->pluck('name', 'id')->all();

        if (! array_key_exists($this->business_id, $this->businesses)) {
            $this->business_id = array_key_first($this->businesses) ?? '';
        }
    }

    /** Public properties come from the browser, so check them on every request. */
    public function updated(string $property): void
    {
        if ($property === 'business_id') {
            $this->authorizeBusiness($this->business_id);
            $this->closeModals();
        }

        if (in_array($property, ['business_id', 'search', 'filter'], true)) {
            $this->resetPage();
        }
    }

    public function canAdjust(): bool
    {
        return Auth::user()->can('stocktaking');
    }

    public function openAdd(?string $itemId = null): void
    {
        $this->closeModals();
        $this->showAdd = true;
        $this->item_id = $itemId ?? '';
        $this->already_counted = $itemId !== null;

        if ($itemId && $item = $this->trackedItems()->find($itemId)) {
            $this->quantity = (string) app(BatchStock::class)->unassigned($item);
        }
    }

    public function saveBatch(BatchStock $stock): void
    {
        $this->authorizeChange();
        $this->validate([
            'item_id' => 'required',
            'batch_no' => 'required|string|max:60',
            'expiry_date' => 'required|date_format:Y-m-d',
            'quantity' => 'required|numeric|min:0.001|max:999999999',
        ], [
            'item_id.required' => __('Choose an item.'),
            'batch_no.required' => __('Enter the batch number.'),
            'expiry_date.required' => __('Enter the expiry date.'),
        ]);

        $item = $this->trackedItems()->findOrFail($this->item_id);
        $quantity = round((float) $this->quantity, 3);

        try {
            $this->already_counted
                ? $stock->assignExisting($item, $quantity, $this->batch_no, $this->expiry_date)
                : $stock->receive($item, $quantity, $this->batch_no, $this->expiry_date, ['stransaction_type' => 'restock'], (float) $item->cost_price);
        } catch (StockException $e) {
            $this->addError('batch_no', $e->getMessage());

            return;
        }

        $this->closeModals();
        session()->flash('message', __('Batch saved.'));
    }

    public function openAdjust(string $batchId, bool $writeOff = false): void
    {
        $batch = $this->batches()->findOrFail($batchId);

        $this->closeModals();
        $this->adjustingId = $batch->id;
        $this->new_quantity = $writeOff ? '0' : (string) (float) $batch->quantity;
        $this->reason = $writeOff ? 'expired' : 'closing_count';
    }

    public function saveAdjustment(BatchStock $stock): void
    {
        $this->authorizeChange();
        $this->validate([
            'new_quantity' => 'required|numeric|min:0|max:999999999',
            'reason' => ['required', Rule::in(array_keys($this->reasons()))],
        ]);

        try {
            DB::transaction(function () use ($stock) {
                $batch = $this->batches()->findOrFail($this->adjustingId);
                $stock->lock([$batch->item_id]);
                $change = round((float) $this->new_quantity - (float) $batch->newQuery()->whereKey($batch->id)->lockForUpdate()->value('quantity'), 3);

                if ($change > 0 && $this->reason !== 'closing_count') {
                    throw new StockException(__('Only a stock count can raise the quantity.'));
                }

                $stock->adjust($batch->item()->withTrashed()->firstOrFail(), $batch->batch_no, $change, ['movement_reason' => $this->reason]);
            });
        } catch (StockException $e) {
            $this->addError('new_quantity', $e->getMessage());

            return;
        }

        $this->closeModals();
        session()->flash('message', __('Batch stock updated.'));
    }

    public function closeModals(): void
    {
        $this->reset(['showAdd', 'item_id', 'batch_no', 'expiry_date', 'quantity', 'already_counted', 'adjustingId', 'new_quantity', 'reason']);
        $this->resetValidation();
    }

    /** @return array<string, string> */
    public function reasons(): array
    {
        return [
            'closing_count' => __('Stock count'),
            'expired' => __('Expired, removed from the shelf'),
            'damage' => __('Damaged'),
            'theft' => __('Lost or stolen'),
        ];
    }

    private function authorizeChange(): void
    {
        $this->authorizeBusiness($this->business_id);
        abort_unless($this->canAdjust(), 403);
    }

    private function trackedItems()
    {
        $this->authorizeBusiness($this->business_id);

        return items::where('business_id', $this->business_id)->where('track_batch', true);
    }

    private function batches()
    {
        $this->authorizeBusiness($this->business_id);

        return ItemBatch::where('business_id', $this->business_id);
    }

    /**
     * Tracked items with stock whose batch is not known yet; the POS cannot dispense that part.
     *
     * @return Collection<int, array{id: string, name: string, quantity: float}>
     */
    private function withoutBatch(): Collection
    {
        return $this->trackedItems()->select('items.id', 'items.name')->addSelect([
            'balance' => item_balance::select('current_balance')->whereColumn('item_id', 'items.id')->where('business_id', $this->business_id)->newest()->limit(1),
            'in_batches' => ItemBatch::selectRaw('SUM(quantity)')->whereColumn('item_id', 'items.id'),
        ])->orderBy('name')->get()
            ->map(fn ($item) => ['id' => $item->id, 'name' => $item->name, 'quantity' => round((float) $item->balance - (float) $item->in_batches, 3)])
            ->filter(fn ($item) => $item['quantity'] > 0)->values();
    }

    public function render()
    {
        if (! $this->business_id) {
            return view('livewire.owner.inventory.batches', ['batches' => null]);
        }

        $alertDays = (int) (CarwashSetting::where('business_id', $this->business_id)->value('expiry_alert_days') ?: 90);

        // What the stock cost: the batch's own price, or the item's when it was not recorded
        $value = fn ($query) => (float) $query->join('items', 'items.id', '=', 'item_batches.item_id')
            ->where('item_batches.quantity', '>', 0)
            ->sum(DB::raw('item_batches.quantity * COALESCE(item_batches.cost_price, items.cost_price, 0)'));
        $all = fn () => ItemBatch::where('item_batches.business_id', $this->business_id);

        $batches = $this->batches()
            ->with(['item' => fn ($query) => $query->withTrashed()->with('unit:id,name,symbol'), 'supplier:id,name'])
            ->when($this->filter === 'empty', fn ($query) => $query->where('quantity', '<=', 0), fn ($query) => $query->inStock())
            ->when($this->filter === 'expired', fn ($query) => $query->expired())
            ->when($this->filter === 'expiring', fn ($query) => $query->expiringWithin($alertDays))
            ->when(trim($this->search) !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('batch_no', 'like', '%'.ItemBatch::normalizeNumber($this->search).'%')
                ->orWhereHas('item', fn ($item) => $item->where('name', 'like', '%'.trim($this->search).'%'))))
            ->orderBy('expiry_date')->orderBy('batch_no')
            ->paginate(25);

        return view('livewire.owner.inventory.batches', [
            'batches' => $batches,
            'alertDays' => $alertDays,
            'stats' => [
                '' => ['count' => $all()->inStock()->count(), 'value' => $value($all())],
                'expiring' => ['count' => $all()->inStock()->expiringWithin($alertDays)->count(), 'value' => $value($all()->expiringWithin($alertDays))],
                'expired' => ['count' => $all()->inStock()->expired()->count(), 'value' => $value($all()->expired())],
            ],
            'withoutBatch' => $this->withoutBatch(),
            'trackedItems' => $this->showAdd ? $this->trackedItems()->orderBy('name')->get(['id', 'name']) : collect(),
            'adjusting' => $this->adjustingId ? $this->batches()->with('item')->find($this->adjustingId) : null,
            'method' => BatchStock::methodFor($this->business_id),
        ]);
    }
}
