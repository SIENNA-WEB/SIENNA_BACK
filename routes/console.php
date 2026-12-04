<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Services\ReservationService;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('reservations:expire', function () {

    $released = app(ReservationService::class)->releaseExpired();

    $this->info("Reservas liberadas: {$released}");

})->purpose('Liberar reservas de inventario expiradas');

Schedule::command('reservations:expire')->everyMinute()->withoutOverlapping();

Schedule::command('shopify:process-webhooks')->everyMinute()->withoutOverlapping();
