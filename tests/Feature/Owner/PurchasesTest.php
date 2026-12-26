<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Purchases\Index;
use App\Models\Business;
use App\Models\item_balance;
use App\Models\items;
use App\Models\purchase;
use App\Models\suplier;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class PurchasesTest extends TestCase
{
    private User $owner;

    private Business $business;

    private Business $other;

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
        foreach ([Business::class, items::class, item_balance::class, purchase::class, suplier::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach (array_diff([...(new $model)->getFillable(), ...($model === items::class ? ['sku'] : [])], ['id']) as $column) {
                    $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
        $this->other = Business::create(['name' => 'Not mine', 'status' => 'active', 'owner_id' => User::factory()->create(['role' => 'owner'])->id]);
    }

    private function page(): Testable
    {
        return Livewire::actingAs($this->owner)->test(Index::class);
    }

    private function item(Business $business): items
    {
        return items::create(['name' => 'Soap', 'type' => 'product', 'status' => 'active', 'business_id' => $business->id]);
    }

    private function supplier(Business $business, string $name): suplier
    {
        return suplier::create(['name' => $name, 'status' => 'active', 'business_id' => $business->id]);
    }

    private function purchase(Business $business, array $with = []): purchase
    {
        return purchase::create($with + ['item_id' => $this->item($business)->id, 'supplier_id' => $this->supplier($business, 'Supplier')->id,
            'user_id' => $this->owner->id, 'business_id' => $business->id, 'quantity' => 4, 'price' => 1000, 'payment_status' => 'unpaid', 'purchase_status' => 'pending']);
    }

    public function test_the_page_opens_and_shows_purchases_with_their_status(): void
    {
        $this->purchase($this->business, ['payment_status' => 'refunded', 'purchase_status' => 'received']);

        $this->page()->assertOk()->assertSee('Soap')
            ->assertSeeHtml('bg-success-subtle text-success')->assertSeeHtml('bg-info-subtle text-info')
            ->assertViewHas('stats', fn ($stats) => $stats['received'] === 1 && (float) $stats['total_value'] === 4000.0);
        $this->assertEquals(4000, suplier::sole()->total_purchase_value);
    }

    public function test_a_purchase_is_added_received_edited_and_deleted_with_its_stock(): void
    {
        $item = $this->item($this->business);
        $supplier = $this->supplier($this->business, 'Mine');

        $page = $this->page()->call('openAddModal')->set('item_id', $item->id)->set('supplier_id', $supplier->id)
            ->set('quantity', 5)->set('price', 2000)->call('savePurchase')->assertHasNoErrors()->assertSet('showModal', false);
        $purchase = purchase::sole();
        $this->assertSame(0, item_balance::count());

        $page->call('updatePurchaseStatus', $purchase->id, 'received');
        $this->assertEquals(5, item_balance::sole()->current_balance);

        $this->travel(1)->minutes();
        $page->call('openEditModal', $purchase->id)->assertSet('supplier_id', $supplier->id)->set('quantity', 8)->call('savePurchase')->assertHasNoErrors();
        $this->assertEquals(8, item_balance::latest()->first()->current_balance);

        $this->travel(1)->minutes();
        $page->call('deletePurchase', $purchase->id);
        $this->assertSame(0, purchase::count());
        $this->assertEquals(0, item_balance::latest()->first()->current_balance);
    }

    public function test_other_owners_purchases_and_suppliers_are_out_of_reach(): void
    {
        $theirs = $this->purchase($this->other);
        $supplier = $this->supplier($this->other, 'Their supplier');

        $this->page()->assertDontSee('Their supplier')
            ->call('openEditModal', $theirs->id)->assertSet('showModal', false)
            ->call('updatePaymentStatus', $theirs->id, 'paid')
            ->call('updatePurchaseStatus', $theirs->id, 'received')
            ->call('deletePurchase', $theirs->id);
        $this->assertSame(['unpaid', 'pending'], [$theirs->fresh()->payment_status, $theirs->fresh()->purchase_status]);

        $this->page()->call('openAddModal')->set('item_id', $this->item($this->business)->id)->set('supplier_id', $supplier->id)
            ->set('quantity', 1)->set('price', 1)->call('savePurchase')->assertHasErrors('supplier_id');
        $this->page()->set('selectedBusiness', '')->call('openAddModal')->call('savePurchase')->assertHasErrors('item_id');
        $this->page()->set('selectedBusiness', $this->other->id)->assertForbidden();
        $this->assertSame(1, purchase::count());
    }
}
