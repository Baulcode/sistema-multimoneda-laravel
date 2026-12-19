<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MonedaController extends Controller
{
    public function cambiar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'moneda' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')->where('active', true)],
        ]);

        $request->session()->put('moneda', strtoupper($datos['moneda']));

        return back();
    }
}
