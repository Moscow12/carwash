<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockItem extends Model
{
    /** @use HasFactory<\Database\Factories\StockItemFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'stock_id',
        'item_id',
        'batch_no',
        'expiry_date',
        'previous_balance',
        'current_balance',
        'variance',
        'cost_price',
    ];

    protected function casts(): array
    {
        return [
            'previous_balance' => 'decimal:3',
            'current_balance' => 'decimal:3',
            'variance' => 'decimal:3',
            'cost_price' => 'decimal:2',
            'expiry_date' => 'date:Y-m-d',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(items::class, 'item_id');
    }
}
