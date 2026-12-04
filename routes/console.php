<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Rota las claves RSA de cifrado de password. El slot dura 2h
// (AuthService::currentSlot() = floor(time()/7200)). Corre cada 5 minutos y no
// una vez por hora: es idempotente, y con una sola oportunidad por hora un
// scheduler lento que se saltaba minutos dejó el login sin claves en producción.
// Fijo a UTC explícitamente: el cálculo de slot es epoch/UTC puro,
// independiente de APP_TIMEZONE.
Schedule::command('auth:rotate-keys')->everyFiveMinutes()->timezone('UTC');
