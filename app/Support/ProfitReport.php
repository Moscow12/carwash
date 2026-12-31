<?php

namespace App\Support;

use App\Models\expenses;
use App\Models\purchase;
use App\Models\PurchaseOrder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Profit and loss of one business over whole days.
 *
 * Every figure comes from the same lines of completed sales (see lines()), and is worked out by the same
 * expressions, so each breakdown adds up to the totals. The caller checks that the user may see the business.
 */
class ProfitReport
{
    /** What the customer paid for a line: after discount, before tax. */
    private const SALES = 'sales_items.price * sales_items.quantity - COALESCE(sales_items.discount, 0)';

    /** What the goods cost, at the item's present cost price: the price at the time of sale is not recorded. */
    private const COST = 'sales_items.quantity * COALESCE(items.cost_price, 0)';

    private Carbon $from;

    private Carbon $to;

    /** @var Collection<int, array<string, mixed>>|null */
    private ?Collection $dates = null;

    public function __construct(private string $businessId, Carbon $from, Carbon $to)
    {
        $this->from = $from->copy()->startOfDay();
        $this->to = $to->copy()->endOfDay();
    }

    /** @return array{sales: float, discount: float, cost: float, profit: float, margin: ?float, quantity: float, orders: int} */
    public function totals(): array
    {
        return self::sum($this->byDate());
    }

    /**
     * The sum of breakdown rows, in the same shape as one row.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public static function sum(Collection $rows): array
    {
        $sales = round((float) $rows->sum('sales'), 2);
        $cost = round((float) $rows->sum('cost'), 2);

        return [
            'sales' => $sales,
            'discount' => round((float) $rows->sum('discount'), 2),
            'cost' => $cost,
            'profit' => round($sales - $cost, 2),
            'margin' => self::margin($sales, $sales - $cost),
            'quantity' => (float) $rows->sum('quantity'),
            'orders' => (int) $rows->sum('orders'),
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function byProduct(): Collection
    {
        return $this->grouped(['sales_items.item_id', 'items.name', 'items.sku'])
            ->map(fn ($row) => $this->row($row, $row->item_id, $row->name ?? __('Unknown'), $row->sku ? '#'.$row->sku : null))
            ->sortByDesc('profit')->values();
    }

    /** @return Collection<int, array<string, mixed>> */
    public function byCategory(): Collection
    {
        return $this->grouped(['items.category_id', 'categories.name'], fn (Builder $query) => $query->leftJoin('categories', 'categories.id', '=', 'items.category_id'))
            ->map(fn ($row) => $this->row($row, $row->category_id ?? 'none', $row->name ?? __('Uncategorized')))
            ->sortByDesc('profit')->values();
    }

    /** Sales without a customer are one row of their own, so that the table adds up to the total. */
    public function byCustomer(): Collection
    {
        return $this->grouped(['sales.customer_id', 'customers.name'], fn (Builder $query) => $query->leftJoin('customers', 'customers.id', '=', 'sales.customer_id'))
            ->map(fn ($row) => $this->row($row, $row->customer_id ?? 'none', $row->name ?? __('Walk-in Customer')))
            ->sortByDesc('profit')->values();
    }

    /** Newest first; only days with sales. */
    public function byDate(): Collection
    {
        return $this->dates ??= $this->lines()
            ->selectRaw('DATE(sales.sale_date) as sold_on, '.$this->sums())
            ->groupByRaw('DATE(sales.sale_date)')
            ->get()
            ->map(fn ($row) => $this->row($row, (string) $row->sold_on, Carbon::parse($row->sold_on)->translatedFormat('D, j M Y')))
            ->sortByDesc('key')->values();
    }

    /** Monday to Sunday, added up from the dates. */
    public function byDay(): Collection
    {
        $days = $this->byDate()->groupBy(fn (array $row) => Carbon::parse($row['key'])->isoWeekday());

        return $days->isEmpty() ? collect() : collect(range(1, 7))->map(fn (int $day) => [
            'key' => (string) $day,
            'name' => Carbon::parse('2024-01-01')->addDays($day - 1)->translatedFormat('l'), // a Monday
            'hint' => null,
            ...self::sum($days->get($day, collect())),
        ]);
    }

    /**
     * Sales and profit per day, or per month for more than two months, including the empty ones.
     *
     * @return Collection<int, array{short: string, label: string, sales: float, profit: float}>
     */
    public function trend(): Collection
    {
        $end = $this->to->min(now()->endOfDay());
        $monthly = $this->from->diffInDays($this->to) > 62;
        $format = $monthly ? 'Y-m' : 'Y-m-d';
        $sums = $this->byDate()->groupBy(fn (array $row) => substr($row['key'], 0, $monthly ? 7 : 10))->map(self::sum(...));

        $points = collect();
        for ($day = $monthly ? $this->from->copy()->startOfMonth() : $this->from->copy(); $day <= $end; $monthly ? $day->addMonth() : $day->addDay()) {
            $sum = $sums->get($day->format($format));
            $points->push([
                'short' => $day->translatedFormat($monthly ? 'M Y' : 'j M'),
                'label' => $day->translatedFormat($monthly ? 'F Y' : 'D, j M Y'),
                'sales' => $sum['sales'] ?? 0.0,
                'profit' => $sum['profit'] ?? 0.0,
            ]);
        }

        return $points;
    }

    /** @return Collection<int, array{name: string, amount: float}> biggest first */
    public function expenses(): Collection
    {
        return expenses::query()
            ->leftJoin('expense_categories', 'expense_categories.id', '=', 'expenses.category_id')
            ->where('expenses.business_id', $this->businessId)
            ->where('expenses.status', 'active')
            ->where('expenses.expense_date', '>=', $this->from->toDateString())
            ->where('expenses.expense_date', '<', $this->dayAfter())
            ->groupBy('expense_categories.name')
            ->selectRaw('expense_categories.name as name, SUM(expenses.total_amount) as amount')
            ->toBase()->get()
            ->map(fn ($row) => ['name' => $row->name ?? __('Uncategorized'), 'amount' => (float) $row->amount])
            ->sortByDesc('amount')->values();
    }

    /**
     * Completed sales whose amount is not explained by their lines, for example because a product was deleted
     * together with its lines. Their cost is unknown, so the difference is reported instead of counted as profit.
     *
     * @return array{count: int, amount: float}
     */
    public function unexplained(): array
    {
        $lines = DB::table('sales_items')->join('sales', 'sales.id', '=', 'sales_items.sale_id')
            ->where('sales.business_id', $this->businessId)
            ->groupBy('sales_items.sale_id')
            ->selectRaw('sales_items.sale_id, SUM('.self::SALES.') as amount');
        $gap = 'sales.total_amount - COALESCE(sales.tax_amount, 0) - COALESCE(line_sums.amount, 0)';

        $row = $this->completedSales()
            ->leftJoinSub($lines, 'line_sums', 'line_sums.sale_id', '=', 'sales.id')
            ->whereRaw("ABS({$gap}) >= 1") // less is rounding
            ->selectRaw("COUNT(*) as sale_count, SUM({$gap}) as amount")
            ->first();

        return ['count' => (int) $row->sale_count, 'amount' => round((float) $row->amount, 2)];
    }

    /** Products sold without a cost price: all of their sales would count as profit. */
    public function productsWithoutCost(): int
    {
        return $this->lines()
            ->where('items.type', '!=', 'Service')
            ->whereRaw('COALESCE(items.cost_price, 0) + 0 <= 0')
            ->distinct()->count('sales_items.item_id');
    }

    /**
     * Value of the stock when the period began and when it ended (or now), at present prices.
     *
     * @return array{opening: array{cost: float, sale: float}, closing: array{cost: float, sale: float}}
     */
    public function stock(): array
    {
        return ['opening' => $this->stockBefore($this->from), 'closing' => $this->stockBefore($this->to->copy()->addSecond()->startOfDay())];
    }

    /** Goods received in the period, before tax and after discount. */
    public function purchases(): float
    {
        $direct = purchase::where('business_id', $this->businessId)
            ->where('purchase_status', 'received')
            ->whereRaw('COALESCE(received_date, created_at) >= ? AND COALESCE(received_date, created_at) < ?', [$this->from->toDateString(), $this->dayAfter()])
            ->sum(DB::raw('quantity * price - COALESCE(discount, 0)'));

        // Orders count for what has arrived so far
        $orders = PurchaseOrder::join('purchase_order_items', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->where('purchase_orders.business_id', $this->businessId)
            ->whereIn('purchase_orders.status', ['received', 'partially_received'])
            ->where('purchase_orders.order_date', '>=', $this->from->toDateString())
            ->where('purchase_orders.order_date', '<', $this->dayAfter())
            ->sum(DB::raw('purchase_order_items.quantity_received * purchase_order_items.unit_cost'));

        return round((float) $direct + (float) $orders, 2);
    }

    /** Stock that left without being sold: waste, spillage and counts that came out short. */
    public function stockLosses(): float
    {
        return round((float) DB::table('item_balances')
            ->join('items', 'items.id', '=', 'item_balances.item_id')
            ->where('item_balances.business_id', $this->businessId)
            ->where('item_balances.stock_type', 'out')
            ->whereIn('item_balances.stransaction_type', ['adjustment', 'waste', 'spillage'])
            ->where('item_balances.created_at', '>=', $this->from->toDateString())
            ->where('item_balances.created_at', '<', $this->dayAfter())
            ->sum(DB::raw('ABS(item_balances.quantity_changed) * COALESCE(items.cost_price, 0)')), 2);
    }

    /** @return array{cost: float, sale: float} */
    private function stockBefore(Carbon $moment): array
    {
        $newest = DB::table('item_balances')
            ->where('business_id', $this->businessId)
            ->where('created_at', '<', $moment->toDateTimeString())
            ->selectRaw('item_id, current_balance, ROW_NUMBER() OVER (PARTITION BY item_id ORDER BY created_at DESC, id DESC) as position');

        // The same items as the stock report
        $row = DB::table('items')
            ->joinSub($newest, 'balances', 'balances.item_id', '=', 'items.id')
            ->where('balances.position', 1)
            ->where('items.business_id', $this->businessId)
            ->where('items.type', '!=', 'Service')
            ->where('items.status', 'active')
            ->whereNull('items.deleted_at')
            ->selectRaw('SUM(balances.current_balance * COALESCE(items.cost_price, 0)) as cost, SUM(balances.current_balance * COALESCE(items.selling_price, 0)) as sale')
            ->first();

        return ['cost' => (float) $row->cost, 'sale' => (float) $row->sale];
    }

    private function completedSales(): Builder
    {
        // sale_date is a text column: comparing with plain dates also works for values without a time
        return DB::table('sales')
            ->where('sales.business_id', $this->businessId)
            ->where('sales.sale_status', 'completed')
            ->whereNull('sales.deleted_at')
            ->where('sales.sale_date', '>=', $this->from->toDateString())
            ->where('sales.sale_date', '<', $this->dayAfter());
    }

    /** The lines behind every figure. Deleted items are kept, with their name and cost. */
    private function lines(): Builder
    {
        return $this->completedSales()
            ->join('sales_items', 'sales_items.sale_id', '=', 'sales.id')
            ->leftJoin('items', 'items.id', '=', 'sales_items.item_id');
    }

    private function grouped(array $columns, ?callable $join = null): Collection
    {
        $query = $this->lines();

        if ($join) {
            $join($query);
        }

        return $query->select($columns)->selectRaw($this->sums())->groupBy($columns)->get();
    }

    private function sums(): string
    {
        return 'SUM('.self::SALES.') as sales, SUM('.self::COST.') as cost, SUM(COALESCE(sales_items.discount, 0)) as discount, '
            .'SUM(sales_items.quantity) as quantity, COUNT(DISTINCT sales.id) as orders';
    }

    /** @return array<string, mixed> */
    private function row(object $row, string $key, string $name, ?string $hint = null): array
    {
        $sales = round((float) $row->sales, 2);
        $cost = round((float) $row->cost, 2);

        return [
            'key' => $key, 'name' => $name, 'hint' => $hint,
            'sales' => $sales, 'discount' => (float) $row->discount, 'cost' => $cost, 'profit' => round($sales - $cost, 2),
            'margin' => self::margin($sales, $sales - $cost), 'quantity' => (float) $row->quantity, 'orders' => (int) $row->orders,
        ];
    }

    private static function margin(float $sales, float $profit): ?float
    {
        return $sales > 0 ? round($profit / $sales * 100, 1) : null;
    }

    private function dayAfter(): string
    {
        return $this->to->copy()->addDay()->toDateString();
    }
}
