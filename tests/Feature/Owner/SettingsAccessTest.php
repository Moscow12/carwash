<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Settings\Setup;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\User;
use App\Models\payment_method;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsAccessTest extends TestCase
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
            $table->string('description')->nullable();
            $table->string('status')->default('active');
            $table->uuid('business_id');
            $table->timestamps();
        });

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
    }

    /** Another owner, with a business of their own. */
    private function intruder(): User
    {
        $user = User::factory()->create(['role' => 'owner']);
        Business::create(['name' => 'Other Shop', 'status' => 'active', 'owner_id' => $user->id]);

        return $user;
    }

    public function test_cannot_switch_to_another_owners_business(): void
    {
        Livewire::actingAs($this->intruder())
            ->test(Setup::class)
            ->set('selectedBusiness', $this->business->id)
            ->assertForbidden();
    }

    public function test_cannot_save_another_owners_settings_in_one_request(): void
    {
        CarwashSetting::getForBusiness($this->business->id)->update(['business_name' => 'Original']);

        Livewire::actingAs($this->intruder())
            ->test(Setup::class)
            ->update(
                calls: [['method' => 'saveSettings', 'params' => [], 'path' => '']],
                updates: ['selectedBusiness' => $this->business->id, 'business_name' => 'Hacked'],
            )
            ->assertForbidden();

        $this->assertSame('Original', CarwashSetting::where('business_id', $this->business->id)->value('business_name'));
    }

    public function test_cannot_save_after_access_is_removed(): void
    {
        $page = Livewire::actingAs($this->owner)->test(Setup::class);
        $this->business->update(['owner_id' => $this->intruder()->id]);

        $page->call('saveSettings')->assertForbidden();
    }

    public function test_cannot_touch_another_owners_payment_methods(): void
    {
        $method = payment_method::create(['name' => 'Cash', 'status' => 'active', 'business_id' => $this->business->id]);

        Livewire::actingAs($this->intruder())
            ->test(Setup::class)
            ->call('editPaymentMethod', $method->id)
            ->assertSet('paymentMethodName', '')
            ->call('togglePaymentMethodStatus', $method->id)
            ->call('deletePaymentMethod', $method->id)
            ->set('editingPaymentMethodId', $method->id)
            ->set('paymentMethodName', 'Hacked')
            ->call('savePaymentMethod');

        $this->assertSame(['Cash', 'active'], [$method->fresh()->name, $method->fresh()->status]);
    }

    public function test_owner_can_still_manage_own_settings_and_payment_methods(): void
    {
        $second = Business::create(['name' => 'Second', 'status' => 'active', 'owner_id' => $this->owner->id]);
        $method = payment_method::create(['name' => 'Cash', 'status' => 'active', 'business_id' => $second->id]);

        Livewire::actingAs($this->owner)
            ->test(Setup::class)
            ->set('selectedBusiness', $second->id)
            ->set('business_name', 'Renamed')
            ->call('saveSettings')
            ->assertHasNoErrors()
            ->call('togglePaymentMethodStatus', $method->id);

        $this->assertSame('Renamed', CarwashSetting::where('business_id', $second->id)->value('business_name'));
        $this->assertSame('inactive', $method->fresh()->status);
    }
}
