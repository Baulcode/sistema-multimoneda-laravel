<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Monedas\Conversor;
use App\Monedas\Formateador;
use App\Monedas\TipoCambioNoDisponible;
use Brick\Money\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversorTest extends TestCase
{
    use RefreshDatabase;

    private function moneda(string $codigo): Currency
    {
        return Currency::with('latestRate')->where('code', $codigo)->firstOrFail();
    }

    public function test_convierte_de_soles_a_dolares_con_dos_decimales(): void
    {
        $usd = app(Conversor::class)->desdeBase('149.90', $this->moneda('USD'));

        $this->assertSame('43.15', (string) $usd->getAmount());
    }

    public function test_el_peso_chileno_se_redondea_sin_decimales(): void
    {
        $clp = app(Conversor::class)->desdeBase('149.90', $this->moneda('CLP'));

        $this->assertSame('43851', (string) $clp->getAmount());
    }

    public function test_la_moneda_base_no_cambia(): void
    {
        $pen = app(Conversor::class)->desdeBase('149.90', $this->moneda('PEN'));

        $this->assertSame('149.90', (string) $pen->getAmount());
    }

    public function test_convierte_entre_dos_monedas_pasando_por_la_base(): void
    {
        $usd = $this->moneda('USD');
        $clp = app(Conversor::class)->convertir(Money::of(100, $usd->toBrick()), $usd, $this->moneda('CLP'));

        $this->assertSame('101619', (string) $clp->getAmount());
    }

    public function test_invierte_la_tasa_para_mostrarla_al_reves(): void
    {
        $this->assertSame('3.473766', (string) app(Conversor::class)->invertir('0.287872'));
    }

    public function test_sin_tipo_de_cambio_lanza_una_excepcion(): void
    {
        $eur = Currency::create(['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€']);

        $this->expectException(TipoCambioNoDisponible::class);
        app(Conversor::class)->desdeBase('10', $eur->load('latestRate'));
    }

    public function test_formatea_cada_moneda_con_sus_separadores(): void
    {
        $f = app(Formateador::class);

        $this->assertSame('S/ 1,234.50', $f->importe('1234.5', $this->moneda('PEN')));
        $this->assertSame('US$ 1,234,567.89', $f->importe('1234567.89', $this->moneda('USD')));
        $this->assertSame('$ 1.234.568', $f->importe('1234567.5', $this->moneda('CLP')));
        $this->assertSame('$ 365.666 CLP', $f->importe('365666', $this->moneda('CLP'), true));
        $this->assertSame('-US$ 5.00', $f->importe('-5', $this->moneda('USD')));
        $this->assertSame('S/ 0.99', $f->importe('0.99', $this->moneda('PEN')));
    }

    public function test_muestra_las_tasas_sin_ceros_sobrantes(): void
    {
        $this->assertSame('292.53277', Formateador::tasa('292.5327700000'));
        $this->assertSame('1', Formateador::tasa('1.0000000000'));
        $this->assertSame('300', Formateador::tasa('300'));
    }
}
