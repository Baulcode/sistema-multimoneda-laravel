<?php

namespace App\Http\Middleware;

use App\Models\Currency;
use App\Monedas\MonedaActual;
use App\Tienda\Carrito;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EstablecerMoneda
{
    public function __construct(private MonedaActual $monedaActual) {}

    public function handle(Request $request, Closure $next): Response
    {
        $monedas = Currency::active()->with('latestRate')->get();
        $codigo = $request->session()->get('moneda', config('monedas.por_defecto'));

        $moneda = $monedas->firstWhere('code', $codigo);

        // Sin tipo de cambio no se puede convertir: se vuelve a la moneda base.
        if (! $moneda || (! $moneda->is_base && ! $moneda->latestRate)) {
            $request->session()->forget('moneda');
            $moneda = $monedas->firstWhere('is_base', true) ?? Currency::base()->load('latestRate');
        }

        $this->monedaActual->establecer($moneda);

        View::share([
            'monedaActual' => $moneda,
            'monedasDisponibles' => $monedas->filter(fn ($m) => $m->is_base || $m->latestRate),
            'cantidadCarrito' => app(Carrito::class)->cantidad(),
        ]);

        return $next($request);
    }
}
