<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One delivery batch of an item (e.g. a medicine), with its own expiry date and what is left of it. */
class ItemBatch extends Model
{
    use HasUuids;

    protected $table = 'item_batches';

    protected $fillable = ['business_id', 'item_id', 'batch_no', 'expiry_date', 'quantity', 'cost_price', 'supplier_id', 'received_at'];

    protected $casts = [
        'expiry_date' => 'date:Y-m-d',
        'quantity' => 'decimal:3',
        'cost_price' => 'decimal:2',
        'received_at' => 'datetime',
    ];

    /** "ab-12 " and "AB-12" are the same batch. */
    public static function normalizeNumber(?string $number): string
    {
        return mb_strtoupper(trim((string) $number));
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(items::class, 'item_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(suplier::class, 'supplier_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(item_balance::class, 'batch_id');
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('quantity', '>', 0);
    }

    /** A batch can be used up to and including its expiry date. */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereDate('expiry_date', '<', today());
    }

    public function scopeSellable(Builder $query): Builder
    {
        return $query->inStock()->whereDate('expiry_date', '>=', today());
    }

    public function scopeExpiringWithin(Builder $query, int $days): Builder
    {
        return $query->whereDate('expiry_date', '>=', today())->whereDate('expiry_date', '<=', today()->addDays($days));
    }

    /** The order batches leave the shelf in: fifo (oldest delivery), lifo (newest delivery) or fefo (first to expire). */
    public function scopeDispensingOrder(Builder $query, ?string $method): Builder
    {
        return match ($method) {
            'lifo' => $query->orderByDesc('received_at')->orderByDesc('id'),
            'fefo' => $query->orderBy('expiry_date')->orderBy('received_at')->orderBy('id'),
            default => $query->orderBy('received_at')->orderBy('id'),
        };
    }

    /** Days until expiry; negative once expired. */
    public function getDaysLeftAttribute(): int
    {
        return (int) today()->diffInDays($this->expiry_date, false);
    }
}
