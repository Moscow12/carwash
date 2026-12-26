<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Reports\Stock;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\category;
use App\Models\item_balance;
use App\Models\items;
use App\Models\sales;
use App\Models\sales_item;
use App\Models\unit;
use App\Models\User;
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
        foreach ([Business::class, CarwashSetting::class, category::class, unit::class, items::class, item_balance::class, sales::class, sales_item::class] as $model) {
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
            ->assertViewHas('summary', ['cost' => 466000.0, 'sale' => 1110000.0, 'profit' => 644000.0, 'margin' => 644000 / 466000 * 100])
            ->assertSeeInOrder(['TSh 466,000.00', 'Totals', '466,000.00', '1,110,000.00', '644,000.00']);

        // All matching items count, not only those on the page shown
        $page->set('perPage', 1)->assertViewHas('stockData', fn ($rows) => $rows->count() === 1 && $rows->total() === 2)
            ->assertViewHas('summary', fn ($sum) => $sum['cost'] === 466000.0);

        $page->set('search', 'nothing')->assertViewHas('summary', fn ($sum) => $sum['cost'] === 0.0)
            ->call('resetFilters')->assertViewHas('summary', fn ($sum) => $sum['cost'] === 547000.0);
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
            ->assertViewHas('stockData', fn ($rows) => (float) $rows->first()->units_sold === 3.0);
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
