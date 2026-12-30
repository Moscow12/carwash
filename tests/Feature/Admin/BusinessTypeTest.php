<?php

namespace Tests\Feature\Admin;

use App\Livewire\Dashboard\Businesses\Index;
use App\Models\Business;
use App\Models\ItemBatch;
use App\Models\Module;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessTypeTest extends TestCase
{
    /** The project migrations use MySQL-only statements, so loose tables are built on SQLite here. */
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['users' => ['name', 'email', 'role', 'status', 'password', 'email_verified_at', 'remember_token', 'deleted_at'],
            'businesses' => (new Business)->getFillable(), 'modules' => ['key', 'name', 'icon', 'is_active'],
            'item_batches' => ['business_id', 'item_id', 'batch_no', 'expiry_date', 'received_at']] as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($name, $columns) {
                $table->uuid('id')->primary();
                array_map(fn ($column) => $table->text($column)->nullable(), $columns);
                $name === 'item_batches' && $table->decimal('quantity', 14, 3);
                $table->timestamps();
            });
        }
        Schema::create('business_modules', function (Blueprint $table) {
            $table->uuid('business_id');
            $table->uuid('module_id');
            $table->boolean('is_active');
            $table->timestamps();
        });

        foreach (['pos', 'hotel', 'rental'] as $key) {
            Module::create(['key' => $key, 'name' => strtoupper($key), 'is_active' => true]);
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function business(string $name, string $type): Business
    {
        $business = Business::create(['name' => $name, 'type' => $type, 'status' => 'active']);
        $business->assignModuleForType();

        return $business;
    }

    public function test_admin_can_list_only_pharmacies(): void
    {
        $this->business('Kibo Pharmacy', 'pharmacy');
        $this->business('Sea Hotel', 'hotel');
        $this->business('Old Wash', 'car_wash');

        Livewire::test(Index::class)->assertSee('Sea Hotel')->assertSee('Pharmacy (1)')
            ->set('typeFilter', 'pharmacy')->assertSee('Kibo Pharmacy')->assertDontSee('Sea Hotel')
            ->set('typeFilter', 'carwash')->assertSee('Old Wash')->assertDontSee('Kibo Pharmacy');
    }

    public function test_making_a_business_a_pharmacy_switches_on_the_pos_module(): void
    {
        $business = $this->business('Afya', 'hotel');

        Livewire::test(Index::class)->call('openManage', $business->id)->assertSet('type', 'hotel')->assertDontSee('A pharmacy sells through the POS module.')
            ->set('type', 'nonsense')->call('saveManage')->assertHasErrors('type')
            ->set('type', 'pharmacy')->assertSee('A pharmacy sells through the POS module.')
            ->call('saveManage')->assertHasNoErrors()->assertSet('showManageModal', false);

        $business = $business->fresh();
        $this->assertTrue($business->isPharmacy());
        $this->assertEqualsCanonicalizing(['hotel', 'pos'], $business->activeModuleKeys()->all());
    }

    public function test_a_pharmacy_with_stock_in_batches_keeps_its_type(): void
    {
        $business = $this->business('Afya', 'pharmacy');
        $batch = new ItemBatch;
        $batch->forceFill(['business_id' => $business->id, 'batch_no' => 'A', 'quantity' => 5])->save();

        $page = Livewire::test(Index::class)->call('openManage', $business->id)->set('type', 'pos')->call('saveManage')->assertHasErrors('type');
        $this->assertTrue($business->fresh()->isPharmacy());

        $batch->forceFill(['quantity' => 0])->save();
        $page->call('saveManage')->assertHasNoErrors();
        $this->assertSame('pos', $business->fresh()->type);
    }
}
