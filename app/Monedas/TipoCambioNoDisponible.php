<?php

namespace App\Monedas;

use RuntimeException;

class TipoCambioNoDisponible extends RuntimeException
{
    public static function para(string $codigo): self
    {
        return new self("No hay un tipo de cambio registrado para {$codigo}.");
    }
}
