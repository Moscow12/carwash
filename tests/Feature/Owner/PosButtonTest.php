<?php

namespace Tests\Feature\Owner;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Tests\TestCase;

class PosButtonTest extends TestCase
{
    /** The top bar for someone whose businesses have these modules and whose role grants these permissions. */
    private function topBar(array $modules, array $permissions): string
    {
        $user = new class extends User
        {
            public array $modules = [];

            public array $permissions = [];

            public function accessibleModuleKeys(): Collection
            {
                return collect($this->modules);
            }

            public function hasPermission(string $permissionName): bool
            {
                return in_array($permissionName, $this->permissions, true);
            }
        };
        $user->forceFill(['id' => 'user', 'name' => 'Asha', 'email' => 'asha@example.com', 'role' => 'staff']);
        $user->modules = $modules;
        $user->permissions = $permissions;

        return $this->actingAs($user)->view('components.layouts.partials.navbar-top-owner')->__toString();
    }

    public function test_the_button_needs_the_pos_module_and_the_right_to_sell(): void
    {
        $button = 'href="'.route('owner.posscreen').'"';

        $this->assertStringContainsString($button, $this->topBar(['rental', 'pos'], ['create_sale']));
        $this->assertStringNotContainsString($button, $this->topBar(['rental'], ['create_sale']));
        $this->assertStringNotContainsString($button, $this->topBar(['pos'], ['view_sale']));
    }

    public function test_the_button_is_hidden_on_the_pos_screen_itself(): void
    {
        $request = Request::create(route('owner.posscreen'));
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));
        $this->app->instance('request', $request);

        $this->assertStringNotContainsString('btn btn-primary btn-sm', $this->topBar(['pos'], ['create_sale']));
    }
}
