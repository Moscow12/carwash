<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Reports\Sales;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\category;
use App\Models\customers;
use App\Models\items;
use App\Models\sales as SalesModel;
use App\Models\sales_item;
use App\Models\User;
use App\Support\ProfitReport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    private User $owner;

    private Business $business;

    private items $soap;

    private items $wax;

    private customers $asha;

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
        foreach ([Business::class, CarwashSetting::class, category::class, customers::class, items::class, SalesModel::class, sales_item::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach (array_diff([...(new $model)->getFillable(), ...($model === items::class ? ['sku'] : [])], ['id']) as $column) {
                    preg_match('/amount|price|quantity|discount/', $column)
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
        $care = category::create(['name' => 'Care', 'business_id' => $this->business->id]);
        $this->asha = customers::create(['name' => 'Asha', 'business_id' => $this->business->id]);
        $this->soap = items::create(['name' => 'Soap', 'barcode' => '600123', 'category_id' => $care->id, 'business_id' => $this->business->id]);
        $this->wax = items::create(['name' => 'Wax', 'business_id' => $this->business->id]); // without a category
    }

    /** @param  array<int, array{0: items, 1: float, 2: float, 3?: float}>  $lines  item, quantity, price, discount */
    private function sale(string $date, array $lines, array $extra = []): void
    {
        $id = (string) Str::uuid();
        $total = array_sum(array_map(fn ($line) => $line[1] * $line[2] - ($line[3] ?? 0), $lines));
        DB::table('sales')->insert($extra + ['id' => $id, 'business_id' => $this->business->id, 'sale_status' => 'completed', 'payment_type' => 'cash', 'payment_status' => 'paid', 'sale_date' => $date, 'total_amount' => $total]);
        foreach ($lines as $line) {
            DB::table('sales_items')->insert(['id' => Str::uuid(), 'sale_id' => $id, 'item_id' => $line[0]->id, 'quantity' => $line[1], 'price' => $line[2], 'discount' => $line[3] ?? null]);
        }
    }

    private function sampleSales(): void
    {
        $this->sale('2026-12-07 08:00:00', [[$this->soap, 10, 200, 100], [$this->wax, 1, 8000]]);                                                    // Monday: 9,900
        $this->sale('2026-12-31 11:30:45', [[$this->wax, 0.5, 9000]], ['payment_type' => 'credit', 'payment_status' => 'unpaid', 'customer_id' => $this->asha->id]); // Thursday: 4,500
        $this->sale('2026-11-10 08:00:00', [[$this->soap, 1, 7200]]);                                                                                // last month
        $this->sale('2026-12-08 08:00:00', [[$this->wax, 5, 12000]], ['sale_status' => 'canceled']);
        $this->sale('2026-12-08 08:00:00', [[$this->wax, 5, 12000]], ['deleted_at' => now()]);
        $this->sale('2026-12-08 08:00:00', [[$this->wax, 5, 12000]], ['business_id' => 'other']);
    }

    private function page(): Testable
    {
        return Livewire::actingAs($this->owner)->test(Sales::class);
    }

    public function test_it_opens_on_this_month_and_compares_with_the_month_before(): void
    {
        $this->sampleSales();

        $this->page()
            ->assertSet('date_filter', 'this_month')
            ->assertViewHas('totals', ['orders' => 2, 'quantity' => 11.5, 'discount' => 100.0, 'amount' => 14400.0, 'cash' => 9900.0, 'credit' => 4500.0, 'average' => 7200.0])
            ->assertViewHas('changes', fn ($changes) => $changes['amount'] === 100.0 && $changes['credit'] === null)
            ->assertViewHas('trend', fn ($trend) => $trend->count() === 31 && $trend->sum('sales') === 14400.0 && $trend[6]['sales'] === 9900.0)
            ->assertViewHas('weekdays', fn ($days) => $days->pluck('amount')->all() == [9900, 0, 0, 4500, 0, 0, 0])
            ->set('date_filter', 'this_year')
            ->assertViewHas('trend', fn ($trend) => $trend->count() === 12 && $trend[10]['sales'] === 7200.0);
    }

    public function test_every_table_adds_up_to_the_totals_and_to_the_profit_report(): void
    {
        $this->sampleSales();
        $this->wax->delete();
        $page = $this->page();
        $profit = (new ProfitReport($this->business->id, today()->startOfMonth(), today()))->byProduct();
        $this->assertSame(14400.0, ProfitReport::sum($profit)['sales']);

        foreach (['detailed' => 3, 'grouped' => 2, 'category' => 2, 'customer' => 2, 'date' => 2] as $tab => $count) {
            $page->call('setTab', $tab)->assertViewHas('rows', function ($rows) use ($count) {
                $this->assertCount($count, $rows);
                $this->assertEqualsWithDelta(14400, collect($rows->items())->sum('amount'), 0.01);

                return true;
            });
        }
        $page->call('setTab', 'category')->assertSee('Uncategorized')->call('setTab', 'customer')->assertSeeInOrder(['Walk-in Customer', 'Asha']);
    }

    public function test_filters_narrow_every_figure(): void
    {
        $this->sampleSales();
        $amount = fn (float $expected) => fn ($totals) => $totals['amount'] === $expected;

        $this->page()
            ->set('search', '600123')->assertViewHas('totals', $amount(1900.0))->assertViewHas('trend', fn ($trend) => $trend->sum('sales') === 1900.0)
            ->call('resetFilters')->assertViewHas('totals', $amount(14400.0))
            ->set('payment_method', 'credit')->assertViewHas('totals', $amount(4500.0))->assertSee('Unpaid')
            ->call('resetFilters')->set('customer_id', $this->asha->id)->assertViewHas('totals', $amount(4500.0))
            ->call('resetFilters')->set('category_id', $this->soap->category_id)->assertViewHas('totals', $amount(1900.0))
            // The last minute counts in full
            ->call('resetFilters')->set('end_time', '11:30')->assertViewHas('totals', $amount(14400.0))
            ->set('end_time', '11:29')->assertViewHas('totals', $amount(9900.0))
            ->set('end_time', 'nonsense')->assertViewHas('totals', $amount(14400.0))
            ->set('search', 'nothing like this')->assertSee('No sales data found for the selected filters.');
    }

    public function test_tables_sort_and_ignore_unknown_columns(): void
    {
        $this->sampleSales();
        $names = fn (array $expected) => fn ($rows) => collect($rows->items())->pluck('name')->all() === $expected;

        $this->page()->call('setTab', 'grouped')
            ->assertViewHas('rows', $names(['Wax', 'Soap']))
            ->call('sortTable', 'name')->assertViewHas('rows', $names(['Soap', 'Wax']))
            ->call('sortTable', 'name')->assertViewHas('rows', $names(['Wax', 'Soap']))
            ->call('sortTable', 'id; drop table sales')->assertSet('sortBy', 'name')
            ->set('sortBy', 'nonsense')->set('sortDirection', 'nonsense')->assertOk()
            ->call('setTab', 'detailed')->call('sortTable', 'amount')
            ->assertViewHas('rows', fn ($rows) => (float) $rows->first()->amount === 8000.0)
            ->call('setTab', 'nonsense')->assertSet('activeTab', 'detailed');
    }

    public function test_printing_has_every_page_and_totals_cover_all_pages(): void
    {
        foreach (range(1, 12) as $i) {
            $this->sale('2026-12-08 08:00:00', [[$this->soap, 1, 1000]]);
        }

        $this->page()->set('perPage', 10)
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 10)
            ->assertViewHas('totals', fn ($totals) => $totals['amount'] === 12000.0)
            ->call('startPrinting')->assertViewHas('rows', fn ($rows) => $rows->count() === 12)
            ->call('stopPrinting')->assertViewHas('rows', fn ($rows) => $rows->count() === 10);
    }

    public function test_sales_without_their_lines_are_mentioned_only_without_filters(): void
    {
        $this->sampleSales();
        $this->sale('2026-12-09 08:00:00', [], ['total_amount' => 5000]);

        $this->page()
            ->assertViewHas('unexplained', ['count' => 1, 'amount' => 5000.0])
            ->set('search', 'Soap')->assertViewHas('unexplained', fn ($gap) => $gap['count'] === 0);
    }

    public function test_another_owners_business_is_never_shown(): void
    {
        $other = Business::create(['name' => 'Not mine', 'status' => 'active', 'owner_id' => User::factory()->create()->id]);

        Livewire::withQueryParams(['business_id' => $other->id])->actingAs($this->owner)->test(Sales::class)->assertSet('business_id', $this->business->id);
        $this->page()->set('business_id', $other->id)->assertForbidden();
        Livewire::withQueryParams([])->actingAs(User::factory()->create(['role' => 'owner']))->test(Sales::class)->assertSee('No business yet');
    }
}
