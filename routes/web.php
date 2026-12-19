<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MonedaController;
use App\Http\Controllers\PedidoController;
use Illuminate\Support\Facades\Route;

// Tienda
Route::get('/', [CatalogoController::class, 'index'])->name('catalogo.index');
Route::get('/productos/{producto}', [CatalogoController::class, 'show'])->name('catalogo.show');
Route::post('/moneda', [MonedaController::class, 'cambiar'])->name('moneda.cambiar');

Route::get('/carrito', [CarritoController::class, 'index'])->name('carrito.index');
Route::post('/carrito/{producto}', [CarritoController::class, 'agregar'])->name('carrito.agregar');
Route::patch('/carrito/{producto}', [CarritoController::class, 'actualizar'])->name('carrito.actualizar');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/pedidos/{order}', [PedidoController::class, 'show'])->name('pedidos.show');

// Acceso
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Panel de administración
Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:admin'])->group(function () {
    Route::get('/monedas', [Admin\MonedaController::class, 'index'])->name('monedas.index');
    Route::post('/monedas/actualizar', [Admin\MonedaController::class, 'actualizar'])->name('monedas.actualizar');
    Route::get('/monedas/{currency:code}/editar', [Admin\MonedaController::class, 'edit'])->name('monedas.edit');
    Route::put('/monedas/{currency:code}', [Admin\MonedaController::class, 'update'])->name('monedas.update');
    Route::get('/monedas/{currency:code}/historial', [Admin\MonedaController::class, 'historial'])->name('monedas.historial');
    Route::get('/pedidos', [Admin\PedidoController::class, 'index'])->name('pedidos.index');
});
