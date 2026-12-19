<?php

namespace Database\Seeders;

use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Administrador',
            'email' => 'admin@ejemplo.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $this->monedas();
        $this->productos();
    }

    private function monedas(): void
    {
        Currency::create([
            'code' => 'PEN', 'name' => 'Sol peruano', 'symbol' => 'S/', 'decimals' => 2,
            'decimal_separator' => '.', 'thousands_separator' => ',',
            'is_base' => true, 'auto_update' => false, 'position' => 1,
        ]);

        $usd = Currency::create([
            'code' => 'USD', 'name' => 'Dólar estadounidense', 'symbol' => 'US$', 'decimals' => 2,
            'decimal_separator' => '.', 'thousands_separator' => ',', 'position' => 2,
        ]);

        // El peso chileno no usa decimales y separa los miles con punto: $ 29.253
        $clp = Currency::create([
            'code' => 'CLP', 'name' => 'Peso chileno', 'symbol' => '$', 'decimals' => 0,
            'decimal_separator' => ',', 'thousands_separator' => '.', 'position' => 3,
        ]);

        // Historial de ejemplo de la última semana (1 PEN = X). Ejecuta
        // «php artisan monedas:actualizar» para descargar los tipos de cambio reales.
        $historial = [
            'USD' => ['0.2861', '0.2866', '0.2870', '0.2868', '0.2874', '0.2877', '0.287872'],
            'CLP' => ['290.10', '290.85', '291.42', '291.06', '291.98', '292.31', '292.53277'],
        ];

        foreach ([$usd, $clp] as $moneda) {
            foreach ($historial[$moneda->code] as $i => $tasa) {
                $moneda->rates()->create([
                    'rate' => $tasa,
                    'source' => ExchangeRate::API,
                    'fetched_at' => now()->subDays(7 - $i), // la más reciente es de ayer
                ]);
            }
        }
    }

    private function productos(): void
    {
        $productos = [
            ['Curso de Laravel 13 desde cero', 'mortarboard', '149.90', 'Más de 40 lecciones en vídeo, con proyectos prácticos y certificado.'],
            ['Plantilla de panel administrativo', 'layout-text-window-reverse', '89.00', 'Panel en Blade y Bootstrap 5 con login, roles y tablas listas para usar.'],
            ['Hosting anual para PHP', 'hdd-network', '239.00', 'Un año de alojamiento con PHP 8.3, MySQL, SSL y copias de seguridad diarias.'],
            ['Dominio .com por un año', 'globe2', '59.90', 'Registro de dominio con DNS gestionado y protección de privacidad incluida.'],
            ['Consultoría técnica (1 hora)', 'headset', '180.00', 'Sesión por videollamada para revisar tu proyecto, tu código o tu servidor.'],
            ['Libro digital: APIs REST con Laravel', 'book', '45.50', 'Guía en PDF y EPUB con ejemplos de autenticación, recursos y pruebas.'],
            ['Pack de iconos para tiendas', 'grid-3x3-gap', '19.99', 'Más de 300 iconos SVG pensados para catálogos, carritos y checkouts.'],
            ['Licencia de sistema de facturación', 'receipt', '1250.00', 'Licencia perpetua para una empresa, con un año de actualizaciones.'],
        ];

        foreach ($productos as [$nombre, $icono, $precio, $descripcion]) {
            Product::create([
                'name' => $nombre,
                'slug' => Str::slug($nombre),
                'description' => $descripcion,
                'icon' => $icono,
                'price' => $precio,
            ]);
        }
    }
}
