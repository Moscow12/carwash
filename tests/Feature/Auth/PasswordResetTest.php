<?php

namespace Tests\Feature\Auth;

use App\Livewire\Sitepg\ForgotPassword;
use App\Livewire\Sitepg\Login;
use App\Livewire\Sitepg\ResetPassword;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    private User $user;

    /**
     * The project migrations use MySQL-only statements, so the tables are built on SQLite here.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('role')->default('customer');
            $table->string('status')->default('active');
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        $this->user = User::create([
            'name' => 'Asha', 'email' => 'asha@example.com', 'role' => 'customer', 'password' => 'oldpassword1',
        ]);
    }

    public function test_both_login_pages_link_to_the_forgot_password_page(): void
    {
        foreach (['site.login', 'admin.login'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.route('password.request').'"', false);
        }

        $this->get(route('password.request'))->assertOk();
    }

    public function test_user_can_reset_the_password_from_the_emailed_link_and_log_in(): void
    {
        Notification::fake();

        Livewire::test(ForgotPassword::class)
            ->set('email', $this->user->email)
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSee(__('passwords.sent'));

        $url = null;
        Notification::assertSentTo($this->user, ResetPasswordNotification::class, function ($notification) use (&$url) {
            $url = $notification->toMail($this->user)->actionUrl;

            return true;
        });
        $this->get($url)->assertOk();

        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        Livewire::withQueryParams($query)
            ->test(ResetPassword::class, ['token' => basename(parse_url($url, PHP_URL_PATH))])
            ->assertSet('email', $this->user->email)
            ->set('password', 'newpassword1')
            ->set('password_confirmation', 'newpassword1')
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertRedirect(route('site.login'));

        $this->assertTrue(Hash::check('newpassword1', $this->user->fresh()->password));
        $this->assertSame(0, DB::table('password_reset_tokens')->count());

        Livewire::test(Login::class)
            ->set('email', $this->user->email)
            ->set('password', 'newpassword1')
            ->call('login')
            ->assertHasNoErrors();
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_an_invalid_token_does_not_change_the_password(): void
    {
        Livewire::test(ResetPassword::class, ['token' => 'wrong'])
            ->set('email', $this->user->email)
            ->set('password', 'newpassword1')
            ->set('password_confirmation', 'newpassword1')
            ->call('resetPassword')
            ->assertHasErrors('email');

        $this->assertTrue(Hash::check('oldpassword1', $this->user->fresh()->password));
    }

    public function test_a_mail_failure_shows_an_error_and_allows_a_retry(): void
    {
        $this->mock(Dispatcher::class)->shouldReceive('send')->andThrow(new TransportException('down'));

        Livewire::test(ForgotPassword::class)
            ->set('email', $this->user->email)
            ->call('sendResetLink')
            ->assertHasErrors('email')
            ->assertSee('We could not send the email right now.');

        $this->assertFalse(Password::getRepository()->recentlyCreatedToken($this->user));
    }
}
