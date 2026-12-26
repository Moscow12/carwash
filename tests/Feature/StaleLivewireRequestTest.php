<?php

namespace Tests\Feature;

use App\Livewire\Sitepg\Home;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class StaleLivewireRequestTest extends TestCase
{
    /** Ask the home page to change a property it does not have, as an outdated tab or a bot would. */
    private function sendUnknownProperty(): TestResponse
    {
        $snapshot = json_encode(Livewire::test(new class extends Home
        {
            public function render()
            {
                return '<div></div>';
            }
        })->snapshot);

        return $this->withHeaders(['X-Livewire' => '1'])->postJson('/livewire/update', [
            'components' => [['snapshot' => $snapshot, 'updates' => ['paginators.page' => 2], 'calls' => []]],
        ]);
    }

    public function test_an_unknown_property_asks_for_a_refresh_instead_of_a_server_error(): void
    {
        config(['app.debug' => false]);

        $log = storage_path('framework/testing/stale-'.uniqid().'.log');
        config(['logging.default' => 'single', 'logging.channels.single.path' => $log]);

        $this->sendUnknownProperty()->assertStatus(419);

        $written = file_get_contents($log);
        unlink($log);
        $this->assertStringContainsString('WARNING', $written);
        $this->assertStringContainsString('"ip":"127.0.0.1"', $written);
    }

    public function test_developers_still_see_the_real_error(): void
    {
        config(['app.debug' => true]);

        $this->sendUnknownProperty()->assertStatus(500)->assertSee('paginators');
    }
}
