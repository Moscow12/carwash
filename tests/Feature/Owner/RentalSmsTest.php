<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Rental\RentalAgreements;
use App\Livewire\Owner\Rental\RentalSms;
use App\Livewire\Owner\Rental\RentPayments;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\CommunicationLog;
use App\Models\customers;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\RentalMaintenanceRequest;
use App\Models\RentalUnit;
use App\Models\Payment;
use App\Models\RentPayment;
use App\Services\Sms\RentalSmsNotifier;
use App\Models\TenancyAgreement;
use App\Models\User;
use App\Models\UtilityBill;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class RentalSmsTest extends TestCase
{
    private User $owner;

    private Business $business;

    private Landlord $landlord;

    private Property $property;

    /** The project migrations use MySQL-only statements, so only the needed columns are built on SQLite here. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-20 12:00:00');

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
            $table->string('type')->nullable();
            $table->string('address')->nullable();
            $table->string('status')->default('active');
            $table->uuid('owner_id')->nullable();
            $table->timestamps();
        });
        foreach ([CarwashSetting::class, CommunicationLog::class, Payment::class, customers::class, Landlord::class, Property::class, RentalUnit::class, TenancyAgreement::class, RentPayment::class, UtilityBill::class, RentalMaintenanceRequest::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach ((new $model)->getFillable() as $column) {
                    $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }
        foreach (['countries', 'regions', 'districts', 'wards', 'streets', 'payment_methods'] as $lookup) {
            Schema::create($lookup, function (Blueprint $table) {
                $table->uuid('id')->primary();
                foreach (['name', 'status', 'business_id', 'country_id', 'region_id', 'district_id', 'ward_id'] as $column) {
                    $table->string($column)->nullable();
                }
            });
        }
        // The rent roll uses this MySQL function
        DB::connection()->getPdo()->sqliteCreateFunction('DATE_FORMAT', fn ($date, $format) => date(str_replace('%', '', $format), strtotime($date)));
        Http::preventStrayRequests();

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'Mlimani', 'type' => 'rental', 'status' => 'active', 'owner_id' => $this->owner->id]);
        $this->landlord = Landlord::create(['business_id' => $this->business->id, 'name' => 'Landlord']);
        $this->property = Property::create(['landlord_id' => $this->landlord->id, 'property_name' => 'Block A', 'property_type' => 'apartment']);
    }

    private function lease(string $tenant, float $rent, string $start, ?string $end = null, string $frequency = 'monthly', string $status = 'active'): TenancyAgreement
    {
        $unit = RentalUnit::create(['property_id' => $this->property->id, 'unit_number' => $tenant, 'status' => 'occupied']);

        return TenancyAgreement::create([
            'customer_id' => customers::create(['name' => $tenant, 'phone' => '0712345678', 'business_id' => $this->business->id])->id,
            'landlord_id' => $this->landlord->id, 'property_id' => $this->property->id, 'rental_unit_id' => $unit->id,
            'start_date' => $start, 'end_date' => $end, 'rent_amount' => $rent, 'payment_frequency' => $frequency, 'agreement_status' => $status,
        ]);
    }

    private function switchOn(array $messages, string $language = 'en', array $extra = []): void
    {
        CarwashSetting::getForBusiness($this->business->id)->update($extra + [
            'sms_enabled' => true, 'sms_provider' => 'ghala', 'sms_api_key' => 'ghala_test_secret', 'sms_sender_id' => 'RENT',
            'currency_symbol' => 'TSh', 'decimal_places' => 0,
            'rental_sms' => ['language' => $language, 'days_before' => 30, 'on' => array_fill_keys($messages, true)],
        ]);
        Http::fake(['api.ghala.io/*' => Http::response(['messages' => [['id' => 'm1']]], 201)]);
    }

    private function assertTexted(string ...$parts): void
    {
        $body = CommunicationLog::latest()->orderByDesc('id')->first()?->body ?? '';
        foreach ($parts as $part) {
            $this->assertStringContainsString($part, $body);
        }
    }

    public function test_activating_a_contract_texts_its_start_and_end_once(): void
    {
        $this->switchOn(['start'], 'sw');
        $lease = $this->lease('Asha', 150000, '2027-01-01', '2027-12-31', 'monthly', 'draft');
        $page = Livewire::actingAs($this->owner)->test(RentalAgreements::class)->call('activate', $lease->id);

        Http::assertSentCount(1);
        $this->assertTexted('Ndugu Asha', 'Block A', '1 Jan 2027', '31 Des 2027', 'TSh 150,000');

        $lease->update(['agreement_status' => 'draft']);
        $page->call('activate', $lease->id);
        Http::assertSentCount(1);
    }

    public function test_messages_that_are_off_or_not_set_up_are_not_sent(): void
    {
        $this->switchOn([]);
        $lease = $this->lease('Asha', 150000, '2027-01-01', null, 'monthly', 'draft');
        Livewire::actingAs($this->owner)->test(RentalAgreements::class)->call('activate', $lease->id)->call('terminate', $lease->id);
        $this->artisan('rental:sms-reminders')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(0, CommunicationLog::count());
    }

    public function test_terminating_early_says_it_ended_today(): void
    {
        $this->switchOn(['ended']);
        $lease = $this->lease('Asha', 150000, '2026-06-01', '2027-05-31');
        Livewire::actingAs($this->owner)->test(RentalAgreements::class)->call('terminate', $lease->id);

        Http::assertSentCount(1);
        $this->assertTexted('ended on 20 Dec 2026');
    }

    public function test_daily_check_texts_the_right_contracts_once(): void
    {
        $this->switchOn(['ending', 'ended']);
        $this->lease('Soon', 1000, '2026-01-01', '2027-01-10');
        $this->lease('Yesterday', 1000, '2026-01-01', '2026-12-19');
        $this->lease('Later', 1000, '2026-01-01', '2027-02-10');
        $this->lease('LongAgo', 1000, '2026-01-01', '2026-06-30');
        $this->lease('NoEnd', 1000, '2026-01-01');

        $this->artisan('rental:sms-reminders')->assertSuccessful();
        $this->artisan('rental:sms-reminders')->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_contains($request['body'], 'Soon') && str_contains($request['body'], 'ends on 10 Jan 2027') && str_contains($request['body'], 'Days left: 21'));
        Http::assertSent(fn ($request) => str_contains($request['body'], 'Yesterday') && str_contains($request['body'], 'ended on 19 Dec 2026'));

        // A renewed contract gets a reminder for its new end date
        $this->travelTo('2027-12-20 12:00:00');
        TenancyAgreement::whereDate('end_date', '2027-01-10')->update(['end_date' => '2028-01-10']);
        $this->artisan('rental:sms-reminders');
        Http::assertSentCount(3);
    }

    public function test_failed_reminders_are_retried_only_a_few_times(): void
    {
        $this->switchOn(['ending']);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response(['message' => 'Insufficient funds'], 402)]);
        $this->lease('Soon', 1000, '2026-01-01', '2027-01-10');

        foreach (range(1, 5) as $day) {
            $this->artisan('rental:sms-reminders');
        }

        Http::assertSentCount(3);
    }

    public function test_recording_rent_texts_the_amount_and_balance(): void
    {
        $this->switchOn(['payment']);
        $lease = $this->lease('Asha', 100000, '2026-12-01');
        $record = fn (string $channel, float $amount) => Livewire::actingAs($this->owner)->test(RentPayments::class)
            ->call('openAddModal')->assertSet('receipt_channel', 'sms')->assertSet('payment_for_month', '2026-12')
            ->set('tenancy_agreement_id', $lease->id)->set('amount_paid', $amount)->set('receipt_channel', $channel)
            ->call('savePayment')->assertHasNoErrors();

        $record('sms', 30000);
        $this->assertTexted('TSh 30,000', 'December 2026', 'Balance for the month: TSh 70,000');
        $record('none', 20000);
        $record('sms', 50000);

        Livewire::actingAs($this->owner)->test(RentalSms::class)->call('open', $this->business->id)->set('tab', 'sent')->assertSee('TSh 30,000')->assertSee('TSh 50,000');
        Http::assertSentCount(2);
        $this->assertSame(1, CommunicationLog::where('body', 'like', '%TSh 50,000%Balance for the month: TSh 0%')->count());
    }

    public function test_the_payment_is_kept_and_the_user_told_when_no_sms_can_go_out(): void
    {
        Http::fake();
        $lease = $this->lease('Asha', 100000, '2026-12-01');
        Livewire::actingAs($this->owner)->test(RentPayments::class)->call('openAddModal')->assertSet('receipt_channel', 'none')
            ->set('tenancy_agreement_id', $lease->id)->set('amount_paid', 1000)->set('receipt_channel', 'sms')
            ->call('savePayment')->assertSee('no SMS was sent');

        $this->assertSame(1, RentPayment::count());
        Http::assertNothingSent();
    }

    public function test_owner_chooses_messages_and_others_cannot(): void
    {
        $page = Livewire::actingAs($this->owner)->test(RentalSms::class)->call('open', $this->business->id)
            ->set('enabled.start', true)->set('texts.start', 'My own {customer}')
            ->set('language', 'sw')
            ->assertSet('texts.start', 'My own {customer}')
            ->assertSet('texts.ended', RentalSmsNotifier::DEFAULT_TEXTS['sw']['ended'])
            ->set('texts.ended', 'Hi {balance}')->call('save')->assertHasErrors('texts.ended')
            ->call('restoreText', 'ended')->call('save')->assertHasNoErrors();
        $saved = CarwashSetting::getForBusiness($this->business->id)->fresh()->rental_sms;
        $this->assertSame([true, false, 'sw', 'My own {customer}'], [$saved['on']['start'], $saved['on']['ended'], $saved['language'], $saved['texts']['start']]);
        $page->set('tab', 'sent')->assertSee('No SMS sent');

        $intruder = User::factory()->create(['role' => 'owner']);
        Livewire::actingAs($intruder)->test(RentalSms::class)->call('open', $this->business->id)->assertForbidden();
    }
}
