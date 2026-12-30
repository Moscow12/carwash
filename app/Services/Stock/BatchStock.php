<?php

namespace App\Services\Stock;

use App\Models\CarwashSetting;
use App\Models\item_balance;
use App\Models\ItemBatch;
use App\Models\items;
use App\Models\sales;
use App\Models\sales_item;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Every stock movement of a batch-tracked item goes through here, so what is left in the
 * batches and the balance in the stock ledger (item_balances) always change together.
 */
class BatchStock
{
    public const METHODS = [
        'fifo' => 'FIFO - oldest delivery first',
        'lifo' => 'LIFO - newest delivery first',
        'fefo' => 'FEFO - first to expire first',
    ];

    public static function methodFor(string $businessId): string
    {
        $method = CarwashSetting::where('business_id', $businessId)->value('batch_method');

        return array_key_exists((string) $method, self::METHODS) ? $method : 'fifo';
    }

    /**
     * How a quantity is spread over batches that are already in dispensing order.
     *
     * @param  iterable<ItemBatch>  $batches
     * @return array<int, array{batch: ItemBatch, quantity: float}>
     */
    public static function allocate(iterable $batches, float $quantity): array
    {
        $parts = [];

        foreach ($batches as $batch) {
            if ($quantity <= 0) {
                break;
            }

            $take = min($quantity, (float) $batch->quantity);
            $parts[] = ['batch' => $batch, 'quantity' => $take];
            $quantity = round($quantity - $take, 3);
        }

        return $parts;
    }

    /** Take turns per item. Always in the same order, so two sales of the same items cannot block each other. */
    public function lock(array $itemIds): void
    {
        items::withTrashed()->whereIn('id', array_unique($itemIds))->orderBy('id')->lockForUpdate()->get(['id']);
    }

    /**
     * Put stock into a batch, creating the batch on its first delivery.
     *
     * @param  array<string, mixed>  $ledger  extra columns for the ledger row
     */
    public function receive(items $item, float $quantity, ?string $batchNo, mixed $expiry, array $ledger = [], ?float $cost = null, ?string $supplierId = null): ItemBatch
    {
        return DB::transaction(function () use ($item, $quantity, $batchNo, $expiry, $ledger, $cost, $supplierId) {
            $this->lock([$item->id]);

            if (filled($expiry) && Carbon::parse($expiry)->lt(today())) {
                throw new StockException(__('Batch :batch of :item has already expired and cannot be received.', ['batch' => ItemBatch::normalizeNumber($batchNo), 'item' => $item->name]));
            }

            // Sold below zero before batches were tracked: that debt must not eat into the new batch
            $gap = $this->unassigned($item);
            if ($gap < 0) {
                $this->record($item, -$gap, null, ['stransaction_type' => 'adjustment', 'movement_reason' => 'opening_count']);
            }

            $batch = $this->fill($item, $quantity, $batchNo, $expiry, $cost, $supplierId);
            $this->record($item, $quantity, $batch, $ledger + ['stransaction_type' => 'purchase']);

            return $batch;
        });
    }

    /** Name the batch of stock that was already counted before the item was tracked by batch. The balance stays the same. */
    public function assignExisting(items $item, float $quantity, ?string $batchNo, mixed $expiry): ItemBatch
    {
        return DB::transaction(function () use ($item, $quantity, $batchNo, $expiry) {
            $this->lock([$item->id]);
            $unassigned = $this->unassigned($item);

            if ($quantity > $unassigned) {
                throw new StockException(__('Only :quantity of :item has no batch yet.', ['quantity' => max(0, $unassigned), 'item' => $item->name]));
            }

            return $this->fill($item, $quantity, $batchNo, $expiry);
        });
    }

    /**
     * Take a sold line out of its batches: the chosen batch, or the business's order (FIFO, LIFO, FEFO).
     * Expired batches are never touched. Writes one ledger row per batch.
     */
    public function dispense(sales_item $line, items $item, float $quantity, ?string $batchId = null): void
    {
        DB::transaction(function () use ($line, $item, $quantity, $batchId) {
            $this->lock([$item->id]);

            $batches = ItemBatch::sellable()->where('item_id', $item->id)
                ->when($batchId, fn ($query) => $query->whereKey($batchId))
                ->dispensingOrder(self::methodFor($item->business_id))
                ->lockForUpdate()
                ->get();
            $available = round((float) $batches->sum('quantity'), 3);

            if ($quantity > $available) {
                throw new StockException(__('Only :quantity of :item can be dispensed from unexpired stock.', ['quantity' => $available, 'item' => $item->name]));
            }

            foreach (self::allocate($batches, $quantity) as $part) {
                $this->move($part['batch'], -$part['quantity']);
                $this->record($item, -$part['quantity'], $part['batch'], [
                    'stransaction_type' => 'sale',
                    'sales_item_id' => $line->id,
                    'quantity_changed' => $part['quantity'], // sales are stored without a sign, as for other items
                ]);
            }
        });
    }

    /** Put everything a sale dispensed back into the batches it came from. */
    public function returnSale(sales $sale): void
    {
        DB::transaction(function () use ($sale) {
            $rows = item_balance::whereIn('sales_item_id', $sale->items()->pluck('id'))
                ->where('stransaction_type', 'sale')->whereNotNull('batch_id')
                ->get();
            $this->lock($rows->pluck('item_id')->all());

            foreach ($rows as $row) {
                $batch = ItemBatch::whereKey($row->batch_id)->lockForUpdate()->firstOrFail();
                $quantity = abs((float) $row->quantity_changed);
                $this->move($batch, $quantity);
                $this->record($batch->item()->withTrashed()->firstOrFail(), $quantity, $batch, ['stransaction_type' => 'return', 'sales_item_id' => $row->sales_item_id]);
            }
        });
    }

    /**
     * Add to or remove from one batch: a count correction, damage, expiry, or an undone purchase.
     * Without a batch number it changes the stock that has no batch yet.
     *
     * @param  array<string, mixed>  $ledger
     */
    public function adjust(items $item, ?string $batchNo, float $change, array $ledger = []): void
    {
        DB::transaction(function () use ($item, $batchNo, $change, $ledger) {
            $this->lock([$item->id]);
            $batchNo = ItemBatch::normalizeNumber($batchNo);
            $batch = ItemBatch::where('item_id', $item->id)->where('batch_no', $batchNo)->lockForUpdate()->first();
            $left = $batch ? (float) $batch->quantity : ($batchNo === '' ? $this->unassigned($item) : 0.0);

            if ($change < 0 && $left + $change < 0) {
                throw new StockException(__('Batch :batch has only :quantity left, so :needed cannot be taken out.', [
                    'batch' => $batchNo ?: '-', 'quantity' => max(0, $left), 'needed' => abs($change),
                ]));
            }

            if ($change != 0) {
                $batch && $this->move($batch, $change);
                $this->record($item, $change, $batch, $ledger + ['stransaction_type' => 'adjustment']);
            }
        });
    }

    /**
     * Set a batch to the quantity found in a stock count. What was found is first taken from stock that has no batch yet;
     * only the rest changes the balance.
     *
     * @param  array<string, mixed>  $ledger
     * @return array{previous: float, variance: float} what the system had, and how much the balance changed
     */
    public function count(items $item, string $batchNo, mixed $expiry, float $quantity, ?float $cost = null, array $ledger = []): array
    {
        return DB::transaction(function () use ($item, $batchNo, $expiry, $quantity, $cost, $ledger) {
            $this->lock([$item->id]);
            $find = fn () => ItemBatch::where('item_id', $item->id)->where('batch_no', ItemBatch::normalizeNumber($batchNo))->lockForUpdate()->first();
            $batch = $find();
            $left = (float) $batch?->quantity;
            $change = round($quantity - $left, 3);
            $named = max(0.0, min($change, $this->unassigned($item)));

            if ($named > 0) {
                $this->assignExisting($item, $named, $batchNo, $batch?->expiry_date ?? $expiry);
                $change = round($change - $named, 3);
            }

            if ($change > 0 && $left <= 0) {
                $this->receive($item, $change, $batchNo, $expiry, $ledger + ['stransaction_type' => 'adjustment'], $cost ?? (float) $item->cost_price);
            } else {
                $this->adjust($item, $batchNo, $change, $ledger);
            }

            if ($cost !== null) {
                $find()?->update(['cost_price' => $cost]);
            }

            return ['previous' => round($left + $named, 3), 'variance' => $change];
        });
    }

    /** Ledger stock that is not in any batch: positive when batches still have to be named. */
    public function unassigned(items $item): float
    {
        return round($this->balance($item) - (float) ItemBatch::where('item_id', $item->id)->sum('quantity'), 3);
    }

    private function balance(items $item): float
    {
        // A locking read, so a sale that has just finished elsewhere is seen
        return (float) item_balance::where('item_id', $item->id)->where('business_id', $item->business_id)
            ->newest()->lockForUpdate()->first()?->current_balance;
    }

    private function fill(items $item, float $quantity, ?string $batchNo, mixed $expiry, ?float $cost = null, ?string $supplierId = null): ItemBatch
    {
        $batchNo = ItemBatch::normalizeNumber($batchNo);

        if ($batchNo === '' || blank($expiry)) {
            throw new StockException(__('Enter the batch number and expiry date of :item.', ['item' => $item->name]));
        }

        $expiry = Carbon::parse($expiry)->startOfDay();
        $batch = ItemBatch::where('item_id', $item->id)->where('batch_no', $batchNo)->lockForUpdate()->first();

        if ($batch && ! $batch->expiry_date->isSameDay($expiry)) {
            throw new StockException(__('Batch :batch of :item is already saved with expiry date :date.', [
                'batch' => $batchNo, 'item' => $item->name, 'date' => $batch->expiry_date->format('d/m/Y'),
            ]));
        }

        $batch ??= ItemBatch::create([
            'business_id' => $item->business_id, 'item_id' => $item->id, 'batch_no' => $batchNo, 'expiry_date' => $expiry,
            'quantity' => 0, 'cost_price' => $cost, 'supplier_id' => $supplierId, 'received_at' => now(),
        ]);
        $this->move($batch, $quantity);

        return $batch;
    }

    private function move(ItemBatch $batch, float $change): void
    {
        $batch->update(['quantity' => round((float) $batch->quantity + $change, 3)]);
    }

    /** @param  array<string, mixed>  $columns */
    private function record(items $item, float $change, ?ItemBatch $batch, array $columns): void
    {
        $previous = $this->balance($item);

        item_balance::create($columns + [
            'item_id' => $item->id,
            'batch_id' => $batch?->id,
            'user_id' => Auth::id(),
            'business_id' => $item->business_id,
            'previous_balance' => $previous,
            'current_balance' => round($previous + $change, 3),
            'quantity_changed' => $change,
            'stock_type' => $change >= 0 ? 'in' : 'out',
            'movement_reason' => 'normal',
            'invoice_number' => item_balance::generateInvoiceNumber(),
        ]);
    }
}
