<?php

namespace Tests\Unit;

use App\Monedas\Formateador;
use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    public function test_recorta_los_ceros_de_una_tasa(): void
    {
        $this->assertSame('0.287872', Formateador::tasa('0.2878720000'));
    }
}
