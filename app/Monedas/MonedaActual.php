<?php

namespace App\Monedas;

use App\Models\Currency;
use Brick\Money\Money;

/**
 * Moneda elegida por el visitante en esta petición. La establece el
 * middleware EstablecerMoneda y la usan las vistas, el carrito y el checkout.
 */
class MonedaActual
{
    private ?Currency $moneda = null;

    public function __construct(
        private Conversor $conversor,
        private Formateador $formateador,
    ) {}

    public function establecer(Currency $moneda): void
    {
        $this->moneda = $moneda;
    }

    public function get(): Currency
    {
        return $this->moneda ??= Currency::base()->load('latestRate');
    }

    /** Convierte un importe de la moneda base a la moneda actual. */
    public function convertir(string|int $montoBase): Money
    {
        return $this->conversor->desdeBase($montoBase, $this->get());
    }

    /** Convierte y da formato en un solo paso: lo que usan las vistas. */
    public function precio(string|int $montoBase): string
    {
        return $this->formateador->formatear($this->convertir($montoBase), $this->get());
    }
}
