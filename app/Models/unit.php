<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class unit extends Model
{
    use HasUuids;

    protected $table = 'units';

    protected $fillable = [
        'name',
        'symbol',
        'allow_decimal',
        'description',
        'status',
    ];

    protected $casts = [
        'allow_decimal' => 'boolean',
    ];

    /** Names and symbols of units that are measured, so they are normally sold in parts (0.25 kg, 0.5 L). */
    private const MEASURED = ['kg', 'kgs', 'kilo', 'kilos', 'kilogram', 'kilograms', 'l', 'lt', 'ltr', 'ltrs', 'lita', 'litre', 'litres', 'liter', 'liters', 'm', 'mita', 'metre', 'metres', 'meter', 'meters'];

    protected static function booted(): void
    {
        // Units created without a choice (e.g. by the item upload) get the sensible one
        static::creating(function (unit $unit) {
            $unit->allow_decimal ??= static::isMeasured($unit->name, $unit->symbol);
        });
    }

    public static function isMeasured(?string ...$labels): bool
    {
        return array_intersect(array_map(fn ($label) => mb_strtolower(trim((string) $label)), $labels), self::MEASURED) !== [];
    }

    /**
     * Get items that use this unit
     */
    public function items(): HasMany
    {
        return $this->hasMany(items::class, 'unit_id');
    }

    /**
     * Check if unit is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
