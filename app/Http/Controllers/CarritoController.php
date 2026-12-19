<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Monedas\MonedaActual;
use App\Tienda\Carrito;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarritoController extends Controller
{
    public function index(Carrito $carrito, MonedaActual $monedaActual): View
    {
        $moneda = $monedaActual->get();
        $lineas = $carrito->lineas($moneda);

        return view('carrito.index', [
            'lineas' => $lineas,
            'total' => $carrito->total($lineas, $moneda),
            'moneda' => $moneda,
        ]);
    }

    public function agregar(Request $request, Product $producto, Carrito $carrito): RedirectResponse
    {
        abort_unless($producto->active, 404);
        $datos = $request->validate(['cantidad' => ['nullable', 'integer', 'min:1', 'max:99']]);
        $cantidad = (int) ($datos['cantidad'] ?? 1);

        $carrito->agregar($producto, $cantidad);

        return back()->with('success', "«{$producto->name}» se añadió al carrito.");
    }

    public function actualizar(Request $request, Product $producto, Carrito $carrito): RedirectResponse
    {
        $datos = $request->validate(['cantidad' => ['required', 'integer', 'min:0', 'max:99']]);

        $carrito->actualizar($producto, (int) $datos['cantidad']);

        return redirect()->route('carrito.index');
    }
}
