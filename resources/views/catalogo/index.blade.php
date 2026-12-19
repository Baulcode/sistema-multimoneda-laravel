@extends('layouts.app')
@section('title', 'Productos')
@section('content')
<div class="mb-3">
    <h1 class="h3 mb-0">Productos</h1>
    <p class="text-secondary mb-0">Elige la moneda arriba: los precios se convierten al instante.</p>
</div>

@include('partials.aviso-moneda')

<div class="row g-4">
    @foreach ($productos as $producto)
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex flex-column">
                    <i class="bi bi-{{ $producto->icon }} producto-icono mb-2"></i>
                    <h2 class="h6"><a href="{{ route('catalogo.show', $producto) }}" class="stretched-link text-decoration-none text-dark">{{ $producto->name }}</a></h2>
                    <p class="small text-secondary flex-grow-1">{{ Str::limit($producto->description, 80) }}</p>
                    <x-precio :monto="$producto->price" />
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
