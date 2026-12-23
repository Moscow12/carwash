<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Expenses\Expenses;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\expense_category;
use App\Models\expenses as Expense;
use App\Models\staffs;
use App\Models\suplier;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ExpensesTest extends TestCase
{
    private User $owner;

    private Business $shop;

    private Business $hotel;

    /** The project migrations use MySQL-only statements, so the tables are built on SQLite here. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-20 12:00:00');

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
        Schema::create('businesses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('status')->default('active');
            $table->uuid('owner_id')->nullable();
            $table->timestamps();
        });
        foreach ([CarwashSetting::class, Expense::class, expense_category::class, staffs::class, suplier::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach ((new $model)->getFillable() as $column) {
                    $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->shop = Business::create(['name' => 'Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
        $this->hotel = Business::create(['name' => 'Hotel', 'status' => 'active', 'owner_id' => $this->owner->id]);
    }

    private function expense(Business $business, string $reference, float $amount, array $extra = []): Expense
    {
        return Expense::create($extra + ['business_id' => $business->id, 'reference_no' => $reference, 'total_amount' => $amount, 'tax_amount' => 0,
            'payment_due' => 0, 'payment_status' => 'paid', 'expense_date' => '2026-12-10', 'is_recurring' => false, 'status' => 'active']);
    }

    private function category(Business $business, string $name, ?string $parent = null): expense_category
    {
        return expense_category::create(['name' => $name, 'business_id' => $business->id, 'parent_id' => $parent, 'status' => 'active']);
    }

    private function intruder(): User
    {
        $user = User::factory()->create(['role' => 'owner']);
        Business::create(['name' => 'Theirs', 'status' => 'active', 'owner_id' => $user->id]);

        return $user;
    }

    public function test_all_locations_are_shown_first_and_one_can_be_chosen(): void
    {
        $this->expense($this->shop, 'REF-SHOP', 1000);
        $this->expense($this->hotel, 'REF-HOTEL', 5000);
        $this->expense(Business::create(['name' => 'Other', 'status' => 'active', 'owner_id' => User::factory()->create()->id]), 'REF-OTHER', 9000);

        Livewire::actingAs($this->owner)->test(Expenses::class)
            ->assertSee('All locations')
            ->assertSee('REF-SHOP')->assertSee('REF-HOTEL')->assertDontSee('REF-OTHER')
            ->assertSet('totalAmount', 6000)
            ->set('selectedBusiness', $this->hotel->id)
            ->assertSee('REF-HOTEL')->assertDontSee('REF-SHOP')
            ->assertSet('totalAmount', 5000)
            ->call('clearFilters')
            ->assertSee('REF-SHOP');
    }

    public function test_every_filter_narrows_the_list_and_the_totals(): void
    {
        $category = $this->category($this->shop, 'Fuel');
        $sub = $this->category($this->shop, 'Diesel', $category->id);
        $staff = staffs::create(['name' => 'Asha', 'business_id' => $this->shop->id, 'status' => 'active']);
        $supplier = suplier::create(['name' => 'Puma', 'business_id' => $this->shop->id, 'status' => 'active']);
        $this->expense($this->shop, 'REF-MATCH', 1000, ['category_id' => $category->id, 'subcategory_id' => $sub->id, 'expense_for_id' => $staff->id,
            'contact_id' => $supplier->id, 'payment_status' => 'pending', 'payment_due' => 1000, 'expense_date' => '2026-03-05']);
        $this->expense($this->shop, 'REF-REST', 700);

        foreach ([
            ['categoryFilter', $category->id], ['subcategoryFilter', $sub->id], ['expenseForFilter', $staff->id], ['contactFilter', $supplier->id],
            ['paymentStatusFilter', 'pending'], ['dateTo', '2026-03-05'], ['search', 'asha'], ['search', 'puma'],
        ] as [$filter, $value]) {
            Livewire::actingAs($this->owner)->test(Expenses::class)
                ->set($filter, $value)
                ->assertSee('REF-MATCH')->assertDontSee('REF-REST')
                ->assertSet('totalAmount', 1000)
                ->assertSet('totalPending', 1000);
        }

        // One open end of the date range still filters
        Livewire::actingAs($this->owner)->test(Expenses::class)
            ->set('dateTo', '')->set('dateFrom', '2026-12-01')
            ->assertSee('REF-REST')->assertDontSee('REF-MATCH');
    }

    public function test_changing_a_filter_returns_to_the_first_page(): void
    {
        foreach (range(1, 12) as $i) {
            $this->expense($this->shop, "REF-{$i}", 100);
        }
        $this->expense($this->hotel, 'REF-HOTEL', 100);

        Livewire::actingAs($this->owner)->test(Expenses::class)
            ->set('perPage', 10)
            ->call('gotoPage', 2)
            ->set('selectedBusiness', $this->hotel->id)
            ->assertSee('REF-HOTEL');
    }

    public function test_an_expense_is_saved_to_the_location_chosen_in_the_form(): void
    {
        $hotelCategory = $this->category($this->hotel, 'Laundry');
        $shopCategory = $this->category($this->shop, 'Fuel');

        $page = Livewire::actingAs($this->owner)->test(Expenses::class)
            ->call('openModal')
            ->set('total_amount', 2500)
            ->call('save')->assertHasErrors('business_id')
            ->set('business_id', $this->hotel->id)
            ->assertViewHas('formCategories', [$hotelCategory->id => 'Laundry'])
            ->set('category_id', $shopCategory->id)
            ->call('save')->assertHasErrors('category_id')
            ->set('category_id', $hotelCategory->id)
            ->call('save')->assertHasNoErrors();

        $expense = Expense::firstOrFail();
        $this->assertSame([$this->hotel->id, $hotelCategory->id], [$expense->business_id, $expense->category_id]);

        // Editing while another location is filtered must not move the expense
        $page->set('selectedBusiness', $this->shop->id)->call('edit', $expense->id)->set('total_amount', 3000)->call('save')->assertHasNoErrors();
        $this->assertSame($this->hotel->id, $expense->fresh()->business_id);
    }

    public function test_another_owners_expenses_cannot_be_read_or_changed(): void
    {
        $expense = $this->expense($this->shop, 'REF-SHOP', 1000, ['payment_status' => 'pending']);
        $page = fn () => Livewire::actingAs($this->intruder())->test(Expenses::class);

        $page()->call('edit', $expense->id)->assertSet('showModal', false)->call('markAsPaid', $expense->id)->call('delete', $expense->id);
        $this->assertSame('pending', $expense->fresh()->payment_status);
        $this->assertFalse($expense->fresh()->trashed());

        $page()->set('selectedBusiness', $this->shop->id)->assertForbidden();
        $page()->call('openModal')->set('business_id', $this->shop->id)->assertForbidden();
    }

    public function test_select2_uses_the_id_and_name_of_records(): void
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $html = Blade::render('<x-forms.select2 name="a" :options="$models" /><x-forms.select2 name="b" :options="$rows" /><x-forms.select2 name="c" :options="$pairs" />', [
            'models' => collect([$this->shop]),
            'rows' => [['id' => '', 'name' => 'All Status'], ['id' => 'paid', 'name' => 'Paid']],
            'pairs' => ['10' => 'Ten', 'Group' => ['x' => 'Grouped']],
        ]);
        $html = preg_replace('/\s+/', ' ', $html);

        $this->assertStringContainsString('<option value="'.$this->shop->id.'" > Shop </option>', $html);
        $this->assertStringContainsString('<option value="paid" > Paid </option>', $html);
        $this->assertStringContainsString('<option value="10" > Ten </option>', $html);
        $this->assertStringContainsString('<optgroup label="Group">', $html);
        $this->assertSame(1, substr_count($html, 'All Status'));
        $this->assertStringNotContainsString('&quot;', $html);
    }
}
