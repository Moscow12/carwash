<?php

namespace Tests\Feature\Admin;

use App\Livewire\Dashboard\Settings\Index;
use App\Livewire\Dashboard\Settings\Sms;
use App\Livewire\Sitepg\Register;
use App\Models\AdminSmsSetting;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class AdminSmsTest extends TestCase
{
    /** The project migrations use MySQL-only statements, so the older tables are built on SQLite here. */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('role')->default('customer');
            $table->uuid('role_id')->nullable();
            $table->string('status')->default('active');
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('businesses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            foreach (['name', 'type', 'status', 'email', 'resentative_name', 'resentative_phone', 'owner_id'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
        });
        Schema::create('modules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key');
            $table->timestamps();
        });
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->softDeletes();
        });
        Schema::create('payment_gateway_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('active_environment');
            $table->string('ipn_notification_type');
            $table->timestamps();
        });
        Schema::create('business_subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('business_id');
            $table->uuid('plan_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_26_110000_create_site_settings_table.php'))->up();
        (require database_path('migrations/2026_12_26_100000_create_admin_sms_settings_table.php'))->up();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function enableSms(array $overrides = []): void
    {
        AdminSmsSetting::current()->update($overrides + [
            'enabled' => true, 'provider' => 'ghala', 'api_key' => 'ghala_secret', 'sender_id' => 'BIMS', 'phone' => '0711111111',
        ]);
    }

    private function fakeGhala(): void
    {
        Http::fake(['api.ghala.io/*' => Http::response(['messages' => [['id' => 'm1']]], 201)]);
    }

    private function register(string $email = 'asha@example.com', string $phone = '0712345678'): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Asha Juma')->set('email', $email)->set('phone', $phone)
            ->set('password', 'secret123')->set('password_confirmation', 'secret123')->set('terms', true)
            ->set('registerBusiness', true)->set('business_name', 'Asha Shop')->set('business_type', 'pos')
            ->call('register')->assertHasNoErrors()->assertRedirect(route('verification.notice'));
    }

    private function subscription(string $status, $expiresAt): BusinessSubscription
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $owner->update(['phone' => '0722222222']);
        $business = Business::create(['name' => 'Kilimo Shop', 'owner_id' => $owner->id]);

        return BusinessSubscription::create(['business_id' => $business->id, 'status' => $status, 'expires_at' => $expiresAt]);
    }

    public function test_admin_saves_settings_from_the_sms_tab_without_exposing_the_key(): void
    {
        $this->actingAs($this->admin());
        Livewire::test(Index::class)->call('setTab', 'sms')->assertSeeLivewire(Sms::class);

        Livewire::test(Sms::class)
            ->set('enabled', true)
            ->call('save')->assertHasErrors(['provider', 'sender_id', 'api_key', 'phone'])
            ->set('provider', 'ghala')->set('sender_id', 'BIMS')->set('api_key', 'ghala_secret')->set('phone', '0711111111')
            ->set('registration_template', 'Hi {nme}')
            ->call('save')->assertHasErrors('registration_template')
            ->set('registration_template', 'Mpya: {name}')
            ->call('save')->assertHasNoErrors()->assertSet('api_key', '')->assertDontSee('ghala_secret');

        $settings = AdminSmsSetting::current();
        $this->assertTrue($settings->isReady());
        $this->assertSame('Mpya: {name}', $settings->registration_template);
        $this->assertNotSame('ghala_secret', DB::table('admin_sms_settings')->value('api_key'));

        Livewire::test(Sms::class)->set('phone', '0733333333')->call('save')->assertHasNoErrors();
        $this->assertSame('ghala_secret', AdminSmsSetting::current()->api_key);
        $this->assertSame(1, AdminSmsSetting::count());
    }

    public function test_only_admins_can_open_the_settings(): void
    {
        Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(Sms::class)->assertForbidden();
    }

    public function test_test_sms_goes_to_the_saved_number_and_shows_failures(): void
    {
        $this->actingAs($this->admin());
        $this->enableSms();
        Http::fake(['*' => Http::sequence()->push(['messages' => [['id' => 'm1']]], 201)->push(['message' => 'Insufficient funds'], 402)]);

        Livewire::test(Sms::class)->call('sendTest')->assertSee('Test SMS sent to 0711111111.')
            ->call('sendTest')->assertSee('Insufficient funds');
        Http::assertSent(fn ($request) => $request['to'] === ['0711111111']);
    }

    public function test_registration_texts_the_admin(): void
    {
        $this->enableSms(['registration_template' => '{name} {phone} {business}']);
        $this->fakeGhala();

        $this->register();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['to'] === ['0711111111'] && $request['body'] === 'Asha Juma 0712345678 Asha Shop');
    }

    public function test_registration_works_when_sms_is_off_or_fails(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Insufficient funds'], 402)]);

        $this->register();
        $this->enableSms(['notify_registration' => false]);
        $this->register('b@example.com', '0712345679');
        Http::assertNothingSent();

        $this->enableSms(['notify_registration' => true]);
        $this->register('c@example.com', '0712345670');
        $this->assertSame('Insufficient funds', AdminSmsSetting::current()->last_sms_error);
        $this->assertSame(3, User::count());
    }

    public function test_registration_survives_missing_sms_tables(): void
    {
        Schema::drop('admin_sms_settings');

        $this->register();

        $this->assertSame(1, User::count());
    }

    public function test_each_expired_license_is_reported_once_per_expiry(): void
    {
        $this->enableSms(['expiry_template' => '{business} {phone} {plan}']);
        $this->fakeGhala();
        $license = $this->subscription('active', now()->subHour());
        $this->subscription('active', now()->addDay());
        $this->subscription('expired', now()->subDays(30));
        $this->subscription('cancelled', now()->subHour());

        $this->artisan('subscriptions:expire')->assertSuccessful();
        $this->artisan('subscriptions:notify-expired')->assertSuccessful();
        $this->artisan('subscriptions:notify-expired')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['body'] === 'Kilimo Shop 0722222222 -');
        $this->assertNotNull(AdminSmsSetting::current()->expiry_checked_at);

        // Renewed, then expired again
        $license->update(['status' => 'active', 'expires_at' => now()->addMonth()]);
        $this->travel(32)->days();
        $this->artisan('subscriptions:notify-expired')->run();
        Http::assertSentCount(2);
        $this->assertTrue($license->fresh()->expiry_notified_at->isSameDay(now()));
    }

    public function test_a_failed_expiry_sms_is_tried_again(): void
    {
        $this->enableSms();
        $this->subscription('expired', now()->subHour());
        Http::fake(['*' => Http::sequence()->push(['message' => 'Insufficient funds'], 402)->push(['messages' => [['id' => 'm1']]], 201)]);

        $this->artisan('subscriptions:notify-expired')->expectsOutputToContain('sent: 0');
        $this->artisan('subscriptions:notify-expired')->expectsOutputToContain('sent: 1');
        $this->artisan('subscriptions:notify-expired')->expectsOutputToContain('sent: 0');
    }
}
