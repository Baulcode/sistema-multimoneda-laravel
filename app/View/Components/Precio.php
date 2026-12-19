<?php

namespace App\View\Components;

use App\Models\Currency;
use App\Monedas\Formateador;
use App\Monedas\MonedaActual;
use Brick\Money\Money;
use Illuminate\View\Component;

/**
 * <x-precio :monto="$producto->price" />
 * Recibe un importe en la moneda base y lo muestra en la moneda elegida.
 * Con mostrar-base añade debajo el importe original en la moneda base.
 */
class Precio extends Component
{
    public string $texto;

    public ?string $textoBase = null;

    public function __construct(
        MonedaActual $monedaActual,
        Formateador $formateador,
        public string|int $monto,
        bool $mostrarBase = false,
    ) {
        $this->texto = $monedaActual->precio($monto);

        if ($mostrarBase && ! $monedaActual->get()->is_base) {
            $base = Currency::base();
            $this->textoBase = $formateador->formatear(Money::of($monto, $base->toBrick()), $base);
        }
    }

    public function render(): string
    {
        return <<<'BLADE'
            <span {{ $attributes->merge(['class' => 'precio']) }}>{{ $texto }}</span>
            @if ($textoBase)
                <small class="text-secondary d-block">Precio base: {{ $textoBase }}</small>
            @endif
            BLADE;
    }
}
