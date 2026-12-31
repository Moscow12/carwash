<?php

namespace App\Livewire\Owner\Reports;

use App\Support\ProfitReport;
use App\Support\ReportFormat;
use App\Traits\HasBusinessAccess;
use App\Traits\HasChartAxis;
use App\Traits\HasReportPeriod;
use App\Traits\WithPrintMode;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app-owner')]
class Profitandloss extends Component
{
    use HasBusinessAccess, HasChartAxis, HasReportPeriod, WithPrintMode;

    /** Rows of a breakdown on the screen before "Show all"; prints always have every row. */
    public const ROWS = 15;

    private const SORTS = ['name', 'quantity', 'sales', 'cost', 'profit', 'margin'];

    #[Url]
    public $business_id = '';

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
        $this->normalisePeriod();
        $this->setTab($this->activeTab);
    }

    public function updatedBusinessId()
    {
        $this->authorizeBusiness($this->business_id);
        $this->showAll = false;
    }

    protected function periodChanged(): void
    {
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
            'format' => ReportFormat::forBusiness($this->business_id),
        ]);
    }
}
