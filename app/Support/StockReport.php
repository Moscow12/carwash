<?php

namespace App\Support;

use App\Models\ItemBatch;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The present stock of one business: active products, not services, the same items as in the profit and loss report.
 * Every figure of the page is added up from rows(). The caller checks that the user may see the business.
 */
class StockReport
{
    /** Stock is low at this many left, or when it lasts for fewer than LOW_DAYS at the present selling pace. */
    public const LOW_QUANTITY = 10;

    public const LOW_DAYS = 14;

    /** The selling pace is measured over this many days. */
    public const PACE_DAYS = 30;

    /** Stock without a sale for this long is standing still. */
    public const IDLE_DAYS = 90;

    /** @param  array{search?: ?string, category_id?: ?string, unit_id?: ?string}  $filters */
    public function __construct(private string $businessId, private array $filters = []) {}

    /** @return Collection<int, array<string, mixed>> one row per item, by name */
    public function rows(): Collection
    {
        $movements = DB::table('item_balances')->where('business_id', $this->businessId);
        $newest = (clone $movements)->selectRaw('item_id, current_balance, ROW_NUMBER() OVER (PARTITION BY item_id ORDER BY created_at DESC, id DESC) as position');
        $since = (clone $movements)->groupBy('item_id')->selectRaw('item_id, MIN(created_at) as since')->pluck('since', 'item_id');
        $sold = $this->sold();

        return $this->items()
            ->leftJoinSub($newest, 'balances', fn ($join) => $join->on('balances.item_id', '=', 'items.id')->where('balances.position', 1))
            ->orderBy('items.name')->orderBy('items.id')
            ->get(['items.id', 'items.name', 'items.sku', 'items.category_id', 'items.cost_price', 'items.selling_price', 'items.product_stock',
                'categories.name as category', 'units.name as unit', 'balances.current_balance as stock'])
            ->map(fn (object $item) => $this->row($item, $sold->get($item->id), $since[$item->id] ?? null));
    }

    /**
     * Totals of item rows.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{items: int, stocked: int, cost: float, sale: float, profit: float, margin: ?float}
     */
    public static function sum(Collection $rows): array
    {
        $cost = round((float) $rows->sum('cost'), 2);
        $sale = round((float) $rows->sum('sale'), 2);

        return [
            'items' => $rows->count(),
            'stocked' => $rows->where('stock', '>', 0)->count(),
            'cost' => $cost,
            'sale' => $sale,
            'profit' => round($sale - $cost, 2),
            'margin' => $sale > 0 ? round(($sale - $cost) / $sale * 100, 1) : null,
        ];
    }

    /**
     * Item rows added up per category.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    public static function byCategory(Collection $rows): Collection
    {
        return $rows->groupBy(fn (array $row) => $row['category_id'] ?: 'none')->map(fn (Collection $items, string $id) => [
            'id' => $id,
            'name' => $items->first()['category'] ?? __('Uncategorized'),
            'low' => $items->where('status', 'low')->count(),
            'out' => $items->where('status', 'out')->count(),
            ...self::sum($items),
        ])->values();
    }

    /** Batches with stock that have expired or will within 90 days, first to expire first. */
    public function expiring(): Collection
    {
        return ItemBatch::query()->inStock()
            ->whereIn('item_id', $this->items()->select('items.id'))
            ->whereDate('expiry_date', '<=', today()->addDays(90))
            ->with('item:id,name,cost_price')
            ->orderBy('expiry_date')->orderBy('id')
            ->get();
    }

    private function items(): Builder
    {
        $search = trim((string) ($this->filters['search'] ?? ''));

        return DB::table('items')
            ->leftJoin('categories', 'categories.id', '=', 'items.category_id')
            ->leftJoin('units', 'units.id', '=', 'items.unit_id')
            ->where('items.business_id', $this->businessId)
            ->where('items.type', '!=', 'Service')
            ->where('items.status', 'active')
            ->whereNull('items.deleted_at')
            ->when($this->filters['category_id'] ?? null, fn (Builder $query, $category) => $query->where('items.category_id', $category))
            ->when($this->filters['unit_id'] ?? null, fn (Builder $query, $unit) => $query->where('items.unit_id', $unit))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search) {
                $query->where('items.name', 'like', "%{$search}%")->orWhere('items.barcode', 'like', "%{$search}%")->orWhere('categories.name', 'like', "%{$search}%");

                if (ctype_digit($sku = ltrim($search, '#'))) {
                    $query->orWhere('items.sku', (int) $sku);
                }
            }));
    }

    /**
     * Units sold per item. Bar orders are not in the sales table, so they are read from the stock they took.
     *
     * @return Collection<string, array{total: float, recent: float, last: string}>
     */
    private function sold(): Collection
    {
        $from = today()->subDays(self::PACE_DAYS - 1)->toDateString();
        $query = fn (Builder $lines, string $item, string $quantity, string $date) => $lines
            ->groupBy($item)
            ->selectRaw("{$item} as item_id, SUM({$quantity}) as total, SUM(CASE WHEN {$date} >= ? THEN {$quantity} ELSE 0 END) as recent, MAX({$date}) as last", [$from])
            ->get();

        $sales = $query(DB::table('sales_items')->join('sales', 'sales.id', '=', 'sales_items.sale_id')
            ->where('sales.business_id', $this->businessId)->where('sales.sale_status', 'completed')->whereNull('sales.deleted_at'),
            'sales_items.item_id', 'sales_items.quantity', 'sales.sale_date');
        $orders = $query(DB::table('item_balances')->where('business_id', $this->businessId)
            ->whereNotNull('order_id')->where('stransaction_type', 'sale'),
            'item_id', 'ABS(quantity_changed)', 'created_at');

        return $sales->concat($orders)->groupBy('item_id')->map(fn (Collection $parts) => [
            'total' => (float) $parts->sum('total'),
            'recent' => (float) $parts->sum('recent'),
            'last' => (string) $parts->max('last'),
        ]);
    }

    /** @return array<string, mixed> */
    private function row(object $item, ?array $sold, ?string $since): array
    {
        $stock = (float) $item->stock;
        $cost = (float) $item->cost_price;
        $price = (float) $item->selling_price;
        $tracked = $item->product_stock !== 'no';
        $age = $since ? (int) Carbon::parse($since)->startOfDay()->diffInDays(today()) + 1 : 0;

        // An item that is new in stock has had less time to sell; at least a week, so one good day is no trend
        $pace = ($sold['recent'] ?? 0) / max(7, min(self::PACE_DAYS, $age ?: self::PACE_DAYS));
        $daysLeft = $tracked && $stock > 0 && $pace > 0 ? (int) floor($stock / $pace) : null;
        $lastSale = ($sold['last'] ?? '') !== '' ? Carbon::parse($sold['last']) : null;

        return [
            'id' => $item->id,
            'name' => $item->name,
            'sku' => $item->sku,
            'category_id' => $item->category_id,
            'category' => $item->category,
            'unit' => $item->unit,
            'stock' => $stock,
            'cost_price' => $cost,
            'price' => $price,
            'cost' => round($stock * $cost, 2),
            'sale' => round($stock * $price, 2),
            'profit' => round($stock * ($price - $cost), 2),
            'sold' => $sold['total'] ?? 0.0,
            'recent' => $sold['recent'] ?? 0.0,
            'last_sale' => $lastSale,
            'days_left' => $daysLeft,
            'status' => match (true) {
                ! $tracked => 'untracked', // selling it does not take from the stock
                $stock <= 0 => 'out',
                $stock <= self::LOW_QUANTITY || ($daysLeft !== null && $daysLeft < self::LOW_DAYS) => 'low',
                default => 'enough',
            },
            'idle' => $stock > 0 && $age > self::IDLE_DAYS && (! $lastSale || $lastSale->lt(today()->subDays(self::IDLE_DAYS))),
            'below_cost' => $cost > 0 && $price < $cost,
        ];
    }
}
