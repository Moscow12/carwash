<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Sales\Index;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\CommunicationLog;
use App\Models\User;
use App\Models\customers;
use App\Models\sales;
use App\Models\sales_payments;
use App\Services\Sms\SaleSmsNotifier;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class SaleSmsNotificationTest extends TestCase
{
    private User $owner;

    private Business $business;

    /**
     * The project migrations use MySQL-only statements, so the tables are built on SQLite here.
     * carwash_settings gets one loose column per fillable attribute.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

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

        Schema::create('businesses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('status')->default('active');
            $table->uuid('owner_id')->nullable();
            $table->timestamps();
        });

        Schema::create('carwash_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            foreach ((new CarwashSetting)->getFillable() as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('status')->default('active');
            $table->uuid('business_id');
            $table->timestamps();
        });

        foreach ([CommunicationLog::class, customers::class, sales::class, sales_payments::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach ((new $model)->getFillable() as $column) {
                    $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
    }

    private function enableSms(array $overrides = []): void
    {
        CarwashSetting::getForBusiness($this->business->id)->update($overrides + [
            'sms_enabled' => true,
            'sms_provider' => 'ghala',
            'sms_api_key' => 'ghala_test_secret',
            'sms_sender_id' => 'CAR WASH',
            'sms_sale_notification' => true,
            'sms_payment_notification' => true,
            'currency_symbol' => 'TSh',
            'decimal_places' => 0,
        ]);
        Http::fake(['api.ghala.io/*' => Http::response(['messages' => [['id' => 'm1']]], 201)]);
    }

    private function sale(float $total, float $paid, ?string $phone = '0712345678'): sales
    {
        $customer = customers::create(['name' => 'Asha', 'phone' => $phone, 'business_id' => $this->business->id]);
        $sale = sales::create(['business_id' => $this->business->id, 'customer_id' => $customer->id, 'total_amount' => $total, 'payment_status' => 'partial']);

        if ($paid > 0) {
            sales_payments::create(['sale_id' => $sale->id, 'amount' => $paid]);
        }

        return $sale;
    }

    /** Runs the notifier and then the after-response work. */
    private function complete(sales $sale): void
    {
        app(SaleSmsNotifier::class)->saleCompleted($sale);
        Http::assertNothingSent();
        $this->app->terminate();
    }

    public function test_new_sale_sends_only_the_sale_message(): void
    {
        $this->enableSms();
        $sale = $this->sale(5000, 2000);
        $this->complete($sale);

        Http::assertSentCount(1);
        $this->assertSame([$sale->customer_id, 'sent'], [CommunicationLog::first()->customer_id, CommunicationLog::first()->status]);
        Http::assertSent(fn ($request) => $request['to'] === ['0712345678']
            && $request['body'] === "Dear Asha, thank you for your purchase at TS Shop. Invoice {$sale->invoice_number}: total TSh 5,000, paid TSh 2,000, balance TSh 3,000.");
    }

    public function test_new_sale_uses_the_payment_message_when_sale_messages_are_off(): void
    {
        $this->enableSms(['sms_sale_notification' => false, 'sms_payment_template' => '{customer} paid {amount}']);
        $this->complete($this->sale(5000, 6000)); // 1,000 was change

        Http::assertSent(fn ($request) => $request['body'] === 'Asha paid TSh 5,000');
    }

    public function test_nothing_is_sent_when_disabled_or_without_a_phone(): void
    {
        $this->enableSms(['sms_enabled' => false]);
        $this->complete($this->sale(5000, 5000));

        $this->enableSms();
        $this->complete($this->sale(5000, 5000, ''));

        Http::assertNothingSent();
    }

    public function test_recording_a_payment_texts_the_customer(): void
    {
        $this->enableSms();
        $sale = $this->sale(5000, 1000);
        $method = \App\Models\payment_method::create(['name' => 'Cash', 'business_id' => $this->business->id]);

        Livewire::actingAs($this->owner)
            ->test(Index::class)
            ->set('paymentSaleId', $sale->id)
            ->set('paymentRows', [['amount' => 1500, 'payment_method_id' => $method->id, 'note' => '']])
            ->call('processPayment')
            ->assertSee('Payment added successfully!');

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains($request['body'], 'your payment of TSh 1,500')
            && str_contains($request['body'], 'Balance: TSh 2,500'));
    }

    public function test_provider_failure_does_not_throw(): void
    {
        $this->enableSms();
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response(['message' => 'Insufficient funds'], 402)]);
        \Illuminate\Support\Facades\Log::spy();

        $this->complete($this->sale(5000, 5000));

        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->once();
    }
}
