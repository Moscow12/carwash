<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Reports\Stock;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\category;
use App\Models\item_balance;
use App\Models\ItemBatch;
use App\Models\items;
use App\Models\sales;
use App\Models\sales_item;
use App\Models\unit;
use App\Models\User;
use App\Support\ProfitReport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class StockReportTest extends TestCase
{
    private User $owner;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        // The real migrations use MySQL-only statements, so build just the tables this page touches.
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            foreach (['name', 'email', 'phone', 'password', 'role', 'status', 'locale', 'email_verified_at', 'remember_token'] as $column) {
                $table->string($column)->nullable();
            }
            $table->softDeletes();
            $table->timestamps();
        });
        foreach ([Business::class, CarwashSetting::class, category::class, unit::class, items::class, item_balance::class, ItemBatch::class, sales::class, sales_item::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach (array_diff([...((new $model)->getFillable() ?: ['name', 'status', 'business_id']), ...($model === items::class ? ['sku'] : [])], ['id']) as $column) {
                    $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
        $this->item($this->business, 'Carpet washing', 6000, 10000, 36);
        $this->item($this->business, 'Full Car Wash', 5000, 15000, 50);
        $this->item($this->business, 'Soap', 1000, 2000, 81);
    }

    private function item(Business $business, string $name, int $cost, int $price, int $stock): items
    {
        $item = items::create(['name' => $name, 'type' => 'product', 'status' => 'active', 'business_id' => $business->id, 'cost_price' => $cost, 'selling_price' => $price]);
        foreach ([$stock + 5, $stock] as $minute => $balance) {
            $this->travelTo("2026-12-26 10:0{$minute}:00");
            item_balance::create(['item_id' => $item->id, 'business_id' => $business->id, 'current_balance' => $balance]);
        }

        return $item;
    }

    public function test_cards_and_totals_follow_the_search(): void
    {
        $page = Livewire::actingAs($this->owner)->test(Stock::class)
            ->assertViewHas('summary', fn ($sum) => $sum['cost'] === 547000.0);

        $page->set('search', 'car')->assertDontSee('Soap')
            ->assertViewHas('summary', ['items' => 2, 'stocked' => 2, 'cost' => 466000.0, 'sale' => 1110000.0, 'profit' => 644000.0, 'margin' => 58.0])
            ->assertSeeInOrder(['466,000', 'Total', '466,000.00', '1,110,000.00', '644,000.00']);

        // All matching items count, not only those on the page shown
        foreach (range(1, 9) as $i) {
            $this->item($this->business, "Car part {$i}", 1000, 1500, 20);
        }
        $page->set('perPage', 10)->assertViewHas('rows', fn ($rows) => $rows->count() === 10 && $rows->total() === 11)
            ->assertViewHas('summary', fn ($sum) => $sum['cost'] === 646000.0)
            ->call('gotoPage', 99)->assertViewHas('rows', fn ($rows) => $rows->count() === 1)
            ->call('startPrinting')->assertViewHas('rows', fn ($rows) => $rows->count() === 11)->call('stopPrinting');

        $page->set('search', 'nothing')->assertViewHas('summary', fn ($sum) => $sum['cost'] === 0.0)
            ->call('resetFilters')->assertViewHas('summary', fn ($sum) => $sum['cost'] === 727000.0);
    }

    public function test_search_matches_the_category_within_the_other_filters(): void
    {
        $category = category::create(['name' => 'Interior cleaning', 'status' => 'active', 'business_id' => $this->business->id]);
        items::where('name', 'Soap')->update(['category_id' => $category->id]);

        Livewire::actingAs($this->owner)->test(Stock::class)->set('search', 'interior')
            ->assertSee('Soap')->assertDontSee('Carpet washing')
            ->assertViewHas('summary', fn ($sum) => $sum['cost'] === 81000.0)
            ->set('unit_id', 'another-unit')->assertDontSee('Soap');
    }

    public function test_only_completed_sales_count_as_sold(): void
    {
        $item = items::where('name', 'Soap')->sole();
        foreach (['completed' => 3, 'canceled' => 9] as $status => $quantity) {
            $sale = sales::create(['business_id' => $this->business->id, 'sale_status' => $status]);
            sales_item::create(['sale_id' => $sale->id, 'item_id' => $item->id, 'quantity' => $quantity]);
        }

        Livewire::actingAs($this->owner)->test(Stock::class)->set('search', 'soap')
            ->assertViewHas('rows', fn ($rows) => $rows->first()['sold'] === 3.0);

        // Bar orders are only known by the stock they took
        item_balance::create(['item_id' => $item->id, 'business_id' => $this->business->id, 'order_id' => 'bar-order', 'stransaction_type' => 'sale', 'stock_type' => 'out', 'quantity_changed' => 2, 'current_balance' => 79]);
        Livewire::actingAs($this->owner)->test(Stock::class)->set('search', 'soap')
            ->assertViewHas('rows', fn ($rows) => $rows->first()['sold'] === 5.0 && $rows->first()['stock'] === 79.0);
    }

    public function test_items_are_sorted_into_low_out_not_selling_and_below_cost(): void
    {
        $this->travelTo('2026-06-01 10:00:00');
        $this->item($this->business, 'Dusty', 5000, 4000, 40);      // never sold, and cheaper than it cost
        $fast = $this->item($this->business, 'Fast', 100, 200, 60); // 20 a day
        $this->item($this->business, 'Few', 100, 200, 4);
        $this->item($this->business, 'Gone', 100, 200, 0);
        $this->item($this->business, 'Untracked', 100, 200, 0)->update(['product_stock' => 'no']);
        items::create(['name' => 'New', 'type' => 'product', 'status' => 'active', 'business_id' => $this->business->id, 'cost_price' => 100, 'selling_price' => 200]);
        item_balance::query()->whereIn('item_id', items::whereIn('name', ['Dusty', 'Fast'])->pluck('id'))->update(['created_at' => '2026-06-01 10:00:00']);
        $this->travelTo('2026-12-31 12:00:00');
        $sale = sales::create(['business_id' => $this->business->id, 'sale_status' => 'completed', 'sale_date' => '2026-12-20 09:00:00']);
        sales_item::create(['sale_id' => $sale->id, 'item_id' => $fast->id, 'quantity' => 600]);

        $names = fn (array $expected) => fn ($rows) => collect($rows->items())->pluck('name')->all() === $expected;
        $page = Livewire::actingAs($this->owner)->test(Stock::class)
            ->assertViewHas('health', fn ($health) => $health->all() == ['enough' => 4, 'low' => 2, 'out' => 2, 'untracked' => 1])
            ->assertViewHas('toBuy', fn ($rows) => $rows->pluck('name')->all() === ['Fast'] && $rows[0]['days_left'] === 3)
            ->assertViewHas('idleCost', 200000.0)
            ->call('setTab', 'low')->assertViewHas('rows', $names(['Fast', 'Few']))
            ->call('setTab', 'out')->assertViewHas('rows', $names(['Gone', 'New']))
            ->call('setTab', 'idle')->assertViewHas('rows', $names(['Dusty']))
            ->call('setTab', 'below_cost')->assertViewHas('rows', $names(['Dusty']))->assertViewHas('tableTotals', fn ($sum) => $sum['profit'] === -40000.0)
            ->call('sortTable', 'id')->assertSet('sortBy', '')
            ->call('setTab', 'all')->call('sortTable', 'cost')->assertViewHas('rows', fn ($rows) => $rows->first()['name'] === 'Full Car Wash')
            ->call('setTab', 'nonsense')->assertSet('tab', 'all');

        // Emptying the browser-side values does no harm either
        $page->set('tab', 'nonsense')->set('sortBy', 'nonsense')->set('perPage', 0)->assertOk();
    }

    public function test_categories_add_up_to_the_cards_and_to_the_profit_report(): void
    {
        $category = category::create(['name' => 'Interior cleaning', 'business_id' => $this->business->id]);
        items::where('name', 'Soap')->update(['category_id' => $category->id]);
        $closing = (new ProfitReport($this->business->id, today(), today()))->stock()['closing'];

        Livewire::actingAs($this->owner)->test(Stock::class)->call('setTab', 'category')
            ->assertSeeInOrder(['Uncategorized', 'Interior cleaning'])
            ->assertViewHas('rows', fn ($rows) => collect($rows->items())->sum('cost') === 547000.0)
            ->assertViewHas('summary', fn ($sum) => $sum['cost'] === $closing['cost'] && $sum['sale'] === $closing['sale']);
    }

    public function test_batches_close_to_their_expiry_date_are_listed(): void
    {
        $item = items::where('name', 'Soap')->sole();
        foreach (['OLD' => ['2026-12-01', 5], 'SOON' => ['2027-02-01', 5], 'LATER' => ['2027-12-01', 5], 'EMPTY' => ['2027-01-05', 0]] as $number => [$date, $left]) {
            ItemBatch::create(['business_id' => $this->business->id, 'item_id' => $item->id, 'batch_no' => $number, 'expiry_date' => $date, 'quantity' => $left]);
        }

        Livewire::actingAs($this->owner)->test(Stock::class)
            ->assertViewHas('expiring', fn ($batches) => $batches->pluck('batch_no')->all() === ['OLD', 'SOON'])
            ->set('search', 'carpet')->assertViewHas('expiring', fn ($batches) => $batches->isEmpty());
    }

    public function test_another_owners_stock_cannot_be_opened(): void
    {
        $other = Business::create(['name' => 'Not mine', 'status' => 'active', 'owner_id' => User::factory()->create(['role' => 'owner'])->id]);
        $this->item($other, 'Secret item', 1, 2, 3);

        Livewire::actingAs($this->owner)->withQueryParams(['business_id' => $other->id])->test(Stock::class)
            ->assertSet('business_id', $this->business->id)->assertDontSee('Secret item')
            ->set('business_id', $other->id)->assertForbidden();
    }
}
