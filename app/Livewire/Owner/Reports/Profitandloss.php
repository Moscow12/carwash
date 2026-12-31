<?php

namespace App\Livewire\Owner\Reports;

use App\Models\CarwashSetting;
use App\Support\ProfitReport;
use App\Traits\HasBusinessAccess;
use App\Traits\HasChartAxis;
use App\Traits\WithPrintMode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.app-owner')]
class Profitandloss extends Component
{
    use HasBusinessAccess, HasChartAxis, WithPrintMode;

    /** Rows of a breakdown on the screen before "Show all"; prints always have every row. */
    public const ROWS = 15;

    private const SORTS = ['name', 'quantity', 'sales', 'cost', 'profit', 'margin'];

    #[Url]
    public $business_id = '';

    #[Url]
    public $date_filter = 'this_month';

    #[Url]
    public $start_date = '';

    #[Url]
    public $end_date = '';

    #[Url(as: 'by')]
    public $activeTab = 'products';

    /** @var array<string, string> id => name */
    #[Locked]
    public array $businesses = [];

    /** Empty keeps each breakdown's own order */
    public $sortBy = '';

    public $sortDirection = 'desc';

    public bool $showAll = false;

    /** Print all five breakdowns instead of the open one */
    public bool $printEverything = false;

    public function mount()
    {
        $this->businesses = $this->getAccessibleBusinesses()->active()->orderBy('name')->pluck('name', 'id')->all();

        // These can come from the address bar, so only accept known values and the user's own businesses
        if (! array_key_exists($this->business_id, $this->businesses)) {
            $this->business_id = array_key_first($this->businesses) ?? '';
        }
        $this->updatedDateFilter();
        $this->setTab($this->activeTab);
    }

    public function updatedBusinessId()
    {
        $this->authorizeBusiness($this->business_id);
        $this->showAll = false;
    }

    public function updatedDateFilter()
    {
        if (! array_key_exists($this->date_filter, $this->periods())) {
            $this->date_filter = 'this_month';
        }

        if ($this->date_filter !== 'custom') {
            $this->start_date = $this->end_date = '';
        } elseif (! $this->start_date && ! $this->end_date) {
            $this->start_date = today()->startOfMonth()->toDateString();
            $this->end_date = today()->toDateString();
        }
        $this->showAll = false;
    }

    public function setTab($tab)
    {
        $this->activeTab = array_key_exists($tab, $this->tabs()) ? $tab : 'products';
        $this->reset(['sortBy', 'sortDirection', 'showAll']);
    }

    /** Sort the breakdown; the same column again flips the direction. */
    public function sortTable(string $field): void
    {
        if (! in_array($field, self::SORTS, true)) {
            return;
        }

        $this->sortDirection = $this->sortBy === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : ($field === 'name' ? 'asc' : 'desc');
        $this->sortBy = $field;
    }

    /** @return array<string, string> */
    private function periods(): array
    {
        return [
            'today' => __('Today'),
            'yesterday' => __('Yesterday'),
            'last_7_days' => __('Last 7 Days'),
            'last_30_days' => __('Last 30 Days'),
            'this_month' => __('This Month'),
            'last_month' => __('Last Month'),
            'this_month_last_year' => __('This month last year'),
            'this_year' => __('This Year'),
            'last_year' => __('Last Year'),
            'current_fy' => __('Current financial year'),
            'last_fy' => __('Last financial year'),
            'custom' => __('Custom Range'),
        ];
    }

    /** @return array<string, array{label: string, column: string, icon: string}> */
    private function tabs(): array
    {
        return [
            'products' => ['label' => __('By product'), 'column' => __('Product'), 'icon' => 'ti-package'],
            'categories' => ['label' => __('By category'), 'column' => __('Category'), 'icon' => 'ti-tags'],
            'customers' => ['label' => __('By customer'), 'column' => __('Customer'), 'icon' => 'ti-users'],
            'date' => ['label' => __('By date'), 'column' => __('Date'), 'icon' => 'ti-calendar'],
            'day' => ['label' => __('By day of week'), 'column' => __('Day'), 'icon' => 'ti-calendar-week'],
        ];
    }

    /** @return array{0: Carbon, 1: Carbon} first and last day */
    private function range(): array
    {
        $today = today();
        // The financial year starts on 1 July
        $year = $today->copy()->setDate($today->month >= 7 ? $today->year : $today->year - 1, 7, 1);

        [$from, $to] = match ($this->date_filter) {
            'today' => [$today, $today],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
            'last_7_days' => [$today->copy()->subDays(6), $today],
            'last_30_days' => [$today->copy()->subDays(29), $today],
            'this_month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            // Without overflow: a month before 31 December is November, not 1 December
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'this_month_last_year' => [$today->copy()->subYearNoOverflow()->startOfMonth(), $today->copy()->subYearNoOverflow()->endOfMonth()],
            'last_year' => [$today->copy()->subYearNoOverflow()->startOfYear(), $today->copy()->subYearNoOverflow()->endOfYear()],
            'current_fy' => [$year, $year->copy()->addYear()->subDay()],
            'last_fy' => [$year->copy()->subYear(), $year->copy()->subDay()],
            'custom' => [$this->day($this->start_date) ?? $today->copy()->startOfYear(), $this->day($this->end_date) ?? $today],
            default => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
        };

        return $from <= $to ? [$from, $to] : [$to, $from];
    }

    private function day(?string $date): ?Carbon
    {
        try {
            return $date ? Carbon::createFromFormat('!Y-m-d', $date) : null;
        } catch (Throwable) {
            return null; // half typed, or edited in the address bar
        }
    }

    /**
     * The period to compare with. An unfinished month or year is compared with the same days of the one before it.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function previousRange(Carbon $from, Carbon $to): array
    {
        $to = $to->copy()->min(today());

        if (in_array($this->date_filter, ['this_month', 'last_month'], true)) {
            $start = $from->copy()->subMonthNoOverflow();

            return [$start, $to->isLastOfMonth() ? $start->copy()->endOfMonth() : $to->copy()->subMonthNoOverflow()];
        }

        if (in_array($this->date_filter, ['this_month_last_year', 'this_year', 'last_year', 'current_fy', 'last_fy'], true)) {
            return [$from->copy()->subYearNoOverflow(), $to->copy()->subYearNoOverflow()];
        }

        $days = max(1, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1);

        return [$from->copy()->subDays($days), $from->copy()->subDay()];
    }

    /** @return Collection<int, array<string, mixed>> */
    private function breakdown(ProfitReport $report, string $tab): Collection
    {
        $rows = match ($tab) {
            'categories' => $report->byCategory(),
            'customers' => $report->byCustomer(),
            'date' => $report->byDate(),
            'day' => $report->byDay(),
            default => $report->byProduct(),
        };

        if ($tab !== $this->activeTab || ! in_array($this->sortBy, self::SORTS, true)) {
            return $rows;
        }

        // Dates and weekdays sort in calendar order, not alphabetically
        $field = $this->sortBy === 'name' && in_array($tab, ['date', 'day'], true) ? 'key' : $this->sortBy;

        return $rows->sortBy(fn (array $row) => $field === 'name' ? mb_strtolower($row['name']) : $row[$field], SORT_REGULAR, $this->sortDirection === 'desc')->values();
    }

    /** @return array{sales: float, profit: float, expenses: float, net: float} */
    private function headline(array $totals, float $expenses): array
    {
        return ['sales' => $totals['sales'], 'profit' => $totals['profit'], 'expenses' => $expenses, 'net' => round($totals['profit'] - $expenses, 2)];
    }

    /**
     * Axis values around zero, because a profit can be a loss.
     *
     * @return array<int, float>
     */
    private function ticks(Collection $trend): array
    {
        $low = -min(0, (float) $trend->min('profit'));
        $ticks = $this->axisTicks(max((float) $trend->max('sales'), (float) $trend->max('profit'), $low));
        $step = $ticks[1];

        return $low > 0 ? [...array_map(fn ($i) => -$i * $step, range((int) ceil($low / $step), 1)), ...$ticks] : $ticks;
    }

    public function render()
    {
        $shared = ['periods' => $this->periods(), 'tabs' => $this->tabs()];

        if (! $this->business_id) {
            return view('livewire.owner.reports.profitandloss', $shared);
        }

        // Checked on every request, because access can be taken away while the page is open
        $this->authorizeBusiness($this->business_id);

        [$from, $to] = $this->range();
        [$previousFrom, $previousTo] = $this->previousRange($from, $to);
        $report = new ProfitReport($this->business_id, $from, $to);
        $previous = new ProfitReport($this->business_id, $previousFrom, $previousTo);

        $totals = $report->totals();
        $expenses = $report->expenses();
        $current = $this->headline($totals, round((float) $expenses->sum('amount'), 2));
        $before = $this->headline($previous->totals(), round((float) $previous->expenses()->sum('amount'), 2));
        $trend = $report->trend();
        $openTabs = $this->printing && $this->printEverything ? array_keys($this->tabs()) : [$this->activeTab];

        return view('livewire.owner.reports.profitandloss', $shared + [
            'from' => $from,
            'to' => $to,
            'previousFrom' => $previousFrom,
            'previousTo' => $previousTo,
            'totals' => $totals,
            'expenses' => $expenses,
            'current' => $current,
            'changes' => collect($current)->map(fn (float $value, string $key) => $before[$key] > 0 ? round(($value - $before[$key]) / $before[$key] * 100, 1) : null),
            'trend' => $trend,
            'ticks' => $this->ticks($trend),
            'stock' => $report->stock(),
            'purchases' => $report->purchases(),
            'stockLosses' => $report->stockLosses(),
            'unexplained' => $report->unexplained(),
            'withoutCost' => $report->productsWithoutCost(),
            'breakdowns' => collect($openTabs)->mapWithKeys(fn (string $tab) => [$tab => $this->breakdown($report, $tab)]),
            'settings' => CarwashSetting::where('business_id', $this->business_id)->first() ?? new CarwashSetting(CarwashSetting::getDefaults()),
        ]);
    }
}
