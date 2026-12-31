<?php

namespace Tests\Feature\Auth;

use App\Livewire\Dashboard\Users\Index as AdminUsers;
use App\Livewire\Owner\Staffs\Index as Staffs;
use App\Livewire\Profile\Index as Profile;
use App\Livewire\Sitepg\Login;
use App\Livewire\Sitepg\Register;
use App\Livewire\Sitepg\VerifyEmail;
use App\Models\User;
use App\Notifications\EmailVerificationCode;
use App\Services\Sms\AdminSmsNotifier;
use App\Support\EmailVerification;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('role')->default('customer');
            $table->string('status')->default('active');
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('email_verification_optional')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Notification::fake();
    }

    private function user(bool $verified = true): User
    {
        $user = User::create(['name' => 'Asha', 'email' => 'asha@example.com', 'phone' => '0700000001', 'role' => 'customer', 'password' => 'password1']);
        $user->forceFill(['email_verified_at' => $verified ? now() : null])->save();

        return $user;
    }

    /** The code in the last email. */
    private function sentCode(User $user): string
    {
        return Notification::sent($user, EmailVerificationCode::class)->last()->code;
    }

    private function wrong(string $code): string
    {
        return $code === '111111' ? '222222' : '111111';
    }

    public function test_registering_sends_one_code_and_the_dashboard_stays_closed_until_it_is_entered(): void
    {
        $this->mock(AdminSmsNotifier::class)->shouldReceive('userRegistered')->once();

        Livewire::test(Register::class)
            ->set(['name' => 'Asha Juma', 'email' => 'asha@example.com', 'phone' => '0700000001',
                'password' => 'password1', 'password_confirmation' => 'password1', 'terms' => true])
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('verification.notice'));

        $user = User::sole();
        Notification::assertSentToTimes($user, EmailVerificationCode::class, 1);

        $this->get(route('customer.dashboard'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk()->assertSee('asha@example.com');

        Notification::assertSentToTimes($user, EmailVerificationCode::class, 1); // opening the page sends no second one

        $code = $this->sentCode($user);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        Livewire::test(VerifyEmail::class)->set('code', substr($code, 0, 3).' '.substr($code, 3))->call('verify')
            ->assertHasNoErrors()->assertSee(route('customer.dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        // A new request loads the user again
        $this->actingAs($user->fresh())->get(route('verification.notice'))->assertOk()->assertSee(route('customer.dashboard'));
    }

    public function test_every_signed_in_page_requires_a_verified_email(): void
    {
        $open = ['verification.notice'];

        foreach (Route::getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();
            if (in_array('auth', $middleware, true) && ! in_array($route->getName(), $open, true)) {
                $this->assertContains('verified', $middleware, $route->uri());
            }
        }
    }

    public function test_signing_in_does_not_ask_again(): void
    {
        $user = $this->user();

        foreach ([1, 2] as $time) {
            Livewire::test(Login::class)->set(['email' => $user->email, 'password' => 'password1'])->call('login')
                ->assertRedirect(route('customer.dashboard'));
            $this->assertTrue($user->fresh()->hasVerifiedEmail());
            Auth::logout();
        }

        Notification::assertNothingSent();
    }

    public function test_only_a_new_email_asks_for_verification_again(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        Livewire::test(Profile::class)->set('name', 'Asha J')->call('updateProfile')->assertNoRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Notification::assertNothingSent();

        $user->update(['email' => 'new@example.com']);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        // A code for the old address does not confirm the next one
        EmailVerification::send($user);
        $code = $this->sentCode($user);
        $user->update(['email' => 'newer@example.com']);
        $this->assertFalse(EmailVerification::hasCode($user));
        $this->assertNotNull(EmailVerification::verify($user, $code));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_an_existing_user_keeps_access_and_is_reminded_until_verified(): void
    {
        $user = $this->user(false);
        $user->forceFill(['email_verification_optional' => true])->save();
        $this->actingAs($user);

        // Other pages stay open, without the alert; the dashboard shows it
        $this->get(route('customer.profile'))->assertOk()->assertDontSee(__('Please verify your email address.'));
        $this->assertStringContainsString(route('verification.notice'), $this->alertOnDashboard());
        $this->get(route('verification.notice'))->assertOk()->assertSee(__('Send Code'))->assertDontSee('id="verify-code"', false)->assertSee(route('customer.dashboard'));

        // Saving the profile without a new address does not send them away
        Livewire::test(Profile::class)->set('name', 'Asha J')->call('updateProfile')->assertNoRedirect();
        Notification::assertNothingSent();

        Livewire::test(VerifyEmail::class)->call('resend')->assertSee('id="verify-code"', false)->set('code', $this->sentCode($user))->call('verify')->assertHasNoErrors();
        $this->actingAs($user->fresh());
        $this->assertSame('', $this->alertOnDashboard());
    }

    public function test_an_existing_user_who_changes_the_email_must_verify_the_new_one(): void
    {
        $user = $this->user(false);
        $user->forceFill(['email_verification_optional' => true])->save();
        $this->actingAs($user);

        Livewire::test(VerifyEmail::class)->set('email', 'new@example.com')->call('changeEmail')->assertHasNoErrors();
        Notification::assertSentToTimes($user, EmailVerificationCode::class, 1);
        $this->actingAs($user->fresh())->get(route('customer.profile'))->assertRedirect(route('verification.notice'));
    }

    public function test_the_migration_reminds_existing_users_and_undoes_the_first_version(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('email_verification_optional'));
        Schema::create('migrations', function (Blueprint $table) {
            $table->id();
            $table->string('migration');
            $table->integer('batch');
        });
        DB::table('migrations')->insert(['migration' => '2026_12_31_100000_mark_existing_users_as_verified', 'batch' => 1]);
        foreach (['old1' => '2026-12-31 16:41:15', 'old2' => '2026-12-31 16:41:15', 'real' => '2026-12-31 17:00:00', 'seeded' => '2026-01-19 10:39:53', 'none' => null] as $name => $verified) {
            DB::table('users')->insert(['id' => $name, 'name' => $name, 'email' => "$name@example.com", 'password' => 'x',
                'created_at' => '2026-01-19 10:39:53', 'email_verified_at' => $verified]);
        }

        (require database_path('migrations/2026_12_31_110000_let_existing_users_verify_their_email_later.php'))->up();

        $this->assertEqualsCanonicalizing(['old1', 'old2', 'none'],
            DB::table('users')->whereNull('email_verified_at')->where('email_verification_optional', true)->pluck('id')->all());
        $this->assertSame(2, DB::table('users')->whereNotNull('email_verified_at')->where('email_verification_optional', false)->count());
    }

    private function alertOnDashboard(): string
    {
        $request = Request::create(route('customer.dashboard'));
        $request->setRouteResolver(fn () => Route::getRoutes()->getByName('customer.dashboard'));
        $this->app->instance('request', $request);

        return trim(view('components.layouts.partials.verify-email-alert')->render());
    }

    public function test_an_admin_changing_a_users_email_sends_them_a_code(): void
    {
        $user = $this->user();

        Livewire::test(new class extends AdminUsers
        {
            public function render()
            {
                return '<div></div>';
            }
        })->call('edit', $user->id)->set('email', 'new@example.com')->call('save')->assertHasNoErrors();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentToTimes($user, EmailVerificationCode::class, 1);
    }

    public function test_a_staff_login_gets_a_code_when_created_and_when_its_email_changes(): void
    {
        foreach (['staffs' => ['user_id', 'name', 'position', 'phone', 'email', 'payment_mode', 'commission_type', 'amount', 'status', 'business_id'],
            'user_business_roles' => ['user_id', 'business_id', 'role', 'is_active'], 'roles' => ['name']] as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->uuid('id')->primary();
                foreach ($columns as $column) {
                    $table->string($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }
        Schema::table('users', fn (Blueprint $table) => $table->string('role_id')->nullable());
        DB::table('roles')->insert(['id' => 'role-1', 'name' => 'Cashier']);

        $page = new class extends Staffs
        {
            public function mount() {}

            public function loadStats() {}

            public function render()
            {
                return '<div>{{ session("message") }}</div>';
            }
        };
        $form = ['name' => 'Juma', 'phone' => '0700000002', 'email' => 'juma@example.com', 'business_id' => 'b-1', 'payment_mode' => 'salary',
            'commission_type' => 'fixed', 'canLogin' => true, 'selectedRoleId' => 'role-1', 'password' => 'password1'];

        Livewire::test($page)->set($form)->call('save')->assertHasNoErrors()
            ->assertSee('A verification code was sent to juma@example.com.');
        $user = User::sole();
        Notification::assertSentToTimes($user, EmailVerificationCode::class, 1);
        $user->markEmailAsVerified();

        $edit = ['editingId' => DB::table('staffs')->value('id'), ...$form, 'password' => ''];
        Livewire::test($page)->set([...$edit, 'name' => 'Juma A'])->call('save')->assertHasNoErrors();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        Livewire::test($page)->set([...$edit, 'email' => 'juma2@example.com'])->call('save')->assertHasNoErrors();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentToTimes($user, EmailVerificationCode::class, 2);
    }

    public function test_the_email_can_be_built_in_both_languages(): void
    {
        $user = $this->user(false);

        foreach (['en' => '012345 is your verification code', 'sw' => '012345 ni namba yako ya uthibitisho'] as $locale => $subject) {
            app()->setLocale($locale);
            $mail = (new EmailVerificationCode('012345'))->toMail($user);
            $this->assertSame($subject, $mail->subject);
            $this->assertStringContainsString('012345', (string) $mail->render());
        }
    }

    public function test_a_code_expires_and_is_replaced_by_a_new_one(): void
    {
        $user = $this->user(false);
        $this->actingAs($user);

        $page = Livewire::test(VerifyEmail::class); // sends the first code by itself
        $first = $this->sentCode($user);
        $page->set('code', '12')->call('verify')->assertHasErrors('code');

        $this->travel(EmailVerification::CODE_MINUTES + 1)->minutes();
        $page->set('code', $first)->call('verify')->assertSee('This code has expired.');

        $page->call('resend')->assertHasNoErrors();
        $second = $this->sentCode($user);
        if ($first !== $second) {
            $page->set('code', $first)->call('verify')->assertSee('This code is not correct.');
        }
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $page->set('code', $second)->call('verify')->assertHasNoErrors()->assertSee('Email Verified');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_guessing_codes_is_limited(): void
    {
        $user = $this->user(false);
        EmailVerification::send($user);
        $code = $this->sentCode($user);

        foreach (range(1, 5) as $try) {
            $this->assertSame('This code is not correct. Please check the latest email.', EmailVerification::verify($user, $this->wrong($code)));
        }
        // Now even the right code is refused
        $this->assertSame('Too many wrong codes. Please request a new one.', EmailVerification::verify($user, $code));

        // New codes do not reset the limit per hour
        foreach (range(1, 3) as $round) {
            EmailVerification::send($user);
            foreach (range(1, 5) as $try) {
                EmailVerification::verify($user, $this->wrong($this->sentCode($user)));
            }
        }
        EmailVerification::send($user);
        $this->assertSame('Too many wrong codes. Please try again later.', EmailVerification::verify($user, $this->sentCode($user)));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $this->travel(61)->minutes();
        EmailVerification::send($user);
        $this->assertNull(EmailVerification::verify($user, $this->sentCode($user)));
    }

    public function test_a_mistyped_address_can_be_corrected_and_resending_is_limited(): void
    {
        $user = $this->user(false);
        $this->actingAs($user);

        Livewire::test(VerifyEmail::class)
            ->call('resend')->assertHasErrors('resend') // opening the page has just sent one
            ->set('email', 'right@example.com')->call('changeEmail')->assertHasNoErrors()->assertSee('right@example.com');

        $this->assertSame('right@example.com', $user->fresh()->email);
        Notification::assertSentToTimes($user, EmailVerificationCode::class, 2);
    }

    public function test_a_mail_failure_is_shown_and_can_be_retried_at_once(): void
    {
        $this->actingAs($this->user(false));
        $this->mock(Dispatcher::class)->shouldReceive('send')->times(3)->andThrow(new TransportException('down'));

        Livewire::test(VerifyEmail::class)->assertSee('We could not send the email right now.')
            ->call('resend')->assertSee('We could not send the email right now.')
            ->call('resend')->assertSee('We could not send the email right now.');
    }
}
