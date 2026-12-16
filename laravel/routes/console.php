<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('property-images:prune-pending')->daily();

// پشتیبان روزانه: بیرون ریشهٔ وب، هفت نسخهٔ آخر.
Schedule::command('backup:run --keep=7')->dailyAt('03:30');
