<?php

namespace App\Support;

use App\Models\staffs;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What the staff of one business sold and earned over whole days, from the lines of completed sales that name a staff member.
 *
 * Only staff who are paid by commission earn it: at their own rate when they have one, otherwise at the commission of
 * the product. A fixed amount counts for each unit sold. Salaries and hourly rates are kept in the same staff field as
 * the rate, so they must never be read as one. The caller checks that the user may see the business.
 */
class StaffCommissions
{
    /** What the customer paid for a line: after discount, before tax. */
    private const AMOUNT = '(sales_items.price * sales_items.quantity - COALESCE(sales_items.discount, 0))';

    private const EARNS = "(COALESCE(staffs.payment_mode, 'commission') = 'commission')";

    private const OWN_RATE = '('.self::EARNS.' AND COALESCE(staffs.amount, 0) + 0 > 0)';

    /** A percentage of the line, or a fixed amount per unit. */
    private const RATE = "(CASE WHEN staffs.commission_type = 'percentage' THEN ".self::AMOUNT.' * (staffs.amount + 0) / 100 ELSE (staffs.amount + 0) * sales_items.quantity END)';

    /** The till saves the commission of the product as it was set at the sale: an amount per unit, or a percentage. */
    private const PRODUCT = "(CASE WHEN items.commission_type = 'percentage' THEN ".self::AMOUNT.' * COALESCE(sales_items.commission, 0) / 100 ELSE COALESCE(sales_items.commission, 0) * sales_items.quantity END)';

    private const COMMISSION = '(CASE WHEN '.self::OWN_RATE.' THEN '.self::RATE.' WHEN '.self::EARNS.' THEN '.self::PRODUCT.' ELSE 0 END)';

    public function __construct(private string $businessId, private Carbon $from, private Carbon $to, private ?string $staffId = null) {}

    /** @return array{services: int, amount: float, commission: float, own_rate: float, product: float, share: ?float} */
    public function totals(): array
    {
        return self::sum($this->byDate());
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{services: int, amount: float, commission: float, own_rate: float, product: float, share: ?float}
     */
    public static function sum(Collection $rows): array
    {
        $amount = round((float) $rows->sum('amount'), 2);
        $commission = round((float) $rows->sum('commission'), 2);
        $ownRate = round((float) $rows->sum('own_rate'), 2);

        return [
            'services' => (int) $rows->sum('services'),
            'amount' => $amount,
            'commission' => $commission,
            'own_rate' => $ownRate,
            'product' => round($commission - $ownRate, 2),
            'share' => $amount > 0 ? round($commission / $amount * 100, 1) : null,
        ];
    }

    /** Everyone who sold something, also after they were removed, and the present staff who did not. */
    public function byStaff(): Collection
    {
        $sold = $this->grouped('sales_items.staff_id')->keyBy('key');

        return staffs::withTrashed()
            ->where(fn ($query) => $query
                ->whereIn('id', $sold->keys())
                ->orWhere(fn ($query) => $query->where('business_id', $this->businessId)->where('status', 'active')->whereNull('deleted_at')))
            ->when($this->staffId, fn ($query, $staff) => $query->whereKey($staff))
            ->orderBy('name')->orderBy('id')
            ->get()
            ->toBase()
            ->map(fn (staffs $staff) => [
                'name' => $staff->name,
                'position' => $staff->position,
                'removed' => $staff->trashed(),
                'active' => $staff->status === 'active',
                'pay' => $staff->payment_mode ?: 'commission',
                'rate' => in_array($staff->payment_mode, [null, 'commission'], true) && (float) $staff->amount > 0 ? (float) $staff->amount : null,
                'percentage' => $staff->commission_type === 'percentage',
            ] + ($sold->get($staff->id) ?? ['key' => $staff->id, 'services' => 0, 'quantity' => 0.0, 'amount' => 0.0, 'commission' => 0.0, 'own_rate' => 0.0, 'share' => null]));
    }

    public function byProduct(): Collection
    {
        return $this->grouped('sales_items.item_id', ['items.name', 'items.sku'])
            ->map(fn (array $row) => ['name' => $row['name'] ?? __('Unknown')] + $row);
    }

    /** Oldest first; only days with sales. The key is the date. */
    public function byDate(): Collection
    {
        return $this->grouped('DATE(sales.sale_date)')->map(fn (array $row) => $row + ['name' => $row['key']])->sortBy('key')->values();
    }

    /** Every line, with its commission. */
    public function details(): Builder
    {
        return $this->lines()
            ->select(['sales_items.id', 'sales_items.sale_id', 'sales_items.plate_number', 'sales_items.quantity', 'sales_items.price', 'sales.sale_date',
                'staffs.name as staff_name', 'items.name as product_name'])
            ->selectRaw(self::AMOUNT.' as amount, '.self::COMMISSION.' as commission, CASE WHEN '.self::OWN_RATE." THEN 'rate' WHEN ".self::EARNS." THEN 'product' ELSE 'none' END as basis");
    }

    /** Lines sold without naming a staff member: nobody earns on them. */
    public function withoutStaff(): int
    {
        return $this->completedLines()->whereNull('sales_items.staff_id')->count();
    }

    private function completedLines(): Builder
    {
        // sale_date is a text column: comparing with plain dates also works for values without a time
        return DB::table('sales_items')
            ->join('sales', 'sales.id', '=', 'sales_items.sale_id')
            ->where('sales.business_id', $this->businessId)
            ->where('sales.sale_status', 'completed')
            ->whereNull('sales.deleted_at')
            ->where('sales.sale_date', '>=', $this->from->toDateString())
            ->where('sales.sale_date', '<', $this->to->copy()->addDay()->toDateString());
    }

    /** The lines behind every figure. Removed staff and products stay in. */
    private function lines(): Builder
    {
        return $this->completedLines()
            ->join('staffs', 'staffs.id', '=', 'sales_items.staff_id')
            ->leftJoin('items', 'items.id', '=', 'sales_items.item_id')
            ->when($this->staffId, fn (Builder $query, $staff) => $query->where('sales_items.staff_id', $staff));
    }

    /** @return Collection<int, array<string, mixed>> */
    private function grouped(string $key, array $columns = []): Collection
    {
        return $this->lines()
            ->select($columns)
            ->selectRaw("{$key} as group_key, COUNT(*) as services, SUM(sales_items.quantity) as quantity, SUM(".self::AMOUNT.') as amount, '
                .'SUM('.self::COMMISSION.') as commission, SUM(CASE WHEN '.self::OWN_RATE.' THEN '.self::RATE.' ELSE 0 END) as own_rate')
            ->groupByRaw($key)
            ->when($columns, fn (Builder $query) => $query->groupBy($columns))
            ->get()
            ->map(fn (object $row) => ['key' => (string) $row->group_key, 'quantity' => (float) $row->quantity]
                + self::sum(collect([(array) $row]))
                + array_diff_key((array) $row, ['group_key' => true]));
    }
}
