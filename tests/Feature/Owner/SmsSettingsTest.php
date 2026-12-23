<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Settings\Setup;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class SmsSettingsTest extends TestCase
{
    private User $owner;

    private Business $business;

    /**
     * The project migrations use MySQL-only statements, so the tables are built on SQLite here.
     * carwash_settings gets one loose column per fillable attribute.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('role')->default('customer');
            $table->uuid('role_id')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('businesses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('status')->default('active');
            $table->uuid('owner_id')->nullable();
            $table->timestamps();
        });

        Schema::create('carwash_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            foreach ((new CarwashSetting)->getFillable() as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('status')->default('active');
            $table->uuid('business_id');
            $table->timestamps();
        });

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'TS Shop', 'status' => 'active', 'owner_id' => $this->owner->id]);
    }

    private function saveGhala(): void
    {
        CarwashSetting::getForBusiness($this->business->id)->update([
            'sms_enabled' => true,
            'sms_provider' => 'ghala',
            'sms_api_key' => 'ghala_test_secret',
            'sms_sender_id' => 'CAR WASH',
        ]);
    }

    private function settings(): CarwashSetting
    {
        return CarwashSetting::where('business_id', $this->business->id)->firstOrFail();
    }

    public function test_ghala_can_be_chosen_and_saved(): void
    {
        Livewire::actingAs($this->owner)
            ->test(Setup::class)
            ->call('setTab', 'sms')
            ->set('sms_enabled', true)
            ->assertSee('Ghala SMS')
            ->set('sms_provider', 'ghala')
            ->set('sms_sender_id', 'CAR WASH')
            ->set('sms_api_key', 'ghala_test_secret')
            ->call('saveSettings')
            ->assertHasNoErrors()
            ->assertSet('sms_api_key', '')
            ->assertSee('Send a test SMS');

        $this->assertSame(['ghala', 'CAR WASH', 'ghala_test_secret'], [
            $this->settings()->sms_provider, $this->settings()->sms_sender_id, $this->settings()->sms_api_key,
        ]);
    }

    public function test_enabling_sms_requires_complete_settings_and_opens_the_tab(): void
    {
        Livewire::actingAs($this->owner)
            ->test(Setup::class)
            ->set('sms_enabled', true)
            ->call('saveSettings')
            ->assertHasErrors(['sms_provider', 'sms_sender_id', 'sms_api_key'])
            ->assertSet('activeTab', 'sms');
    }

    public function test_saved_key_is_hidden_and_kept_when_left_blank(): void
    {
        $this->saveGhala();

        $page = Livewire::actingAs($this->owner)
            ->test(Setup::class)
            ->call('setTab', 'sms')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertStringNotContainsString('ghala_test_secret', $page->html().json_encode($page->snapshot));
        $this->assertSame('ghala_test_secret', $this->settings()->sms_api_key);
    }

    public function test_saved_key_is_not_reused_for_another_provider(): void
    {
        $this->saveGhala();
        config(['sms.providers.other' => ['label' => 'Other SMS'] + config('sms.providers.ghala')]);

        Livewire::actingAs($this->owner)
            ->test(Setup::class)
            ->call('setTab', 'sms')
            ->assertSee('Other SMS')
            ->set('sms_provider', 'other')
            ->call('saveSettings')
            ->assertHasErrors('sms_api_key')
            ->set('sms_enabled', false)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertNull($this->settings()->sms_api_key);
    }

    public function test_test_sms_sends_the_expected_request(): void
    {
        $this->saveGhala();
        Http::fake(['api.ghala.io/*' => Http::response(['job_id' => 'job_1', 'status' => 'sent', 'messages' => [['id' => 'm1']]], 201)]);

        Livewire::actingAs($this->owner)
            ->test(Setup::class)
            ->set('test_sms_phone', '0712345678')
            ->call('sendTestSms')
            ->assertHasNoErrors();

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'https://api.ghala.io/v1/messages'
            && $request->hasHeader('Authorization', 'Bearer ghala_test_secret')
            && $request['to'] === ['0712345678']
            && $request['sender_id'] === 'CAR WASH'
            && str_starts_with($request['body'], 'Test SMS from')
            && count($request->data()) === 3);
    }

    public function test_ghala_errors_and_skipped_numbers_are_shown(): void
    {
        $this->saveGhala();
        Http::fake(['api.ghala.io/*' => Http::sequence()
            ->push(['code' => 'sender_id_not_approved', 'message' => 'Sender ID is not approved.'], 403)
            ->push(['job_id' => 'job_1', 'messages' => [], 'suppressed' => ['255712345678']], 201)]);

        Livewire::actingAs($this->owner)
            ->test(Setup::class)
            ->call('setTab', 'sms')
            ->set('test_sms_phone', '0712345678')
            ->call('sendTestSms')
            ->assertSee('Sender ID is not approved.')
            ->call('sendTestSms')
            ->assertSee('Ghala did not send the message to this number.');
    }

    public function test_test_sms_cannot_use_another_owners_business(): void
    {
        $this->saveGhala();
        Http::fake();

        // The page was opened while the business was still theirs
        $page = Livewire::actingAs($this->owner)
            ->test(Setup::class)
            ->set('test_sms_phone', '0712345678');
        $this->business->update(['owner_id' => User::factory()->create(['role' => 'owner'])->id]);

        $page->call('sendTestSms')->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_message_templates_are_saved_and_reject_unknown_placeholders(): void
    {
        $this->saveGhala();

        Livewire::actingAs($this->owner)
            ->test(Setup::class)
            ->call('setTab', 'sms')
            ->assertSee('{customer} {business} {invoice}')
            ->set('sms_sale_template', 'Hi {custmer}')
            ->call('saveSettings')
            ->assertHasErrors('sms_sale_template')
            ->set('sms_sale_template', 'Asante {customer}')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertSame('Asante {customer}', $this->settings()->sms_sale_template);
    }
}
