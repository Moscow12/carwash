<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Reports\Profitandloss;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\category;
use App\Models\customers;
use App\Models\expense_category;
use App\Models\expenses;
use App\Models\item_balance;
use App\Models\items;
use App\Models\purchase;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\sales;
use App\Models\sales_item;
use App\Models\User;
use App\Support\ProfitReport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ProfitReportTest extends TestCase
{
    private User $owner;

    private Business $business;

    private items $soap;

    private items $wax;

    /** The project migrations use MySQL-only statements, so loose tables are built on SQLite here. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-31 12:00:00');

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            foreach (['name', 'email', 'role', 'role_id', 'status', 'password', 'remember_token'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamp('email_verified_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
        foreach ([Business::class, CarwashSetting::class, category::class, customers::class, expense_category::class, expenses::class, item_balance::class, items::class,
            purchase::class, PurchaseOrder::class, PurchaseOrderItem::class, sales::class, sales_item::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach (array_diff([...(new $model)->getFillable(), ...($model === items::class ? ['sku'] : []), ...($model === purchase::class ? ['received_date'] : [])], ['id']) as $column) {
                    preg_match('/amount|price|cost|quantity|discount|balance|subtotal/', $column)
                        ? $table->decimal($column, 15, 3)->nullable()
                        : $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);

        // One category, very different costs: averaging them would give a wrong profit
        $care = category::create(['name' => 'Care', 'business_id' => $this->business->id]);
        $this->soap = $this->item('Soap', 100, ['category_id' => $care->id]);
        $this->wax = $this->item('Wax', 9000, ['category_id' => $care->id]);
    }

    private function item(string $name, float $cost, array $extra = []): items
    {
        return items::create($extra + ['name' => $name, 'cost_price' => $cost, 'selling_price' => $cost * 2, 'type' => 'product', 'status' => 'active', 'business_id' => $this->business->id]);
    }

    /** @param  array<int, array{0: items, 1: float, 2: float, 3?: float}>  $lines  item, quantity, price, discount */
    private function sale(string $date, array $lines, array $extra = []): void
    {
        $id = (string) Str::uuid();
        $total = array_sum(array_map(fn ($line) => $line[1] * $line[2] - ($line[3] ?? 0), $lines));
        DB::table('sales')->insert($extra + ['id' => $id, 'business_id' => $this->business->id, 'sale_status' => 'completed', 'sale_date' => $date, 'total_amount' => $total]);
        foreach ($lines as $line) {
            DB::table('sales_items')->insert(['id' => Str::uuid(), 'sale_id' => $id, 'item_id' => $line[0]->id, 'quantity' => $line[1], 'price' => $line[2], 'discount' => $line[3] ?? null]);
        }
    }

    private function sampleSales(): void
    {
        $asha = customers::create(['name' => 'Asha', 'business_id' => $this->business->id]);
        $this->sale('2026-12-07 23:59:59', [[$this->soap, 10, 200, 100]], ['customer_id' => $asha->id]); // Monday: 1,900 - 1,000
        $this->sale('2026-12-08 08:00:00', [[$this->wax, 1, 12000], [$this->soap, 0.5, 200]]);          // Tuesday: 12,100 - 9,050
        $this->sale('2026-12-14 08:00:00', [[$this->wax, 1, 8000]]);                                     // Monday, a loss of 1,000
        $this->sale('2026-12-08 08:00:00', [[$this->wax, 5, 12000]], ['sale_status' => 'canceled']);
        $this->sale('2026-12-08 08:00:00', [[$this->wax, 5, 12000]], ['deleted_at' => now()]);
        $this->sale('2026-12-08 08:00:00', [[$this->wax, 5, 12000]], ['business_id' => 'other']);
        $this->sale('2026-11-20 08:00:00', [[$this->soap, 10, 150]]);                                    // before: 1,500 - 1,000
    }

    private function report(string $from = '2026-12-01', string $to = '2026-12-31'): ProfitReport
    {
        return new ProfitReport($this->business->id, today()->parse($from), today()->parse($to));
    }

    public function test_every_breakdown_adds_up_to_the_totals(): void
    {
        $this->sampleSales();
        $this->soap->delete(); // a deleted product keeps its name and cost

        $report = $this->report();
        $totals = $report->totals();
        $this->assertSame([22000.0, 100.0, 19050.0, 2950.0, 13.4, 12.5, 3], array_values($totals));

        foreach (['byProduct', 'byCategory', 'byCustomer', 'byDate', 'byDay'] as $breakdown) {
            $sum = ProfitReport::sum($report->$breakdown());
            foreach (['sales', 'discount', 'cost', 'profit', 'quantity'] as $figure) {
                $this->assertSame($totals[$figure], $sum[$figure], "$breakdown: $figure");
            }
        }

        $profits = fn ($rows) => $rows->pluck('profit', 'name')->all();
        $this->assertSame(['Wax' => 2000.0, 'Soap' => 950.0], $profits($report->byProduct()));
        $this->assertSame(['Care' => 2950.0], $profits($report->byCategory()));
        $this->assertSame(['Walk-in Customer' => 2050.0, 'Asha' => 900.0], $profits($report->byCustomer()));
        $this->assertSame(['2026-12-14', '2026-12-08', '2026-12-07'], $report->byDate()->pluck('key')->all());
        $this->assertSame([-100.0, 3050.0], $report->byDay()->take(2)->pluck('profit')->all());
        $this->assertSame('Monday', $report->byDay()[0]['name']);
    }

    public function test_sales_without_their_lines_and_products_without_cost_are_reported(): void
    {
        $this->sale('2026-12-08', [[$this->soap, 1, 200]]); // no time in the date
        $this->sale('2026-12-08 10:00:00', [], ['total_amount' => 5000]);
        $this->sale('2026-12-08 10:00:00', [[$this->item('Free', 0), 1, 300], [$this->item('Wash', 0, ['type' => 'Service']), 1, 300]]);

        $this->assertSame(['count' => 1, 'amount' => 5000.0], $this->report()->unexplained());
        $this->assertSame(1, $this->report('2026-12-08', '2026-12-08')->productsWithoutCost());
        $this->assertSame(800.0, $this->report('2026-12-08', '2026-12-08')->totals()['sales']);
        $this->assertSame(0, $this->report('2026-12-07', '2026-12-07')->totals()['orders']);
    }

    public function test_stock_and_purchases_come_from_the_records(): void
    {
        $move = fn (string $at, float $balance, float $change, string $direction, string $type) => DB::table('item_balances')->insert(['id' => (string) Str::uuid7(), 'item_id' => $this->soap->id,
            'business_id' => $this->business->id, 'current_balance' => $balance, 'quantity_changed' => $change, 'stock_type' => $direction, 'stransaction_type' => $type, 'created_at' => $at]);
        $move('2026-11-15 10:00:00', 10, 10, 'in', 'purchase');
        $move('2026-12-05 10:00:00', 30, 20, 'in', 'purchase');
        $move('2026-12-31 11:00:00', 27, 3, 'out', 'adjustment');

        DB::table('purchases')->insert(['id' => 'p1', 'business_id' => $this->business->id, 'purchase_status' => 'received', 'received_date' => '2026-12-05', 'quantity' => 20, 'price' => 90, 'discount' => 50]);
        DB::table('purchases')->insert(['id' => 'p2', 'business_id' => $this->business->id, 'purchase_status' => 'pending', 'received_date' => '2026-12-05', 'quantity' => 20, 'price' => 90]);
        DB::table('purchase_orders')->insert(['id' => 'o1', 'business_id' => $this->business->id, 'status' => 'partially_received', 'order_date' => '2026-12-31']);
        DB::table('purchase_order_items')->insert(['id' => 'l1', 'purchase_order_id' => 'o1', 'quantity_received' => 4, 'unit_cost' => 100]);

        $report = $this->report();
        $this->assertEquals(['opening' => ['cost' => 1000, 'sale' => 2000], 'closing' => ['cost' => 2700, 'sale' => 5400]], $report->stock());
        $this->assertSame(2150.0, $report->purchases());
        $this->assertSame(300.0, $report->stockLosses());
    }

    public function test_the_page_compares_with_the_period_before_and_takes_off_expenses(): void
    {
        $this->sampleSales();
        $rent = expense_category::create(['name' => 'Rent', 'business_id' => $this->business->id]);
        foreach ([['2026-12-31', 950, 'active'], ['2026-12-10', 9999, 'inactive']] as [$date, $amount, $status]) {
            expenses::create(['expense_date' => $date, 'total_amount' => $amount, 'status' => $status, 'category_id' => $rent->id, 'business_id' => $this->business->id]);
        }

        Livewire::actingAs($this->owner)->test(Profitandloss::class)
            ->assertSet('date_filter', 'this_month') // what the page opens with
            ->assertViewHas('current', ['sales' => 22000.0, 'profit' => 2950.0, 'expenses' => 950.0, 'net' => 2000.0])
            ->assertViewHas('changes', fn ($changes) => $changes['net'] === 300.0 && $changes['expenses'] === null)
            ->assertSee('Rent')
            // On the 31st, last month is still November
            ->set('date_filter', 'last_month')
            ->assertViewHas('from', fn ($from) => $from->toDateString() === '2026-11-01')
            ->assertViewHas('to', fn ($to) => $to->toDateString() === '2026-11-30')
            ->assertViewHas('current', fn ($current) => $current['sales'] === 1500.0)
            ->set('date_filter', 'current_fy')
            ->assertViewHas('from', fn ($from) => $from->toDateString() === '2026-07-01')
            ->assertViewHas('to', fn ($to) => $to->toDateString() === '2027-06-30');
    }

    public function test_every_period_and_tab_opens_also_without_sales_or_with_bad_dates(): void
    {
        $page = Livewire::actingAs($this->owner)->test(Profitandloss::class)->assertSee('No sales in this period.');
        $this->sampleSales();

        foreach (['today', 'yesterday', 'last_7_days', 'last_30_days', 'this_month', 'last_month', 'this_month_last_year', 'this_year', 'last_year', 'current_fy', 'last_fy'] as $period) {
            $page->set('date_filter', $period)->assertOk()->assertSet('date_filter', $period);
        }
        $page->set('date_filter', 'custom')->set('start_date', '2026-1')->assertOk()
            ->set('start_date', '2026-12-31')->set('end_date', '2026-12-01') // the wrong way round
            ->assertViewHas('totals', fn ($totals) => $totals['sales'] === 22000.0);
        foreach (['products', 'categories', 'customers', 'date', 'day', 'nonsense'] as $tab) {
            $page->call('setTab', $tab)->call('sortTable', 'name')->call('sortTable', 'margin')->assertOk();
        }
        $page->assertSet('activeTab', 'products');
        $page->set('date_filter', 'nonsense')->assertSet('date_filter', 'this_month');

        Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(Profitandloss::class)->assertSee('No business yet');
    }

    public function test_dates_sort_in_calendar_order(): void
    {
        $this->sampleSales();

        Livewire::actingAs($this->owner)->test(Profitandloss::class)->set('date_filter', 'this_year')->call('setTab', 'date')->call('sortTable', 'name')
            ->assertViewHas('breakdowns', fn ($tabs) => $tabs['date']->pluck('key')->all() === ['2026-11-20', '2026-12-07', '2026-12-08', '2026-12-14']);
    }

    public function test_printing_has_every_row_of_the_open_or_of_all_breakdowns(): void
    {
        foreach (range(1, Profitandloss::ROWS + 1) as $i) {
            $this->sale('2026-12-08 08:00:00', [[$this->item("Item $i.", 10), 1, 1000 - $i]]);
        }
        $last = 'Item '.(Profitandloss::ROWS + 1).'.';

        Livewire::actingAs($this->owner)->test(Profitandloss::class)
            ->assertDontSee($last)
            ->assertViewHas('breakdowns', fn ($tabs) => $tabs->keys()->all() === ['products'])
            ->call('startPrinting')
            ->assertSee($last)
            ->assertViewHas('breakdowns', fn ($tabs) => $tabs->keys()->all() === ['products'])
            ->call('stopPrinting')
            ->set('printEverything', true)
            ->assertViewHas('breakdowns', fn ($tabs) => $tabs->count() === 1)
            ->call('startPrinting')
            ->assertViewHas('breakdowns', fn ($tabs) => $tabs->keys()->all() === ['products', 'categories', 'customers', 'date', 'day']);
    }

    public function test_another_owners_business_is_never_shown(): void
    {
        $other = Business::create(['name' => 'Not mine', 'status' => 'active', 'owner_id' => User::factory()->create()->id]);

        Livewire::withQueryParams(['business_id' => $other->id])->actingAs($this->owner)->test(Profitandloss::class)->assertSet('business_id', $this->business->id);
        Livewire::actingAs($this->owner)->test(Profitandloss::class)->set('business_id', $other->id)->assertForbidden();
    }
}
