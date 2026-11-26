<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('classes:send-reminders')
    ->everyFiveMinutes()
    ->withoutOverlapping(4);

Schedule::command('nmf:materialize-course-schedules')
    ->daily()
    ->withoutOverlapping(30);

Schedule::command('meet:rotate-after-class')
    ->everyFiveMinutes()
    ->withoutOverlapping(4);

Schedule::command('nmf:prune-rejected-applications')
    ->hourly()
    ->withoutOverlapping(30);

Schedule::command('nmf:mark-missed-attendance')
    ->everyFiveMinutes()
    ->withoutOverlapping(4);
