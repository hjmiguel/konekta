<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('konekta:price-snapshot')->dailyAt('02:00');

\Illuminate\Support\Facades\Schedule::command('konekta:complete-bookings')->daily()->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('konekta:expire-events')->dailyAt('00:05')->timezone('Africa/Luanda')->withoutOverlapping();
