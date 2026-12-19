<?php

namespace App\Monedas;

use App\Models\Currency;
use Brick\Math\RoundingMode;
use Brick\Money\Money;

/**
 * Da formato a un importe según la configuración de su moneda:
 * S/ 1,234.50 · US$ 355.12 · $ 361.035
 *
 * No depende de la extensión intl, así que funciona en cualquier hosting.
 */
class Formateador
{
    public function formatear(Money $monto, Currency $moneda, bool $conCodigo = false): string
    {
        $importe = $monto->getAmount()->toScale($moneda->decimals, RoundingMode::HalfUp);
        $negativo = $importe->isNegative();
        [$entero, $decimales] = array_pad(explode('.', (string) $importe->abs()), 2, '');

        $numero = $this->agrupar($entero, $moneda->thousands_separator);

        if ($moneda->decimals > 0) {
            $numero .= $moneda->decimal_separator.$decimales;
        }

        $texto = ($negativo ? '-' : '').$moneda->symbol.' '.$numero;

        return $conCodigo ? $texto.' '.$moneda->code : $texto;
    }

    /** Formatea un importe guardado como texto o decimal (por ejemplo, el total de una orden). */
    public function importe(string|int $monto, Currency $moneda, bool $conCodigo = false): string
    {
        return $this->formatear(
            Money::of($monto, $moneda->toBrick(), roundingMode: RoundingMode::HalfUp),
            $moneda,
            $conCodigo,
        );
    }

    /** Muestra una tasa sin ceros sobrantes: 292.5327700000 → 292.53277 */
    public static function tasa(string|int|float $valor): string
    {
        $valor = (string) $valor;

        return str_contains($valor, '.') ? rtrim(rtrim($valor, '0'), '.') : $valor;
    }

    private function agrupar(string $entero, string $separador): string
    {
        return ltrim(strrev(implode($separador, str_split(strrev($entero), 3))), $separador);
    }
}
