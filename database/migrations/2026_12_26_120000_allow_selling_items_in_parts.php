<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->boolean('allow_decimal')->default(false)->after('symbol')
                ->comment('Items in this unit can be sold in parts, e.g. 0.25 kg');
        });

        $measured = ['kg', 'kgs', 'kilo', 'kilos', 'kilogram', 'kilograms', 'l', 'lt', 'ltr', 'ltrs', 'lita', 'litre', 'litres', 'liter', 'liters', 'm', 'mita', 'metre', 'metres', 'meter', 'meters'];

        foreach (['name', 'symbol'] as $column) {
            DB::table('units')->whereIn(DB::raw("LOWER(TRIM({$column}))"), $measured)->update(['allow_decimal' => true]);
        }

        // Was a whole number, which turned 0.25 into 0
        Schema::table('sales_items', function (Blueprint $table) {
            $table->decimal('quantity', 14, 3)->default(1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('sales_items', function (Blueprint $table) {
            $table->integer('quantity')->default(1)->change();
        });

        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn('allow_decimal');
        });
    }
};
