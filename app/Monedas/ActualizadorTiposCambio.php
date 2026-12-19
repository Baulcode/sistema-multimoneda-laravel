<?php

namespace App\Monedas;

use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\User;
use App\Monedas\Proveedores\ProveedorTipoCambio;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class ActualizadorTiposCambio
{
    public const BASE_A_MONEDA = 'base_a_moneda';   // 1 PEN = X USD

    public const MONEDA_A_BASE = 'moneda_a_base';   // 1 USD = X PEN

    public function __construct(
        private ProveedorTipoCambio $proveedor,
        private Conversor $conversor,
    ) {}

    /**
     * Descarga las tasas y guarda una fila nueva por moneda con actualización automática.
     *
     * @return list<array{moneda: string, anterior: ?string, nueva: ?string, estado: string, mensaje: string}>
     *
     * @throws ErrorProveedor
     */
    public function actualizar(bool $forzar = false): array
    {
        $base = Currency::base();
        $datos = $this->proveedor->obtener($base->code);
        $resultado = [];

        $monedas = Currency::where('is_base', false)->where('active', true)
            ->with('latestRate')->orderBy('position')->get();

        foreach ($monedas as $moneda) {
            $anterior = $moneda->latestRate?->rate;
            $fila = ['moneda' => $moneda->code, 'anterior' => $anterior, 'nueva' => null];

            if (! $moneda->auto_update) {
                $resultado[] = $fila + ['estado' => 'omitida', 'mensaje' => 'Usa tipo de cambio manual.'];

                continue;
            }

            $nueva = $datos->tasa($moneda->code);

            if ($nueva === null) {
                $resultado[] = $fila + ['estado' => 'error', 'mensaje' => 'El proveedor no informa esta moneda.'];

                continue;
            }

            $fila['nueva'] = $nueva;
            $variacion = $anterior ? $this->variacion($anterior, $nueva) : 0.0;

            if (! $forzar && $variacion > config('monedas.variacion_maxima')) {
                Log::warning('Tipo de cambio rechazado por variación excesiva', $fila + ['variacion' => $variacion]);
                $resultado[] = $fila + [
                    'estado' => 'rechazada',
                    'mensaje' => sprintf('Varía un %.2f %% (máximo %s %%). Revísala o usa --forzar.', $variacion, config('monedas.variacion_maxima')),
                ];

                continue;
            }

            $moneda->rates()->create([
                'rate' => $nueva,
                'source' => ExchangeRate::API,
                'fetched_at' => now(),
            ]);

            $resultado[] = $fila + ['estado' => 'actualizada', 'mensaje' => sprintf('Variación: %.2f %%', $variacion)];
        }

        return $resultado;
    }

    /**
     * Guarda un tipo de cambio escrito a mano en el panel. Acepta las dos
     * direcciones, porque «1 USD = 3.47 PEN» es más natural que «1 PEN = 0.2882 USD».
     */
    public function guardarManual(Currency $moneda, string $valor, string $direccion, ?User $usuario = null): ExchangeRate
    {
        if ($moneda->is_base) {
            throw new InvalidArgumentException('La moneda base no tiene tipo de cambio.');
        }

        $valor = BigDecimal::of($valor);

        if (! $valor->isPositive()) {
            throw new InvalidArgumentException('El tipo de cambio debe ser mayor que cero.');
        }

        $tasa = $direccion === self::MONEDA_A_BASE
            ? $this->conversor->invertir($valor, 10)
            : $valor->toScale(10, RoundingMode::HalfUp);

        return $moneda->rates()->create([
            'rate' => (string) $tasa,
            'source' => ExchangeRate::MANUAL,
            'user_id' => $usuario?->id,
            'fetched_at' => now(),
        ]);
    }

    public function proveedor(): ProveedorTipoCambio
    {
        return $this->proveedor;
    }

    private function variacion(string $anterior, string $nueva): float
    {
        $anterior = BigDecimal::of($anterior);

        return $anterior->isZero() ? 0.0 : BigDecimal::of($nueva)->minus($anterior)->abs()
            ->dividedBy($anterior, 6, RoundingMode::HalfUp)->multipliedBy(100)->toFloat();
    }
}
