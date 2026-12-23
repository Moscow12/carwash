<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Customers\History;
use App\Livewire\Owner\Customers\Index;
use App\Livewire\Owner\Customers\SmsComposer;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\CommunicationLog;
use App\Models\User;
use App\Models\customers;
use App\Models\sales;
use App\Models\sales_payments;
use App\Models\sales_item;
use App\Services\Sms\SmsText;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class CustomersTest extends TestCase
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

        foreach ([CommunicationLog::class, customers::class, sales::class, sales_payments::class, sales_item::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach ((new $model)->getFillable() as $column) {
                    $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }

        foreach (['pos_orders', 'bar_tabs', 'table_reservations', 'tenancy_agreements', 'guests'] as $table) {
            Schema::create($table, function (Blueprint $table) {
                $table->uuid('customer_id')->nullable();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
    }

    private function enableSms(): void
    {
        CarwashSetting::getForBusiness($this->business->id)->update([
            'sms_enabled' => true, 'sms_provider' => 'ghala', 'sms_api_key' => 'ghala_test_secret', 'sms_sender_id' => 'CAR WASH',
            'currency_symbol' => 'TSh', 'decimal_places' => 0,
        ]);
    }

    private function customer(string $name, array $extra = []): customers
    {
        return customers::create($extra + ['name' => $name, 'phone' => '0712345678', 'status' => 'active', 'business_id' => $this->business->id]);
    }

    private function sale(customers $customer, float $total, float $paid = 0, string $status = 'unpaid', string $saleStatus = 'completed'): sales
    {
        $sale = sales::create(['business_id' => $customer->business_id, 'customer_id' => $customer->id, 'total_amount' => $total,
            'payment_status' => $status, 'sale_status' => $saleStatus, 'sale_date' => now()]);
        if ($paid > 0) {
            sales_payments::create(['sale_id' => $sale->id, 'amount' => $paid]);
        }

        return $sale;
    }

    private function fakeGhala(): void
    {
        Http::fake(['api.ghala.io/*' => Http::response(['messages' => [['id' => 'm1']]], 201)]);
    }

    private function sendAll($composer)
    {
        do {
            $composer->call('sendNextBatch');
        } while ($composer->get('step') === 'sending');

        return $composer;
    }

    public function test_debt_counts_only_what_is_really_owed(): void
    {
        $asha = $this->customer('Asha');
        $this->sale($asha, 5000, 2000, 'partial');
        $this->sale($asha, 1000);
        $this->sale($asha, 9000, 0, 'paid');
        $this->sale($asha, 7000, 0, 'unpaid', 'canceled');
        $this->customer('Baraka');

        Livewire::actingAs($this->owner)->test(Index::class)
            ->assertSet('totalDebt', 4000.0)
            ->assertSet('owingCustomers', 1)
            ->assertSee('TZS 4,000')
            ->set('debtOnly', true)
            ->assertSee('Asha')->assertDontSee('Baraka');

        Livewire::actingAs($this->owner)->test(History::class)
            ->call('show', $asha->id)
            ->assertSee('TZS 4,000')
            ->assertSee('TZS 15,000')
            ->assertSee('Owes TZS 3,000')
            ->assertSee('Canceled');
    }

    public function test_one_or_all_customers_can_be_selected(): void
    {
        $ids = collect(range(1, 17))->map(fn ($i) => $this->customer("Customer {$i}")->id);
        $this->customer('Sleeping', ['status' => 'inactive']);

        Livewire::actingAs($this->owner)->test(Index::class)
            ->set('selected', [$ids[0]])
            ->call('messageSelected')
            ->assertDispatched('compose-sms', ids: [$ids[0]])
            ->call('selectAll')
            ->assertCount('selected', 17)
            ->set('search', 'Customer 3')
            ->assertCount('selected', 0)
            ->call('messageAll')
            ->assertDispatched('compose-sms', ids: [$ids[2]]);
    }

    public function test_messages_are_personal_sent_in_batches_and_logged(): void
    {
        $this->enableSms();
        $this->fakeGhala();
        $ids = collect(range(1, 7))->map(fn ($i) => $this->customer("Customer {$i}")->id)->all();
        $noPhone = $this->customer('Silent', ['phone' => ''])->id;

        $composer = Livewire::actingAs($this->owner)->test(SmsComposer::class)
            ->call('compose', [...$ids, $noPhone])
            ->set('message', 'Hi {customer} from {business}')
            ->assertSee('Hi Customer 1 from TS Shop')
            ->assertSee('no phone number')
            ->assertSee('Send to 7')
            ->call('send')
            ->assertSet('step', 'sending')
            ->call('sendNextBatch')
            ->assertSet('position', 5)
            ->assertSet('step', 'sending');
        $this->sendAll($composer)->assertSet('step', 'done')->assertSee('7 of 7 messages sent')->assertDispatched('sms-finished');

        Http::assertSentCount(7);
        Http::assertSent(fn ($request) => $request['body'] === 'Hi Customer 7 from TS Shop');
        $this->assertSame(7, CommunicationLog::where('status', 'sent')->count());

        Livewire::actingAs($this->owner)->test(History::class)->call('show', $ids[0])->set('tab', 'messages')->assertSee('Hi Customer 1 from TS Shop');
    }

    public function test_debt_reminders_skip_customers_who_owe_nothing(): void
    {
        $this->enableSms();
        $this->fakeGhala();
        $asha = $this->customer('Asha');
        $this->sale($asha, 5000, 2000, 'partial');
        $baraka = $this->customer('Baraka');

        $composer = Livewire::actingAs($this->owner)->test(SmsComposer::class)
            ->call('compose', [$asha->id, $baraka->id], 'debt')
            ->assertSee('no debt')
            ->call('send');
        $this->sendAll($composer);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains($request['body'], 'Dear Asha') && str_contains($request['body'], 'TSh 3,000'));
    }

    public function test_sending_stops_when_everything_fails(): void
    {
        $this->enableSms();
        Http::fake(['*' => Http::response(['message' => 'Insufficient funds'], 402)]);
        $ids = collect(range(1, 12))->map(fn ($i) => $this->customer("Customer {$i}")->id)->all();

        $composer = Livewire::actingAs($this->owner)->test(SmsComposer::class)->call('compose', $ids)->set('message', 'Hi')->call('send');
        $this->sendAll($composer)->assertSee('0 of 12 messages sent')->assertSee('Insufficient funds')->assertSee('stopped after several failures');

        Http::assertSentCount(5);
        $this->assertSame(0, CommunicationLog::where('status', 'pending')->count());
    }

    public function test_nothing_is_sent_without_sms_setup_or_with_a_bad_message(): void
    {
        Http::fake();
        $id = $this->customer('Asha')->id;
        $composer = fn () => Livewire::actingAs($this->owner)->test(SmsComposer::class)->call('compose', [$id]);

        $composer()->set('message', 'Hi')->assertSee('SMS is not set up')->call('send')->assertHasErrors('message');
        $this->enableSms();
        $composer()->call('send')->assertHasErrors('message');
        $composer()->set('message', 'Hi {custmer}')->call('send')->assertHasErrors('message');

        Http::assertNothingSent();
    }

    public function test_other_owners_customers_are_out_of_reach(): void
    {
        $this->enableSms();
        Http::fake();
        $asha = $this->customer('Asha');
        $intruder = User::factory()->create(['role' => 'owner']);
        Business::create(['name' => 'Theirs', 'status' => 'active', 'owner_id' => $intruder->id]);

        Livewire::actingAs($intruder)->test(Index::class)->assertDontSee('Asha')
            ->call('edit', $asha->id)->assertSet('showModal', false)
            ->call('toggleStatus', $asha->id)->call('delete', $asha->id);
        $this->assertSame('active', $asha->fresh()->status);

        Livewire::actingAs($intruder)->test(Index::class)->set('selectedBusiness', $this->business->id)->assertForbidden();
        Livewire::actingAs($intruder)->test(History::class)->call('show', $asha->id)->assertDontSee('Asha');
        Livewire::actingAs($intruder)->test(SmsComposer::class)->call('compose', [$asha->id])->set('message', 'Hi')->call('send')->assertHasErrors('message');
        Livewire::actingAs(User::factory()->create(['role' => 'customer']))->test(SmsComposer::class)->call('compose', [$asha->id])->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_sms_parts_are_counted_like_the_networks_do(): void
    {
        $this->assertSame([1, 2, 1, 2, 2], [
            SmsText::parts(str_repeat('a', 160)), SmsText::parts(str_repeat('a', 161)),
            SmsText::parts('Habari 😀'), SmsText::parts(str_repeat('é', 10).str_repeat('😀', 31)), SmsText::parts(str_repeat('€', 81)),
        ]);
    }

    public function test_a_customer_with_any_transaction_cannot_be_deleted(): void
    {
        foreach (customers::TRANSACTION_TABLES as $table) {
            $customer = $this->customer("Has {$table}");
            $table === 'sales'
                ? $this->sale($customer, 1000)->delete() // even a trashed sale counts
                : DB::table($table)->insert(['customer_id' => $customer->id]);

            Livewire::actingAs($this->owner)->test(Index::class)
                ->assertDontSeeHtml("delete('{$customer->id}')")
                ->call('delete', $customer->id)
                ->assertSee("Has {$table} has transactions");
            $this->assertNotNull($customer->fresh(), $table);
        }

        $unused = $this->customer('Unused');
        CommunicationLog::create(['business_id' => $this->business->id, 'customer_id' => $unused->id, 'channel' => 'sms', 'recipient' => '07', 'body' => 'Hi', 'status' => 'sent']);
        Livewire::actingAs($this->owner)->test(Index::class)
            ->assertSeeHtml("delete('{$unused->id}')")
            ->call('delete', $unused->id)
            ->assertSee('Customer deleted successfully.');
        $this->assertNull($unused->fresh());
    }
}
