<?php

use Illuminate\Support\Facades\Schedule;

// Actualiza los tipos de cambio una vez al día. En el servidor necesitas el cron:
// * * * * * cd /ruta-del-proyecto && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('monedas:actualizar')
    ->dailyAt(config('monedas.hora_actualizacion'))
    ->timezone(config('monedas.zona_horaria'))
    ->withoutOverlapping();
