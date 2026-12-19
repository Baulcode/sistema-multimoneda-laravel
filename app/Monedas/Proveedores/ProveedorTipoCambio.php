<?php

namespace App\Monedas\Proveedores;

use App\Monedas\ErrorProveedor;

interface ProveedorTipoCambio
{
    /**
     * Devuelve cuántas unidades de cada moneda equivalen a 1 unidad de $base.
     *
     * @throws ErrorProveedor
     */
    public function obtener(string $base): TiposCambio;

    /** Nombre que se muestra en el panel y en los registros. */
    public function nombre(): string;
}
