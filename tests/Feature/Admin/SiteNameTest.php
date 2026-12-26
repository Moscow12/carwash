<?php

namespace Tests\Feature\Admin;

use App\Livewire\Dashboard\Settings\Index;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class SiteNameTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.name' => 'Env Name']);
        Schema::create('payment_gateway_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('active_environment');
            $table->string('ipn_notification_type');
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_26_110000_create_site_settings_table.php'))->up();
        $this->actingAs((new User)->forceFill(['id' => 'admin', 'name' => 'Admin', 'email' => 'admin@example.com', 'role' => 'admin']));
    }

    private function logo(): string
    {
        return view('components.layouts.partials.logo')->render();
    }

    public function test_the_logo_shows_the_saved_site_name_or_app_name(): void
    {
        $this->assertStringContainsString('Env Name', $this->logo());

        Livewire::test(Index::class)->set('siteName', 'My Site')->set('sitePhone', '0712345678')->call('saveGeneral')
            ->assertHasNoErrors()->assertRedirect(route('admin.settings'));
        $this->assertStringContainsString('My Site', $this->logo());
        Livewire::test(Index::class)->assertSet('siteName', 'My Site')->assertSet('sitePhone', '0712345678')
            ->set('siteName', '')->call('saveGeneral')->assertHasNoErrors();

        $this->assertStringContainsString('Env Name', $this->logo());
        $this->assertSame(1, SiteSetting::count());
    }

    public function test_the_logo_works_before_the_table_exists(): void
    {
        Schema::drop('site_settings');

        $this->assertStringContainsString('Env Name', $this->logo());
    }
}
