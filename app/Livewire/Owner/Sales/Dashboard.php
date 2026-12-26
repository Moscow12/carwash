<?php

namespace App\Livewire\Owner\Sales;

use App\Models\sales;
use App\Models\sales_item;
use App\Traits\HasChartAxis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app-owner')]
class Dashboard extends Component
{
    use HasChartAxis;

    /** What a sold line earned. POS lines leave `total` empty, so it is worked out from the price. */
    private const LINE_REVENUE = 'COALESCE(NULLIF(total, 0), price * COALESCE(quantity, 1) - COALESCE(discount, 0))';

    /** 7d, 30d, month (so far) or 12m. Everything below the filters follows it, except the "Today" card. */
    #[Url]
    public string $period = '30d';

    /** Optional business filter (empty = all of the user's businesses). */
    public ?string $selectedBusiness = null;

    public Collection $ownerBusinesses;

    public function mount(): void
    {
        $this->ownerBusinesses = Auth::user()->assignedBusinesses()
            ->active()
            ->orderBy('name')->get(['id', 'name', 'type']);
        $this->updatedPeriod();

        // With a single active business there is nothing to choose between
        if ($this->ownerBusinesses->count() === 1) {
            $this->selectedBusiness = $this->ownerBusinesses->first()->id;
        }
    }

    public function updatedPeriod(): void
    {
        if (! array_key_exists($this->period, $this->periods())) {
            $this->period = '30d';
        }
    }

    /** @return array<string, string> */
    private function periods(): array
    {
        return [
            '7d' => __('Last 7 days'),
            '30d' => __('Last 30 days'),
            'month' => __('This month'),
            '12m' => __('Last 12 months'),
        ];
    }

    /**
     * The chosen period and the equally long one before it.
     * "This month" is compared with the same days of last month, not the whole of it.
     *
     * @return array{from: Carbon, to: Carbon, previousFrom: Carbon, previousTo: Carbon}
     */
    private function range(): array
    {
        $to = now()->endOfDay();

        [$from, $previousFrom, $previousTo] = match ($this->period) {
            '7d' => [today()->subDays(6), today()->subDays(13), $to->copy()->subDays(7)],
            'month' => [today()->startOfMonth(), today()->startOfMonth()->subMonth(), $to->copy()->subMonthNoOverflow()],
            '12m' => [today()->startOfMonth()->subMonths(11), today()->startOfMonth()->subMonths(23), $to->copy()->subMonthsNoOverflow(12)],
            default => [today()->subDays(29), today()->subDays(59), $to->copy()->subDays(30)],
        };

        return compact('from', 'to', 'previousFrom', 'previousTo');
    }

    /** Business ids in scope for every query on this page. */
    protected function scopedBusinessIds(): Collection
    {
        $ids = Auth::user()->assignedBusinesses()->pluck('id');

        return $this->selectedBusiness ? $ids->intersect([$this->selectedBusiness])->values() : $ids;
    }

    /** Sales that count: everything except cancelled ones, as on the sales list and the main dashboard. */
    private function countedSales(Collection $businessIds): Builder
    {
        return sales::whereIn('business_id', $businessIds)->where('sale_status', '!=', 'canceled');
    }

    /**
     * Sales count and revenue per day that had sales, keyed by Y-m-d.
     *
     * @return Collection<string, array{date: string, count: int, revenue: float}>
     */
    private function salesByDay(Collection $businessIds, Carbon $from, Carbon $to): Collection
    {
        return $this->countedSales($businessIds)
            ->whereBetween('sale_date', [$from, $to])
            ->selectRaw('DATE(sale_date) as d, COUNT(*) as sale_count, SUM(total_amount) as revenue')
            ->groupBy('d')
            ->toBase()
            ->get()
            ->mapWithKeys(fn ($row) => [(string) $row->d => ['date' => (string) $row->d, 'count' => (int) $row->sale_count, 'revenue' => (float) $row->revenue]]);
    }

    /** @return array{count: int, revenue: float, average: float} */
    private function totals(Collection $days): array
    {
        $count = (int) $days->sum('count');
        $revenue = (float) $days->sum('revenue');

        return ['count' => $count, 'revenue' => $revenue, 'average' => $count > 0 ? $revenue / $count : 0.0];
    }

    /** Percentage change, or null when there is nothing to compare with. */
    private function change(float $current, float $previous): ?float
    {
        return $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null;
    }

    /**
     * One point per day, or per month for the 12-month view, including the ones without sales.
     *
     * @return Collection<int, array{short: string, label: string, count: int, revenue: float}>
     */
    private function trend(Collection $days, Carbon $from, Carbon $to): Collection
    {
        $monthly = $this->period === '12m';
        $byKey = $monthly ? $days->groupBy(fn ($day) => substr($day['date'], 0, 7)) : $days->map(fn ($day) => [$day]);
        $points = collect();

        for ($date = $from->copy(); $date <= $to; $monthly ? $date->addMonth() : $date->addDay()) {
            $rows = collect($byKey[$date->format($monthly ? 'Y-m' : 'Y-m-d')] ?? []);
            $points->push([
                'short' => $date->translatedFormat($monthly ? 'M' : ($this->period === '7d' ? 'D' : 'j M')),
                'label' => $date->translatedFormat($monthly ? 'F Y' : 'D, j M Y'),
                'count' => (int) $rows->sum('count'),
                'revenue' => (float) $rows->sum('revenue'),
            ]);
        }

        return $points;
    }

    /**
     * Average revenue of each weekday, Monday first. Null when that weekday has not come round in the period.
     *
     * @return Collection<int, array{short: string, label: string, average: ?float}>
     */
    private function weekdays(Collection $days, Carbon $from, Carbon $to): Collection
    {
        $occurrences = $revenue = array_fill(1, 7, 0);

        for ($date = $from->copy(); $date <= $to; $date->addDay()) {
            $occurrences[$date->dayOfWeekIso]++;
            $revenue[$date->dayOfWeekIso] += $days[$date->toDateString()]['revenue'] ?? 0;
        }

        $monday = today()->startOfWeek(Carbon::MONDAY);

        return collect(range(1, 7))->map(fn (int $weekday) => [
            'short' => $monday->copy()->addDays($weekday - 1)->translatedFormat('D'),
            'label' => $monday->copy()->addDays($weekday - 1)->translatedFormat('l'),
            'average' => $occurrences[$weekday] ? $revenue[$weekday] / $occurrences[$weekday] : null,
        ]);
    }

    public function render()
    {
        $businessIds = $this->scopedBusinessIds();
        ['from' => $from, 'to' => $to, 'previousFrom' => $previousFrom, 'previousTo' => $previousTo] = $this->range();

        // One query covers the period, the one before it, today and yesterday
        $allDays = $this->salesByDay($businessIds, $previousFrom, $to);
        $between = fn (Carbon $start, Carbon $end) => $allDays->filter(
            fn ($day) => $day['date'] >= $start->toDateString() && $day['date'] <= $end->toDateString()
        );

        $days = $between($from, $to);
        $current = $this->totals($days);
        $previous = $this->totals($between($previousFrom, $previousTo));
        $today = $this->totals($between(today(), today()));
        $yesterday = $this->totals($between(today()->subDay(), today()->subDay()));

        $trend = $this->trend($days, $from, $to);
        $weekdays = $this->weekdays($days, $from, $to);

        $periodSales = fn () => $this->countedSales($businessIds)->whereBetween('sale_date', [$from, $to]);
        $owed = sales::totalsFor($periodSales())['unpaid'];

        $allTime = $this->countedSales($businessIds)->selectRaw('COUNT(*) as sale_count, COALESCE(SUM(total_amount), 0) as revenue')->toBase()->first();

        return view('livewire.owner.sales.dashboard', [
            'periods' => $this->periods(),
            'from' => $from,
            'to' => $to,
            'previousFrom' => $previousFrom,
            'previousTo' => $previousTo,
            'current' => $current,
            'today' => $today,
            'changes' => [
                'today' => $this->change($today['revenue'], $yesterday['revenue']),
                'revenue' => $this->change($current['revenue'], $previous['revenue']),
                'count' => $this->change($current['count'], $previous['count']),
                'average' => $this->change($current['average'], $previous['average']),
            ],
            'allTime' => ['count' => (int) $allTime->sale_count, 'revenue' => (float) $allTime->revenue],
            'trend' => $trend,
            'trendTicks' => $this->axisTicks((float) $trend->max('revenue')),
            'weekdays' => $weekdays,
            'weekdayTicks' => $this->axisTicks((float) $weekdays->max('average')),
            // Cash handed back as change is not income, so collected is the total less what is still owed
            'owed' => $owed,
            'collected' => max(0, $current['revenue'] - $owed),
            'byChannel' => $periodSales()
                ->selectRaw('sale_type, COUNT(*) as orders, SUM(total_amount) as revenue')
                ->groupBy('sale_type')
                ->orderByDesc('revenue')
                ->toBase()
                ->get(),
            'topItems' => sales_item::query()
                ->whereHas('sale', fn ($sale) => $sale->whereIn('business_id', $businessIds)
                    ->where('sale_status', '!=', 'canceled')
                    ->whereBetween('sale_date', [$from, $to]))
                ->selectRaw('item_id, SUM(COALESCE(quantity, 1)) as qty, SUM('.self::LINE_REVENUE.') as revenue')
                ->groupBy('item_id')
                ->orderByDesc('revenue')
                ->with('item:id,name')
                ->limit(8)
                ->get(),
            'recentSales' => $periodSales()
                ->with(['business:id,name', 'customer:id,name'])
                ->withCount('items')
                ->latest('sale_date')
                ->latest()
                ->limit(8)
                ->get(),
            'businesses' => $this->ownerBusinesses,
            'hasBusiness' => $businessIds->isNotEmpty(),
        ]);
    }
}
