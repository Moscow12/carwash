<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Sales\Dashboard;
use App\Models\Business;
use App\Models\User;
use App\Models\customers;
use App\Models\items;
use App\Models\sales;
use App\Models\sales_item;
use App\Models\sales_payments;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class SalesDashboardTest extends TestCase
{
    private User $owner;

    private Business $business;

    /** The project migrations use MySQL-only statements, so loose tables are built on SQLite here. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-20 12:00:00'); // a Sunday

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

        foreach ([Business::class, customers::class, items::class, sales::class, sales_item::class, sales_payments::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach (array_diff([...(new $model)->getFillable(), ...($model === items::class ? ['sku'] : [])], ['id']) as $column) {
                    in_array($column, ['total_amount', 'amount', 'price', 'quantity', 'discount', 'total'])
                        ? $table->decimal($column, 15, 2)->nullable()
                        : $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
    }

    private function sale(string $date, float $amount, array $extra = [], ?float $paid = null): string
    {
        $id = (string) Str::uuid();
        DB::table('sales')->insert($extra + ['id' => $id, 'business_id' => $this->business->id, 'sale_status' => 'completed', 'sale_type' => 'in-store',
            'payment_status' => 'paid', 'sale_date' => $date.' 09:00:00', 'total_amount' => $amount, 'created_at' => now()]);
        DB::table('sales_payments')->insert(['id' => Str::uuid(), 'sale_id' => $id, 'amount' => $paid ?? $amount]);

        return $id;
    }

    public function test_numbers_follow_the_period_and_skip_cancelled_and_foreign_sales(): void
    {
        $other = Business::create(['name' => 'Not mine', 'status' => 'active', 'owner_id' => User::factory()->create()->id]);
        $this->sale('2026-12-20', 3000);
        $this->sale('2026-12-19', 1000);
        $this->sale('2026-12-01', 6000, [], 7000); // 1,000 was change
        $this->sale('2026-11-10', 5000);
        $this->sale('2026-11-25', 800); // after the 20th, so not part of the month comparison
        $this->sale('2026-12-20', 9999, ['sale_status' => 'canceled']);
        $this->sale('2026-12-20', 9999, ['business_id' => $other->id]);
        $this->sale('2026-12-18', 2000, ['payment_status' => 'partial'], 500);

        Livewire::actingAs($this->owner)->test(Dashboard::class)
            ->assertSet('period', '30d')
            ->set('period', 'month')
            ->assertViewHas('current', ['count' => 4, 'revenue' => 12000.0, 'average' => 3000.0])
            ->assertViewHas('today', fn ($today) => $today['revenue'] === 3000.0)
            ->assertViewHas('changes', fn ($changes) => $changes['revenue'] === 140.0 && $changes['today'] === 200.0)
            ->assertViewHas('trend', fn ($trend) => $trend->count() === 20 && $trend->last()['revenue'] === 3000.0)
            ->assertViewHas('owed', 1500.0)
            ->assertViewHas('collected', 10500.0)
            ->assertViewHas('allTime', ['count' => 6, 'revenue' => 17800.0])
            ->set('period', '7d')
            ->assertViewHas('current', fn ($current) => $current['revenue'] === 6000.0)
            ->assertViewHas('weekdays', fn ($days) => $days->pluck('average')->all() == [0, 0, 0, 0, 2000, 1000, 3000])
            ->set('period', '12m')
            ->assertViewHas('trend', fn ($trend) => $trend->count() === 12 && $trend[10]['revenue'] === 5800.0 && $trend[11]['revenue'] === 12000.0)
            ->set('period', 'nonsense')
            ->assertSet('period', '30d')
            ->set('selectedBusiness', $other->id)
            ->assertViewHas('current', fn ($current) => $current['count'] === 0);
    }

    public function test_best_sellers_value_pos_lines_that_have_no_stored_total(): void
    {
        $soap = items::create(['name' => 'Soap', 'business_id' => $this->business->id]);
        $wax = items::create(['name' => 'Wax', 'business_id' => $this->business->id]);
        $sale = $this->sale('2026-12-20', 11500);
        foreach ([[$soap, 3, 1000, 500, 0], [$wax, 1, 8000, 0, 9000]] as [$item, $qty, $price, $discount, $total]) {
            DB::table('sales_items')->insert(['id' => Str::uuid(), 'sale_id' => $sale, 'item_id' => $item->id, 'quantity' => $qty, 'price' => $price, 'discount' => $discount, 'total' => $total]);
        }

        Livewire::actingAs($this->owner)->test(Dashboard::class)
            ->assertViewHas('topItems', fn ($items) => $items->map(fn ($row) => [$row->item->name, (float) $row->qty, (float) $row->revenue])->all() === [['Wax', 1.0, 9000.0], ['Soap', 3.0, 2500.0]])
            ->assertSeeInOrder(['Best sellers', 'Wax', 'TZS 9,000', 'Soap', 'TZS 2,500']);
    }

    public function test_first_of_the_month_no_sales_and_no_business_still_render(): void
    {
        $this->travelTo('2026-12-01 12:00:00');
        Livewire::actingAs($this->owner)->test(Dashboard::class)->assertSee('No sales in this period.');

        $this->sale('2026-12-01', 1000);
        Livewire::actingAs($this->owner)->test(Dashboard::class)->set('period', 'month')
            ->assertViewHas('trend', fn ($trend) => $trend->count() === 1)
            ->assertSee('TZS 1,000');

        Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(Dashboard::class)->assertSee('No business yet');
    }
}
