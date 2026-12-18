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
