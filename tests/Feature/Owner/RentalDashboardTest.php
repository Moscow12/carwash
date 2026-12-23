<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Rental\RentalDashboard;
use App\Livewire\Owner\Rental\RentPayments;
use App\Models\Business;
use App\Models\customers;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\RentalMaintenanceRequest;
use App\Models\RentalUnit;
use App\Models\RentPayment;
use App\Models\TenancyAgreement;
use App\Models\User;
use App\Models\UtilityBill;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class RentalDashboardTest extends TestCase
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
        foreach ([customers::class, Landlord::class, Property::class, RentalUnit::class, TenancyAgreement::class, RentPayment::class, UtilityBill::class, RentalMaintenanceRequest::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach ((new $model)->getFillable() as $column) {
                    $table->text($column)->nullable();
                }
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'Mlimani', 'type' => 'rental', 'status' => 'active', 'owner_id' => $this->owner->id]);
        $this->landlord = Landlord::create(['business_id' => $this->business->id, 'name' => 'Landlord']);
        $this->property = Property::create(['landlord_id' => $this->landlord->id, 'property_name' => 'Block A', 'property_type' => 'apartment']);
    }

    private function lease(string $tenant, float $rent, string $start, ?string $end = null, string $frequency = 'monthly', string $status = 'active'): TenancyAgreement
    {
        $unit = RentalUnit::create(['property_id' => $this->property->id, 'unit_number' => $tenant, 'status' => 'occupied']);

        return TenancyAgreement::create([
            'customer_id' => customers::create(['name' => $tenant, 'business_id' => $this->business->id])->id,
            'landlord_id' => $this->landlord->id, 'property_id' => $this->property->id, 'rental_unit_id' => $unit->id,
            'start_date' => $start, 'end_date' => $end, 'rent_amount' => $rent, 'payment_frequency' => $frequency, 'agreement_status' => $status,
        ]);
    }

    private function pay(TenancyAgreement $lease, string $month, float $amount): void
    {
        RentPayment::create(['tenancy_agreement_id' => $lease->id, 'payment_for_month' => $month, 'payment_date' => $month, 'amount_paid' => $amount]);
    }

    public function test_rent_follows_the_billing_cycle_and_ended_leases_stop(): void
    {
        $asha = $this->lease('Asha', 100000, '2026-10-05');
        $this->pay($asha, '2026-11-01', 100000);
        $this->pay($asha, '2026-12-01', 30000);
        $this->pay($asha, '2026-12-01', 10000);
        $this->lease('Baraka', 50000, '2026-11-01', null, 'quarterly'); // due in November only
        $this->lease('Chausiku', 70000, '2026-10-01', '2026-10-31');    // over, but still marked active

        Livewire::actingAs($this->owner)->test(RentalDashboard::class)
            ->assertViewHas('trend', function ($trend) {
                $months = $trend->keyBy('key');
                $this->assertCount(12, $trend);
                $this->assertSame([0.0, 0], [$months['2026-09']['due'], $months['2026-09']['tenants']]);
                $this->assertSame([170000.0, 0.0, 170000.0], [$months['2026-10']['due'], $months['2026-10']['collected'], $months['2026-10']['owed']]);
                $this->assertSame([250000.0, 100000.0, 1], [$months['2026-11']['due'], $months['2026-11']['collected'], $months['2026-11']['owing']]);
                $this->assertSame([100000.0, 40000.0, 60000.0], [$months['2026-12']['due'], $months['2026-12']['collected'], $months['2026-12']['owed']]);

                return true;
            })
            ->assertViewHas('kpis', fn ($kpis) => $kpis['monthly_rent'] === 150000.0 && $kpis['running_leases'] === 2)
            ->assertViewHas('alerts', fn ($alerts) => $alerts['overdue_rent'] === 1 && $alerts['expired'] === 1)
            ->assertSee('40%')
            ->assertSee('Block A');
    }

    public function test_overpaying_one_lease_does_not_hide_what_another_owes(): void
    {
        $this->pay($this->lease('Asha', 100000, '2026-12-01'), '2026-12-01', 250000);
        $this->lease('Baraka', 100000, '2026-12-01');

        Livewire::actingAs($this->owner)->test(RentalDashboard::class)
            ->assertViewHas('cashflow', fn ($cashflow) => $cashflow['rent_collection_pct'] === 50 && $cashflow['rent_owed'] === 100000.0);
    }

    public function test_empty_business_and_no_business_still_render(): void
    {
        Livewire::actingAs($this->owner)->test(RentalDashboard::class)
            ->assertSee('No units yet')->assertSee('No rent was due')
            ->set('selectedBusiness', '')->assertSee('Choose a business');

        Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(RentalDashboard::class)->assertSee('No rental businesses yet');
    }

    public function test_another_owners_business_is_refused(): void
    {
        $intruder = User::factory()->create(['role' => 'owner']);
        Business::create(['name' => 'Theirs', 'type' => 'rental', 'status' => 'active', 'owner_id' => $intruder->id]);

        Livewire::actingAs($intruder)->test(RentalDashboard::class)->set('selectedBusiness', $this->business->id)->assertForbidden();
    }
}
