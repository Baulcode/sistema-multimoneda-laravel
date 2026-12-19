<?php

namespace App\Tienda;

use App\Models\Currency;
use App\Models\Product;
use App\Monedas\Conversor;
use Brick\Money\Money;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Carrito en sesión: solo guarda [product_id => cantidad]. Los importes se
 * calculan siempre en el servidor, con el precio y el tipo de cambio actuales.
 */
class Carrito
{
    private const CLAVE = 'carrito';

    public function __construct(
        private Session $session,
        private Conversor $conversor,
    ) {}

    public function agregar(Product $producto, int $cantidad = 1): void
    {
        $items = $this->items();
        $items[$producto->id] = min(99, ($items[$producto->id] ?? 0) + $cantidad);
        $this->session->put(self::CLAVE, $items);
    }

    public function actualizar(Product $producto, int $cantidad): void
    {
        $items = $this->items();

        if ($cantidad < 1) {
            unset($items[$producto->id]);
        } else {
            $items[$producto->id] = min(99, $cantidad);
        }

        $this->session->put(self::CLAVE, $items);
    }

    public function vaciar(): void
    {
        $this->session->forget(self::CLAVE);
    }

    /** @return array<int, int> */
    public function items(): array
    {
        return $this->session->get(self::CLAVE, []);
    }

    public function cantidad(): int
    {
        return array_sum($this->items());
    }

    /**
     * Líneas del carrito en la moneda indicada. El precio unitario se convierte
     * y redondea primero, y luego se multiplica: así la suma de las líneas
     * coincide siempre con el total que ve el cliente.
     *
     * @return Collection<int, array{producto: Product, cantidad: int, unitario_base: string, unitario: Money, subtotal: Money}>
     */
    public function lineas(Currency $moneda): Collection
    {
        $items = $this->items();

        return Product::where('active', true)->whereIn('id', array_keys($items))->get()
            ->map(function (Product $producto) use ($items, $moneda) {
                $unitario = $this->conversor->desdeBase($producto->price, $moneda);

                return [
                    'producto' => $producto,
                    'cantidad' => $items[$producto->id],
                    'unitario_base' => (string) $producto->price,
                    'unitario' => $unitario,
                    'subtotal' => $unitario->multipliedBy($items[$producto->id]),
                ];
            })->values();
    }

    public function total(Collection $lineas, Currency $moneda): Money
    {
        return $lineas->reduce(
            fn (Money $total, array $linea) => $total->plus($linea['subtotal']),
            Money::zero($moneda->toBrick()),
        );
    }
}
