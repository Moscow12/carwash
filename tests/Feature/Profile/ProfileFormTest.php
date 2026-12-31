<?php

namespace Tests\Feature\Profile;

use App\Livewire\Profile\Index;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileFormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            foreach (['name', 'email', 'phone', 'role', 'status', 'avatar', 'password', 'remember_token'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamp('email_verified_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
        Notification::fake();
    }

    private function signIn(string $role): User
    {
        $user = User::create(['name' => 'Asha', 'email' => "$role@example.com", 'role' => $role, 'status' => 'active', 'password' => 'oldpassword']);
        $user->markEmailAsVerified();
        $this->actingAs($user);

        return $user;
    }

    public function test_nobody_can_change_their_email_here(): void
    {
        foreach (['owner', 'staff', 'customer', 'admin'] as $role) {
            $user = $this->signIn($role);

            Livewire::test(Index::class)
                ->assertDontSeeHtml('wire:model="email"')
                ->assertSee($user->email)
                ->set(['name' => 'New Name', 'phone' => '0700000009'])
                ->call('updateProfile')
                ->assertHasNoErrors();

            $user->refresh();
            $this->assertSame(['New Name', '0700000009', "$role@example.com"], [$user->name, $user->phone, $user->email]);
            $this->assertTrue($user->hasVerifiedEmail());
        }

        // A tampered request has no property to write to
        $this->assertFalse(property_exists(Index::class, 'email'));
        Notification::assertNothingSent();
    }

    public function test_every_password_box_has_a_show_button_and_the_password_can_be_changed(): void
    {
        $user = $this->signIn('owner');
        $page = Livewire::test(Index::class);

        $this->assertSame(3, substr_count($page->html(), 'aria-label="'.__('Show password').'"'));
        $page->set(['currentPassword' => 'wrong', 'newPassword' => 'newpassword', 'newPasswordConfirmation' => 'newpassword'])
            ->call('updatePassword')->assertHasErrors('currentPassword')
            ->set('currentPassword', 'oldpassword')
            ->call('updatePassword')->assertHasNoErrors();

        $this->assertTrue(Hash::check('newpassword', $user->fresh()->password));
    }
}
