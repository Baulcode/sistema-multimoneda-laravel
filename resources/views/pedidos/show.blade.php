@extends('layouts.app')
@section('title', 'Pedido '.$order->number)
@section('content')
@inject('formato', 'App\Monedas\Formateador')
@php($base = \App\Models\Currency::where('code', $order->base_currency)->first())
<h1 class="h3">Pedido {{ $order->number }}</h1>
<p class="text-secondary">{{ $order->customer_name }} · {{ $order->customer_email }} · {{ $order->created_at->format('d/m/Y H:i') }}</p>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <table class="table mb-0">
                <thead class="table-light">
                    <tr><th>Producto</th><th class="text-center">Cant.</th><th class="text-end">Precio</th><th class="text-end">Subtotal</th></tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->name }}</td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-end">{{ $formato->importe($item->unit_price, $moneda) }}</td>
                            <td class="text-end">{{ $formato->importe($item->line_total, $moneda) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><th colspan="3" class="text-end">Total del pedido</th><th class="text-end fs-5">{{ $formato->formatear($total, $moneda, true) }}</th></tr>
                </tfoot>
            </table>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body small">
                <h2 class="h6">Tipo de cambio congelado</h2>
                <dl class="row mb-0">
                    <dt class="col-5">Moneda</dt><dd class="col-7">{{ $order->currency }}</dd>
                    <dt class="col-5">Tasa aplicada</dt><dd class="col-7 tasa">1 {{ $order->base_currency }} = {{ \App\Monedas\Formateador::tasa($order->exchange_rate) }} {{ $order->currency }}</dd>
                    <dt class="col-5">Origen</dt><dd class="col-7">{{ $order->exchange_rate_source }}</dd>
                    <dt class="col-5">Total en {{ $order->base_currency }}</dt><dd class="col-7">{{ $base ? $formato->importe($order->total_base, $base) : $order->total_base }}</dd>
                </dl>
                @if ($hoy && ! $hoy->isEqualTo($total))
                    <div class="alert alert-info mt-3 mb-0">
                        Con el tipo de cambio de hoy este pedido costaría <strong>{{ $formato->formatear($hoy, $moneda) }}</strong>,
                        pero se mantiene el importe del día de la compra.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
