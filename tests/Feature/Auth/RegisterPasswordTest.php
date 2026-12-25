<?php

namespace Tests\Feature\Auth;

use App\Livewire\Sitepg\Register;
use Livewire\Livewire;
use Tests\TestCase;

class RegisterPasswordTest extends TestCase
{
    public function test_both_password_boxes_have_a_show_button(): void
    {
        $html = $this->get(route('site.register'))->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'aria-label="'.__('Show password').'"'));
    }

    public function test_mismatch_is_only_reported_once_the_confirmation_is_filled_in(): void
    {
        Livewire::test(Register::class)
            ->set('password', 'secret123')
            ->assertHasNoErrors('password')
            ->set('password_confirmation', 'secret124')
            ->assertHasErrors('password')
            ->set('password_confirmation', 'secret123')
            ->assertHasNoErrors('password');
    }
}
