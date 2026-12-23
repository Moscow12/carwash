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

    public function test_daily_revenue_adds_up_to_the_month_and_stops_today(): void
    {
        $other = Business::create(['name' => 'Not mine', 'status' => 'active', 'owner_id' => User::factory()->create()->id]);
        $this->sale('2026-12-01 09:00:00', 1000);
        $this->sale('2026-12-05 23:30:00', 4000);
        $this->sale('2026-12-05 08:00:00', 500, 'canceled');
        $this->sale('2026-12-05 08:00:00', 9000, 'completed', $other->id);
        $this->sale('2026-11-30 08:00:00', 700);
        DB::table((new Payment)->getTable())->insert(['id' => Str::uuid(), 'business_id' => $this->business->id, 'status' => 'completed', 'paid_at' => '2026-12-05 10:00:00', 'amount_local' => 2000]);

        Livewire::actingAs($this->owner)->test(Dashboard::class)
            ->assertViewHas('daily', fn ($daily) => $daily->count() === 20
                && $daily->firstWhere('day', 5)['revenue'] === 6000.0
                && $daily->sum('revenue') === 7000.0)
            ->assertViewHas('current', fn ($current) => $current['revenue'] === 7000.0)
            ->assertViewHas('trendTicks', [0.0, 2000.0, 4000.0, 6000.0, 8000.0])
            ->assertSee('Sat, 5 Dec · TZS 6,000')
            ->set('month', '2026-11')
            ->assertViewHas('daily', fn ($daily) => $daily->count() === 30 && $daily->sum('revenue') === 700.0);
    }

    public function test_loss_month_is_stated_clearly(): void
    {
        $this->sale('2026-12-02 09:00:00', 1000);
        $this->expense('2026-12-03', 4000);

        Livewire::actingAs($this->owner)->test(Dashboard::class)
            ->assertSee('Loss this month')
            ->assertSee('−TZS 3,000')
            ->assertDontSee('Profit kept');
    }

    public function test_empty_month_and_no_business_still_render(): void
    {
        Livewire::actingAs($this->owner)->test(Dashboard::class)
            ->assertSee('No revenue recorded in December yet.')
            ->assertSee('Nothing recorded in December yet.');

        Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(Dashboard::class)
            ->assertSee('No business yet');
    }
}
