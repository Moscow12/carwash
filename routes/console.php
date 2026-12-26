<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('subscriptions:expire')->daily();

// In the morning, so nobody gets a text at night
Schedule::command('subscriptions:notify-expired')->dailyAt('09:00')->timezone('Africa/Dar_es_Salaam')->withoutOverlapping();
Schedule::command('rental:sms-reminders')->dailyAt('09:00')->timezone('Africa/Dar_es_Salaam')->withoutOverlapping();
