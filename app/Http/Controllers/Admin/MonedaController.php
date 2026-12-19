<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Monedas\ActualizadorTiposCambio;
use App\Monedas\Conversor;
use App\Monedas\ErrorProveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MonedaController extends Controller
{
    public function index(Conversor $conversor): View
    {
        return view('admin.monedas.index', [
            'monedas' => Currency::with('latestRate.user')->orderBy('position')->get(),
            'conversor' => $conversor,
            'base' => Currency::base(),
        ]);
    }

    public function edit(Currency $currency, Conversor $conversor): View
    {
        $currency->load('latestRate');

        return view('admin.monedas.edit', [
            'moneda' => $currency,
            'base' => Currency::base(),
            'conversor' => $conversor,
        ]);
    }

    public function update(Request $request, Currency $currency, ActualizadorTiposCambio $actualizador): RedirectResponse
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'symbol' => ['required', 'string', 'max:10'],
            'decimals' => ['required', 'integer', 'between:0,4'],
            'decimal_separator' => ['required', 'string', 'size:1'],
            'thousands_separator' => ['required', 'string', 'size:1', 'different:decimal_separator'],
            'active' => ['boolean'],
            'auto_update' => ['boolean'],
            'tasa' => ['nullable', 'numeric', 'gt:0', 'max:99999999'],
            'direccion' => ['required_with:tasa', Rule::in([ActualizadorTiposCambio::BASE_A_MONEDA, ActualizadorTiposCambio::MONEDA_A_BASE])],
        ]);

        $currency->fill([
            'name' => $datos['name'],
            'symbol' => $datos['symbol'],
            'decimals' => $datos['decimals'],
            'decimal_separator' => $datos['decimal_separator'],
            'thousands_separator' => $datos['thousands_separator'],
            // La moneda base siempre está activa y no tiene tipo de cambio.
            'active' => $currency->is_base || $request->boolean('active'),
            'auto_update' => ! $currency->is_base && $request->boolean('auto_update'),
        ])->save();

        if (! $currency->is_base && filled($datos['tasa'] ?? null)) {
            $actualizador->guardarManual($currency, (string) $datos['tasa'], $datos['direccion'], $request->user());
        }

        return redirect()->route('admin.monedas.index')->with('success', "Moneda {$currency->code} guardada.");
    }

    public function historial(Currency $currency, Conversor $conversor): View
    {
        return view('admin.monedas.historial', [
            'moneda' => $currency,
            'base' => Currency::base(),
            'tasas' => $currency->rates()->with('user')->latest('fetched_at')->latest('id')->paginate(20),
            'conversor' => $conversor,
        ]);
    }

    public function actualizar(ActualizadorTiposCambio $actualizador): RedirectResponse
    {
        try {
            $resultado = $actualizador->actualizar();
        } catch (ErrorProveedor $e) {
            return back()->with('error', $e->getMessage().' Se mantienen los últimos tipos de cambio.');
        }

        return back()->with('resultado', $resultado);
    }
}
