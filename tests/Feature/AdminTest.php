<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::where('email', 'admin@ejemplo.com')->firstOrFail();
    }

    private function datosMoneda(Currency $moneda, array $cambios = []): array
    {
        return array_merge([
            'name' => $moneda->name,
            'symbol' => $moneda->symbol,
            'decimals' => $moneda->decimals,
            'decimal_separator' => $moneda->decimal_separator,
            'thousands_separator' => $moneda->thousands_separator,
            'active' => 1,
            'auto_update' => 1,
        ], $cambios);
    }

    public function test_el_panel_exige_un_administrador(): void
    {
        $this->get('/admin/monedas')->assertRedirect('/login');

        $cliente = User::create(['name' => 'Cliente', 'email' => 'cliente@ejemplo.com', 'password' => 'password']);
        $this->actingAs($cliente)->get('/admin/monedas')->assertForbidden();
    }

    public function test_el_login_lleva_al_panel_de_monedas(): void
    {
        $this->post('/login', ['email' => 'admin@ejemplo.com', 'password' => 'password'])
            ->assertRedirect(route('admin.monedas.index'));

        $this->get('/admin/monedas')->assertOk()
            ->assertSee('1 USD = 3.473766 PEN')
            ->assertSee('292.53277 CLP');
    }

    public function test_guarda_un_tipo_de_cambio_manual_y_desactiva_la_api(): void
    {
        $usd = Currency::where('code', 'USD')->first();

        $this->actingAs($this->admin())
            ->put(route('admin.monedas.update', $usd), $this->datosMoneda($usd, [
                'tasa' => '3.50', 'direccion' => 'moneda_a_base', 'auto_update' => 0,
            ]))
            ->assertRedirect(route('admin.monedas.index'));

        $tasa = $usd->latestRate()->first();
        $this->assertSame('0.2857142857', $tasa->rate);
        $this->assertSame(ExchangeRate::MANUAL, $tasa->source);
        $this->assertSame($this->admin()->id, $tasa->user_id);
        $this->assertFalse($usd->fresh()->auto_update);
    }

    public function test_valida_el_tipo_de_cambio_y_los_separadores(): void
    {
        $usd = Currency::where('code', 'USD')->first();
        $antes = ExchangeRate::count();

        $this->actingAs($this->admin())
            ->put(route('admin.monedas.update', $usd), $this->datosMoneda($usd, ['tasa' => '-1', 'direccion' => 'moneda_a_base']))
            ->assertSessionHasErrors('tasa');

        $this->put(route('admin.monedas.update', $usd), $this->datosMoneda($usd, ['thousands_separator' => '.', 'decimal_separator' => '.']))
            ->assertSessionHasErrors('thousands_separator');

        $this->assertSame($antes, ExchangeRate::count());
    }

    public function test_la_moneda_base_no_se_puede_desactivar(): void
    {
        $pen = Currency::where('code', 'PEN')->first();

        $this->actingAs($this->admin())
            ->put(route('admin.monedas.update', $pen), $this->datosMoneda($pen, ['active' => 0, 'tasa' => '2', 'direccion' => 'base_a_moneda']));

        $this->assertTrue($pen->fresh()->active);
        $this->assertSame(0, $pen->rates()->count());
    }

    public function test_actualiza_desde_la_api_con_un_boton(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response([
            'result' => 'success', 'base_code' => 'PEN', 'time_last_update_unix' => 1797638551,
            'rates' => ['PEN' => 1, 'USD' => 0.2885, 'CLP' => 293.4],
        ])]);

        $this->actingAs($this->admin())->from('/admin/monedas')
            ->post(route('admin.monedas.actualizar'))
            ->assertRedirect('/admin/monedas')
            ->assertSessionHas('resultado', fn ($r) => collect($r)->every(fn ($fila) => $fila['estado'] === 'actualizada'));

        $this->get('/admin/monedas')->assertSee('Resultado de la actualización');
    }

    public function test_el_historial_y_los_pedidos_se_muestran(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.monedas.historial', Currency::where('code', 'CLP')->first()))
            ->assertOk()->assertSee('290.1 CLP')->assertSee('292.53277 CLP');

        $this->get(route('admin.pedidos.index'))->assertOk()->assertSee('Todavía no hay pedidos');
    }
}
