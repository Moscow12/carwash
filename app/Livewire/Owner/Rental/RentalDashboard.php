<?php

namespace App\Livewire\Owner\Rental;

use App\Models\Business;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\RentalMaintenanceRequest;
use App\Models\RentalUnit;
use App\Models\RentPayment;
use App\Models\TenancyAgreement;
use App\Models\UtilityBill;
use App\Traits\HasChartAxis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app-owner')]
class RentalDashboard extends Component
{
    use HasChartAxis;

    public ?string $selectedBusiness = null;

    public function mount(): void
    {
        $this->selectedBusiness = $this->rentalBusinesses()->first()?->id;
    }

    private function rentalBusinesses(): Collection
    {
        return Business::where('owner_id', Auth::id())
            ->active()
            ->where('type', 'rental')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Rent due and collected in each of the last 12 months.
     * Same rules as the monthly roll on the Rent Payments page, so both show the same figures.
     */
    private function rentByMonth(Builder $agreements): Collection
    {
        $agreements = $agreements->whereIn('agreement_status', ['active', 'draft', 'expired'])->with('rentPayments')->get();
        $paidByMonth = $agreements->mapWithKeys(fn ($agreement) => [
            $agreement->id => $agreement->rentPayments
                ->groupBy(fn ($payment) => $payment->payment_for_month?->format('Y-m'))
                ->map(fn ($payments) => (float) $payments->sum('amount_paid')),
        ]);

        return collect(range(11, 0))->map(function (int $ago) use ($agreements, $paidByMonth) {
            $month = now()->startOfMonth()->subMonths($ago);
            $rows = $agreements
                ->map(function ($agreement) use ($month, $paidByMonth) {
                    $due = $agreement->periodChargeForMonth($month);

                    return ['due' => $due, 'collected' => min($due, $paidByMonth[$agreement->id][$month->format('Y-m')] ?? 0)];
                })
                ->filter(fn ($row) => $row['due'] > 0);

            return [
                'key' => $month->format('Y-m'),
                'label' => $month->translatedFormat('M'),
                'long' => $month->translatedFormat('F Y'),
                'due' => (float) $rows->sum('due'),
                'collected' => (float) $rows->sum('collected'),
                'owed' => (float) $rows->sum(fn ($row) => $row['due'] - $row['collected']),
                'tenants' => $rows->count(),
                'owing' => $rows->filter(fn ($row) => $row['due'] > $row['collected'])->count(),
            ];
        });
    }

    public function render()
    {
        $businesses = $this->rentalBusinesses();

        if (! $this->selectedBusiness) {
            return view('livewire.owner.rental.rental-dashboard', ['businesses' => $businesses]);
        }

        // The browser can change this value, so check it on every request
        abort_unless($businesses->contains('id', $this->selectedBusiness), 403);

        $bizId = $this->selectedBusiness;
        $monthStart = now()->startOfMonth();
        $today = now()->startOfDay();
        $soonThreshold = now()->copy()->addDays(30)->endOfDay();

        // ─── Base scoped queries ─────────────────────────────────
        $unitsQ = RentalUnit::whereHas('property.landlord', fn ($q) => $q->where('business_id', $bizId));
        $agreementsQ = TenancyAgreement::whereHas('landlord', fn ($q) => $q->where('business_id', $bizId));
        $paymentsQ = RentPayment::whereHas('agreement.landlord', fn ($q) => $q->where('business_id', $bizId));
        $billsQ = UtilityBill::whereHas('agreement.landlord', fn ($q) => $q->where('business_id', $bizId));
        $ticketsQ = RentalMaintenanceRequest::whereHas('agreement.landlord', fn ($q) => $q->where('business_id', $bizId));

        // ─── KPIs ─────────────────────────────────────────────────
        $totalUnits = (clone $unitsQ)->count();
        $occupiedUnits = (clone $unitsQ)->where('status', 'occupied')->count();
        // Leases can still say "active" after their end date, and those bring in no more rent
        $runningLeases = (clone $agreementsQ)->where('agreement_status', 'active')
            ->whereDate('start_date', '<=', $today)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today));

        $kpis = [
            'properties' => Property::whereHas('landlord', fn ($q) => $q->where('business_id', $bizId))->count(),
            'units' => $totalUnits,
            'occupancy_pct' => $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100) : 0,
            'monthly_rent' => (float) (clone $runningLeases)->sum('rent_amount'),
            'landlords' => Landlord::where('business_id', $bizId)->count(),
            'running_leases' => (clone $runningLeases)->count(),
        ];

        // ─── Cashflow this month ─────────────────────────────────
        $trend = $this->rentByMonth(clone $agreementsQ);
        $rentThisMonth = $trend->last();

        $cashflow = [
            'rent_collected' => $rentThisMonth['collected'],
            'rent_expected' => $rentThisMonth['due'],
            'rent_owed' => $rentThisMonth['owed'],
            // Rounded down, so 100% always means everyone has paid
            'rent_collection_pct' => $rentThisMonth['due'] > 0 ? (int) floor($rentThisMonth['collected'] / $rentThisMonth['due'] * 100) : 0,
            'util_collected' => (float) (clone $billsQ)->whereDate('billing_month', $monthStart)->where('status', 'paid')->sum('amount'),
            'outstanding_utils' => (float) (clone $billsQ)->whereIn('status', ['unpaid', 'partial'])->sum('amount'),
        ];

        // ─── Occupancy breakdown ─────────────────────────────────
        $statusCounts = (clone $unitsQ)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $occupancy = [
            'vacant' => (int) ($statusCounts['vacant'] ?? 0),
            'occupied' => (int) ($statusCounts['occupied'] ?? 0),
            'maintenance' => (int) ($statusCounts['maintenance'] ?? 0),
            'reserved' => (int) ($statusCounts['reserved'] ?? 0),
            'total' => $totalUnits,
        ];

        // ─── Alerts ─────────────────────────────────────────────
        // ─── Expiring / expired agreements ───────────────────────
        // "Near expire": still active, has an end_date within the next 30 days (and not past).
        // "Expired": status is 'expired', OR still flagged active but the end_date has passed.
        $expiringAgreements = (clone $agreementsQ)
            ->with(['customer:id,name,phone', 'unit:id,unit_number,property_id', 'unit.property:id,property_name'])
            ->where(function ($q) use ($today, $soonThreshold) {
                $q->where('agreement_status', 'expired')
                  ->orWhere(function ($qq) use ($today, $soonThreshold) {
                      $qq->where('agreement_status', 'active')
                         ->whereNotNull('end_date')
                         ->whereDate('end_date', '<=', $soonThreshold);
                  });
            })
            ->orderByRaw('end_date IS NULL, end_date asc')
            ->get()
            ->map(function ($a) use ($today) {
                $end = $a->end_date;
                $isExpired = $a->agreement_status === 'expired'
                    || ($end && $end->lt($today));
                $daysToEnd = $end ? (int) $today->diffInDays($end->copy()->startOfDay(), false) : null;

                return [
                    'agreement' => $a,
                    'is_expired' => $isExpired,
                    'days' => $daysToEnd,   // negative = past, positive = upcoming, null = no end_date
                ];
            });

        $expiredCount = $expiringAgreements->where('is_expired', true)->count();
        $expiringSoonCount = $expiringAgreements->where('is_expired', false)->count();

        $alerts = [
            'overdue_rent' => $rentThisMonth['owing'],
            'unpaid_bills' => (clone $billsQ)->whereIn('status', ['unpaid', 'partial'])->count(),
            'open_tickets' => (clone $ticketsQ)->whereIn('status', ['open', 'in_progress'])->count(),
            'units_in_maintenance' => $occupancy['maintenance'],
            'expiring_soon' => $expiringSoonCount,
            'expired' => $expiredCount,
        ];

        // ─── Recent payments (last 5) ────────────────────────────
        $recentPayments = (clone $paymentsQ)
            ->with(['agreement.customer:id,name', 'agreement.unit:id,unit_number'])
            ->latest('payment_date')
            ->limit(5)
            ->get();

        // ─── Open maintenance tickets (top 5) ────────────────────
        $openTickets = (clone $ticketsQ)
            ->with(['agreement.customer:id,name', 'agreement.unit:id,unit_number', 'assignee:id,name'])
            ->whereIn('status', ['open', 'in_progress'])
            ->latest()
            ->limit(5)
            ->get();

        // ─── Top properties by unit count ────────────────────────
        $topProperties = Property::whereHas('landlord', fn ($q) => $q->where('business_id', $bizId))
            ->withCount(['units', 'units as occupied_count' => fn ($q) => $q->where('status', 'occupied')])
            ->orderBy('units_count', 'desc')
            ->limit(5)
            ->get();

        return view('livewire.owner.rental.rental-dashboard', [
            'kpis' => $kpis,
            'cashflow' => $cashflow,
            'trend' => $trend,
            'trendTicks' => $this->axisTicks((float) $trend->max('due')),
            'occupancy' => $occupancy,
            'alerts' => $alerts,
            'recentPayments' => $recentPayments,
            'openTickets' => $openTickets,
            'topProperties' => $topProperties,
            'expiringAgreements' => $expiringAgreements,
            'businesses' => $businesses,
        ]);
    }
}
