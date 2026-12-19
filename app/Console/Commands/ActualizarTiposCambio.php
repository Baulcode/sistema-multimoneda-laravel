<?php

namespace App\Console\Commands;

use App\Monedas\ActualizadorTiposCambio;
use App\Monedas\ErrorProveedor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('monedas:actualizar {--forzar : Guarda la tasa aunque varíe más de lo permitido}')]
#[Description('Descarga los tipos de cambio del día y los guarda en el historial')]
class ActualizarTiposCambio extends Command
{
    public function handle(ActualizadorTiposCambio $actualizador): int
    {
        $this->info('Consultando '.$actualizador->proveedor()->nombre().'…');

        try {
            $resultado = $actualizador->actualizar((bool) $this->option('forzar'));
        } catch (ErrorProveedor $e) {
            $this->error($e->getMessage());
            $this->line('Se mantienen los últimos tipos de cambio guardados.');

            return self::FAILURE;
        }

        $this->table(
            ['Moneda', 'Anterior', 'Nueva', 'Estado', 'Detalle'],
            array_map(fn ($fila) => [
                $fila['moneda'], $fila['anterior'] ?? '—', $fila['nueva'] ?? '—', $fila['estado'], $fila['mensaje'],
            ], $resultado),
        );

        $errores = collect($resultado)->whereIn('estado', ['error', 'rechazada'])->count();

        return $errores > 0 ? self::FAILURE : self::SUCCESS;
    }
}
