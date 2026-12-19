<?php

namespace App\Providers;

use App\Models\User;
use App\Monedas\MonedaActual;
use App\Monedas\Proveedores\OpenErApi;
use App\Monedas\Proveedores\ProveedorTipoCambio;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Cambia aquí el proveedor si prefieres otra API de tipos de cambio.
        $this->app->bind(ProveedorTipoCambio::class, OpenErApi::class);

        // Una sola moneda actual por petición.
        $this->app->scoped(MonedaActual::class);
    }

    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->is_admin);
    }
}
