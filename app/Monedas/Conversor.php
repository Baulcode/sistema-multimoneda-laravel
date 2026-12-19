<?php

namespace App\Monedas;

use App\Models\Currency;
use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;
use Brick\Money\Money;

/**
 * Convierte importes entre monedas usando el último tipo de cambio guardado.
 *
 * Todas las tasas se expresan desde la moneda base: 1 PEN = rate USD.
 * Los cálculos se hacen con BigDecimal (sin floats) y solo se redondea una
 * vez, al final, a los decimales de la moneda de destino.
 */
class Conversor
{
    /** Decimales de los cálculos intermedios. */
    private const ESCALA = 20;

    /** Unidades de $moneda que equivalen a 1 unidad de la moneda base. */
    public function tasa(Currency $moneda): BigDecimal
    {
        if ($moneda->is_base) {
            return BigDecimal::one();
        }

        $rate = $moneda->latestRate;

        if (! $rate) {
            throw TipoCambioNoDisponible::para($moneda->code);
        }

        return BigDecimal::of($rate->rate);
    }

    /** Convierte un importe expresado en la moneda base (por ejemplo, el precio de un producto). */
    public function desdeBase(BigNumber|int|string $montoBase, Currency $destino): Money
    {
        $monto = BigDecimal::of($montoBase)->multipliedBy($this->tasa($destino));

        return Money::of($monto, $destino->toBrick(), roundingMode: RoundingMode::HalfUp);
    }

    /** Convierte entre dos monedas cualesquiera pasando por la moneda base. */
    public function convertir(Money $monto, Currency $origen, Currency $destino): Money
    {
        $enBase = $monto->getAmount()->dividedBy($this->tasa($origen), self::ESCALA, RoundingMode::HalfUp);

        return Money::of(
            $enBase->multipliedBy($this->tasa($destino)),
            $destino->toBrick(),
            roundingMode: RoundingMode::HalfUp,
        );
    }

    /** Invierte una tasa: si 1 PEN = 0.2879 USD, entonces 1 USD = 3.4737 PEN. */
    public function invertir(BigNumber|int|string $tasa, int $decimales = 6): BigDecimal
    {
        return BigDecimal::one()->dividedBy($tasa, $decimales, RoundingMode::HalfUp);
    }
}
