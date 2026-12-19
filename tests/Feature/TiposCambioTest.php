<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Monedas\ActualizadorTiposCambio;
use App\Monedas\ErrorProveedor;
use App\Monedas\Proveedores\OpenErApi;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TiposCambioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['monedas.proveedor.reintentos' => 1]);
    }

    private function fakeApi(array $tasas, string $base = 'PEN', int $status = 200, string $result = 'success'): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::response([
                'result' => $result,
                'base_code' => $base,
                'time_last_update_unix' => 1797638551,
                'rates' => ['PEN' => 1] + $tasas,
            ], $status),
        ]);
    }

    private function tasaActual(string $codigo): string
    {
        return Currency::where('code', $codigo)->firstOrFail()->latestRate()->first()->rate;
    }

    public function test_el_proveedor_normaliza_las_tasas_como_texto(): void
    {
        $this->fakeApi(['USD' => 0.29, 'CLP' => 293.1, 'BTC' => 0.0000031]);

        $datos = app(OpenErApi::class)->obtener('pen');

        $this->assertSame('PEN', $datos->base);
        $this->assertSame('0.29', $datos->tasa('USD'));
        $this->assertSame('293.1', $datos->tasa('clp'));
        $this->assertSame('0.0000031', $datos->tasa('BTC'));
        Http::assertSent(fn ($request) => $request->url() === 'https://open.er-api.com/v6/latest/PEN');
    }

    public function test_el_proveedor_avisa_del_limite_de_peticiones(): void
    {
        $this->fakeApi([], status: 429);

        $this->expectException(ErrorProveedor::class);
        $this->expectExceptionMessage('429');
        app(OpenErApi::class)->obtener('PEN');
    }

    public function test_el_proveedor_rechaza_respuestas_con_error_o_de_otra_base(): void
    {
        $this->fakeApi(['USD' => 1], base: 'USD');
        try {
            app(OpenErApi::class)->obtener('PEN');
            $this->fail('Debía rechazar otra moneda base');
        } catch (ErrorProveedor) {
        }

        $this->fakeApi([], result: 'error');
        $this->expectException(ErrorProveedor::class);
        app(OpenErApi::class)->obtener('PEN');
    }

    public function test_el_comando_guarda_las_tasas_nuevas_en_el_historial(): void
    {
        $this->fakeApi(['USD' => 0.2891, 'CLP' => 294.02]);
        $antes = ExchangeRate::count();

        $this->artisan('monedas:actualizar')->assertSuccessful();

        $this->assertSame($antes + 2, ExchangeRate::count());
        $this->assertSame('0.2891000000', $this->tasaActual('USD'));
        $this->assertSame('294.0200000000', $this->tasaActual('CLP'));
    }

    public function test_no_toca_las_monedas_con_tipo_de_cambio_manual(): void
    {
        Currency::where('code', 'USD')->update(['auto_update' => false]);
        $this->fakeApi(['USD' => 0.2891, 'CLP' => 294.02]);

        $this->artisan('monedas:actualizar')->assertSuccessful();

        $this->assertSame('0.2878720000', $this->tasaActual('USD'));
        $this->assertSame('294.0200000000', $this->tasaActual('CLP'));
    }

    public function test_rechaza_una_variacion_sospechosa_salvo_con_forzar(): void
    {
        $this->fakeApi(['USD' => 0.35, 'CLP' => 292.6]);

        $this->artisan('monedas:actualizar')->assertFailed();
        $this->assertSame('0.2878720000', $this->tasaActual('USD'));

        $this->artisan('monedas:actualizar --forzar')->assertSuccessful();
        $this->assertSame('0.3500000000', $this->tasaActual('USD'));
    }

    public function test_si_la_api_falla_se_mantienen_las_tasas_anteriores(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response('Server Error', 500)]);
        $antes = ExchangeRate::count();

        $this->artisan('monedas:actualizar')->assertFailed();

        $this->assertSame($antes, ExchangeRate::count());
    }

    public function test_guarda_un_tipo_de_cambio_manual_en_cualquier_direccion(): void
    {
        $usd = Currency::where('code', 'USD')->first();
        $actualizador = app(ActualizadorTiposCambio::class);

        $actualizador->guardarManual($usd, '3.50', ActualizadorTiposCambio::MONEDA_A_BASE);
        $this->assertSame('0.2857142857', $this->tasaActual('USD'));

        $actualizador->guardarManual($usd, '0.29', ActualizadorTiposCambio::BASE_A_MONEDA);
        $this->assertSame('0.2900000000', $this->tasaActual('USD'));
        $this->assertSame(ExchangeRate::MANUAL, $usd->latestRate()->first()->source);
    }

    public function test_la_actualizacion_esta_programada_cada_dia(): void
    {
        $evento = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command, 'monedas:actualizar'));

        $this->assertNotNull($evento);
        $this->assertSame('0 6 * * *', $evento->expression);
        $this->assertSame('America/Lima', $evento->timezone);
    }
}
