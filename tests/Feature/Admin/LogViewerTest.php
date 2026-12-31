<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Tests\TestCase;

class LogViewerTest extends TestCase
{
    private function signIn(string $role, string $status = 'active'): static
    {
        return $this->actingAs((new User)->forceFill(['id' => $role, 'name' => 'Test', 'email' => 'test@example.com', 'role' => $role, 'status' => $status, 'email_verified_at' => now()]));
    }

    public function test_an_admin_can_open_it_from_the_menu_and_read_the_log_files(): void
    {
        $this->signIn('admin');

        $this->assertStringContainsString(route('log-viewer.index'), view('components.layouts.partials.navbar-vertical')->render());
        $this->get('/log-viewer')->assertOk();
        // Also on a domain other than APP_URL
        $this->getJson('https://another-domain.test/log-viewer/api/files')->assertOk();
    }

    public function test_nobody_else_can_read_the_logs(): void
    {
        foreach (['/log-viewer', '/log-viewer/api/files', '/log-viewer/api/logs'] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }

        foreach (['owner', 'staff', 'customer'] as $role) {
            foreach (['/log-viewer', '/log-viewer/api/files', '/log-viewer/api/logs'] as $url) {
                $this->signIn($role)->get($url)->assertRedirect();
            }
        }
    }

    public function test_a_deactivated_admin_is_refused(): void
    {
        $this->signIn('admin', 'inactive')->getJson('/log-viewer/api/files')->assertForbidden();
    }
}
