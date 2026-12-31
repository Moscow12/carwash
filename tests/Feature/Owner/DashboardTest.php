<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Dashboard;
use App\Models\Business;
use App\Models\expenses;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\sales;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    private User $owner;

    private Business $business;

    /** The project migrations use MySQL-only statements, so only the needed columns are built on SQLite here. */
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
            $table->string('type')->nullable();
            $table->string('address')->nullable();
            $table->string('status')->default('active');
            $table->uuid('owner_id')->nullable();
            $table->timestamps();
        });
        foreach ([
            [sales::class, 'sale_status', 'sale_date', 'total_amount'],
            [Payment::class, 'status', 'paid_at', 'amount_local'],
            [expenses::class, 'status', 'expense_date', 'total_amount'],
            [PurchaseOrder::class, 'status', 'order_date', 'total_amount'],
        ] as [$model, $status, $date, $amount]) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($status, $date, $amount) {
                $table->uuid('id')->primary();
                $table->uuid('business_id');
                $table->string($status);
                $table->dateTime($date);
                $table->decimal($amount, 15, 2);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
    }

    private function sale(string $date, float $amount, string $status = 'completed', ?string $businessId = null): void
    {
        DB::table('sales')->insert(['id' => Str::uuid(), 'business_id' => $businessId ?? $this->business->id, 'sale_status' => $status, 'sale_date' => $date, 'total_amount' => $amount]);
    }

    private function expense(string $date, float $amount): void
    {
        DB::table((new expenses)->getTable())->insert(['id' => Str::uuid(), 'business_id' => $this->business->id, 'status' => 'active', 'expense_date' => $date, 'total_amount' => $amount]);
    }

    private function page(string $period = 'today'): Testable
    {
        return Livewire::actingAs($this->owner)->test(Dashboard::class)->set('date_filter', $period);
    }

    public function test_it_opens_on_today_by_the_hour_and_compares_with_yesterday(): void
    {
        $this->sale('2026-12-20 09:15:00', 3000);
        $this->sale('2026-12-20 09:50:00', 1000);
        $this->sale('2026-12-19 23:59:00', 2000);
        $this->sale('2026-12-21 00:00:00', 9000);

        Livewire::actingAs($this->owner)->test(Dashboard::class)
            ->assertSet('date_filter', 'today')
            ->assertViewHas('current', fn ($current) => $current['revenue'] === 4000.0)
            ->assertViewHas('changes', fn ($changes) => $changes['revenue'] === 100.0)
            ->assertViewHas('series', fn ($hours) => $hours->pluck('short')->all() === ['06:00', '07:00', '08:00', '09:00', '10:00', '11:00', '12:00'] && $hours[3]['revenue'] === 4000.0)
            ->assertSee('Revenue by hour')
            ->set('date_filter', 'yesterday')
            ->assertViewHas('current', fn ($current) => $current['revenue'] === 2000.0)
            ->assertViewHas('series', fn ($hours) => $hours->last()['revenue'] === 2000.0);
    }

    public function test_the_address_can_ask_for_another_period(): void
    {
        Livewire::withQueryParams(['date_filter' => 'this_month'])->actingAs($this->owner)->test(Dashboard::class)->assertSet('date_filter', 'this_month');
        Livewire::withQueryParams([]);
    }

    public function test_weeks_and_years_can_be_chosen(): void
    {
        foreach (['2026-12-14' => 100, '2026-12-13' => 200, '2026-01-01' => 400, '2025-12-31' => 800] as $date => $amount) { // the week starts on Monday the 14th
            $this->sale("{$date} 10:00:00", $amount);
        }
        $revenue = fn (float $expected) => fn ($current) => $current['revenue'] === $expected;

        $this->page('this_week')->assertViewHas('current', $revenue(100.0))->assertViewHas('series', fn ($days) => $days->count() === 7)
            ->set('date_filter', 'last_week')->assertViewHas('current', $revenue(200.0))
            ->set('date_filter', 'this_year')->assertViewHas('current', $revenue(700.0))->assertViewHas('series', fn ($months) => $months->count() === 12)
            ->set('date_filter', 'last_year')->assertViewHas('current', $revenue(800.0))
            ->set('date_filter', 'nonsense')->assertOk();
    }

    public function test_daily_revenue_adds_up_to_the_month_and_stops_today(): void
    {
        $other = Business::create(['name' => 'Not mine', 'status' => 'active', 'owner_id' => User::factory()->create()->id]);
        $this->sale('2026-12-01 09:00:00', 1000);
        $this->sale('2026-12-05 23:30:00', 4000);
        $this->sale('2026-12-05 08:00:00', 500, 'canceled');
        $this->sale('2026-12-05 08:00:00', 9000, 'completed', $other->id);
        $this->sale('2026-11-30 08:00:00', 700);
        DB::table((new Payment)->getTable())->insert(['id' => Str::uuid(), 'business_id' => $this->business->id, 'status' => 'completed', 'paid_at' => '2026-12-05 10:00:00', 'amount_local' => 2000]);

        $this->page('this_month')
            ->assertViewHas('series', fn ($days) => $days->count() === 20 && $days[4]['revenue'] === 6000.0 && $days->sum('revenue') === 7000.0)
            ->assertViewHas('current', fn ($current) => $current['revenue'] === 7000.0)
            ->assertViewHas('locations', fn ($locations) => $locations->count() === 1 && $locations[0]['revenue'] === 7000.0)
            ->assertViewHas('trendTicks', [0.0, 2000.0, 4000.0, 6000.0, 8000.0])
            ->assertViewHas('trend', fn ($trend) => $trend->pluck('revenue')->all() === [0.0, 0.0, 0.0, 0.0, 700.0, 7000.0] && $trend->last()['selected'])
            ->assertSee('Sat, 5 Dec 2026 · TZS 6,000')
            ->call('openMonth', '2026-11')
            ->assertSet('date_filter', 'custom')->assertSet('start_date', '2026-11-01')->assertSet('end_date', '2026-11-30')
            ->assertViewHas('series', fn ($days) => $days->count() === 30 && $days->sum('revenue') === 700.0)
            ->call('openMonth', '2027-01')->call('openMonth', 'nonsense')->assertSet('start_date', '2026-11-01')
            ->call('openMonth', '2026-12')->assertSet('date_filter', 'this_month');
    }

    public function test_a_loss_is_stated_clearly(): void
    {
        $this->sale('2026-12-20 09:00:00', 1000);
        $this->expense('2026-12-20', 4000);

        $this->page()
            ->assertSee('Loss in this period')
            ->assertSee('−TZS 3,000')
            ->assertDontSee('Profit kept');
    }

    public function test_empty_period_and_no_business_still_render(): void
    {
        $this->page()
            ->assertSee('No revenue in this period.')
            ->assertSee('Nothing recorded in this period.')
            ->set('date_filter', 'custom')->set('start_date', '2027-05-01')->set('end_date', '2027-06-01')->assertOk();

        Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(Dashboard::class)
            ->assertSee('No business yet');
    }
}
