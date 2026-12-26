<?php

namespace Tests\Feature\Owner;

use App\Livewire\Owner\Items\Units;
use App\Models\unit;
use App\Support\CommonUnits;
use Database\Seeders\UnitSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class UnitsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('units', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('symbol')->nullable();
            $table->boolean('allow_decimal')->default(false);
            $table->string('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function test_common_units_are_loaded_at_once_without_repeating_existing_ones(): void
    {
        unit::create(['name' => 'kg', 'symbol' => 'kg']);
        unit::create(['name' => 'PC']);

        Livewire::test(Units::class)
            ->call('openLoadModal')->assertSee('Litre')->assertDontSee('Kilogram')
            ->call('loadUnits')->assertSet('showLoadModal', false)->assertSee('units added.');

        $this->assertTrue(unit::where('name', 'Litre')->sole()->allow_decimal);
        $this->assertFalse(unit::where('name', 'Box')->sole()->allow_decimal);
        $this->assertSame(0, unit::whereIn('name', ['Kilogram', 'Piece'])->count());
        $this->assertSame([], CommonUnits::missing());
    }

    public function test_only_the_ticked_units_are_loaded(): void
    {
        Livewire::test(Units::class)->call('openLoadModal')
            ->set('unitsToLoad', [])->call('loadUnits')->assertHasErrors('unitsToLoad')
            ->set('unitsToLoad', ['Box', 'Made up'])->call('loadUnits');

        $this->assertSame(['Box'], unit::pluck('name')->all());
    }

    public function test_the_cards_filter_the_table_together_with_the_search(): void
    {
        unit::create(['name' => 'Litre', 'symbol' => 'L']);
        unit::create(['name' => 'Bottle', 'symbol' => 'btl', 'status' => 'inactive']);

        Livewire::test(Units::class)
            ->call('quickFilter', 'parts')->assertSee('Litre')->assertDontSee('Bottle')
            ->call('quickFilter', 'inactive')->assertSee('Bottle')->assertDontSee('Litre')
            ->set('search', 'l')->assertDontSee('Litre')
            ->set('search', 'zzz')->assertSee('No units match your search')
            ->call('clearFilters')->assertSee('Litre')->assertSee('Bottle');
    }

    public function test_the_seeder_can_be_run_again(): void
    {
        $this->seed(UnitSeeder::class);
        $count = unit::count();
        $this->seed(UnitSeeder::class);

        $this->assertGreaterThan(20, $count);
        $this->assertSame($count, unit::count());
    }
}
