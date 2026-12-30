<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A stock count can hold several batches of one item, and a new buying price. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_items', function (Blueprint $table) {
            // Empty, not null: MySQL lets a unique index repeat nulls
            $table->string('batch_no', 60)->default('')->after('item_id');
            $table->date('expiry_date')->nullable()->after('batch_no');
            $table->decimal('cost_price', 14, 2)->nullable()->after('variance');
            $table->unique(['stock_id', 'item_id', 'batch_no']);
        });

        // Only now: the foreign key on stock_id needs one of the two indexes at all times
        Schema::table('stock_items', fn (Blueprint $table) => $table->dropUnique(['stock_id', 'item_id']));
    }

    public function down(): void
    {
        // Not unique again: counts saved in the meantime can have several lines per item
        Schema::table('stock_items', fn (Blueprint $table) => $table->index(['stock_id', 'item_id'], 'stock_items_stock_id_item_id_unique'));
        Schema::table('stock_items', function (Blueprint $table) {
            $table->dropUnique(['stock_id', 'item_id', 'batch_no']);
            $table->dropColumn(['batch_no', 'expiry_date', 'cost_price']);
        });
    }
};
