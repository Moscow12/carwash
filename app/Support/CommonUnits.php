<?php

namespace App\Support;

use App\Models\unit;

/** Well-known units that can be loaded in one go, from the Units page or with `php artisan db:seed --class=UnitSeeder`. */
class CommonUnits
{
    /** Name => [symbol, can be sold in parts, other spellings that mean the same unit]. */
    private const UNITS = [
        'Piece' => ['pc', false, ['pcs', 'pc(s)', 'pieces']],
        'Kilogram' => ['kg', true, ['kgs', 'kilo', 'kilos', 'kilograms']],
        'Gram' => ['g', false, ['gm', 'grams']],
        'Tonne' => ['t', true, ['ton', 'tons', 'tonnes']],
        'Litre' => ['L', true, ['lt', 'ltr', 'ltrs', 'lita', 'litres', 'liter', 'liters']],
        'Millilitre' => ['ml', false, ['millilitres', 'milliliter', 'milliliters']],
        'Metre' => ['m', true, ['mita', 'metres', 'meter', 'meters']],
        'Centimetre' => ['cm', false, ['centimetres', 'centimeter', 'centimeters']],
        'Foot' => ['ft', true, ['feet']],
        'Square metre' => ['m²', true, ['m2', 'sqm', 'square meter']],
        'Box' => ['box', false, ['boxes']],
        'Carton' => ['ctn', false, ['cartons']],
        'Packet' => ['pkt', false, ['packets', 'pack', 'packs']],
        'Sachet' => ['sct', false, ['sachets']],
        'Bottle' => ['btl', false, ['bottles']],
        'Can' => ['can', false, ['cans']],
        'Tin' => ['tin', false, ['tins']],
        'Crate' => ['crt', false, ['crates']],
        'Tray' => ['tray', false, ['trays']],
        'Bag' => ['bag', false, ['bags']],
        'Sack' => ['sack', false, ['sacks']],
        'Bucket' => ['bkt', false, ['buckets']],
        'Jerrycan' => ['jcan', false, ['jerrycans', 'jerry can']],
        'Dozen' => ['dz', false, ['dozens', 'doz']],
        'Pair' => ['pr', false, ['pairs']],
        'Set' => ['set', false, ['sets']],
        'Roll' => ['roll', false, ['rolls']],
        'Bundle' => ['bdl', false, ['bundles']],
        'Tablet' => ['tab', false, ['tablets', 'tabs']],
        'Per Service' => ['svc', false, ['service', 'services']],
    ];

    /**
     * The common units not registered yet. "kg" counts as Kilogram, so nothing is offered twice.
     *
     * @return array<string, array{symbol: string, allow_decimal: bool}>
     */
    public static function missing(): array
    {
        $taken = unit::get(['name', 'symbol'])
            ->flatMap(fn ($unit) => [$unit->name, $unit->symbol])
            ->map(fn ($label) => mb_strtolower(trim((string) $label)))
            ->filter()
            ->all();

        $missing = [];
        foreach (self::UNITS as $name => [$symbol, $inParts, $spellings]) {
            if (! array_intersect([mb_strtolower($name), mb_strtolower($symbol), ...$spellings], $taken)) {
                $missing[$name] = ['symbol' => $symbol, 'allow_decimal' => $inParts];
            }
        }

        return $missing;
    }

    /**
     * Add the missing common units, or only the named ones. Existing units are never changed.
     *
     * @param  array<int, string>|null  $names
     * @return int how many were added
     */
    public static function load(?array $names = null): int
    {
        $units = self::missing();

        if ($names !== null) {
            $units = array_filter($units, fn ($name) => in_array($name, $names, true), ARRAY_FILTER_USE_KEY);
        }

        foreach ($units as $name => $unit) {
            unit::create(['name' => $name, 'status' => 'active', ...$unit]);
        }

        return count($units);
    }
}
