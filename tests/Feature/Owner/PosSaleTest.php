<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Sales\Posscreen;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\CommunicationLog;
use App\Models\User;
use App\Models\category;
use App\Models\customers;
use App\Models\item_balance;
use App\Models\items;
use App\Models\payment_method;
use App\Models\sales;
use App\Models\sales_item;
use App\Models\sales_payments;
use App\Models\staffs;
use App\Models\unit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class PosSaleTest extends TestCase
{
    private User $owner;

    private Business $business;

    /** The project migrations use MySQL-only statements, so loose tables are built on SQLite here. */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->travelTo('2026-12-26 22:30:00');

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('role')->default('customer');
            $table->uuid('role_id')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        foreach ([Business::class, CarwashSetting::class, CommunicationLog::class, category::class, customers::class, items::class, item_balance::class, payment_method::class,
            sales::class, sales_item::class, sales_payments::class, staffs::class, unit::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                $columns = (new $model)->getFillable() ?: ['name', 'status', 'business_id'];
                foreach (array_diff([...$columns, ...($model === items::class ? ['sku'] : [])], ['id']) as $column) {
                    $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
        payment_method::create(['name' => 'Cash', 'status' => 'active', 'business_id' => $this->business->id]);
    }

    private function posWithCart(): Testable
    {
        $item = items::create(['name' => 'Soap', 'selling_price' => 5000, 'type' => 'product', 'product_stock' => 'yes',
            'require_plate_number' => 'no', 'status' => 'active', 'business_id' => $this->business->id]);

        return Livewire::actingAs($this->owner)->test(Posscreen::class)->call('addToCart', $item->id);
    }

    public function test_a_past_sale_is_recorded_under_the_chosen_day(): void
    {
        $this->posWithCart()
            ->set('saleDate', '2026-12-20')
            ->assertSee('Recording a past sale')
            ->call('quickCashOut')
            ->assertSet('cart', [])
            ->assertSet('saleDate', '2026-12-20');

        $sale = sales::sole();
        $this->assertSame('2026-12-20 12:00:00', $sale->sale_date->toDateTimeString());
        $this->assertSame('2026-12-20', $sale->payment_date->toDateString());
        $this->assertSame('2026-12-20', sales_item::sole()->date->toDateString());
        $this->assertSame('2026-12-20', sales_payments::sole()->payment_date->toDateString());

        // Stock leaves the shelf count now: the newest ledger row is the live balance.
        $this->assertSame('2026-12-26', item_balance::sole()->created_at->toDateString());
    }

    public function test_sales_are_recorded_now_unless_a_past_day_is_chosen(): void
    {
        $this->posWithCart()
            ->call('backdateSale')->assertSet('saleDate', '2026-12-25')
            ->set('saleDate', '2026-12-26')->assertSet('saleDate', '')
            ->call('quickCashOut');

        $this->assertSame('2026-12-26 22:30:00', sales::sole()->sale_date->toDateTimeString());
    }

    /** An item with 10 in stock, measured in the given unit. */
    private function stocked(string $name, string $unit): items
    {
        $item = items::create(['name' => $name, 'selling_price' => 3000, 'type' => 'product', 'product_stock' => 'yes', 'require_plate_number' => 'no',
            'status' => 'active', 'business_id' => $this->business->id, 'unit_id' => unit::create(['name' => $unit, 'symbol' => $unit])->id]);
        item_balance::create(['item_id' => $item->id, 'business_id' => $this->business->id, 'current_balance' => 10]);

        return $item;
    }

    private function stockOf(items $item): float
    {
        return (float) item_balance::where('item_id', $item->id)->latest()->latest('id')->first()->current_balance;
    }

    public function test_part_of_a_kilo_or_litre_can_be_sold_and_leaves_the_stock(): void
    {
        [$sugar, $oil] = [$this->stocked('Sugar', 'kg'), $this->stocked('Oil', 'L')];

        Livewire::actingAs($this->owner)->test(Posscreen::class)
            ->call('addToCart', $sugar->id)->assertSee('0.25 kg')->call('updateQuantity', $sugar->id, 0.25)
            ->call('addToCart', $oil->id)->call('updateQuantity', $oil->id, '0.5')
            ->assertSet('cartTotal', 2250.0)->assertSet('cartItemsCount', 2)
            ->call('quickCashOut')
            ->assertSeeHtmlInOrder(['receipt-items', 'Sugar', '>0.25<', ' kg<']);

        $this->assertEquals(0.25, sales_item::where('item_id', $sugar->id)->sole()->quantity);
        $this->assertEquals(2250, sales::sole()->total_amount);
        $this->assertSame([9.75, 9.5], [$this->stockOf($sugar), $this->stockOf($oil)]);
    }

    public function test_items_sold_whole_refuse_part_quantities(): void
    {
        $soap = $this->stocked('Soap', 'pc');

        Livewire::actingAs($this->owner)->test(Posscreen::class)
            ->call('addToCart', $soap->id)->assertDontSee('0.25 pc')
            ->call('updateQuantity', $soap->id, '0.5')->assertSee('Soap is sold in whole numbers only.')->assertSet("cart.{$soap->id}.quantity", 1)
            ->call('updateQuantity', $soap->id, 'abc')->assertSee('Enter a valid quantity.')
            ->call('updateQuantity', $soap->id, '3')->call('quickCashOut');

        $this->assertSame(7.0, $this->stockOf($soap));
    }

    public function test_future_and_malformed_dates_are_refused(): void
    {
        $pos = $this->posWithCart();

        foreach (['2026-12-27', '0026-12-20', '2026-02-31', 'yesterday'] as $date) {
            $pos->set('saleDate', $date)->call('quickCashOut')->assertSee('Choose a valid sale date.');
        }

        $this->assertSame(0, sales::count());
    }

    public function test_the_sms_carries_the_day_of_the_sale(): void
    {
        CarwashSetting::getForBusiness($this->business->id)->update(['sms_enabled' => true, 'sms_provider' => 'ghala', 'sms_api_key' => 'secret',
            'sms_sender_id' => 'SHOP', 'sms_sale_notification' => true, 'sms_sale_template' => 'Sale on {date}',
            'timezone' => 'Africa/Dar_es_Salaam', 'date_format' => 'Y-m-d']);
        Http::fake(['api.ghala.io/*' => Http::response(['messages' => [['id' => 'm1']]], 201)]);
        $customer = customers::create(['name' => 'Asha', 'phone' => '0712345678', 'status' => 'active', 'business_id' => $this->business->id]);

        $this->posWithCart()->call('selectCustomer', $customer->id)->set('saleDate', '2026-12-20')->call('quickCashOut');
        $this->app->terminate();

        Http::assertSent(fn ($request) => $request['body'] === 'Sale on 2026-12-20');
    }

    private function item(string $name, float $price): items
    {
        return items::create(['name' => $name, 'selling_price' => $price, 'type' => 'Service', 'product_stock' => 'no',
            'require_plate_number' => 'no', 'status' => 'active', 'business_id' => $this->business->id]);
    }

    public function test_a_lower_price_is_kept_as_a_discount_and_a_higher_one_as_the_price(): void
    {
        [$wash, $wax] = [$this->item('Wash', 5000), $this->item('Wax', 2000)];

        Livewire::actingAs($this->owner)->test(Posscreen::class)
            ->call('addToCart', $wash->id)->call('incrementQuantity', $wash->id)->call('addToCart', $wax->id)
            ->call('editPrice', $wash->id)->assertSet('newPrice', '5000')->set('newPrice', '4500')->call('savePrice')
            ->call('editPrice', $wax->id)->set('newPrice', '2600')->call('savePrice')
            ->assertSet('editingPrice', '')
            ->assertSet('cartTotal', 11600.0)
            ->call('quickCashOut');

        $sale = sales::sole();
        $this->assertEquals([12600, 1000, 11600], [$sale->subtotal, $sale->discount_amount, $sale->total_amount]);
        $lines = sales_item::all()->keyBy('item_id');
        $this->assertEquals([5000, 1000], [$lines[$wash->id]->price, $lines[$wash->id]->discount]);
        $this->assertEquals([2600, 0], [$lines[$wax->id]->price, $lines[$wax->id]->discount]);
        $this->assertEquals(11600, sales_payments::sole()->amount);
        $this->assertEquals(5000, $wash->fresh()->selling_price); // the item itself keeps its price
    }

    public function test_a_sale_discount_is_shared_between_the_lines_to_the_last_cent(): void
    {
        $items = array_map(fn ($name) => $this->item($name, 1000), ['A', 'B', 'C']);
        $pos = Livewire::actingAs($this->owner)->test(Posscreen::class);
        foreach ($items as $item) {
            $pos->call('addToCart', $item->id);
        }

        $pos->set('discountValue', '1000')->assertSet('cartTotal', 2000.0)
            ->set('discountType', 'percent')->assertSet('discountValue', '')->assertSet('cartTotal', 3000.0)
            ->set('discountValue', '10')->assertSet('cartTotal', 2700.0)
            ->set('discountType', 'amount')->set('discountValue', '1000')
            ->call('quickCashOut')
            ->assertSet('discountValue', '')->assertSet('cartDiscount', 0.0);

        $this->assertEquals(1000, sales::sole()->discount_amount);
        $this->assertEqualsCanonicalizing([333.33, 333.34, 333.33], sales_item::all()->map(fn ($line) => (float) $line->discount)->all());
        // Reports work the takings out from the lines
        $this->assertEquals(2000, round(sales_item::all()->sum(fn ($line) => $line->price * $line->quantity - $line->discount), 2));
    }

    public function test_discounts_follow_the_business_settings(): void
    {
        $settings = CarwashSetting::getForBusiness($this->business->id);
        $settings->update(['allow_discount' => true, 'pos_enable_discount' => true, 'max_discount_percent' => 10]);
        $wash = $this->item('Wash', 5000);

        $pos = Livewire::actingAs($this->owner)->test(Posscreen::class)->call('addToCart', $wash->id)
            ->call('editPrice', $wash->id)->set('newPrice', '4000')->call('savePrice')->assertHasErrors('newPrice')
            ->set('newPrice', '4800')->call('savePrice')->assertHasNoErrors()
            // 200 of the 500 allowed is already used by the lower price
            ->set('discountValue', '2000')->assertSet('cartDiscount', 300.0)->assertSet('discountLimited', true)->assertSet('cartTotal', 4500.0);

        $settings->update(['pos_enable_discount' => false]);
        $pos->call('removeDiscount')->assertDontSee('Add discount')
            ->set('discountValue', '100')->assertSet('cartDiscount', 0.0)
            ->call('editPrice', $wash->id)->set('newPrice', '4900')->call('savePrice')->assertHasErrors('newPrice')
            ->set('newPrice', '5500')->call('savePrice')->assertHasNoErrors()->assertSet('cartTotal', 5500.0);
    }

    public function test_a_sale_given_away_free_can_be_completed(): void
    {
        $this->posWithCart()->set('discountType', 'percent')->set('discountValue', '100')->assertSet('cartTotal', 0.0)->call('quickCashOut');

        $this->assertSame('paid', sales::sole()->payment_status);
        $this->assertSame(0, sales_payments::count());
    }

    public function test_the_browser_cannot_set_prices_directly(): void
    {
        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
        $this->posWithCart()->set('cartTotal', 1);
    }

    public function test_net_profit_takes_a_discount_off_only_once(): void
    {
        foreach ([\App\Models\PurchaseOrder::class, \App\Models\PurchaseOrderItem::class, \App\Models\expenses::class, \App\Models\StockAdjustment::class] as $model) {
            if (class_exists($model) && ! Schema::hasTable((new $model)->getTable())) {
                Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                    $table->uuid('id')->primary();
                    foreach (array_diff((new $model)->getFillable(), ['id']) as $column) {
                        $table->text($column)->nullable();
                    }
                    $table->softDeletes();
                    $table->timestamps();
                });
            }
        }
        // MySQL functions the report uses
        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $pdo->sqliteCreateFunction('DAYNAME', fn ($date) => date('l', strtotime($date)));
        $pdo->sqliteCreateFunction('DAYOFWEEK', fn ($date) => (int) date('w', strtotime($date)) + 1);

        $wash = $this->item('Wash', 5000);
        Livewire::actingAs($this->owner)->test(Posscreen::class)->call('addToCart', $wash->id)->set('discountValue', '1000')->call('quickCashOut');

        Livewire::actingAs($this->owner)->test(\App\Livewire\Owner\Reports\Profitandloss::class)
            ->set('business_id', $this->business->id)
            ->assertSet('totalSales', 4000.0)->assertSet('totalSellDiscount', 1000.0)->assertSet('netProfit', 4000.0);
    }

    public function test_another_owners_business_cannot_be_used(): void
    {
        $other = Business::create(['name' => 'Not mine', 'status' => 'active', 'owner_id' => User::factory()->create(['role' => 'owner'])->id]);
        $sale = sales::create(['business_id' => $other->id, 'total_amount' => 100]);
        $customer = customers::create(['name' => 'Theirs', 'business_id' => $other->id]);

        $this->posWithCart()->set('selectedBusiness', $other->id)->assertForbidden();
        $this->assertSame(0, staffs::where('business_id', $other->id)->count());

        $this->posWithCart()->call('showReceipt', $sale->id)->assertSet('showReceiptModal', false);

        $this->posWithCart()->set('customer_id', $customer->id)->call('quickCashOut');
        $this->assertNull(sales::where('business_id', $this->business->id)->sole()->customer_id);
    }

    public function test_selling_stops_when_access_is_taken_away(): void
    {
        $pos = $this->posWithCart();
        $this->business->update(['owner_id' => User::factory()->create()->id]);

        $pos->call('quickCashOut')->assertForbidden();
        $this->assertSame(0, sales::count());
    }

    public function test_a_payment_method_of_another_business_is_refused(): void
    {
        $method = payment_method::create(['name' => 'Theirs', 'status' => 'active', 'business_id' => 'other']);

        $this->posWithCart()->call('openPaymentModal', 'cash')->set('paymentRows.0.payment_method_id', $method->id)->call('processSale');
        $this->assertSame(0, sales::count());
    }

    public function test_the_item_list_cannot_be_changed_in_the_browser(): void
    {
        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
        $this->posWithCart()->set('availableItems.0.selling_price', 1);
    }
}
