<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Rental\RentalGuide;
use App\Livewire\Owner\Sales\Dashboard;
use App\Livewire\Owner\Suppliers\Index as Suppliers;
use App\Models\Business;
use App\Models\User;
use App\Support\RentalSetup;
use Illuminate\Support\Facades\File;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ActiveBusinessSelectTest extends TestCase
{
    /** Pages that manage businesses or list them in a table, so they show inactive ones on purpose. */
    private const SHOWS_INACTIVE = ['Dashboard.php', 'Businesses/Index.php', 'Businesses/Mybusiness.php', 'Hotel/Addhotel.php', 'Subscription/Index.php'];

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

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
        foreach ([Business::class, \App\Models\sales::class, \App\Models\sales_item::class, \App\Models\sales_payments::class, \App\Models\suplier::class] as $model) {
            Schema::create((new $model)->getTable(), function (Blueprint $table) use ($model) {
                $table->uuid('id')->primary();
                foreach (array_diff((new $model)->getFillable(), ['id']) as $column) {
                    $table->text($column)->nullable();
                }
                $table->softDeletes();
                $table->timestamps();
            });
        }

        $this->owner = User::factory()->create(['role' => 'owner']);
    }

    private function business(string $name, string $status, string $type = 'pos'): Business
    {
        return Business::create(['name' => $name, 'status' => $status, 'type' => $type, 'owner_id' => $this->owner->id]);
    }

    public function test_selects_leave_out_inactive_businesses_and_never_start_on_one(): void
    {
        $this->business('A closed shop', 'inactive');
        $open = $this->business('B open shop', 'active');
        $this->business('C second shop', 'active');

        Livewire::actingAs($this->owner)->test(Suppliers::class)
            ->assertSet('selectedBusiness', $open->id)
            ->assertSee('C second shop')->assertDontSee('A closed shop');
        Livewire::actingAs($this->owner)->test(Dashboard::class)
            ->assertSee('B open shop')->assertDontSee('A closed shop');
    }

    public function test_an_edit_form_still_offers_the_records_own_inactive_business(): void
    {
        $closed = $this->business('Closed', 'inactive');
        $this->business('Other closed', 'inactive');
        $this->business('Open', 'active');
        $names = fn (?string $keep) => $this->owner->assignedBusinesses()->activeOr($keep)->orderBy('name')->pluck('name')->all();

        $this->assertSame(['Open'], $names(null));
        $this->assertSame(['Closed', 'Open'], $names($closed->id));

        // Keeping a record's business never reaches into another owner's businesses
        $foreign = Business::create(['name' => 'Foreign', 'status' => 'active', 'owner_id' => User::factory()->create()->id]);
        $this->assertSame(['Open'], $names($foreign->id));
    }

    public function test_rental_setup_steps_skip_an_inactive_business(): void
    {
        $this->business('Closed flats', 'inactive', 'rental');

        $this->assertNull(RentalSetup::unfinishedFor($this->owner));
        Livewire::actingAs($this->owner)->test(RentalGuide::class)->assertOk()->assertDontSee('Closed flats');
    }

    /** Catches a new page that loads businesses for a select without limiting them to active ones. */
    public function test_every_owner_page_loads_only_active_businesses(): void
    {
        $unfiltered = [];

        foreach (File::allFiles(app_path('Livewire/Owner')) as $file) {
            if ($file->getExtension() !== 'php' || in_array($file->getRelativePathname(), self::SHOWS_INACTIVE, true)) {
                continue;
            }

            // Queries that end in get(), first() or pluck(name): lists and defaults. pluck('id') and exists() are access checks.
            preg_match_all("/(?:assignedBusinesses\(\)|Business::where\('owner_id', Auth::id\(\)\))((?:(?!assignedBusinesses|Business::).)*?)(->get\(|->first\(|->pluck\('name')/s", $file->getContents(), $queries, PREG_SET_ORDER);

            foreach ($queries as [, $conditions]) {
                $isAccessCheck = str_contains($conditions, "->pluck('id')") || str_contains($conditions, '->exists()');

                if (! $isAccessCheck && ! str_contains($conditions, '->active') && ! str_contains($conditions, "'status', 'active'")) {
                    $unfiltered[] = $file->getRelativePathname();
                }
            }
        }

        $this->assertSame([], $unfiltered, 'Add ->active() to the query, or list the page in SHOWS_INACTIVE.');
    }
}
