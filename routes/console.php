<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Retensi PII & log audit sesuai ISO 27001 A.8.10.
Schedule::command('starbas:purge-data')->weeklyOn(0, '02:00')->withoutOverlapping();
