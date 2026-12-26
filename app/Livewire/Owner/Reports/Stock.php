<?php

namespace App\Livewire\Owner\Reports;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use App\Traits\HasBusinessAccess;
use App\Traits\WithPrintMode;
use Illuminate\Support\Facades\Auth;
use App\Models\items;
use App\Models\category;
use App\Models\unit;
use App\Models\sales_item;
use App\Models\item_balance;

#[Layout('components.layouts.app-owner')]
class Stock extends Component
{
    use HasBusinessAccess, WithPagination, WithPrintMode;

    protected $paginationTheme = 'bootstrap';

    #[Url]
    public $business_id = '';

    #[Url]
    public $category_id = '';

    #[Url]
    public $unit_id = '';

    #[Url]
    public $search = '';

    public $perPage = 25;
    public $showFilters = true;

    public $businesses = [];
    public $categories = [];
    public $units = [];

    public function mount()
    {
        $owner = Auth::user();

        $this->businesses = $owner->assignedBusinesses()
            ->active()
            ->pluck('name', 'id')
            ->toArray();

        // The business can come from the address bar, so only accept one of the user's own
        if (! array_key_exists($this->business_id, $this->businesses)) {
            $this->business_id = array_key_first($this->businesses) ?? '';
        }

        $this->loadFilterData();
    }

    public function updatedBusinessId()
    {
        $this->authorizeBusiness($this->business_id);

        $this->loadFilterData();
        $this->resetPage();
    }

    public function updatedCategoryId()
    {
        $this->resetPage();
    }

    public function updatedUnitId()
    {
        $this->resetPage();
    }

    public function updatedPerPage()
    {
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function toggleFilters()
    {
        $this->showFilters = !$this->showFilters;
    }

    public function resetFilters()
    {
        $this->category_id = '';
        $this->unit_id = '';
        $this->search = '';
        $this->resetPage();
    }

    protected function loadFilterData()
    {
        if (empty($this->business_id)) {
            return;
        }

        $this->categories = category::where('business_id', $this->business_id)
            ->where('status', 'active')
            ->pluck('name', 'id')
            ->toArray();

        $this->units = unit::pluck('name', 'id')
            ->toArray();
    }

    protected function getBaseQuery()
    {
        $query = items::query()
            ->where('business_id', $this->business_id)
            ->where('type', '!=', 'Service') // Exclude services
            ->where('status', 'active');

        if (!empty($this->category_id)) {
            $query->where('category_id', $this->category_id);
        }

        if (!empty($this->unit_id)) {
            $query->where('unit_id', $this->unit_id);
        }

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('barcode', 'like', '%' . $this->search . '%')
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', '%' . $this->search . '%'));

                $sku = ltrim(trim($this->search), '#');
                if (ctype_digit($sku)) {
                    $q->orWhere('sku', (int) $sku);
                }
            });
        }

        return $query;
    }

    /**
     * The matching items with their live stock and units sold. The table, the cards and the
     * totals row are all built from this, so they always describe the same items.
     */
    protected function stockQuery()
    {
        return $this->getBaseQuery()->select('items.*')->addSelect([
            'stock_now' => item_balance::select('current_balance')
                ->whereColumn('item_id', 'items.id')
                ->where('business_id', $this->business_id)
                ->latest()
                ->latest('id')
                ->limit(1),
            'units_sold' => sales_item::selectRaw('SUM(quantity)')
                ->whereColumn('item_id', 'items.id')
                ->whereHas('sale', fn ($sale) => $sale->where('business_id', $this->business_id)->where('sale_status', 'completed')),
        ]);
    }

    /**
     * Stock value of every matching item, on all pages.
     *
     * @return array{cost: float, sale: float, profit: float, margin: float}
     */
    protected function summary(): array
    {
        $items = $this->stockQuery()->toBase()->get();
        $cost = (float) $items->sum(fn ($item) => (float) $item->stock_now * (float) $item->cost_price);
        $sale = (float) $items->sum(fn ($item) => (float) $item->stock_now * (float) $item->selling_price);

        return [
            'cost' => $cost,
            'sale' => $sale,
            'profit' => $sale - $cost,
            'margin' => $cost > 0 ? ($sale - $cost) / $cost * 100 : 0.0,
        ];
    }

    public function render()
    {
        return view('livewire.owner.reports.stock', [
            'stockData' => $this->paginateForPrint($this->stockQuery()->with(['category', 'unit'])->orderBy('name')),
            'summary' => $this->summary(),
        ]);
    }
}
