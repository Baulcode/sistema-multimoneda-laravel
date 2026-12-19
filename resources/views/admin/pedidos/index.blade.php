@extends('layouts.app')
@section('title', 'Pedidos')
@section('content')
@inject('formato', 'App\Monedas\Formateador')
<h1 class="h3 mb-3">Pedidos</h1>
<div class="card shadow-sm">
    <table class="table table-hover mb-0">
        <thead class="table-light">
            <tr><th>Número</th><th>Cliente</th><th>Fecha</th><th class="text-center">Productos</th><th>Moneda</th><th class="text-end">Total</th><th class="text-end">Total {{ config('monedas.base') }}</th></tr>
        </thead>
        <tbody>
            @forelse ($pedidos as $pedido)
                <tr>
                    <td><a href="{{ route('pedidos.show', $pedido) }}">{{ $pedido->number }}</a></td>
                    <td>{{ $pedido->customer_name }}<br><small class="text-secondary">{{ $pedido->customer_email }}</small></td>
                    <td>{{ $pedido->created_at->format('d/m/Y H:i') }}</td>
                    <td class="text-center">{{ $pedido->items_count }}</td>
                    <td>{{ $pedido->currency }} <small class="text-secondary tasa">({{ \App\Monedas\Formateador::tasa($pedido->exchange_rate) }})</small></td>
                    <td class="text-end fw-semibold">{{ $pedido->currencyModel ? $formato->importe($pedido->total, $pedido->currencyModel) : $pedido->total }}</td>
                    <td class="text-end">{{ $pedido->total_base }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-secondary">Todavía no hay pedidos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $pedidos->links() }}</div>
@endsection
