<?php

namespace Tests\Feature\Owner;

use App\Http\Middleware\EnsureActiveSubscription;
use App\Livewire\Owner\Subscription\Index;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class FreeTrialTest extends TestCase
{
    private User $owner;

    private Business $business;

    /** The project migrations use MySQL-only statements, so the tables are built on SQLite here. */
    protected function setUp(): void
    {
        parent::setUp();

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
            $table->string('status')->default('active');
            $table->uuid('owner_id')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_06_05_100001_create_subscription_plans_table.php'))->up();
        Schema::create('business_subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('business_id')->unique();
            $table->uuid('plan_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'Asha Shop', 'type' => 'pos', 'owner_id' => $this->owner->id]);
        $this->plan('Paid', 50000);
    }

    private function plan(string $name, float $fee, ?string $type = null): SubscriptionPlan
    {
        return SubscriptionPlan::create(['name' => $name, 'fee_amount' => $fee, 'business_type' => $type, 'currency' => 'TZS', 'billing_interval' => 'monthly', 'is_active' => true]);
    }

    /** Opens an owner page behind the subscription check. */
    private function visit(): \Symfony\Component\HttpFoundation\Response
    {
        $request = Request::create('/owner');
        $request->setUserResolver(fn () => $this->owner);

        return (new EnsureActiveSubscription)->handle($request, fn () => response('dashboard'));
    }

    public function test_a_new_business_gets_in_on_the_trial_without_paying(): void
    {
        $trial = $this->plan('Free Trial', 0);

        $this->assertSame('dashboard', $this->visit()->getContent());

        $subscription = BusinessSubscription::sole();
        $this->assertSame($trial->id, $subscription->plan_id);
        $this->assertTrue($subscription->isOnTrial());
        $this->assertTrue($subscription->expires_at->isSameDay(now()->addMonth()));
    }

    public function test_an_owner_still_waiting_for_payment_gets_the_trial(): void
    {
        BusinessSubscription::create(['business_id' => $this->business->id, 'status' => 'pending']);
        $this->plan('Free Trial', 0);

        $this->assertSame('dashboard', $this->visit()->getContent());
    }

    public function test_the_trial_is_given_only_once(): void
    {
        $this->plan('Free Trial', 0);
        $this->visit();

        $this->travel(2)->months();
        $this->assertTrue($this->visit()->isRedirect(route('owner.subscription')));
        $this->assertFalse(BusinessSubscription::sole()->isActive());
    }

    public function test_without_a_free_plan_payment_is_still_required(): void
    {
        $this->plan('Hotel trial', 0, 'hotel');

        $this->assertTrue($this->visit()->isRedirect(route('owner.subscription')));
    }

    public function test_the_subscription_page_explains_the_trial_and_does_not_sell_it(): void
    {
        $trial = $this->plan('Free Trial', 0);

        $page = Livewire::actingAs($this->owner)->test(Index::class)
            ->assertSee('No payment is needed until')
            ->assertSee('50,000.00')
            ->assertDontSeeHtml("payNow('{$trial->id}')");

        $this->expectException(ModelNotFoundException::class);
        $page->call('payNow', $trial->id);
    }
}
