<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class customers extends Model
{
    use HasUuids;

    protected $table = 'customers';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'status',
        'business_id',
        'user_id',
    ];

    // Relationships
    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sales()
    {
        return $this->hasMany(sales::class, 'customer_id');
    }

    public function tenancyAgreements()
    {
        return $this->hasMany(TenancyAgreement::class, 'customer_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    public function scopeForBusiness($query, $businessId)
    {
        return $query->where('business_id', $businessId);
    }

    /** Tables whose rows mean a customer has done business and must be kept. SMS messages don't count. */
    public const TRANSACTION_TABLES = ['sales', 'pos_orders', 'bar_tabs', 'table_reservations', 'tenancy_agreements', 'guests'];

    /**
     * Plain table queries on purpose: soft-deleted records count too, because
     * deleting a customer would erase their trashed sales for good.
     */
    public function hasTransactions(): bool
    {
        return collect(self::TRANSACTION_TABLES)->contains(fn ($table) => DB::table($table)->where('customer_id', $this->id)->exists());
    }

    /** Adds `has_transactions`, the same check as hasTransactions() for a whole list in one query. */
    public function scopeWithHasTransactions($query)
    {
        $exists = collect(self::TRANSACTION_TABLES)
            ->map(fn ($table) => "EXISTS (SELECT 1 FROM {$table} WHERE {$table}.customer_id = customers.id)")
            ->implode(' OR ');

        return $query->selectRaw("({$exists}) as has_transactions");
    }

    /**
     * What a customer still owes: total minus payments on their unpaid and partly paid sales.
     * Correlated with the customers table, for use as a subquery.
     */
    private static function debtQuery(): Builder
    {
        $paid = 'COALESCE((SELECT SUM(sp.amount) FROM sales_payments sp WHERE sp.sale_id = sales.id), 0)';

        return sales::query()
            ->selectRaw("COALESCE(SUM(CASE WHEN sales.total_amount * 1.0 > {$paid} THEN sales.total_amount * 1.0 - {$paid} ELSE 0 END), 0)")
            ->whereColumn('sales.customer_id', 'customers.id')
            ->whereColumn('sales.business_id', 'customers.business_id')
            ->where('sales.sale_status', '!=', 'canceled')
            ->whereIn('sales.payment_status', ['unpaid', 'partial']);
    }

    /** Adds the customer's debt as a `debt` attribute. */
    public function scopeWithDebt($query)
    {
        return $query->select('customers.*')->selectSub(self::debtQuery(), 'debt');
    }

    public function scopeOwing($query)
    {
        return $query->where(self::debtQuery(), '>', 0);
    }

    // Computed attributes
    public function getStatusBadgeClassAttribute()
    {
        return $this->status === 'active' ? 'success' : 'secondary';
    }

    public function getTotalPurchasesAttribute()
    {
        return $this->sales()->sum('total_amount');
    }

    public function getSalesCountAttribute()
    {
        return $this->sales()->count();
    }
}
