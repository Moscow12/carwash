<?php

namespace App\Livewire\Owner;

use App\Models\CarwashSetting;
use App\Models\expenses;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\sales;
use App\Support\ReportFormat;
use App\Traits\HasChartAxis;
use App\Traits\HasReportPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app-owner')]
class Dashboard extends Component
{
    use HasChartAxis, HasReportPeriod;

    /** How many months the trend chart covers, ending with the month of the selected period. */
    private const TREND_MONTHS = 6;

    private const NOTHING = ['revenue' => 0.0, 'expenses' => 0.0, 'purchases' => 0.0];

    /** Purchase orders that commit money; drafts, submitted and cancelled orders are left out. */
    private const COUNTED_PURCHASE_STATUSES = ['approved', 'partially_received', 'received'];

    public function mount(): void
    {
        // The reports open on this month, the dashboard on today
        if (request()->query('date_filter') === null) {
            $this->date_filter = 'today';
        }
        $this->normalisePeriod();
    }

    /** Show one month of the trend chart. */
    public function openMonth(string $month): void
    {
        $first = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? Carbon::createFromFormat('!Y-m', $month) : null;

        if (! $first || $first->isFuture()) {
            return;
        }
        $this->date_filter = $first->isSameMonth(today()) ? 'this_month' : 'custom';
        $this->start_date = $this->date_filter === 'custom' ? $first->toDateString() : '';
        $this->end_date = $this->date_filter === 'custom' ? $first->endOfMonth()->toDateString() : '';
    }

    /** Everything that brings in money: query, date column and amount column. */
    private function revenueSources(): array
    {
        // Retail POS sales, and completed payments on the shared ledger (restaurant/bar orders, hotel, rentals).
        // Retail sales never post to the ledger, so nothing is counted twice.
        return [
            [sales::where('sale_status', '!=', 'canceled'), 'sale_date', 'total_amount'],
            [Payment::where('status', 'completed'), 'paid_at', 'amount_local'],
        ];
    }

    /**
     * Sums per business and per part of the date: the first 7 characters are the month, the first 10 the day.
     *
     * @param  Collection<int, string>  $businessIds
     * @return Collection<int, array{business: string, key: string, revenue: float, expenses: float, purchases: float}>
     */
    private function totals(Collection $businessIds, Carbon $from, Carbon $to, int $dateLength = 10): Collection
    {
        $rows = collect();
        $add = function (Builder $query, string $date, string $amount, string $measure) use ($rows, $businessIds, $from, $to, $dateLength) {
            foreach ($this->inPeriod($query, $date, $businessIds, $from, $to)
                ->selectRaw("business_id, SUBSTR({$date}, 1, {$dateLength}) as part, SUM({$amount}) as total")
                ->groupBy('business_id', 'part')
                ->toBase()->get() as $row) {
                $rows->push([...self::NOTHING, 'business' => $row->business_id, 'key' => $row->part, $measure => (float) $row->total]);
            }
        };

        foreach ($this->revenueSources() as $source) {
            $add(...[...$source, 'revenue']);
        }
        $add(expenses::where('status', 'active'), 'expense_date', 'total_amount', 'expenses');
        $add(PurchaseOrder::whereIn('status', self::COUNTED_PURCHASE_STATUSES), 'order_date', 'total_amount', 'purchases');

        return $rows;
    }

    private function inPeriod(Builder $query, string $date, Collection $businessIds, Carbon $from, Carbon $to): Builder
    {
        // Plain dates also compare correctly with sale_date, which is a text column
        return $query->whereIn('business_id', $businessIds)
            ->where($date, '>=', $from->toDateString())
            ->where($date, '<', $to->copy()->addDay()->toDateString());
    }

    /**
     * Revenue for each hour of one day. Hours still to come are left out.
     *
     * @param  Collection<int, string>  $businessIds
     * @return Collection<int, array{short: string, label: string, revenue: float}>
     */
    private function hourlyRevenue(Collection $businessIds, Carbon $day): Collection
    {
        $hours = array_fill(0, 24, 0.0);
        foreach ($this->revenueSources() as [$query, $date, $amount]) {
            foreach ($this->inPeriod($query, $date, $businessIds, $day, $day)
                ->selectRaw("SUBSTR({$date}, 12, 2) as part, SUM({$amount}) as total")->groupBy('part')
                ->toBase()->get() as $row) {
                $hours[(int) $row->part] += (float) $row->total;
            }
        }
        $busy = array_keys(array_filter($hours));
        $last = max($day->isToday() ? now()->hour : 23, $busy ? max($busy) : 0);

        // The night is only shown when something was sold in it
        return collect(range(min($last, 6, $busy ? min($busy) : 6), $last))->map(fn (int $hour) => [
            'short' => sprintf('%02d:00', $hour),
            'label' => sprintf('%02d:00 – %02d:59', $hour, $hour),
            'revenue' => round($hours[$hour], 2),
        ]);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{revenue: float, expenses: float, purchases: float, costs: float, profit: float, margin: ?float}
     */
    private function sum(Collection $rows): array
    {
        return $this->withProfit(array_map(fn (string $measure) => round((float) $rows->sum($measure), 2), array_combine(array_keys(self::NOTHING), array_keys(self::NOTHING))));
    }

    /**
     * @param  array{revenue: float, expenses: float, purchases: float}  $totals
     * @return array{revenue: float, expenses: float, purchases: float, costs: float, profit: float, margin: ?float}
     */
    private function withProfit(array $totals): array
    {
        $costs = $totals['expenses'] + $totals['purchases'];
        $profit = $totals['revenue'] - $costs;

        return $totals + [
            'costs' => $costs,
            'profit' => $profit,
            'margin' => $totals['revenue'] > 0 ? round($profit / $totals['revenue'] * 100, 1) : null,
        ];
    }

    /**
     * Percentage change from $previous to $current, or null when there is nothing to compare with.
     */
    private function change(float $current, float $previous): ?float
    {
        if ($previous == 0.0) {
            return null;
        }

        return round(($current - $previous) / abs($previous) * 100, 1);
    }

    public function render()
    {
        $businesses = Auth::user()->assignedBusinesses()->orderBy('name')->get(['businesses.id', 'businesses.name', 'businesses.type', 'businesses.address']);
        $businessIds = $businesses->pluck('id');

        [$from, $to] = $this->range();
        [$previousFrom, $previousTo] = $this->previousRange($from, $to);
        $rows = $this->totals($businessIds, $from, $to);
        $current = $this->sum($rows);
        $previous = $this->sum($this->totals($businessIds, $previousFrom, $previousTo));

        // Six months, ending with the month in which the period ends
        $lastMonth = $to->copy()->min(today())->startOfMonth();
        $months = $this->totals($businessIds, $lastMonth->copy()->subMonths(self::TREND_MONTHS - 1), $lastMonth->copy()->endOfMonth(), 7)->groupBy('key');
        $trend = collect(range(self::TREND_MONTHS - 1, 0))->map(function (int $monthsBack) use ($lastMonth, $months, $from, $to) {
            $month = $lastMonth->copy()->subMonths($monthsBack);

            return [
                'key' => $month->format('Y-m'),
                'label' => $month->translatedFormat('M'),
                'long' => $month->translatedFormat('F Y'),
                'selected' => $from->isSameDay($month) && $to->isSameDay($month->copy()->endOfMonth()),
            ] + $this->sum($months->get($month->format('Y-m'), collect()));
        });

        $oneDay = $from->isSameDay($to);
        $series = $oneDay
            ? $this->hourlyRevenue($businessIds, $from)
            : $this->perDayOrMonth($rows, 'key', $from, $to, fn (Collection $rows) => ['revenue' => round((float) $rows->sum('revenue'), 2)]);

        $perBusiness = $rows->groupBy('business');
        $locations = $businesses->map(fn ($business) => [
            'id' => $business->id,
            'name' => $business->name,
            'type' => $business->type,
            'address' => $business->address,
        ] + $this->sum($perBusiness->get($business->id, collect())))
            ->sortByDesc('revenue')
            ->values();

        return view('livewire.owner.dashboard', [
            'periods' => $this->periods(),
            'from' => $from,
            'to' => $to,
            'previousFrom' => $previousFrom,
            'previousTo' => $previousTo,
            'businessCount' => $businesses->count(),
            'current' => $current,
            'changes' => collect(['revenue', 'expenses', 'purchases', 'profit'])->mapWithKeys(fn (string $key) => [$key => $this->change($current[$key], $previous[$key])]),
            'trend' => $trend,
            'trendTicks' => $this->axisTicks(max((float) $trend->max('revenue'), (float) $trend->max('costs'))),
            'series' => $series,
            'seriesTicks' => $this->axisTicks((float) $series->max('revenue')),
            'oneDay' => $oneDay,
            // Days that have passed, so that an unfinished period has a fair average
            'days' => (int) $from->diffInDays($to->copy()->min(today())) + 1,
            'locations' => $locations,
            'activeLocations' => $locations->filter(fn ($location) => $location['revenue'] > 0 || $location['costs'] > 0)->count(),
            // One owner can have businesses with different settings, so the totals use the standard ones
            'format' => new ReportFormat(new CarwashSetting(CarwashSetting::getDefaults())),
        ]);
    }
}
