<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private string $types = "'car_wash','carwash','hotel','restaurant','bar','cafe','shop','pos','salon','spa','gym','rental'";

    public function up(): void
    {
        DB::statement("ALTER TABLE businesses MODIFY COLUMN type ENUM({$this->types},'pharmacy','other') NOT NULL DEFAULT 'car_wash'");

        Schema::table('items', function (Blueprint $table) {
            $table->boolean('track_batch')->default(false)->after('product_stock')
                ->comment('Stock is kept per batch; batch number and expiry date are mandatory');
        });

        Schema::create('item_batches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignUuid('item_id')->constrained('items')->cascadeOnDelete();
            $table->string('batch_no', 60);
            $table->date('expiry_date');
            $table->decimal('quantity', 14, 3)->default(0)->comment('What is left of this batch');
            $table->decimal('cost_price', 14, 2)->nullable();
            $table->foreignUuid('supplier_id')->nullable()->constrained('supliers')->nullOnDelete();
            $table->dateTime('received_at')->comment('First delivery; FIFO and LIFO go by this');
            $table->timestamps();

            $table->unique(['item_id', 'batch_no']);
            $table->index(['business_id', 'expiry_date']);
        });

        Schema::table('item_balances', function (Blueprint $table) {
            $table->foreignUuid('batch_id')->nullable()->after('item_id')->constrained('item_batches')->nullOnDelete();
            $table->foreignUuid('sales_item_id')->nullable()->after('batch_id')->constrained('sales_items')->nullOnDelete()
                ->comment('Sale line that dispensed (or returned) this batch');
        });

        foreach (['purchases' => 'item_id', 'purchase_order_items' => 'item_id'] as $name => $after) {
            Schema::table($name, function (Blueprint $table) use ($after) {
                $table->string('batch_no', 60)->nullable()->after($after);
                $table->date('expiry_date')->nullable()->after('batch_no');
            });
        }

        Schema::table('carwash_settings', function (Blueprint $table) {
            $table->string('batch_method', 10)->default('fifo')->comment('fifo, lifo or fefo');
            $table->unsignedSmallInteger('expiry_alert_days')->default(90);
        });
    }

    public function down(): void
    {
        Schema::table('carwash_settings', fn (Blueprint $table) => $table->dropColumn(['batch_method', 'expiry_alert_days']));

        foreach (['purchases', 'purchase_order_items'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['batch_no', 'expiry_date']));
        }

        Schema::table('item_balances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sales_item_id');
            $table->dropConstrainedForeignId('batch_id');
        });

        Schema::dropIfExists('item_batches');
        Schema::table('items', fn (Blueprint $table) => $table->dropColumn('track_batch'));

        DB::table('businesses')->where('type', 'pharmacy')->update(['type' => 'pos']);
        DB::statement("ALTER TABLE businesses MODIFY COLUMN type ENUM({$this->types},'other') NOT NULL DEFAULT 'car_wash'");
    }
};
