<?php

namespace Tests\Feature\Profile;

use App\Livewire\Profile\Index;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilePictureTest extends TestCase
{
    private User $user;

    /**
     * The project migrations use MySQL-only statements, so the table is built on SQLite here.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('role')->default('customer');
            $table->uuid('role_id')->nullable();
            $table->string('status')->default('active');
            $table->string('avatar')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Storage::fake('public');

        $this->user = User::create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'role' => 'customer',
            'password' => 'secret123',
        ]);
        $this->user->markEmailAsVerified();
    }

    public function test_user_without_photo_gets_initials_avatar(): void
    {
        $url = $this->user->avatar_url;

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $url);
        $this->assertStringContainsString('>JD<', base64_decode(substr($url, strlen('data:image/svg+xml;base64,'))));
    }

    public function test_user_can_upload_a_profile_picture(): void
    {
        Livewire::actingAs($this->user)->test(Index::class)
            ->set('photo', UploadedFile::fake()->image('me.jpg', 300, 300))
            ->call('savePhoto')
            ->assertHasNoErrors()
            ->assertDispatched('avatar-updated');

        $path = $this->user->fresh()->avatar;
        $this->assertNotNull($path);
        $this->assertStringStartsWith('avatars/', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertStringEndsWith($path, $this->user->fresh()->avatar_url);
    }

    public function test_replacing_the_picture_deletes_the_old_file(): void
    {
        $component = Livewire::actingAs($this->user)->test(Index::class)
            ->set('photo', UploadedFile::fake()->image('one.jpg'))
            ->call('savePhoto');
        $first = $this->user->fresh()->avatar;

        $component->set('photo', UploadedFile::fake()->image('two.png'))->call('savePhoto');
        $second = $this->user->fresh()->avatar;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_user_can_remove_the_picture(): void
    {
        $component = Livewire::actingAs($this->user)->test(Index::class)
            ->set('photo', UploadedFile::fake()->image('me.jpg'))
            ->call('savePhoto');
        $path = $this->user->fresh()->avatar;

        $component->call('removePhoto');

        $this->assertNull($this->user->fresh()->avatar);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_rejects_non_images_and_large_files(): void
    {
        Livewire::actingAs($this->user)->test(Index::class)
            ->set('photo', UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'))
            ->call('savePhoto')
            ->assertHasErrors(['photo']);

        Livewire::actingAs($this->user)->test(Index::class)
            ->set('photo', UploadedFile::fake()->image('huge.jpg')->size(3000))
            ->call('savePhoto')
            ->assertHasErrors(['photo' => 'max']);

        $this->assertNull($this->user->fresh()->avatar);
    }

    public function test_navbar_shows_uploaded_picture(): void
    {
        $this->user->replaceAvatar(UploadedFile::fake()->image('me.jpg'));

        $this->actingAs($this->user)->get(route('customer.profile'))
            ->assertOk()
            ->assertSee($this->user->fresh()->avatar_url, false)
            ->assertSee('data-user-avatar', false);
    }
}
