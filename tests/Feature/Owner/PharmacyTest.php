<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Inventory\Batches;
use App\Livewire\Owner\Inventory\CreatePurchase;
use App\Livewire\Owner\Inventory\PurchaseManagement;
use App\Livewire\Owner\Items\Itemregister;
use App\Livewire\Owner\Purchases\Index as Purchases;
use App\Livewire\Owner\Sales\Index as SalesList;
use App\Livewire\Owner\Sales\Posscreen;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\category;
use App\Models\CommunicationLog;
use App\Models\customers;
use App\Models\item_balance;
use App\Models\ItemBatch;
use App\Models\items;
use App\Models\payment_method;
use App\Models\PosOutlet;
use App\Models\purchase;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\sales;
use App\Models\sales_item;
use App\Models\sales_payments;
use App\Models\staffs;
use App\Models\suplier;
use App\Models\TaxRate;
use App\Models\unit;
use App\Models\User;
use App\Services\Stock\BatchStock;
use App\Services\Stock\StockException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class PharmacyTest extends TestCase
{
    private User $owner;

    private Business $business;

    private items $medicine;

    /** The project migrations use MySQL-only statements, so loose tables are built on SQLite here. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 10:00:00');

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            foreach (['name', 'email', 'phone', 'password', 'role', 'role_id', 'status', 'locale', 'email_verified_at', 'remember_token'] as $column) {
                $table->string($column)->nullable();
            }
            $table->softDeletes();
            $table->timestamps();
        });

        $numbers = ['quantity', 'current_balance', 'previous_balance', 'quantity_changed', 'cost_price', 'price', 'discount', 'track_batch', 'total_amount', 'amount', 'quantity_ordered', 'quantity_received'];
        foreach ([Business::class, CarwashSetting::class, category::class, CommunicationLog::class, customers::class, item_balance::class, ItemBatch::class, items::class,
            payment_method::class, PosOutlet::class, purchase::class, PurchaseOrder::class, PurchaseOrderItem::class, sales::class, sales_item::class, sales_payments::class,
            staffs::class, suplier::class, TaxRate::class, unit::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model, $numbers) {
                $table->uuid('id')->primary();
                $columns = (new $model)->getFillable() ?: ['name', 'status', 'business_id'];
                foreach (array_diff([...$columns, ...($model === items::class ? ['sku'] : [])], ['id']) as $column) {
                    in_array($column, $numbers, true) ? $table->decimal($column, 14, 3)->nullable() : $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'Afya Pharmacy', 'type' => 'pharmacy', 'status' => 'active', 'owner_id' => $this->owner->id]);
        payment_method::create(['name' => 'Cash', 'status' => 'active', 'business_id' => $this->business->id]);
        $this->medicine = $this->item('Paracetamol', true);
        $this->actingAs($this->owner);
    }

    private function item(string $name, bool $trackBatch): items
    {
        return items::create(['name' => $name, 'selling_price' => 100, 'cost_price' => 60, 'type' => 'product', 'product_stock' => 'yes', 'track_batch' => $trackBatch,
            'require_plate_number' => 'no', 'status' => 'active', 'business_id' => $this->business->id])->fresh();
    }

    /** Three deliveries, a day apart; the middle one expires first. */
    private function deliveries(): void
    {
        foreach (['OLD' => '2027-12-31', 'SOON' => '2027-02-01', 'NEW' => '2028-06-30'] as $batch => $expiry) {
            app(BatchStock::class)->receive($this->medicine, 10, $batch, $expiry);
            $this->travel(1)->days();
        }
    }

    private function method(string $method): void
    {
        CarwashSetting::getForBusiness($this->business->id)->update(['batch_method' => $method]);
    }

    /** @return array<string, float> what is left per batch */
    private function left(): array
    {
        return ItemBatch::orderBy('id')->get()->mapWithKeys(fn ($batch) => [$batch->batch_no => (float) $batch->quantity])->all();
    }

    private function balance(?items $item = null): float
    {
        return (float) item_balance::where('item_id', ($item ?? $this->medicine)->id)->newest()->first()?->current_balance;
    }

    private function assertBooksAgree(): void
    {
        $this->assertSame($this->balance(), (float) ItemBatch::sum('quantity'), 'The ledger and the batches must hold the same stock.');
    }

    private function pos(float $quantity): Testable
    {
        return Livewire::test(Posscreen::class)->call('addToCart', $this->medicine->id)->call('updateQuantity', $this->medicine->id, $quantity);
    }

    public function test_a_sale_takes_batches_in_the_chosen_order_and_names_them_in_the_stock_history(): void
    {
        foreach (['fifo' => ['OLD' => 10.0, 'SOON' => 2.0], 'lifo' => ['NEW' => 10.0, 'SOON' => 2.0], 'fefo' => ['SOON' => 10.0, 'OLD' => 2.0]] as $method => $expected) {
            item_balance::query()->delete();
            ItemBatch::query()->delete();
            sales_item::query()->delete();
            $this->travelTo('2026-12-29 10:00:00');
            $this->deliveries();
            $this->method($method);

            $this->pos(12)->call('quickCashOut')->assertSet('cart', [])->assertSee('Batch '.array_key_first($expected));

            $rows = sales_item::sole()->dispensed()->with('batch')->orderBy('id')->get();
            $this->assertSame($expected, $rows->mapWithKeys(fn ($row) => [$row->batch->batch_no => (float) $row->quantity_changed])->all(), $method);
            $this->assertSame([20.0, 18.0], $rows->map(fn ($row) => (float) $row->current_balance)->all());
            $this->assertBooksAgree();
        }
    }

    public function test_the_cashier_can_dispense_a_chosen_batch(): void
    {
        $this->deliveries();
        $new = ItemBatch::where('batch_no', 'NEW')->sole();

        $this->pos(12)->call('selectBatch', $this->medicine->id, $new->id)
            ->assertSet("cart.{$this->medicine->id}.quantity", 10.0)->assertSee('Quantity lowered to 10')
            ->call('incrementQuantity', $this->medicine->id)->assertSet("cart.{$this->medicine->id}.quantity", 10.0)
            ->call('updateQuantity', $this->medicine->id, 4)->call('quickCashOut');
        $this->assertSame(['OLD' => 10.0, 'SOON' => 10.0, 'NEW' => 6.0], $this->left());

        // Searching a batch number finds the medicine and picks that batch
        Livewire::test(Posscreen::class)->set('search', 'soon')->call('addToCart', $this->medicine->id)->call('quickCashOut');
        $this->assertSame(['OLD' => 10.0, 'SOON' => 9.0, 'NEW' => 6.0], $this->left());
        $this->assertBooksAgree();
    }

    public function test_expired_stock_is_never_sold(): void
    {
        $this->deliveries();

        // Usable on the expiry date itself, not the day after
        $this->travelTo('2027-02-01 09:00:00');
        $this->assertSame(3, ItemBatch::sellable()->count());
        $this->travelTo('2027-02-02 09:00:00');
        $expired = ItemBatch::where('batch_no', 'SOON')->sole();
        $this->pos(1)->call('selectBatch', $this->medicine->id, $expired->id)->assertSee('This batch can no longer be dispensed.')
            ->call('updateQuantity', $this->medicine->id, 21)->assertSee('Only 20 of Paracetamol can be dispensed');

        // It expires while it is still in the cart
        $pos = $this->pos(20);
        $this->travelTo('2029-01-01');
        $pos->call('quickCashOut')->assertSee('can be dispensed from unexpired stock');
        $this->assertSame(0, sales::count());
        Livewire::test(Posscreen::class)->assertSee('No unexpired stock')->call('addToCart', $this->medicine->id)->assertSet('cart', []);
        $this->assertSame(30.0, $this->balance());
    }

    public function test_a_sale_is_refused_when_the_stock_was_sold_elsewhere_first(): void
    {
        $this->deliveries();
        $pos = $this->pos(30);
        app(BatchStock::class)->adjust($this->medicine, 'OLD', -5);

        $pos->call('quickCashOut')->assertSee('Only 25 of Paracetamol can be dispensed');
        $this->assertSame([0, 25.0], [sales::count(), $this->balance()]);
    }

    public function test_cosmetics_are_sold_as_before(): void
    {
        $this->deliveries();
        $lotion = $this->item('Lotion', false);

        Livewire::test(Posscreen::class)->call('addToCart', $lotion->id)->call('addToCart', $this->medicine->id)->call('quickCashOut');

        $row = item_balance::where('item_id', $lotion->id)->sole();
        $this->assertSame([-1.0, null, 'sale'], [(float) $row->current_balance, $row->batch_id, $row->stransaction_type]);
        $this->assertSame(29.0, $this->balance());
    }

    public function test_cancelling_a_sale_returns_medicine_to_its_batches_once(): void
    {
        $this->deliveries();
        $this->pos(12)->call('quickCashOut');

        $sale = sales::sole();
        Livewire::test(SalesList::class)->call('viewSale', $sale->id)->assertSee('Batch OLD')
            ->call('cancelSale', $sale->id)->call('cancelSale', $sale->id);
        $this->assertSame(['OLD' => 10.0, 'SOON' => 10.0, 'NEW' => 10.0], $this->left());
        $this->assertBooksAgree();
    }

    public function test_a_pharmacy_must_say_whether_a_product_has_batches(): void
    {
        $category = category::create(['name' => 'Medicine', 'status' => 'active', 'business_id' => $this->business->id]);
        $unit = unit::create(['name' => 'Tablet', 'status' => 'active']);
        $form = Livewire::test(Itemregister::class)->assertSee('Does this item need a batch number and expiry date?')
            ->set('name', 'Amoxicillin')->set('cost_price', 10)->set('selling_price', 20)->set('category_id', $category->id)->set('unit_id', $unit->id)
            ->call('save')->assertHasErrors('track_batch')
            ->set('product_stock', 'no')->set('track_batch', 'yes')->call('save')->assertHasNoErrors();

        $item = items::where('name', 'Amoxicillin')->sole();
        $this->assertSame([true, 'yes'], [$item->track_batch, $item->product_stock]); // batches need tracked stock

        app(BatchStock::class)->receive($item, 5, 'A1', '2028-01-01');
        Livewire::test(Itemregister::class)->call('editItem', $item->id)->set('track_batch', 'no')->call('save')->assertHasErrors('track_batch');

        $this->business->update(['type' => 'pos']);
        Livewire::test(Itemregister::class)->assertDontSee('Does this item need a batch number and expiry date?');
    }

    public function test_purchases_ask_for_the_batch_at_delivery_and_can_be_undone(): void
    {
        $supplier = suplier::create(['name' => 'MSD', 'status' => 'active', 'business_id' => $this->business->id]);
        $page = Livewire::test(Purchases::class)->call('openAddModal')->set('item_id', $this->medicine->id)->assertSee('Batch number')
            ->set('supplier_id', $supplier->id)->set('quantity', 10)->set('price', 50)->call('savePurchase')->assertHasNoErrors();
        $purchase = purchase::sole();

        $page->call('updatePurchaseStatus', $purchase->id, 'received')->assertSet('showModal', true)->assertHasErrors('batch_no')
            ->call('savePurchase')->assertHasErrors(['batch_no', 'expiry_date'])
            ->set('batch_no', 'x1')->set('expiry_date', '2026-12-01')->call('savePurchase')->assertSee('already expired');
        $this->assertSame(0, ItemBatch::count());
        $this->assertSame('pending', $purchase->fresh()->purchase_status);

        $page->set('expiry_date', '2027-12-01')->call('savePurchase')->assertHasNoErrors()->assertSet('showModal', false);
        $this->assertSame(['X1' => 10.0], $this->left());
        $page->call('openEditModal', $purchase->id)->set('quantity', 8)->set('expiry_date', '2027-11-30')->call('savePurchase')->assertHasNoErrors();
        $this->assertSame([['X1' => 8.0], '2027-11-30'], [$this->left(), ItemBatch::sole()->expiry_date->toDateString()]);
        $page->call('openEditModal', $purchase->id)->set('batch_no', 'X2')->call('savePurchase')->assertHasNoErrors();
        $this->assertSame(['X1' => 0.0, 'X2' => 8.0], $this->left());

        $this->pos(3)->call('quickCashOut');
        $page->call('deletePurchase', $purchase->id)->assertSee('Batch X2 has only 5 left');
        $this->assertSame(1, purchase::count());
        $this->assertBooksAgree();
    }

    public function test_a_purchase_order_is_received_into_batches_without_an_outlet(): void
    {
        $supplier = suplier::create(['name' => 'MSD', 'status' => 'active', 'phone' => '1', 'business_id' => $this->business->id]);
        $unit = unit::create(['name' => 'Tablet', 'status' => 'active']);
        $this->medicine->update(['unit_id' => $unit->id]);

        // One medicine can come in two batches
        $form = Livewire::test(CreatePurchase::class)->call('addItemToList', $this->medicine->id)->call('addItemToList', $this->medicine->id)
            ->set('supplierId', $supplier->id)->set('status', 'received')->call('createPurchase')->assertHasErrors('purchaseItems.0.batch_no');
        $form->set('status', 'approved')->set('poNumber', 'PO-1')->call('createPurchase')->assertHasNoErrors();
        $order = PurchaseOrder::sole();
        [$first, $second] = PurchaseOrderItem::orderBy('id')->pluck('id')->all();

        $page = Livewire::test(PurchaseManagement::class)->assertSee('PO-1')
            ->call('updatePurchaseOrderStatus', $order->id, 'received')->assertSet('receivingOrderId', $order->id)->assertSee('Batches received')
            ->call('receiveWithBatches')->assertHasErrors("receiveBatches.{$first}.batch_no")
            ->set("receiveBatches.{$first}.batch_no", 'P1')->set("receiveBatches.{$first}.expiry_date", '2027-05-01')
            ->set("receiveBatches.{$second}.batch_no", 'P2')->set("receiveBatches.{$second}.expiry_date", '2027-06-01')
            ->call('receiveWithBatches')->assertHasNoErrors()->assertSet('receivingOrderId', null);
        $this->assertSame(['received', ['P1' => 1.0, 'P2' => 1.0]], [$order->fresh()->status, $this->left()]);

        $page->call('updatePurchaseOrderStatus', $order->id, 'cancelled');
        $this->assertSame(['P1' => 0.0, 'P2' => 0.0], $this->left());
        $this->assertBooksAgree();
    }

    public function test_the_batches_page_shows_expiry_and_writes_off_stock(): void
    {
        $this->deliveries();
        $this->travelTo('2027-03-01');
        $batch = ItemBatch::where('batch_no', 'SOON')->sole();

        Livewire::test(Batches::class)->assertViewHas('stats', fn ($stats) => $stats['']['count'] === 3 && $stats['expired'] === ['count' => 1, 'value' => 600.0])
            ->set('filter', 'expired')->assertSee('SOON')->assertDontSee('NEW')
            ->call('openAdjust', $batch->id, true)->assertSet('reason', 'expired')
            ->set('new_quantity', 11)->call('saveAdjustment')->assertHasErrors('new_quantity')
            ->set('new_quantity', 0)->call('saveAdjustment')->assertHasNoErrors()->assertDontSee('SOON');

        $row = item_balance::newest()->first();
        $this->assertSame(['expired', $batch->id, 20.0], [$row->movement_reason, $row->batch_id, (float) $row->current_balance]);
        $this->assertBooksAgree();
    }

    public function test_stock_from_before_batches_gets_a_batch_without_changing_the_balance(): void
    {
        item_balance::create(['item_id' => $this->medicine->id, 'business_id' => $this->business->id, 'current_balance' => 7]);

        Livewire::test(Batches::class)->assertSee('Stock without a batch')->call('openAdd', $this->medicine->id)->assertSet('quantity', '7')
            ->set('batch_no', 'b7')->set('expiry_date', '2027-09-01')->set('quantity', 8)->call('saveBatch')->assertHasErrors('batch_no')
            ->set('quantity', 7)->call('saveBatch')->assertHasNoErrors()->assertDontSee('Stock without a batch');
        $this->assertSame([['B7' => 7.0], 7.0, 1], [$this->left(), $this->balance(), item_balance::count()]);

        // The same batch cannot have two expiry dates
        $this->expectException(StockException::class);
        app(BatchStock::class)->receive($this->medicine, 1, 'B7', '2027-10-01');
    }

    public function test_stock_sold_below_zero_does_not_eat_into_a_new_batch(): void
    {
        item_balance::create(['item_id' => $this->medicine->id, 'business_id' => $this->business->id, 'current_balance' => -3]);
        app(BatchStock::class)->receive($this->medicine, 10, 'A', '2027-09-01');

        $this->assertSame(10.0, $this->balance());
        $this->assertBooksAgree();
    }

    public function test_batches_of_other_businesses_and_changes_without_permission_are_refused(): void
    {
        $this->deliveries();
        $batch = ItemBatch::first();
        $stranger = User::factory()->create(['role' => 'owner']);
        Business::create(['name' => 'Other', 'type' => 'pharmacy', 'status' => 'active', 'owner_id' => $stranger->id]);

        $this->actingAs($stranger);
        Livewire::test(Batches::class)->assertDontSee('SOON')->set('business_id', $this->business->id)->assertForbidden();
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::test(Batches::class)->call('openAdjust', $batch->id);
    }
}
