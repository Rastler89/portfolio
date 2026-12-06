<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Precios de filamento desde la tienda de cada uno (servicio "scheduler").
Schedule::command('filaments:update-prices')->dailyAt('06:00')->withoutOverlapping();
