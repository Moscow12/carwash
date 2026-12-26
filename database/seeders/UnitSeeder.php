<?php

namespace Database\Seeders;

use App\Support\CommonUnits;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    /** Safe to run again: units already registered are skipped. */
    public function run(): void
    {
        $added = CommonUnits::load();

        $this->command?->info("{$added} units added.");
    }
}
