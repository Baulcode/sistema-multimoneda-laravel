<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Monedas\Conversor;
use App\Monedas\MonedaActual;
use App\Tienda\Carrito;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function store(Request $request, Carrito $carrito, MonedaActual $monedaActual, Conversor $conversor): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
        ]);

        $moneda = $monedaActual->get();
        $lineas = $carrito->lineas($moneda);

        if ($lineas->isEmpty()) {
            return redirect()->route('carrito.index')->with('error', 'Tu carrito está vacío.');
        }

        $order = DB::transaction(function () use ($request, $datos, $moneda, $lineas, $carrito, $conversor) {
            // Se congela el tipo de cambio: la orden no cambia aunque mañana cambie la tasa.
            $order = Order::create([
                'number' => 'ORD-'.Str::upper(Str::random(10)),
                'user_id' => $request->user()?->id,
                'customer_name' => $datos['nombre'],
                'customer_email' => $datos['email'],
                'base_currency' => config('monedas.base'),
                'currency' => $moneda->code,
                'exchange_rate' => (string) $conversor->tasa($moneda),
                'exchange_rate_source' => $moneda->is_base ? 'base' : $moneda->latestRate->source,
                'total_base' => (string) $lineas->reduce(
                    fn (BigDecimal $suma, array $l) => $suma->plus(BigDecimal::of($l['unitario_base'])->multipliedBy($l['cantidad'])),
                    BigDecimal::zero(),
                ),
                'total' => (string) $carrito->total($lineas, $moneda)->getAmount(),
            ]);

            foreach ($lineas as $linea) {
                $order->items()->create([
                    'product_id' => $linea['producto']->id,
                    'name' => $linea['producto']->name,
                    'quantity' => $linea['cantidad'],
                    'unit_price_base' => $linea['unitario_base'],
                    'unit_price' => (string) $linea['unitario']->getAmount(),
                    'line_total' => (string) $linea['subtotal']->getAmount(),
                ]);
            }

            return $order;
        });

        $carrito->vaciar();
        $request->session()->push('mis_pedidos', $order->number);

        return redirect()->route('pedidos.show', $order)->with('success', 'Pedido registrado correctamente.');
    }
}
