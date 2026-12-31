<?php

namespace App\Livewire\Owner\Reports;

use App\Models\category;
use App\Models\customers;
use App\Models\sales as SalesModel;
use App\Support\ProfitReport;
use App\Support\ReportFormat;
use App\Traits\HasBusinessAccess;
use App\Traits\HasChartAxis;
use App\Traits\HasReportPeriod;
use App\Traits\WithPrintMode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * What was sold. Every figure, chart and table is worked out from the same filtered lines of completed sales
 * (see lines()), so they always add up to each other, and to the profit and loss report.
 */
#[Layout('components.layouts.app-owner')]
class Sales extends Component
{
    use HasBusinessAccess, HasChartAxis, HasReportPeriod, WithPagination, WithPrintMode;

    protected $paginationTheme = 'bootstrap';

    private const AMOUNT = '(sales_items.price * sales_items.quantity - COALESCE(sales_items.discount, 0))';

    /** Sortable columns per kind of table: field => SQL */
    private const LINE_SORTS = ['date' => 'sales.sale_date', 'name' => 'items.name', 'quantity' => 'sales_items.quantity', 'amount' => self::AMOUNT];

    private const GROUP_SORTS = ['name', 'orders', 'quantity', 'discount', 'cash', 'credit', 'amount'];

    #[Url]
    public $business_id = '';

    #[Url]
    public $search = '';

    #[Url]
    public $customer_id = '';

    #[Url]
    public $category_id = '';

    #[Url]
    public $payment_method = '';

    #[Url]
    public $start_time = '';

    #[Url]
    public $end_time = '';

    #[Url]
    public $activeTab = 'detailed';

    public $perPage = 25;

    public bool $showFilters = false;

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
        $this->setTab($this->activeTab, keepPage: true);
        $this->showFilters = $this->filtered();
    }

    public function updated(string $property): void
    {
        if ($property === 'business_id') {
            $this->authorizeBusiness($this->business_id);
            $this->reset(['customer_id', 'category_id']); // they belong to the other business
        }

        if (in_array($property, ['business_id', 'search', 'customer_id', 'category_id', 'payment_method', 'start_time', 'end_time', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    protected function periodChanged(): void
    {
        $this->resetPage();
    }

    public function setTab($tab, bool $keepPage = false)
    {
        $this->activeTab = array_key_exists($tab, $this->tabs()) ? $tab : 'detailed';
        $this->reset(['sortBy', 'sortDirection']);

        if (! $keepPage) {
            $this->resetPage();
        }
    }

    /** Sort the table; the same column again flips the direction. */
    public function sortTable(string $field): void
    {
        if (! in_array($field, $this->activeTab === 'detailed' ? array_keys(self::LINE_SORTS) : self::GROUP_SORTS, true)) {
            return;
        }

        $this->sortDirection = $this->sortBy === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : ($field === 'name' ? 'asc' : 'desc');
        $this->sortBy = $field;
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset(['search', 'customer_id', 'category_id', 'payment_method', 'start_time', 'end_time']);
        $this->resetPage();
    }

    /** @return array<string, array{label: string, column: string, icon: string}> */
    private function tabs(): array
    {
        return [
            'detailed' => ['label' => __('Every item sold'), 'column' => __('Product'), 'icon' => 'ti-list-details'],
            'grouped' => ['label' => __('By product'), 'column' => __('Product'), 'icon' => 'ti-package'],
            'category' => ['label' => __('By category'), 'column' => __('Category'), 'icon' => 'ti-tags'],
            'customer' => ['label' => __('By customer'), 'column' => __('Customer'), 'icon' => 'ti-users'],
            'date' => ['label' => __('By date'), 'column' => __('Date'), 'icon' => 'ti-calendar'],
        ];
    }

    /** Whether the page shows only a part of the sales of the period. */
    private function filtered(): bool
    {
        return trim((string) $this->search) !== '' || $this->customer_id || $this->category_id || $this->payment_method || $this->time($this->start_time) || $this->time($this->end_time);
    }

    private function time(?string $time): ?string
    {
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $time) ? $time : null;
    }

    /** The filtered lines between two days. Lines of deleted products, categories and customers stay in. */
    private function lines(Carbon $from, Carbon $to): Builder
    {
        $startTime = $this->time($this->start_time);
        $endTime = $this->time($this->end_time);
        $search = trim((string) $this->search);

        return DB::table('sales_items')
            ->join('sales', 'sales.id', '=', 'sales_items.sale_id')
            ->leftJoin('items', 'items.id', '=', 'sales_items.item_id')
            ->leftJoin('categories', 'categories.id', '=', 'items.category_id')
            ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
            ->where('sales.business_id', $this->business_id)
            ->where('sales.sale_status', 'completed')
            ->whereNull('sales.deleted_at')
            // sale_date is a text column: comparing with plain dates also works for values without a time
            ->where('sales.sale_date', '>=', $from->toDateString().($startTime ? " {$startTime}:00" : ''))
            ->where('sales.sale_date', '<', $endTime
                ? $to->copy()->setTimeFromTimeString($endTime)->addMinute()->toDateTimeString() // the whole last minute
                : $to->copy()->addDay()->toDateString())
            ->when($this->customer_id, fn (Builder $query, $customer) => $query->where('sales.customer_id', $customer))
            ->when($this->category_id, fn (Builder $query, $category) => $query->where('items.category_id', $category))
            ->when(in_array($this->payment_method, ['cash', 'credit'], true), fn (Builder $query) => $query->where('sales.payment_type', $this->payment_method))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search) {
                $query->where('items.name', 'like', "%{$search}%")->orWhere('items.barcode', 'like', "%{$search}%");

                if (ctype_digit($sku = ltrim($search, '#'))) {
                    $query->orWhere('items.sku', (int) $sku);
                }
            }));
    }

    private function sums(): string
    {
        $amount = self::AMOUNT;

        return "COUNT(DISTINCT sales.id) as orders, SUM(sales_items.quantity) as quantity, SUM(COALESCE(sales_items.discount, 0)) as discount, SUM({$amount}) as amount, "
            ."SUM(CASE WHEN sales.payment_type = 'credit' THEN {$amount} ELSE 0 END) as credit, "
            ."SUM(CASE WHEN sales.payment_type = 'credit' THEN 0 ELSE {$amount} END) as cash";
    }

    /** @return array{orders: int, quantity: float, discount: float, amount: float, cash: float, credit: float, average: float} */
    private function totals(Carbon $from, Carbon $to): array
    {
        $row = $this->lines($from, $to)->selectRaw($this->sums())->first();
        $amount = round((float) $row->amount, 2);

        return [
            'orders' => (int) $row->orders,
            'quantity' => (float) $row->quantity,
            'discount' => round((float) $row->discount, 2),
            'amount' => $amount,
            'cash' => round((float) $row->cash, 2),
            'credit' => round((float) $row->credit, 2),
            'average' => $row->orders > 0 ? round($amount / $row->orders, 2) : 0.0,
        ];
    }

    /** One row per product, category, customer or date, with its sums, and its name as "name". */
    private function grouped(string $tab, Carbon $from, Carbon $to): Builder
    {
        [$key, $columns] = match ($tab) {
            'category' => ['items.category_id', ['categories.name']],
            'customer' => ['sales.customer_id', ['customers.name']],
            'date' => ['DATE(sales.sale_date)', []],
            default => ['sales_items.item_id', ['items.name', 'items.sku']],
        };

        return $this->lines($from, $to)
            ->selectRaw("{$key} as group_key")
            ->when($tab === 'date', fn (Builder $query) => $query->selectRaw("{$key} as name"), fn (Builder $query) => $query->addSelect(array_map(fn (string $column) => $column.' as '.Str::after($column, '.'), $columns)))
            ->selectRaw($this->sums())
            ->groupByRaw($key)
            ->when($columns, fn (Builder $query) => $query->groupBy($columns));
    }

    private function table(Carbon $from, Carbon $to): LengthAwarePaginator
    {
        $perPage = in_array((int) $this->perPage, [10, 25, 50, 100], true) ? (int) $this->perPage : 25;
        $direction = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        if ($this->activeTab !== 'detailed') {
            $sort = in_array($this->sortBy, self::GROUP_SORTS, true) ? $this->sortBy : ($this->activeTab === 'date' ? 'name' : 'amount');

            return $this->paginateForPrint($this->grouped($this->activeTab, $from, $to)->orderBy($sort, $direction)->orderBy('group_key'), $perPage);
        }

        return $this->paginateForPrint($this->lines($from, $to)
            ->select(['sales_items.id', 'sales_items.sale_id', 'sales_items.quantity', 'sales_items.price', 'sales_items.discount', 'sales.sale_date', 'sales.payment_type', 'sales.payment_status',
                'items.name as product_name', 'items.sku', 'customers.name as customer_name'])
            ->selectRaw(self::AMOUNT.' as amount')
            ->orderByRaw((self::LINE_SORTS[$this->sortBy] ?? self::LINE_SORTS['date']).' '.$direction)
            ->orderBy('sales_items.id'), $perPage);
    }

    /**
     * Sales per day, or per month for more than two months, including the ones without sales.
     *
     * @param  Collection<string, object>  $days  keyed by Y-m-d
     * @return Collection<int, array{short: string, label: string, note: string, sales: float}>
     */
    private function trend(Collection $days, Carbon $from, Carbon $to): Collection
    {
        $monthly = $from->diffInDays($to) > 62;
        $end = $to->copy()->min(today());
        $sums = $days->groupBy(fn (object $row) => substr((string) $row->group_key, 0, $monthly ? 7 : 10));

        $points = collect();
        for ($day = $monthly ? $from->copy()->startOfMonth() : $from->copy(); $day <= $end; $monthly ? $day->addMonth() : $day->addDay()) {
            $rows = $sums->get($day->format($monthly ? 'Y-m' : 'Y-m-d'), collect());
            $orders = (int) $rows->sum('orders');
            $points->push([
                'short' => $day->translatedFormat($monthly ? 'M Y' : 'j M'),
                'label' => $day->translatedFormat($monthly ? 'F Y' : 'D, j M Y'),
                'note' => trans_choice(':count sale|:count sales', $orders, ['count' => number_format($orders)]),
                'sales' => round((float) $rows->sum('amount'), 2),
            ]);
        }

        return $points;
    }

    /**
     * Sales of each day of the week in the period, Monday first.
     *
     * @param  Collection<string, object>  $days
     * @return Collection<int, array{label: string, short: string, amount: float, orders: int}>
     */
    private function weekdays(Collection $days): Collection
    {
        $sums = $days->groupBy(fn (object $row) => Carbon::parse($row->group_key)->isoWeekday());

        return collect(range(1, 7))->map(function (int $day) use ($sums) {
            $date = Carbon::parse('2024-01-01')->addDays($day - 1); // a Monday
            $rows = $sums->get($day, collect());

            return ['label' => $date->translatedFormat('l'), 'short' => $date->translatedFormat('D'), 'amount' => (float) $rows->sum('amount'), 'orders' => (int) $rows->sum('orders')];
        });
    }

    /** @return array{color: string, label: string, status: ?string, status_color: string} */
    public function paymentIndicator(?string $type, ?string $status): array
    {
        $statuses = ['paid' => [__('Paid'), 'success'], 'partial' => [__('Partial'), 'info'], 'unpaid' => [__('Unpaid'), 'danger']];
        [$label, $color] = $statuses[$status ?: 'unpaid'] ?? $statuses['unpaid'];

        return $type === 'credit'
            ? ['color' => 'warning', 'label' => __('Credit'), 'status' => $label, 'status_color' => $color]
            // A cash sale is paid, so only a part payment is worth a note
            : ['color' => 'success', 'label' => __('Cash'), 'status' => $status === 'partial' ? $label : null, 'status_color' => $color];
    }

    public function invoiceNumber(string $saleId): string
    {
        return (new SalesModel)->forceFill(['id' => $saleId])->invoice_number;
    }

    public function render()
    {
        $shared = ['periods' => $this->periods(), 'tabs' => $this->tabs()];

        if (! $this->business_id) {
            return view('livewire.owner.reports.sales', $shared);
        }

        // Checked on every request, because access can be taken away while the page is open
        $this->authorizeBusiness($this->business_id);

        [$from, $to] = $this->range();
        [$previousFrom, $previousTo] = $this->previousRange($from, $to);
        $totals = $this->totals($from, $to);
        $before = $this->totals($previousFrom, $previousTo);
        $days = $this->grouped('date', $from, $to)->get();
        $trend = $this->trend($days, $from, $to);
        $weekdays = $this->weekdays($days);
        $filtered = $this->filtered();
        $user = Auth::user();

        return view('livewire.owner.reports.sales', $shared + [
            'from' => $from,
            'to' => $to,
            'previousFrom' => $previousFrom,
            'previousTo' => $previousTo,
            'totals' => $totals,
            'changes' => collect($totals)->map(fn ($value, string $key) => $before[$key] > 0 ? round(($value - $before[$key]) / $before[$key] * 100, 1) : null),
            'trend' => $trend,
            'ticks' => $this->axisTicks((float) $trend->max('sales')),
            'weekdays' => $weekdays,
            'weekdayTicks' => $this->axisTicks((float) $weekdays->max('amount')),
            'topProducts' => $this->grouped('grouped', $from, $to)->orderByDesc('amount')->limit(5)->get(),
            'topCategories' => $this->grouped('category', $from, $to)->orderByDesc('amount')->limit(5)->get(),
            'rows' => $this->table($from, $to),
            'filtered' => $filtered,
            // Only for the whole period: a part of it cannot be compared with complete sales
            'unexplained' => $filtered ? ['count' => 0, 'amount' => 0.0] : (new ProfitReport($this->business_id, $from, $to))->unexplained(),
            'categories' => category::where('business_id', $this->business_id)->orderBy('name')->pluck('name', 'id'),
            'customers' => customers::where('business_id', $this->business_id)->orderBy('name')->pluck('name', 'id'),
            'format' => ReportFormat::forBusiness($this->business_id),
            'canOpenInvoice' => $user->can('view_sale') && $user->canAccessModule('pos'),
        ]);
    }
}
