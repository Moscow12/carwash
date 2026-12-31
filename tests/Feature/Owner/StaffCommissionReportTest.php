<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Reports\Staffcommisions;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\items;
use App\Models\sales as SalesModel;
use App\Models\sales_item;
use App\Models\staffs;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class StaffCommissionReportTest extends TestCase
{
    private User $owner;

    private Business $business;

    /** @var array<string, staffs> */
    private array $staff;

    private items $wash;

    /** The project migrations use MySQL-only statements, so loose tables are built on SQLite here. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-31 12:00:00'); // a Thursday

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            foreach (['name', 'email', 'role', 'role_id', 'status', 'password', 'remember_token'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamp('email_verified_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
        foreach ([Business::class, CarwashSetting::class, staffs::class, items::class, SalesModel::class, sales_item::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach (array_diff([...(new $model)->getFillable(), ...($model === items::class ? ['sku'] : [])], ['id']) as $column) {
                    in_array($column, ['price', 'quantity', 'discount', 'commission'], true)
                        ? $table->decimal($column, 15, 3)->nullable()
                        : $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }
        foreach (['modules' => ['key', 'is_active'], 'business_modules' => ['business_id', 'module_id', 'is_active']] as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->uuid('id')->nullable();
                foreach ($columns as $column) {
                    $table->string($column)->nullable();
                }
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
        $this->wash = $this->item('Full Car Wash', 'fixed');
        foreach ([
            'percent' => ['commission', 'percentage', '5'],
            'fixed' => ['commission', 'fixed', '500'],
            'product' => ['commission', 'fixed', null],
            'salary' => ['salary', 'percentage', '60100'],
            'idle' => ['hourly', 'fixed', '3000'],
        ] as $name => [$mode, $type, $amount]) {
            $this->staff[$name] = staffs::create(['name' => ucfirst($name), 'payment_mode' => $mode, 'commission_type' => $type, 'amount' => $amount, 'status' => 'active', 'business_id' => $this->business->id]);
        }
    }

    private function item(string $name, string $commissionType): items
    {
        return items::create(['name' => $name, 'commission_type' => $commissionType, 'business_id' => $this->business->id]);
    }

    private function sale(string $date, ?string $staff, float $quantity, float $price, float $discount, float $commission, array $extra = [], ?items $item = null): void
    {
        $id = (string) Str::uuid();
        DB::table('sales')->insert($extra + ['id' => $id, 'business_id' => $this->business->id, 'sale_status' => 'completed', 'sale_date' => $date]);
        DB::table('sales_items')->insert(['id' => Str::uuid(), 'sale_id' => $id, 'item_id' => ($item ?? $this->wash)->id, 'staff_id' => $staff ? $this->staff[$staff]->id : null,
            'quantity' => $quantity, 'price' => $price, 'discount' => $discount, 'commission' => $commission]);
    }

    private function sampleSales(): void
    {
        $this->sale('2026-12-29 08:00:00', 'percent', 2, 10000, 1000, 700);  // 5% of 19,000 = 950, not the 700 of the product
        $this->sale('2026-12-30 08:00:00', 'fixed', 3, 1000, 0, 700);        // 500 per unit = 1,500
        $this->sale('2026-12-30 09:00:00', 'product', 2, 2500, 0, 700);      // 700 per unit = 1,400
        $this->sale('2026-12-31 09:00:00', 'salary', 1, 10000, 0, 1000);     // nothing: paid by salary
        $this->sale('2026-12-31 10:00:00', 'product', 2, 1000, 0, 10, [], $this->item('Wax', 'percentage')); // 10% of 2,000
        $this->sale('2026-11-20 08:00:00', 'product', 1, 5000, 0, 2025);
        $this->sale('2026-12-30 08:00:00', 'percent', 1, 90000, 0, 0, ['sale_status' => 'canceled']);
        $this->sale('2026-12-30 08:00:00', 'percent', 1, 90000, 0, 0, ['deleted_at' => now()]);
    }

    private function page(): Testable
    {
        return Livewire::actingAs($this->owner)->test(Staffcommisions::class);
    }

    public function test_staff_paid_by_commission_earn_their_rate_or_the_product_commission_per_unit(): void
    {
        $this->sampleSales();

        $this->page()
            ->assertViewHas('totals', ['services' => 5, 'amount' => 39000.0, 'commission' => 4050.0, 'own_rate' => 2450.0, 'product' => 1600.0, 'share' => 10.4, 'sellers' => 4])
            ->assertViewHas('changes', fn ($changes) => $changes['commission'] === 100.0)
            ->assertViewHas('rows', fn ($rows) => collect($rows->items())->pluck('commission', 'name')->all() === ['Product' => 1600.0, 'Fixed' => 1500.0, 'Percent' => 950.0, 'Idle' => 0.0, 'Salary' => 0.0])
            ->assertViewHas('trend', fn ($trend) => $trend->count() === 31 && $trend->sum('commission') === 4050.0 && $trend[30]['commission'] === 200.0)
            ->assertSee('5% of sales');
    }

    public function test_every_table_adds_up_to_the_totals(): void
    {
        $this->sampleSales();
        $this->staff['product']->delete();
        $this->wash->delete();
        $page = $this->page()->assertSee('Removed');

        foreach (['staff', 'product', 'date', 'detailed'] as $tab) {
            $page->call('setTab', $tab)->assertViewHas('rows', function ($rows) {
                $this->assertEqualsWithDelta(4050, collect($rows->items())->sum('commission'), 0.01);
                $this->assertEqualsWithDelta(39000, collect($rows->items())->sum('amount'), 0.01);

                return true;
            });
        }
        $page->call('sortTable', 'commission')->assertViewHas('rows', fn ($rows) => (float) $rows->first()->commission === 1500.0)
            ->call('sortTable', 'nonsense')->assertSet('sortBy', 'commission')
            ->call('setTab', 'nonsense')->assertSet('tab', 'staff')
            ->set('tab', 'nonsense')->set('perPage', 0)->set('sortBy', 'nonsense')->assertOk();
    }

    public function test_one_staff_member_can_be_opened(): void
    {
        $this->sampleSales();

        $this->page()->call('showStaff', $this->staff['percent']->id)
            ->assertSet('tab', 'detailed')
            ->assertViewHas('totals', fn ($totals) => $totals['commission'] === 950.0 && $totals['services'] === 1)
            ->set('staff_id', 'nobody')->assertSet('staff_id', '')
            ->assertViewHas('totals', fn ($totals) => $totals['commission'] === 4050.0);
    }

    public function test_weeks_start_on_monday_and_compare_with_the_same_days(): void
    {
        $this->sale('2026-12-28 08:00:00', 'product', 1, 5000, 0, 300);
        $this->sale('2026-12-27 08:00:00', 'product', 1, 5000, 0, 100); // Sunday, last week
        $this->sale('2026-12-22 08:00:00', 'product', 1, 5000, 0, 200);
        $commission = fn (float $expected) => fn ($totals) => $totals['commission'] === $expected;

        $this->page()
            ->set('date_filter', 'this_week')->assertViewHas('totals', $commission(300.0))
            ->assertViewHas('changes', fn (Collection $changes) => $changes['commission'] === 50.0) // Monday to Thursday: without the Sunday
            ->set('date_filter', 'last_week')->assertViewHas('totals', $commission(300.0));
    }

    public function test_it_warns_about_impossible_rates_and_sales_without_staff(): void
    {
        $this->sale('2026-12-30 08:00:00', null, 1, 5000, 0, 700);
        $this->page()->assertViewHas('withoutStaff', 1)->assertViewHas('tooHigh', fn ($names) => $names->isEmpty())->assertSee('No staff sales in this period.');

        $this->staff['percent']->update(['amount' => '500']);
        $this->page()->assertViewHas('tooHigh', fn ($names) => $names->all() === ['Percent']);
    }

    public function test_another_owners_business_is_never_shown(): void
    {
        $other = Business::create(['name' => 'Not mine', 'status' => 'active', 'owner_id' => User::factory()->create()->id]);

        Livewire::withQueryParams(['business_id' => $other->id])->actingAs($this->owner)->test(Staffcommisions::class)->assertSet('business_id', $this->business->id);
        $this->page()->set('business_id', $other->id)->assertForbidden();
        Livewire::withQueryParams([])->actingAs(User::factory()->create(['role' => 'owner']))->test(Staffcommisions::class)->assertSee('No business yet');
    }
}
