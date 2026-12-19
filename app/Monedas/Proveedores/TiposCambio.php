<?php

namespace App\Monedas\Proveedores;

use Carbon\CarbonImmutable;

/** Respuesta normalizada de un proveedor: tasas desde la moneda base, como strings. */
final readonly class TiposCambio
{
    /** @param array<string, string> $tasas */
    public function __construct(
        public string $base,
        public array $tasas,
        public CarbonImmutable $actualizadoEn,
    ) {}

    public function tasa(string $codigo): ?string
    {
        return $this->tasas[strtoupper($codigo)] ?? null;
    }
}
