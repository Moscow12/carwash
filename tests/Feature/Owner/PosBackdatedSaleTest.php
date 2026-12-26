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
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class PosBackdatedSaleTest extends TestCase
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
            sales::class, sales_item::class, sales_payments::class, staffs::class] as $model) {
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
}
