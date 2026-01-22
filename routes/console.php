<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Built-in inspiration command - sometimes we all need a motivational quote
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Automatic Order Synchronization Scheduler
 * 
 * This scheduler runs the orders:fetch command every 15 minutes to automatically
 * sync orders from all active integrations (Trendyol and any other connected marketplaces).
 * 
 * Just like managing a real store, orders are automatically updated every 15 minutes,
 * keeping your database in sync with marketplace changes without manual intervention.
 * 
 * To enable this scheduler, you need to add ONE cron entry to your server:
 * * * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
 * 
 * Or on Windows Task Scheduler, create a task that runs every minute:
 * php artisan schedule:run
 */
Schedule::command('orders:fetch')
    ->everyFifteenMinutes()
    ->withoutOverlapping() // Prevent concurrent runs if previous sync is still running
    ->runInBackground()    // Don't block other scheduled tasks
    ->onSuccess(function () {
        \Illuminate\Support\Facades\Log::info('Automatic order sync completed successfully.');
    })
    ->onFailure(function () {
        \Illuminate\Support\Facades\Log::error('Automatic order sync failed.');
    });
