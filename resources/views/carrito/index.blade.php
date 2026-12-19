@extends('layouts.app')
@section('title', 'Carrito')
@section('content')
@inject('formato', 'App\Monedas\Formateador')
<h1 class="h3 mb-3">Carrito</h1>

@if ($lineas->isEmpty())
    <div class="alert alert-secondary">Tu carrito está vacío. <a href="{{ route('catalogo.index') }}">Ver productos</a></div>
@else
    @include('partials.aviso-moneda')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <table class="table mb-0">
                    <thead class="table-light">
                        <tr><th>Producto</th><th class="text-end">Precio</th><th style="width:150px">Cantidad</th><th class="text-end">Subtotal</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($lineas as $linea)
                            <tr>
                                <td><i class="bi bi-{{ $linea['producto']->icon }} text-primary"></i> {{ $linea['producto']->name }}</td>
                                <td class="text-end">{{ $formato->formatear($linea['unitario'], $moneda) }}</td>
                                <td>
                                    <form method="POST" action="{{ route('carrito.actualizar', $linea['producto']) }}" class="d-flex gap-1">
                                        @csrf @method('PATCH')
                                        <input type="number" name="cantidad" value="{{ $linea['cantidad'] }}" min="0" max="99" class="form-control form-control-sm" aria-label="Cantidad">
                                        <button class="btn btn-sm btn-outline-secondary" title="Actualizar"><i class="bi bi-arrow-repeat"></i></button>
                                    </form>
                                </td>
                                <td class="text-end fw-semibold">{{ $formato->formatear($linea['subtotal'], $moneda) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="3" class="text-end">Total</th><th class="text-end fs-5">{{ $formato->formatear($total, $moneda, true) }}</th></tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h5">Confirmar pedido</h2>
                    <form method="POST" action="{{ route('checkout.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small" for="nombre">Nombre</label>
                            <input class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre" value="{{ old('nombre', auth()->user()?->name) }}" required>
                            @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label small" for="email">Email</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary w-100">Confirmar en {{ $moneda->code }}</button>
                    </form>
                    <p class="small text-secondary mt-2 mb-0">Al confirmar se guarda el tipo de cambio actual: el importe del pedido no cambiará aunque la tasa cambie después.</p>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
