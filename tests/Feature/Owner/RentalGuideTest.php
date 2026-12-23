<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Rental\RentalGuide;
use App\Livewire\Owner\Rental\RentPayments;
use App\Models\Business;
use App\Models\customers;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\RentalMaintenanceRequest;
use App\Models\RentalUnit;
use App\Models\RentPayment;
use App\Models\TenancyAgreement;
use App\Models\User;
use App\Models\UtilityBill;
use App\Support\RentalSetup;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class RentalGuideTest extends TestCase
{
    private User $owner;

    private Business $business;

    /** The project migrations use MySQL-only statements, so only the needed columns are built on SQLite here. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-20 12:00:00');

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('role')->default('customer');
            $table->uuid('role_id')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('locale')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('businesses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('type')->nullable();
            $table->string('address')->nullable();
            $table->string('status')->default('active');
            $table->uuid('owner_id')->nullable();
            $table->timestamps();
        });
        foreach ([customers::class, Landlord::class, Property::class, RentalUnit::class, TenancyAgreement::class, RentPayment::class, UtilityBill::class, RentalMaintenanceRequest::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach ((new $model)->getFillable() as $column) {
                    $table->text($column)->nullable();
                }
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->business = Business::create(['name' => 'Mlimani', 'type' => 'rental', 'status' => 'active', 'owner_id' => $this->owner->id]);
    }

    private function progress(): array
    {
        $setup = new RentalSetup($this->business->id);

        return [$setup->doneCount(), $setup->current()['key'] ?? null];
    }

    public function test_the_steps_move_on_as_things_are_registered(): void
    {
        $this->assertSame([0, 'landlords'], $this->progress());
        $landlord = Landlord::create(['business_id' => $this->business->id, 'name' => 'Asha']);
        $this->assertSame([1, 'properties'], $this->progress());
        $property = Property::create(['landlord_id' => $landlord->id, 'property_name' => 'Block A']);
        $this->assertSame([2, 'units'], $this->progress());
        $unit = RentalUnit::create(['property_id' => $property->id, 'unit_number' => 'A-1', 'status' => 'vacant']);
        $this->assertSame([3, 'agreements'], $this->progress());

        // A draft isn't signed yet, so the step stays open and leads to the draft instead of a new form
        $agreement = TenancyAgreement::create(['landlord_id' => $landlord->id, 'property_id' => $property->id, 'rental_unit_id' => $unit->id, 'agreement_status' => 'draft']);
        $setup = new RentalSetup($this->business->id);
        $this->assertSame([3, 'agreements'], $this->progress());
        $this->assertTrue($setup->waitingForSignature);
        $this->assertStringNotContainsString('add=1', $setup->url($setup->current()));
        Livewire::actingAs($this->owner)->test(RentalGuide::class)->assertSee('Draft waiting to be signed')->assertSee('3 of 5 steps done');

        $agreement->update(['agreement_status' => 'active']);
        $this->assertSame([4, 'payments'], $this->progress());
        RentPayment::create(['tenancy_agreement_id' => $agreement->id, 'amount_paid' => 1000]);
        $this->assertSame([5, null], $this->progress());
        $this->assertNull(RentalSetup::unfinishedFor($this->owner));
        Livewire::actingAs($this->owner)->test(RentalGuide::class)->assertSee('All steps are done');
    }

    public function test_guide_links_open_the_form_on_the_right_business(): void
    {
        $second = Business::create(['name' => 'Zanzibar', 'type' => 'rental', 'status' => 'active', 'owner_id' => $this->owner->id]);
        $this->actingAs($this->owner);
        $trait = new class
        {
            use \App\Traits\RentalPage;

            public ?string $selectedBusiness = null;

            public bool $opened = false;

            public function openAddModal(): void
            {
                $this->opened = true;
            }
        };
        request()->query->replace(['business' => $second->id, 'add' => '1']);
        $trait->mountRentalPage();
        $this->assertSame([$second->id, true], [$trait->selectedBusiness, $trait->opened]);
    }

    public function test_other_owners_businesses_are_refused(): void
    {
        $intruder = User::factory()->create(['role' => 'owner']);
        Business::create(['name' => 'Theirs', 'type' => 'rental', 'status' => 'active', 'owner_id' => $intruder->id]);

        Livewire::actingAs($intruder)->test(RentalGuide::class)->set('selectedBusiness', $this->business->id)->assertForbidden();
        Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(RentalGuide::class)->assertSee('First add a business');
    }

    public function test_language_is_remembered_and_only_known_ones_are_accepted(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\EnsureUserIsActive::class)->actingAs($this->owner);
        $this->post('/owner/language/sw')->assertRedirect();
        $this->assertSame('sw', $this->owner->fresh()->preferredLanguage());
        $this->post('/owner/language/fr')->assertNotFound();

        app()->setLocale('sw');
        Livewire::actingAs($this->owner)->test(RentalGuide::class)
            ->assertSee('Mwongozo wa Hatua')
            ->assertSee('Hatua 0 kati ya 5 zimekamilika');
        app()->setLocale('en');
    }

    /** Fails when text is added to a rental page without its Swahili. */
    public function test_every_rental_text_has_a_swahili_translation(): void
    {
        $swahili = json_decode(file_get_contents(lang_path('sw.json')), true);
        $files = [...glob(resource_path('views/livewire/owner/rental/*.php')), ...glob(resource_path('views/components/rental/*.php')), ...glob(app_path('Livewire/Owner/Rental/*.php')), resource_path('views/components/layouts/partials/navbar-owner.blade.php'), resource_path('views/components/forms/search-picker.blade.php')];
        $used = (new RentalSetup($this->business->id))->steps->flatMap(fn ($step) => [$step['title'], $step['action']])->all();

        foreach ($files as $file) {
            preg_match_all("/(?:\\b__|trans_choice|\\\$t|\\\$rental)\('((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file), $matches);
            array_push($used, ...array_map(fn ($text) => str_replace("\\'", "'", $text), $matches[1]));
        }

        $this->assertGreaterThan(400, count(array_unique($used)));
        $this->assertSame([], array_values(array_diff(array_unique($used), array_keys($swahili))));

        foreach ($swahili as $english => $translation) {
            preg_match_all('/:[a-z]+/', $english, $expected);
            foreach (array_unique($expected[0]) as $placeholder) {
                $this->assertStringContainsString($placeholder, $translation);
            }
        }
    }
}
