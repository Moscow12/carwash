<?php

namespace App\Livewire\Owner\Sales;

use App\Models\CarwashSetting;
use App\Models\payment_method;
use App\Models\sales;
use App\Models\sales_payments;
use App\Services\Sms\SaleSmsNotifier;
use App\Services\Stock\BatchStock;
use App\Support\FriendlyError;
use App\Support\ReportFormat;
use App\Traits\HasChartAxis;
use App\Traits\HasReportPeriod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The list of sales, with what was collected and what is still owed. The figures follow the filters of the list.
 */
#[Layout('components.layouts.app-owner')]
class Index extends Component
{
    use HasChartAxis, HasReportPeriod, WithPagination;

    protected $paginationTheme = 'bootstrap';

    /** Sortable columns: field => SQL */
    private const SORTS = ['date' => 'sales.sale_date', 'total' => 'sales.total_amount', 'unpaid' => 'sales.total_amount - COALESCE(payments_sum_amount, 0)'];

    /** A business id, or "all" */
    #[Url]
    public $business_id = '';

    #[Url]
    public $search = '';

    #[Url]
    public $sale_status = '';

    #[Url]
    public $payment_status = '';

    public $perPage = 25;

    public $sortBy = 'date';

    public $sortDirection = 'desc';

    /** @var array<string, string> id => name */
    #[Locked]
    public array $businesses = [];

    // View sale details
    public $showDetailsModal = false;

    public $selectedSale = null;

    public $selectedSaleItems = [];

    public $selectedSalePayments = [];

    public $selectedSalePaidAmount = 0;

    public $selectedSaleUnpaidAmount = 0;

    // Add Payment Modal
    public $showPaymentModal = false;

    public $paymentSaleId = '';

    public $paymentRows = [];

    public $availablePaymentMethods = [];

    // Receipt Modal
    public $showReceiptModal = false;

    public $receiptSale = null;

    public $receiptSaleItems = [];

    public $receiptSalePayments = [];

    public $receiptBusinessInfo = null;

    public $receiptBusinessSettings = null;

    public function mount()
    {
        $this->businesses = Auth::user()->assignedBusinesses()->active()->orderBy('name')->pluck('name', 'id')->all();

        if ($this->business_id !== 'all' && ! array_key_exists($this->business_id, $this->businesses)) {
            $this->business_id = array_key_first($this->businesses) ?? '';
        }
        $this->normalisePeriod();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['business_id', 'search', 'sale_status', 'payment_status', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    protected function periodChanged(): void
    {
        $this->resetPage();
    }

    /** Show only the sales with this payment status; the same one again shows all of them. */
    public function filterPayment(string $status): void
    {
        $this->payment_status = $this->payment_status === $status ? '' : $status;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'sale_status', 'payment_status']);
        $this->resetPage();
    }

    /** Sort the table; the same column again flips the direction. */
    public function sortTable(string $field): void
    {
        if (! array_key_exists($field, self::SORTS)) {
            return;
        }
        $this->sortDirection = $this->sortBy === $field && $this->sortDirection === 'desc' ? 'asc' : 'desc';
        $this->sortBy = $field;
        $this->resetPage();
    }

    /**
     * Businesses the signed-in user may see sales for.
     *
     * @return Collection<int, string>
     */
    protected function businessIds(): Collection
    {
        return Auth::user()->assignedBusinesses()->pluck('id');
    }

    /**
     * Sales of the user's own businesses; every action looks sales up through this.
     */
    protected function ownedSales(): Builder
    {
        return sales::whereIn('business_id', $this->businessIds());
    }

    /**
     * Current filters, in the shape sales::scopeListFilters() and the print route expect.
     *
     * @return array{business: ?string, sale_status: ?string, payment_status: ?string, from: ?string, to: ?string, search: ?string}
     */
    public function listFilters(): array
    {
        [$from, $to] = $this->range();

        return [
            'business' => $this->business_id === 'all' ? null : $this->business_id,
            'sale_status' => in_array($this->sale_status, ['completed', 'pending', 'canceled'], true) ? $this->sale_status : null,
            'payment_status' => in_array($this->payment_status, ['paid', 'partial', 'unpaid'], true) ? $this->payment_status : null,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'search' => mb_substr(trim((string) $this->search), 0, 100) ?: null,
        ];
    }

    /** The sales in the list that count in the totals. */
    private function counted(array $filters): Builder
    {
        return sales::query()->listFilters($this->businessIds(), $filters)->counted($filters);
    }

    /** Sales per hour for one day, otherwise per day or month. */
    private function trend(array $filters, Carbon $from, Carbon $to): Collection
    {
        $oneDay = $from->isSameDay($to);
        $rows = $this->counted($filters)
            ->selectRaw(($oneDay ? 'SUBSTR(sales.sale_date, 12, 2)' : 'SUBSTR(sales.sale_date, 1, 10)').' as part, COUNT(*) as sale_count, SUM(sales.total_amount) as amount')
            ->groupBy('part')->toBase()->get();
        $point = fn (Collection $rows) => [
            'note' => trans_choice(':count sale|:count sales', (int) $rows->sum('sale_count'), ['count' => number_format($rows->sum('sale_count'))]),
            'sales' => round((float) $rows->sum('amount'), 2),
        ];

        return $oneDay ? $this->perHour($rows, 'part', $from, $point) : $this->perDayOrMonth($rows, 'part', $from, $to, $point);
    }

    private function table(array $filters): LengthAwarePaginator
    {
        return sales::query()->listFilters($this->businessIds(), $filters)
            ->select(['id', 'business_id', 'sale_date', 'sale_type', 'customer_id', 'user_id', 'total_amount', 'payment_status', 'sale_status'])
            ->withCount('items')
            ->withSum('payments', 'amount')
            ->with([
                'customer:id,name,phone',
                'items' => fn ($query) => $query->select('id', 'sale_id', 'item_id')->orderBy('id')->limit(1),
                'items.item:id,name',
            ])
            ->orderByRaw((self::SORTS[$this->sortBy] ?? self::SORTS['date']).($this->sortDirection === 'asc' ? ' asc' : ' desc'))
            ->orderByDesc('sales.id')
            ->paginate(in_array((int) $this->perPage, [10, 25, 50, 100], true) ? (int) $this->perPage : 25);
    }

    public function viewSale($id)
    {
        $sale = $this->ownedSales()->with(['customer', 'user', 'items.item', 'items.dispensed.batch', 'payments.paymentMethod'])->find($id);
        if ($sale) {
            $this->selectedSale = $sale->toArray();
            $this->selectedSaleItems = $sale->items->toArray();
            $this->selectedSalePayments = $sale->payments->toArray();

            // Calculate paid and unpaid amounts
            $this->selectedSalePaidAmount = (float) $sale->payments->sum('amount');
            $this->selectedSaleUnpaidAmount = max(0, (float) $sale->total_amount - $this->selectedSalePaidAmount);

            $this->showDetailsModal = true;
        }
    }

    public function closeDetailsModal()
    {
        $this->showDetailsModal = false;
        $this->selectedSale = null;
        $this->selectedSaleItems = [];
        $this->selectedSalePayments = [];
        $this->selectedSalePaidAmount = 0;
        $this->selectedSaleUnpaidAmount = 0;
    }

    // Add Payment Modal Methods
    public function openAddPaymentModal($saleId)
    {
        $sale = $this->ownedSales()->find($saleId);
        if (! $sale) {
            return;
        }

        $this->paymentSaleId = $saleId;

        // Load payment methods for this business
        $this->availablePaymentMethods = payment_method::where('business_id', $sale->business_id)
            ->where('status', 'active')
            ->select('id', 'name', 'business_id')
            ->get()
            ->toArray();

        // Calculate unpaid amount
        $paidAmount = (float) sales_payments::where('sale_id', $saleId)->sum('amount');
        $unpaidAmount = max(0, (float) $sale->total_amount - $paidAmount);

        // Initialize payment rows with unpaid amount
        $defaultMethodId = $this->availablePaymentMethods[0]['id'] ?? '';
        $this->paymentRows = [
            [
                'amount' => $unpaidAmount,
                'payment_method_id' => $defaultMethodId,
                'note' => '',
            ],
        ];

        $this->showPaymentModal = true;
    }

    public function closePaymentModal()
    {
        $this->showPaymentModal = false;
        $this->paymentSaleId = '';
        $this->paymentRows = [];
    }

    public function addPaymentRow()
    {
        $defaultMethodId = $this->availablePaymentMethods[0]['id'] ?? '';
        $this->paymentRows[] = [
            'amount' => 0,
            'payment_method_id' => $defaultMethodId,
            'note' => '',
        ];
    }

    public function removePaymentRow($index)
    {
        if (count($this->paymentRows) > 1) {
            unset($this->paymentRows[$index]);
            $this->paymentRows = array_values($this->paymentRows);
        }
    }

    public function getPaymentTotalProperty()
    {
        return collect($this->paymentRows)->sum('amount');
    }

    public function processPayment()
    {
        $sale = $this->ownedSales()->find($this->paymentSaleId);
        if (! $sale) {
            session()->flash('error', __('Sale not found.'));

            return;
        }

        // Validate payment rows
        $hasValidPayment = false;
        foreach ($this->paymentRows as $row) {
            if (! empty($row['payment_method_id']) && (float) $row['amount'] > 0) {
                $hasValidPayment = true;
                break;
            }
        }

        if (! $hasValidPayment) {
            session()->flash('error', __('Please add at least one valid payment.'));

            return;
        }

        DB::beginTransaction();
        try {
            $amountReceived = 0;

            // Create payment records
            foreach ($this->paymentRows as $paymentRow) {
                $amount = (float) ($paymentRow['amount'] ?? 0);
                $methodId = $paymentRow['payment_method_id'] ?? '';

                if ($amount > 0 && $methodId) {
                    sales_payments::create([
                        'sale_id' => $sale->id,
                        'user_id' => Auth::id(),
                        'amount' => $amount,
                        'payment_date' => now(),
                        'payment_method_id' => $methodId,
                        'notes' => $paymentRow['note'] ?? null,
                    ]);
                    $amountReceived += $amount;
                }
            }

            // Calculate new total paid
            $totalPaid = (float) sales_payments::where('sale_id', $sale->id)->sum('amount');
            $totalAmount = (float) $sale->total_amount;

            // Update payment status
            if ($totalPaid >= $totalAmount) {
                $sale->update([
                    'payment_status' => 'paid',
                    'payment_date' => now(),
                ]);
            } elseif ($totalPaid > 0) {
                $sale->update([
                    'payment_status' => 'partial',
                ]);
            }

            DB::commit();

            app(SaleSmsNotifier::class)->paymentReceived($sale, $amountReceived);

            $this->closePaymentModal();

            // Refresh the details modal if it's open
            if ($this->showDetailsModal && $this->selectedSale && $this->selectedSale['id'] === $sale->id) {
                $this->viewSale($sale->id);
            }

            session()->flash('message', __('Payment added successfully!'));
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', __('Error processing payment: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    public function cancelSale($id)
    {
        $canceled = DB::transaction(function () use ($id) {
            $sale = $this->ownedSales()->lockForUpdate()->find($id);
            if (! $sale || $sale->sale_status === 'canceled') {
                return false;
            }

            $sale->update(['sale_status' => 'canceled']);
            app(BatchStock::class)->returnSale($sale);

            return true;
        });

        if ($canceled) {
            session()->flash('message', __('Sale canceled successfully.'));
        }
    }

    public function showReceipt($saleId)
    {
        $sale = $this->ownedSales()->with(['customer', 'user', 'items.item', 'items.dispensed.batch', 'payments.paymentMethod', 'business.settings'])
            ->find($saleId);
        if (! $sale) {
            return;
        }

        $this->receiptSale = $sale->toArray();
        $this->receiptSaleItems = $sale->items->toArray();
        $this->receiptSalePayments = $sale->payments->toArray();
        $this->receiptBusinessInfo = $sale->business ? $sale->business->toArray() : null;
        $this->receiptBusinessSettings = $sale->business && $sale->business->settings ? $sale->business->settings->toArray() : null;
        $this->showReceiptModal = true;
    }

    public function closeReceiptModal()
    {
        $this->showReceiptModal = false;
        $this->receiptSale = null;
        $this->receiptSaleItems = [];
        $this->receiptSalePayments = [];
        $this->receiptBusinessInfo = null;
        $this->receiptBusinessSettings = null;
    }

    public function render()
    {
        $shared = ['periods' => $this->periods()];

        if (! $this->business_id) {
            return view('livewire.owner.sales.index', $shared);
        }

        [$from, $to] = $this->range();
        [$previousFrom, $previousTo] = $this->previousRange($from, $to);
        $filters = $this->listFilters();
        $totals = sales::totalsFor($this->counted($filters));
        $before = sales::totalsFor($this->counted(['from' => $previousFrom->toDateString(), 'to' => $previousTo->toDateString()] + $filters));
        $trend = $this->trend($filters, $from, $to);

        return view('livewire.owner.sales.index', $shared + [
            'from' => $from,
            'to' => $to,
            'previousFrom' => $previousFrom,
            'previousTo' => $previousTo,
            'totals' => $totals,
            'changes' => collect($totals)->map(fn ($value, string $key) => $before[$key] > 0 ? round(($value - $before[$key]) / $before[$key] * 100, 1) : null),
            'trend' => $trend,
            'ticks' => $this->axisTicks((float) $trend->max('sales')),
            // Without the payment filter itself, so another status can be picked
            'payments' => collect(['paid', 'partial', 'unpaid'])->mapWithKeys(fn (string $status) => [$status => sales::totalsFor($this->counted(['payment_status' => $status] + $filters))]),
            'canceled' => $filters['sale_status'] ? 0 : sales::query()->listFilters($this->businessIds(), ['sale_status' => 'canceled'] + $filters)->count(),
            'rows' => $this->table($filters),
            'filters' => $filters,
            'format' => isset($this->businesses[$this->business_id])
                ? ReportFormat::forBusiness($this->business_id)
                : new ReportFormat(new CarwashSetting(CarwashSetting::getDefaults())),
        ]);
    }
}
