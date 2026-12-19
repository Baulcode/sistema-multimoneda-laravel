<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Moneda base
    |--------------------------------------------------------------------------
    |
    | Moneda en la que se guardan los precios de los productos. Todos los tipos
    | de cambio se expresan como «1 unidad de la moneda base = X unidades de la
    | otra moneda». Debe existir en la tabla currencies con is_base = true.
    |
    */

    'base' => env('MONEDA_BASE', 'PEN'),

    // Moneda que ve un visitante que todavía no eligió ninguna.
    'por_defecto' => env('MONEDA_POR_DEFECTO', 'PEN'),

    /*
    |--------------------------------------------------------------------------
    | Proveedor de tipos de cambio
    |--------------------------------------------------------------------------
    |
    | Open Access API de ExchangeRate-API: gratis, sin API key y actualizada una
    | vez al día. Exige mostrar un enlace de atribución en las páginas que usan
    | sus tipos de cambio (ver el pie de resources/views/layouts/app.blade.php).
    |
    */

    'proveedor' => [
        'url' => env('TIPO_CAMBIO_URL', 'https://open.er-api.com/v6/latest/{base}'),
        'timeout' => (int) env('TIPO_CAMBIO_TIMEOUT', 10),
        'reintentos' => (int) env('TIPO_CAMBIO_REINTENTOS', 2),
    ],

    // Se rechaza una actualización automática si el tipo de cambio varía más
    // que este porcentaje respecto al anterior (protege de datos erróneos).
    'variacion_maxima' => (float) env('TIPO_CAMBIO_VARIACION_MAXIMA', 15),

    // A partir de cuántas horas un tipo de cambio se considera desactualizado.
    'horas_validez' => (int) env('TIPO_CAMBIO_HORAS_VALIDEZ', 48),

    // Hora y zona horaria de la actualización programada (routes/console.php).
    'hora_actualizacion' => env('TIPO_CAMBIO_HORA', '06:00'),
    'zona_horaria' => env('TIPO_CAMBIO_ZONA', 'America/Lima'),

];
