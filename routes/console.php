<?php

declare(strict_types=1);
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('marketplace:sync')
    ->everyThirtyMinutes()
    ->withoutOverlapping();

Schedule::command('alerts:generate')
    ->dailyAt('06:00')
    ->withoutOverlapping();

Schedule::command('monitoring:prune')->dailyAt('03:30');
