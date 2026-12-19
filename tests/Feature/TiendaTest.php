<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\Order;
use App\Models\Product;
use App\Monedas\ActualizadorTiposCambio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TiendaTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $nombre): Product
    {
        return Product::where('name', $nombre)->firstOrFail();
    }

    public function test_el_catalogo_muestra_los_precios_en_soles_por_defecto(): void
    {
        $this->get('/')->assertOk()->assertSee('S/ 149.90')->assertSee('S/ 1,250.00');
    }

    public function test_cambiar_de_moneda_convierte_los_precios(): void
    {
        $this->post('/moneda', ['moneda' => 'CLP'])->assertRedirect();

        $this->get('/')->assertOk()
            ->assertSee('$ 43.851')
            ->assertSee('$ 365.666')
            ->assertSee('1 PEN = 292.53277 CLP');

        $this->post('/moneda', ['moneda' => 'USD']);
        $this->get('/')->assertSee('US$ 43.15')->assertSee('US$ 359.84');
    }

    public function test_el_detalle_muestra_tambien_el_precio_base(): void
    {
        $this->withSession(['moneda' => 'USD'])
            ->get(route('catalogo.show', $this->producto('Curso de Laravel 13 desde cero')))
            ->assertOk()->assertSee('US$ 43.15')->assertSee('Precio base: S/ 149.90');
    }

    public function test_no_acepta_monedas_inexistentes_o_inactivas(): void
    {
        $this->post('/moneda', ['moneda' => 'EUR'])->assertSessionHasErrors('moneda');

        Currency::where('code', 'CLP')->update(['active' => false]);
        $this->post('/moneda', ['moneda' => 'CLP'])->assertSessionHasErrors('moneda');
    }

    public function test_una_moneda_sin_tipo_de_cambio_vuelve_a_la_base(): void
    {
        Currency::where('code', 'USD')->first()->rates()->delete();

        $this->withSession(['moneda' => 'USD'])->get('/')
            ->assertOk()->assertSee('S/ 149.90')->assertSessionMissing('moneda');
    }

    public function test_el_total_del_carrito_es_la_suma_de_las_lineas(): void
    {
        $this->post('/moneda', ['moneda' => 'USD']);
        $this->post(route('carrito.agregar', $this->producto('Plantilla de panel administrativo')), ['cantidad' => 3]);
        $this->post(route('carrito.agregar', $this->producto('Libro digital: APIs REST con Laravel')));

        // 3 × US$ 25.62 + US$ 13.10 = US$ 89.96
        $this->get('/carrito')->assertOk()
            ->assertSee('US$ 76.86')->assertSee('US$ 13.10')->assertSee('US$ 89.96 USD');
    }

    public function test_el_pedido_congela_el_tipo_de_cambio(): void
    {
        $this->post('/moneda', ['moneda' => 'USD']);
        $this->post(route('carrito.agregar', $this->producto('Curso de Laravel 13 desde cero')));

        $respuesta = $this->post('/checkout', ['nombre' => 'Lucía Pérez', 'email' => 'lucia@ejemplo.com']);

        $order = Order::with('items')->firstOrFail();
        $respuesta->assertRedirect(route('pedidos.show', $order));
        $this->assertSame('USD', $order->currency);
        $this->assertSame('0.2878720000', $order->exchange_rate);
        $this->assertSame('43.15', $order->total);
        $this->assertSame('149.90', $order->total_base);
        $this->assertSame('43.15', $order->items->first()->unit_price);

        // Mañana el dólar cambia: el pedido mantiene su importe.
        app(ActualizadorTiposCambio::class)->guardarManual(
            Currency::where('code', 'USD')->first(), '0.30', ActualizadorTiposCambio::BASE_A_MONEDA,
        );

        $this->get(route('pedidos.show', $order))->assertOk()
            ->assertSee('US$ 43.15 USD')
            ->assertSee('1 PEN = 0.287872 USD')
            ->assertSee('US$ 44.97');
        $this->assertSame('43.15', $order->fresh()->total);
        $this->get('/carrito')->assertSee('vacío');
    }

    public function test_el_checkout_con_el_carrito_vacio_no_crea_pedidos(): void
    {
        $this->post('/checkout', ['nombre' => 'Ana', 'email' => 'ana@ejemplo.com'])
            ->assertRedirect(route('carrito.index'));

        $this->assertSame(0, Order::count());
    }

    public function test_nadie_ve_el_pedido_de_otra_persona(): void
    {
        $this->post(route('carrito.agregar', $this->producto('Pack de iconos para tiendas')));
        $this->post('/checkout', ['nombre' => 'Ana', 'email' => 'ana@ejemplo.com']);
        $order = Order::firstOrFail();

        $this->flushSession();

        $this->get(route('pedidos.show', $order))->assertNotFound();
    }
}
