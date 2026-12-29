<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Items\Itemregister;
use App\Models\Business;
use App\Models\category;
use App\Models\items;
use App\Models\unit;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ItemRegisterTest extends TestCase
{
    private User $owner;

    private Business $business;

    /**
     * The project migrations use MySQL-only statements, so the tables
     * this component touches are built directly on the in-memory SQLite database.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('customer');
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('businesses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('status')->default('active');
            $table->string('type')->nullable();
            $table->uuid('owner_id')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug');
            $table->string('description')->nullable();
            $table->string('status')->default('active');
            $table->uuid('business_id');
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->boolean('allow_decimal')->nullable();
            $table->string('symbol')->nullable();
            $table->string('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->integer('sku')->nullable();
            $table->string('barcode')->nullable();
            $table->string('description')->nullable();
            $table->string('cost_price');
            $table->string('type')->default('Service');
            $table->string('product_stock')->default('no');
            $table->boolean('track_batch')->default(false);
            $table->string('selling_price');
            $table->string('market_price')->nullable();
            $table->string('image')->nullable();
            $table->string('commission')->nullable();
            $table->string('commission_type')->nullable();
            $table->string('require_plate_number')->default('no');
            $table->uuid('unit_id');
            $table->string('status')->default('active');
            $table->boolean('is_published')->default(false);
            $table->uuid('category_id');
            $table->uuid('business_id');
            $table->uuid('outlet_id')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('carwash_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('business_id');
            $table->string('currency_symbol')->nullable();
        });

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
    }

    private function form(): \Livewire\Features\SupportTesting\Testable
    {
        $category = category::create(['name' => 'Drinks', 'slug' => 'drinks', 'status' => 'active', 'business_id' => $this->business->id]);
        $unit = unit::create(['name' => 'Piece', 'status' => 'active']);

        return Livewire::actingAs($this->owner)->test(Itemregister::class)
            ->set('name', 'Soda')->set('category_id', $category->id)->set('unit_id', $unit->id)
            ->set('cost_price', '600')->set('selling_price', '1000');
    }

    public function test_the_required_fields_are_enough_to_save_an_item(): void
    {
        $this->form()->call('save')->assertHasNoErrors()->assertRedirect(route('owner.list-items'));

        $item = items::sole();
        $this->assertSame(['Soda', 'product', 'yes', null], [$item->name, $item->type, $item->product_stock, $item->commission_type]);
    }

    public function test_a_commission_without_a_type_is_a_fixed_amount(): void
    {
        $this->form()->set('commission', '50')->call('save')->assertHasNoErrors();

        $this->assertSame('fixed', items::sole()->commission_type);
    }

    public function test_save_and_add_another_keeps_the_category_and_unit(): void
    {
        $page = $this->form()->call('save', true)->assertNoRedirect()->assertSet('name', '')->assertSet('selling_price', '');

        $page->assertSet('category_id', items::sole()->category_id)->assertSet('unit_id', items::sole()->unit_id);
    }

    public function test_an_error_in_the_folded_options_opens_them(): void
    {
        $this->form()->assertDontSeeHtml('x-init="more = true"')
            ->set('market_price', '-1')->call('save')
            ->assertHasErrors('market_price')->assertSeeHtml('x-init="more = true"');
    }

    public function test_prices_use_the_currency_of_the_business(): void
    {
        DB::table('carwash_settings')->insert(['id' => 'settings', 'business_id' => $this->business->id, 'currency_symbol' => 'KSh']);

        $this->form()->assertSeeHtml('data-currency="KSh"');
    }
}
