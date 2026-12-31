<?php

namespace App\Livewire\Owner\Reports;

use App\Models\category;
use App\Models\items;
use App\Models\unit;
use App\Support\ReportFormat;
use App\Support\StockReport;
use App\Traits\HasBusinessAccess;
use App\Traits\WithPrintMode;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app-owner')]
class Stock extends Component
{
    use HasBusinessAccess, WithPagination, WithPrintMode;

    protected $paginationTheme = 'bootstrap';

    private const ITEM_SORTS = ['name', 'stock', 'days_left', 'recent', 'cost_price', 'price', 'cost', 'sale', 'profit'];

    private const CATEGORY_SORTS = ['name', 'items', 'low', 'out', 'cost', 'sale', 'profit'];

    #[Url]
    public $business_id = '';

    #[Url]
    public $category_id = '';

    #[Url]
    public $unit_id = '';

    #[Url]
    public $search = '';

    #[Url]
    public $tab = 'all';

    public $perPage = 25;

    public $sortBy = '';

    public $sortDirection = 'asc';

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
        $this->tab = array_key_exists($this->tab, $this->tabs()) ? $this->tab : 'all';
    }

    public function updated(string $property): void
    {
        if ($property === 'business_id') {
            $this->authorizeBusiness($this->business_id);
            $this->reset(['category_id', 'unit_id']); // they belong to the other business
        }

        if (in_array($property, ['business_id', 'category_id', 'unit_id', 'search', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function setTab($tab)
    {
        $this->tab = array_key_exists($tab, $this->tabs()) ? $tab : 'all';
        $this->reset(['sortBy', 'sortDirection']);
        $this->resetPage();
    }

    /** Sort the table; the same column again flips the direction. */
    public function sortTable(string $field): void
    {
        if (! in_array($field, $this->sorts(), true)) {
            return;
        }

        $this->sortDirection = $this->sortBy === $field
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : (in_array($field, ['name', 'days_left'], true) ? 'asc' : 'desc');
        $this->sortBy = $field;
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset(['category_id', 'unit_id', 'search']);
        $this->resetPage();
    }

    /** @return array<string, array{label: string, icon: string}> */
    private function tabs(): array
    {
        return [
            'all' => ['label' => __('All items'), 'icon' => 'ti-list-details'],
            'low' => ['label' => __('Running low'), 'icon' => 'ti-alert-triangle'],
            'out' => ['label' => __('Out of stock'), 'icon' => 'ti-package-off'],
            'idle' => ['label' => __('Not selling'), 'icon' => 'ti-zzz'],
            'below_cost' => ['label' => __('Priced below cost'), 'icon' => 'ti-trending-down'],
            'category' => ['label' => __('By category'), 'icon' => 'ti-tags'],
        ];
    }

    /** @return array<int, string> */
    private function sorts(): array
    {
        return $this->tab === 'category' ? self::CATEGORY_SORTS : self::ITEM_SORTS;
    }

    /** The rows of the open tab, sorted. An item without a value for the column comes last either way. */
    private function sorted(Collection $rows): Collection
    {
        [$field, $direction] = in_array($this->sortBy, $this->sorts(), true)
            ? [$this->sortBy, $this->sortDirection]
            : match ($this->tab) {
                'low' => ['days_left', 'asc'],
                'out' => ['recent', 'desc'],
                'idle', 'category' => ['cost', 'desc'],
                default => ['name', 'asc'],
            };
        [$filled, $empty] = $rows->partition(fn (array $row) => $row[$field] !== null);

        return $filled->sortBy(fn (array $row) => is_string($row[$field]) ? mb_strtolower($row[$field]) : $row[$field], SORT_REGULAR, $direction === 'desc')
            ->concat($empty)->values();
    }

    private function paginate(Collection $rows): LengthAwarePaginator
    {
        $perPage = in_array((int) $this->perPage, [10, 25, 50, 100], true) ? (int) $this->perPage : 25;

        if ($this->printing) {
            return new LengthAwarePaginator($rows->take(self::PRINT_ROW_LIMIT), $rows->count(), self::PRINT_ROW_LIMIT, 1);
        }
        $page = min(max(1, (int) $this->getPage()), max(1, (int) ceil($rows->count() / $perPage)));

        return new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page);
    }

    public function render()
    {
        if (! $this->business_id) {
            return view('livewire.owner.reports.stock');
        }

        // Checked on every request, because access can be taken away while the page is open
        $this->authorizeBusiness($this->business_id);

        $report = new StockReport($this->business_id, ['search' => $this->search, 'category_id' => $this->category_id, 'unit_id' => $this->unit_id]);
        $items = $report->rows();
        $byCategory = StockReport::byCategory($items);
        $lists = [
            'all' => $items,
            'low' => $items->where('status', 'low'),
            'out' => $items->where('status', 'out'),
            'idle' => $items->where('idle', true),
            'below_cost' => $items->where('below_cost', true),
            'category' => $byCategory,
        ];
        $tab = $this->tab = array_key_exists($this->tab, $lists) ? $this->tab : 'all';

        return view('livewire.owner.reports.stock', [
            'tabs' => $this->tabs(),
            'counts' => array_map(fn (Collection $list) => $list->count(), $lists),
            'health' => $items->countBy('status'),
            'summary' => StockReport::sum($items),
            'tableTotals' => $tab === 'category' ? StockReport::sum($items) : StockReport::sum($lists[$tab]),
            'topCategories' => $byCategory->where('cost', '>', 0)->sortByDesc('cost')->take(5)->values(),
            'topItems' => $items->where('cost', '>', 0)->sortByDesc('cost')->take(5)->values(),
            // What to buy first: gone although it sells, then the ones that last shortest
            'toBuy' => $items->filter(fn (array $row) => $row['recent'] > 0 && in_array($row['status'], ['low', 'out'], true))
                ->sortBy([fn ($a, $b) => ($a['days_left'] ?? 0) <=> ($b['days_left'] ?? 0), fn ($a, $b) => $b['recent'] <=> $a['recent']])->take(5)->values(),
            'idle' => $lists['idle']->sortByDesc('cost')->take(5)->values(),
            'idleCost' => (float) $lists['idle']->sum('cost'),
            'expiring' => $report->expiring(),
            'belowZero' => $items->where('stock', '<', 0)->count(),
            'withoutCost' => $items->where('cost_price', '<=', 0)->where('stock', '>', 0)->count(),
            'rows' => $this->paginate($this->sorted($lists[$tab])),
            'categories' => category::where('business_id', $this->business_id)->orderBy('name')->pluck('name', 'id'),
            'units' => unit::whereIn('id', items::where('business_id', $this->business_id)->select('unit_id'))->orderBy('name')->pluck('name', 'id'),
            'format' => ReportFormat::forBusiness($this->business_id),
            'canOpenBatches' => Auth::user()->can('view_item'),
        ]);
    }
}
