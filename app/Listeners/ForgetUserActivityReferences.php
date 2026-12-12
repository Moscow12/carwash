<?php

namespace App\Listeners;

use App\Support\UserActivity;
use Illuminate\Database\Events\MigrationsEnded;

/**
 * Migrations can add or drop foreign keys to users, so re-read them on the next check.
 */
class ForgetUserActivityReferences
{
    public function handle(MigrationsEnded $event): void
    {
        UserActivity::forgetCachedReferences();
    }
}
