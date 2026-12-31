<?php

namespace App\Livewire\Owner\Reports;

use App\Models\sales as SalesModel;
use App\Models\staffs;
use App\Support\ReportFormat;
use App\Support\StaffCommissions;
use App\Traits\HasBusinessAccess;
use App\Traits\HasChartAxis;
use App\Traits\HasReportPeriod;
use App\Traits\HasReportTable;
use App\Traits\WithPrintMode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app-owner')]
class Staffcommisions extends Component
{
    use HasBusinessAccess, HasChartAxis, HasReportPeriod, HasReportTable, WithPagination, WithPrintMode;

    protected $paginationTheme = 'bootstrap';

    /** Sortable columns of the list of sales: field => column */
    private const LINE_SORTS = ['date' => 'sales.sale_date', 'staff' => 'staffs.name', 'name' => 'items.name', 'amount' => 'amount', 'commission' => 'commission'];

    private const GROUP_SORTS = ['name', 'services', 'amount', 'commission', 'share'];

    #[Url]
    public $business_id = '';

    #[Url]
    public $staff_id = '';

    #[Url]
    public $tab = 'staff';

    public $perPage = 25;

    public $sortBy = '';

    public $sortDirection = 'desc';

    /** @var array<string, string> id => name */
    #[Locked]
    public array $businesses = [];

    public function mount()
    {
        $this->businesses = $this->getAccessibleBusinesses()->active()->orderBy('name')->pluck('name', 'id')->all();

        // The business can come from the address bar, so only accept one of the user's own
        if (! array_key_exists($this->business_id, $this->businesses)) {
            $this->business_id = array_key_first($this->businesses) ?? '';
        }
        $this->normalisePeriod();
    }

    public function updated(string $property): void
    {
        if ($property === 'business_id') {
            $this->authorizeBusiness($this->business_id);
            $this->staff_id = ''; // works for the other business
        }

        if (in_array($property, ['business_id', 'staff_id', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    protected function periodChanged(): void
    {
        $this->resetPage();
    }

    public function setTab($tab)
    {
        $this->tab = array_key_exists($tab, $this->tabs()) ? $tab : 'staff';
        $this->reset(['sortBy', 'sortDirection']);
        $this->resetPage();
    }

    /** Show the sales of one staff member. */
    public function showStaff($staff)
    {
        $this->staff_id = $staff;
        $this->setTab('detailed');
    }

    /** Sort the table; the same column again flips the direction. */
    public function sortTable(string $field): void
    {
        if (! in_array($field, $this->tab === 'detailed' ? array_keys(self::LINE_SORTS) : self::GROUP_SORTS, true)) {
            return;
        }

        $this->sortDirection = $this->sortBy === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : (in_array($field, ['name', 'staff'], true) ? 'asc' : 'desc');
        $this->sortBy = $field;
        $this->resetPage();
    }

    /** @return array<string, array{label: string, column: string, icon: string}> */
    private function tabs(): array
    {
        return [
            'staff' => ['label' => __('By staff'), 'column' => __('Staff'), 'icon' => 'ti-users'],
            'product' => ['label' => __('By product or service'), 'column' => __('Product'), 'icon' => 'ti-package'],
            'date' => ['label' => __('By date'), 'column' => __('Date'), 'icon' => 'ti-calendar'],
            'detailed' => ['label' => __('Every sale'), 'column' => __('Product'), 'icon' => 'ti-list-details'],
        ];
    }

    private function table(StaffCommissions $report, Collection $groups): LengthAwarePaginator
    {
        $direction = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        if ($this->tab === 'detailed') {
            return $this->paginateForPrint($report->details()
                ->orderBy(self::LINE_SORTS[$this->sortBy] ?? self::LINE_SORTS['date'], $direction)
                ->orderBy('sales_items.id'), $this->rowsPerPage());
        }
        $sort = in_array($this->sortBy, self::GROUP_SORTS, true) ? $this->sortBy : ($this->tab === 'date' ? 'name' : 'commission');

        return $this->paginateRows($this->sortRows($groups, $sort, $direction));
    }

    public function invoiceNumber(string $saleId): string
    {
        return (new SalesModel)->forceFill(['id' => $saleId])->invoice_number;
    }

    public function render()
    {
        if (! $this->business_id) {
            return view('livewire.owner.reports.staffcommisions');
        }

        // Checked on every request, because access can be taken away while the page is open
        $this->authorizeBusiness($this->business_id);
        $this->tab = array_key_exists($this->tab, $this->tabs()) ? $this->tab : 'staff';

        $staffList = staffs::where('business_id', $this->business_id)->orderBy('name')->pluck('name', 'id');
        $this->staff_id = $staffList->has($this->staff_id) ? $this->staff_id : '';

        [$from, $to] = $this->range();
        [$previousFrom, $previousTo] = $this->previousRange($from, $to);
        $report = new StaffCommissions($this->business_id, $from, $to, $this->staff_id ?: null);
        $byStaff = $report->byStaff();
        $byDate = $report->byDate();
        $byProduct = $report->byProduct();
        $sellers = fn (Collection $rows) => ['sellers' => $rows->where('services', '>', 0)->count()];
        $totals = StaffCommissions::sum($byDate) + $sellers($byStaff);
        $earlier = new StaffCommissions($this->business_id, $previousFrom, $previousTo, $this->staff_id ?: null);
        $before = $earlier->totals() + $sellers($earlier->byStaff());
        $trend = $this->perDayOrMonth($byDate, 'key', $from, $to, fn (Collection $rows) => [
            'note' => __('Sales').': '.ReportFormat::forBusiness($this->business_id)->money((float) $rows->sum('amount')),
            'commission' => round((float) $rows->sum('commission'), 2),
        ]);
        $user = Auth::user();

        return view('livewire.owner.reports.staffcommisions', [
            'periods' => $this->periods(),
            'tabs' => $this->tabs(),
            'from' => $from,
            'to' => $to,
            'previousFrom' => $previousFrom,
            'previousTo' => $previousTo,
            'staffList' => $staffList,
            'staffCount' => $byStaff->count(),
            'totals' => $totals,
            'changes' => collect($totals)->map(fn ($value, string $key) => $before[$key] > 0 ? round(($value - $before[$key]) / $before[$key] * 100, 1) : null),
            'trend' => $trend,
            'ticks' => $this->axisTicks((float) $trend->max('commission')),
            'topStaff' => $byStaff->where('commission', '>', 0)->sortByDesc('commission')->take(5)->values(),
            'topProducts' => $byProduct->where('commission', '>', 0)->sortByDesc('commission')->take(5)->values(),
            'tooHigh' => $byStaff->filter(fn (array $row) => $row['percentage'] && $row['rate'] > 100)->pluck('name'),
            'withoutStaff' => $this->staff_id ? 0 : $report->withoutStaff(),
            'rows' => $this->table($report, ['staff' => $byStaff, 'product' => $byProduct, 'date' => $byDate][$this->tab] ?? collect()),
            'format' => ReportFormat::forBusiness($this->business_id),
            'canOpenInvoice' => $user->can('view_sale') && $user->canAccessModule('pos'),
        ]);
    }
}
