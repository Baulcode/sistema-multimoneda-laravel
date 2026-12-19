<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Tienda') · Sistema multimoneda en Laravel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fa; }
        .navbar-brand span { color: #0d9488; }
        .producto-icono { font-size: 2.8rem; color: #0d9488; }
        .precio { font-weight: 700; font-size: 1.15rem; color: #0f172a; }
        .selector-moneda .btn.active { background: #0d9488; border-color: #0d9488; color: #fff; }
        .table td, .table th { vertical-align: middle; }
        .tasa { font-family: Consolas, monospace; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('catalogo.index') }}"><i class="bi bi-currency-exchange"></i> Tienda <span>Multimoneda</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index') }}">Productos</a></li>
                @can('admin')
                    <li class="nav-item"><a class="nav-link" href="{{ route('admin.monedas.index') }}"><i class="bi bi-sliders"></i> Monedas</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('admin.pedidos.index') }}">Pedidos</a></li>
                @endcan
            </ul>

            <form method="POST" action="{{ route('moneda.cambiar') }}" class="selector-moneda btn-group me-3" role="group" aria-label="Moneda">
                @csrf
                @foreach ($monedasDisponibles as $opcion)
                    <button type="submit" name="moneda" value="{{ $opcion->code }}"
                            class="btn btn-sm btn-outline-secondary {{ $opcion->code === $monedaActual->code ? 'active' : '' }}"
                            title="{{ $opcion->name }}">{{ $opcion->code }}</button>
                @endforeach
            </form>

            <a href="{{ route('carrito.index') }}" class="btn btn-sm btn-outline-dark me-3">
                <i class="bi bi-cart3"></i> Carrito <span class="badge text-bg-dark">{{ $cantidadCarrito }}</span>
            </a>

            @auth
                <span class="me-2 text-secondary small"><i class="bi bi-person-circle"></i> {{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-secondary">Salir</button></form>
            @else
                <a class="btn btn-sm btn-outline-primary" href="{{ route('login') }}">Admin</a>
            @endauth
        </div>
    </div>
</nav>

<main class="container pb-5">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="text-center text-secondary small pb-4">
    Proyecto de ejemplo · Sistema multimoneda en Laravel ·
    <a href="https://www.exchangerate-api.com" class="link-secondary">Rates By Exchange Rate API</a>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
