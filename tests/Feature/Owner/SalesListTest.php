<?php

namespace Tests\Feature\Owner;

use App\Http\Controllers\Owner\SalesPrintController;
use App\Http\Requests\Owner\SalesPrintRequest;
use App\Livewire\Owner\Sales\Index;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\customers;
use App\Models\items;
use App\Models\sales;
use App\Models\sales_item;
use App\Models\sales_payments;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class SalesListTest extends TestCase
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

        foreach ([Business::class, CarwashSetting::class, customers::class, items::class, sales::class, sales_item::class, sales_payments::class] as $model) {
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

    public function test_figures_follow_the_filters_and_add_up(): void
    {
        $other = Business::create(['name' => 'Not mine', 'status' => 'active', 'owner_id' => User::factory()->create()->id]);
        $this->sale('2026-12-01', 6000, [], 7000); // 1,000 was change
        $this->sale('2026-12-20', 2000, ['payment_status' => 'partial'], 500);
        $this->sale('2026-12-20', 3000, ['payment_status' => 'unpaid'], 0);
        $this->sale('2026-12-20', 9999, ['sale_status' => 'canceled']);
        $this->sale('2026-12-20', 9999, ['business_id' => $other->id]);
        $this->sale('2026-11-10', 5500);

        Livewire::actingAs($this->owner)->test(Index::class)
            ->assertSet('date_filter', 'this_month')
            ->assertViewHas('totals', ['count' => 3, 'total' => 11000.0, 'paid' => 6500.0, 'unpaid' => 4500.0])
            ->assertViewHas('changes', fn ($changes) => $changes['total'] === 100.0)
            ->assertViewHas('trend', fn ($trend) => $trend->count() === 20 && $trend->sum('sales') === 11000.0)
            ->assertViewHas('payments', fn ($payments) => $payments->sum('total') === 11000.0 && $payments['partial']['unpaid'] === 1500.0)
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 4) // the canceled one is listed, but not counted
            ->assertSee('1 canceled sale is not counted in the totals.')
            ->call('filterPayment', 'unpaid')
            ->assertViewHas('totals', fn ($totals) => $totals['total'] === 3000.0 && $totals['unpaid'] === 3000.0)
            ->assertViewHas('payments', fn ($payments) => $payments['paid']['total'] === 6000.0)
            ->call('filterPayment', 'unpaid')->assertSet('payment_status', '')
            ->set('sale_status', 'canceled')
            ->assertViewHas('totals', fn ($totals) => $totals['total'] === 9999.0)
            ->call('resetFilters')
            ->set('date_filter', 'today')->assertSee('Sales by hour')
            ->assertViewHas('trend', fn ($trend) => $trend->firstWhere('short', '09:00')['sales'] === 5000.0)
            ->set('date_filter', 'last_year')->assertSee('No sales in this period.');
    }

    public function test_sales_can_be_found_and_sorted(): void
    {
        $customer = customers::create(['name' => 'Asha', 'phone' => '0712555000', 'business_id' => $this->business->id]);
        $big = $this->sale('2026-12-02', 8000, ['customer_id' => $customer->id]);
        $owed = $this->sale('2026-12-03', 5000, ['payment_status' => 'partial'], 1000);
        $first = fn (string $id) => fn ($rows) => $rows->first()->id === $id;
        $only = fn (string $id) => fn ($rows) => $rows->total() === 1 && $rows->first()->id === $id;

        $page = Livewire::actingAs($this->owner)->test(Index::class)->assertViewHas('rows', $first($owed))
            ->call('sortTable', 'total')->assertViewHas('rows', $first($big))
            ->call('sortTable', 'unpaid')->assertViewHas('rows', $first($owed))
            ->call('sortTable', 'unpaid')->assertViewHas('rows', $first($big))
            ->call('sortTable', 'nonsense')->assertSet('sortBy', 'unpaid');

        foreach (['asha', '0712555', 'INV-'.strtoupper(substr($big, 0, 8)), substr($big, 0, 8)] as $search) {
            $page->set('search', $search)->assertViewHas('rows', $only($big));
        }
        $page->set('search', '%nobody')->assertSee('No sales found for the selected filters');
    }

    public function test_all_businesses_means_only_the_users_own(): void
    {
        $second = Business::create(['name' => 'Second', 'status' => 'active', 'owner_id' => $this->owner->id]);
        $other = Business::create(['name' => 'Not mine', 'status' => 'active', 'owner_id' => User::factory()->create()->id]);
        $this->sale('2026-12-02', 1000);
        $this->sale('2026-12-02', 2000, ['business_id' => $second->id]);
        $foreign = $this->sale('2026-12-02', 4000, ['business_id' => $other->id]);
        $total = fn (float $expected) => fn ($totals) => $totals['total'] === $expected;

        Livewire::actingAs($this->owner)->test(Index::class)
            ->assertViewHas('totals', $total(2000.0)) // "Second" comes first by name
            ->set('business_id', 'all')->assertViewHas('totals', $total(3000.0))
            ->set('business_id', $other->id)->assertViewHas('totals', $total(0.0))
            ->call('viewSale', $foreign)->assertSet('showDetailsModal', false);

        Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(Index::class)->assertSee('No business yet');
    }

    public function test_the_printed_list_has_the_same_totals(): void
    {
        $this->sale('2026-12-01', 6000, [], 7000);
        $this->sale('2026-12-20', 9999, ['sale_status' => 'canceled']);
        $filters = array_filter(Livewire::actingAs($this->owner)->test(Index::class)->instance()->listFilters());

        $request = SalesPrintRequest::create('/', 'GET', $filters);
        $request->setValidator(validator($filters, $request->rules()));
        $data = app(SalesPrintController::class)->list($request)->getData();

        $this->assertSame(['count' => 1, 'total' => 6000.0, 'paid' => 6000.0, 'unpaid' => 0.0], $data['totals']);
        $this->assertCount(2, $data['sales']);
    }
}
