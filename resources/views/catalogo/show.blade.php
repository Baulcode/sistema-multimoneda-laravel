@extends('layouts.app')
@section('title', $producto->name)
@section('content')
<a href="{{ route('catalogo.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Volver a productos</a>
<div class="card shadow-sm mt-3">
    <div class="card-body p-4 row g-4 align-items-center">
        <div class="col-md-2 text-center"><i class="bi bi-{{ $producto->icon }} producto-icono" style="font-size:5rem"></i></div>
        <div class="col-md-6">
            <h1 class="h3">{{ $producto->name }}</h1>
            <p class="text-secondary mb-0">{{ $producto->description }}</p>
        </div>
        <div class="col-md-4">
            <div class="fs-3"><x-precio :monto="$producto->price" mostrar-base /></div>
            <form method="POST" action="{{ route('carrito.agregar', $producto) }}" class="d-flex gap-2 mt-3">
                @csrf
                <input type="number" name="cantidad" value="1" min="1" max="99" class="form-control" style="max-width:90px" aria-label="Cantidad">
                <button class="btn btn-primary"><i class="bi bi-cart-plus"></i> Añadir al carrito</button>
            </form>
        </div>
    </div>
</div>
<div class="mt-3">@include('partials.aviso-moneda')</div>
@endsection
