<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Store: cancel unpaid online orders whose payment window has passed and release held stock.
Artisan::command('store:expire-unpaid-orders', function (\App\Services\Store\StoreOrderService $orders) {
    $count = $orders->expireOverdueOrders();
    $this->info("Expired {$count} unpaid store order(s).");
})->purpose('Cancel unpaid online store orders past their payment window');

// Run in-process (Schedule::call), not as a separate artisan process: Hostinger PHP has no proc_open,
// which Schedule::command needs.
\Illuminate\Support\Facades\Schedule::call(fn (\App\Services\Store\StoreOrderService $orders) => $orders->expireOverdueOrders())
    ->name('store:expire-unpaid-orders')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// Astrology: save AstroLogics daily horoscopes for today and the next days into daily_horoscopes.
// Only missing readings are added; anything written in the admin panel is left as it is.
Artisan::command('astrology:import-horoscopes {--days= : How many days from today (1 to 14)}', function (\App\Services\Astrology\AstrologicsHoroscopeImporter $importer) {
    if (! $importer::configured()) {
        $this->warn('ASTROLOGICS_API_KEY is not set, so nothing was imported.');

        return;
    }

    $days = $this->option('days');
    $added = $importer->importUpcoming($days !== null ? (int) $days : null);
    $this->info("Added {$added} horoscope reading(s).");
})->purpose('Import daily horoscopes from the AstroLogics API');

// Just after midnight India time, with a morning retry in case the API was down. A complete date costs no call.
foreach (['00:10', '06:10'] as $time) {
    \Illuminate\Support\Facades\Schedule::call(fn (\App\Services\Astrology\AstrologicsHoroscopeImporter $importer) => $importer->importUpcoming())
        ->name('astrology:import-horoscopes ' . $time)
        ->dailyAt($time)
        ->timezone(\App\Services\Astrology\AstrologyPageContent::TIMEZONE)
        ->withoutOverlapping();
}

// Google Meet: make the links that could not be made when the booking was paid, and email them.
\Illuminate\Support\Facades\Schedule::call(fn (\App\Services\Meetings\MeetingLinkSender $links) => $links->run())
    ->name('meetings:send-links')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);
