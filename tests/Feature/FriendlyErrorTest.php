<?php

namespace Tests\Feature;

use App\Livewire\Sitepg\Register;
use App\Support\FriendlyError;
use Illuminate\Database\QueryException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class FriendlyErrorTest extends TestCase
{
    /** @var array<int, MessageLogged> */
    private array $logged = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.friendly_errors' => true, 'app.debug' => true]);
        Event::listen(MessageLogged::class, function (MessageLogged $event) {
            $this->logged[] = $event;
        });
    }

    private function assertLoggedWithCode(): void
    {
        $this->assertCount(1, $this->logged);
        $this->assertSame('error', $this->logged[0]->level);
        $this->assertStringContainsString('missing_table', $this->logged[0]->message);
        $this->assertSame(FriendlyError::code(), $this->logged[0]->context['error_code']);
    }

    public function test_a_failing_action_keeps_the_page_and_shows_a_message_with_the_logged_code(): void
    {
        // A real request: Livewire's test helper turns error reporting off
        Livewire::component('broken-page', BrokenPage::class);
        $page = Livewire::test('broken-page')->set('name', 'KIBO');
        $response = $this->withHeader('X-Livewire', 'true')->postJson(app('livewire')->getUpdateUri(), ['components' => [[
            'snapshot' => json_encode($page->snapshot), 'updates' => [], 'calls' => [['path' => '', 'method' => 'save', 'params' => []]],
        ]]])->assertOk();

        $this->assertSame('KIBO', json_decode($response->json('components.0.snapshot'), true)['data']['name']);
        $shown = json_encode($response->json('components.0.effects.xjs'));
        $this->assertStringContainsString(FriendlyError::code(), $shown);
        $this->assertStringNotContainsString('missing_table', $response->getContent());
        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
        $this->assertLoggedWithCode();
    }

    public function test_form_errors_and_refusals_still_work_as_usual(): void
    {
        Livewire::test(BrokenPage::class)->call('check')->assertHasErrors('name');
        Livewire::test(BrokenPage::class)->call('refuse')->assertForbidden();
        $this->assertSame([], $this->logged);
    }

    public function test_an_uncaught_error_on_a_page_shows_the_error_page_even_in_debug(): void
    {
        Route::get('/broken-page', fn () => DB::table('missing_table')->get());

        $this->get('/broken-page')->assertStatus(500)->assertSee('Something went wrong')->assertSee(FriendlyError::code())
            ->assertDontSee('SQLSTATE')->assertDontSee('missing_table');
        $this->assertLoggedWithCode();
        $this->getJson('/broken-page')->assertStatus(500)->assertExactJson(['message' => FriendlyError::text()]);
        $this->get('/no-such-page-here')->assertNotFound();
    }

    public function test_caught_errors_hide_the_database_but_keep_messages_written_for_users(): void
    {
        try {
            DB::table('missing_table')->get();
        } catch (QueryException $e) {
            $this->assertSame(FriendlyError::text(), FriendlyError::message($e));
        }
        $this->assertLoggedWithCode();

        $this->assertSame(FriendlyError::text(), FriendlyError::message(new \TypeError('Bad code')));
        $this->assertSame('Enter a name.', FriendlyError::message(ValidationException::withMessages(['name' => 'Enter a name.'])));
        // Thrown by the app itself, in words meant for the user
        try {
            \App\Services\Sms\SmsManager::forSettings(new \App\Models\CarwashSetting);
            $this->fail('SMS without settings must be refused.');
        } catch (\App\Services\Sms\SmsException $e) {
            $this->assertSame('SMS is not fully set up for this business.', FriendlyError::message($e));
        }
    }

    public function test_registration_does_not_show_a_database_error(): void
    {
        // No tables exist here, so checking the e-mail address already fails in the database
        $page = Livewire::test(Register::class)->set('name', 'Asha')->set('email', 'asha@example.test')->call('register')->assertOk()->assertSet('name', 'Asha');
        $this->assertStringContainsString(FriendlyError::code(), json_encode($page->effects['xjs']));
    }
}

class BrokenPage extends Component
{
    public $name = '';

    public function save(): void
    {
        DB::table('missing_table')->insert(['name' => $this->name]);
    }

    public function check(): void
    {
        $this->validate(['name' => 'required']);
    }

    public function refuse(): void
    {
        abort(403);
    }

    public function render(): string
    {
        return '<div>Hello {{ $name }}</div>';
    }
}
