<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automatically pull Airbnb, Booking.com, and Vrbo iCal feeds every 15 minutes
Schedule::command('pms:sync-calendars')->everyFifteenMinutes()->withoutOverlapping();
