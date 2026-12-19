<?php

namespace App\Monedas\Proveedores;

use App\Monedas\ErrorProveedor;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Open Access API de ExchangeRate-API (https://www.exchangerate-api.com/docs/free).
 * Sin API key, con datos que se actualizan una vez al día.
 */
class OpenErApi implements ProveedorTipoCambio
{
    public function nombre(): string
    {
        return 'ExchangeRate-API (open access)';
    }

    public function obtener(string $base): TiposCambio
    {
        $base = strtoupper($base);
        $url = str_replace('{base}', $base, config('monedas.proveedor.url'));

        try {
            $respuesta = Http::acceptJson()
                ->timeout(config('monedas.proveedor.timeout'))
                ->retry(config('monedas.proveedor.reintentos'), 300, throw: false)
                ->get($url);
        } catch (ConnectionException $e) {
            throw new ErrorProveedor('No se pudo conectar con el proveedor de tipos de cambio: '.$e->getMessage(), previous: $e);
        }

        if ($respuesta->status() === 429) {
            throw new ErrorProveedor('El proveedor limitó las peticiones (HTTP 429). Vuelve a intentarlo más tarde.');
        }

        if (! $respuesta->successful() || $respuesta->json('result') !== 'success') {
            $detalle = $respuesta->json('error-type') ?? 'HTTP '.$respuesta->status();

            throw new ErrorProveedor("El proveedor devolvió un error ({$detalle}).");
        }

        if ($respuesta->json('base_code') !== $base) {
            throw new ErrorProveedor('El proveedor devolvió tasas para otra moneda base.');
        }

        $tasas = [];

        foreach ((array) $respuesta->json('rates') as $codigo => $valor) {
            if (is_numeric($valor) && $valor > 0) {
                // De float a string sin notación científica, para BigDecimal.
                $tasas[strtoupper($codigo)] = rtrim(rtrim(number_format((float) $valor, 10, '.', ''), '0'), '.');
            }
        }

        return new TiposCambio(
            base: $base,
            tasas: $tasas,
            actualizadoEn: CarbonImmutable::createFromTimestamp((int) $respuesta->json('time_last_update_unix', time())),
        );
    }
}
