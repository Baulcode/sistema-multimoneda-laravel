<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\Order;
use App\Monedas\Conversor;
use Brick\Money\Money;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PedidoController extends Controller
{
    public function show(Request $request, Order $order, Conversor $conversor): View
    {
        // Solo lo ve quien lo creó en esta sesión, su usuario o un administrador.
        $permitido = in_array($order->number, $request->session()->get('mis_pedidos', []), true)
            || ($request->user() && ($request->user()->id === $order->user_id || $request->user()->is_admin));

        abort_unless($permitido, 404);

        $order->load('items');
        $moneda = Currency::with('latestRate')->where('code', $order->currency)->firstOrFail();

        // Comparación didáctica: cuánto costaría hoy el mismo pedido con la tasa actual.
        $hoy = null;
        if (! $moneda->is_base && $moneda->latestRate) {
            $hoy = $conversor->desdeBase($order->total_base, $moneda);
        }

        return view('pedidos.show', [
            'order' => $order,
            'moneda' => $moneda,
            'total' => Money::of($order->total, $moneda->toBrick()),
            'hoy' => $hoy,
        ]);
    }
}
