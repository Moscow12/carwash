<?php

namespace Tests\Feature\Admin;

use App\Livewire\Dashboard\Users\Index;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class UserStatusTest extends TestCase
{
    private User $admin;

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
            $table->string('name');
            $table->string('type')->nullable();
            $table->uuid('owner_id')->nullable();
            $table->timestamps();
        });
        Schema::create('user_business_roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('business_id');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // A table holding user activity, linked by a real foreign key (that's how activity is discovered).
        Schema::create('sales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->timestamps();
        });

        $this->admin = $this->makeUser('admin@example.com', 'admin');
    }

    private function giveActivity(User $user): void
    {
        \Illuminate\Support\Facades\DB::table('sales')->insert(['id' => (string) \Illuminate\Support\Str::uuid(), 'user_id' => $user->id]);
    }

    private function makeUser(string $email, string $role = 'staff', string $status = 'active'): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')),
            'email' => $email,
            'role' => $role,
            'status' => $status,
            'password' => 'secret123',
        ]);
    }

    public function test_admin_can_deactivate_and_reactivate_a_user(): void
    {
        $user = $this->makeUser('staff@example.com');

        Livewire::actingAs($this->admin)->test(Index::class)
            ->call('toggleStatus', $user->id)
            ->assertSee('Inactive');
        $this->assertSame('inactive', $user->fresh()->status);

        Livewire::actingAs($this->admin)->test(Index::class)->call('toggleStatus', $user->id);
        $this->assertSame('active', $user->fresh()->status);
    }

    public function test_admin_cannot_deactivate_or_delete_themselves(): void
    {
        Livewire::actingAs($this->admin)->test(Index::class)
            ->call('toggleStatus', $this->admin->id)
            ->call('delete', $this->admin->id);

        $this->assertSame('active', $this->admin->fresh()->status);
        $this->assertNotSoftDeleted($this->admin);
    }

    public function test_status_filter_limits_the_list(): void
    {
        $this->makeUser('on@example.com');
        $this->makeUser('off@example.com', 'staff', 'inactive');

        Livewire::actingAs($this->admin)->test(Index::class)
            ->set('statusFilter', 'inactive')
            ->assertSee('off@example.com')
            ->assertDontSee('on@example.com');
    }

    public function test_login_records_last_login_time_and_ip(): void
    {
        $user = $this->makeUser('staff@example.com');
        $this->assertNull($user->last_login_at);

        $this->post(route('admin.login.post'), ['email' => 'staff@example.com', 'password' => 'secret123']);

        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertNotNull($user->last_login_at);
        $this->assertSame('127.0.0.1', $user->last_login_ip);
    }

    public function test_inactive_user_cannot_log_in_on_admin_login(): void
    {
        $user = $this->makeUser('off@example.com', 'staff', 'inactive');

        $this->post(route('admin.login.post'), ['email' => 'off@example.com', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = $this->makeUser('staff@example.com');
        $user->update(['status' => 'inactive']);

        $this->actingAs($user)->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_users_page_shows_last_login(): void
    {
        $this->makeUser('never@example.com');
        $seen = $this->makeUser('seen@example.com');
        $seen->forceFill(['last_login_at' => now()->subHours(3)])->save();

        Livewire::actingAs($this->admin)->test(Index::class)
            ->assertSee('Never')
            ->assertSee('3 hours ago');
    }

    public function test_delete_button_hidden_for_users_with_activity(): void
    {
        $busy = $this->makeUser('busy@example.com');
        $fresh = $this->makeUser('fresh@example.com');
        $this->giveActivity($busy);

        Livewire::actingAs($this->admin)->test(Index::class)
            ->assertSeeHtml("delete('{$fresh->id}')")
            ->assertDontSeeHtml("delete('{$busy->id}')")
            ->assertSeeHtml("toggleStatus('{$busy->id}')");
    }

    public function test_user_with_activity_cannot_be_deleted(): void
    {
        $busy = $this->makeUser('busy@example.com');
        $this->giveActivity($busy);

        Livewire::actingAs($this->admin)->test(Index::class)->call('delete', $busy->id);

        $this->assertNotSoftDeleted($busy);
    }

    public function test_user_without_activity_can_be_deleted(): void
    {
        $fresh = $this->makeUser('fresh@example.com');

        Livewire::actingAs($this->admin)->test(Index::class)->call('delete', $fresh->id);

        $this->assertSoftDeleted($fresh);
    }

    public function test_staffs_link_counts_as_activity_without_a_foreign_key(): void
    {
        Schema::create('staffs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->char('user_id', 36)->nullable();
        });
        $staff = $this->makeUser('staff@example.com');
        \Illuminate\Support\Facades\DB::table('staffs')->insert(['id' => (string) \Illuminate\Support\Str::uuid(), 'user_id' => $staff->id]);
        \App\Support\UserActivity::forgetCachedReferences();

        $this->assertTrue(\App\Support\UserActivity::hasActivity($staff->id));
    }
}
