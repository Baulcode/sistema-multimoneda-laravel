# Sistema multimoneda en Laravel (PEN, USD, CLP) con tipo de cambio

Proyecto de ejemplo en Laravel 13 que muestra una tienda en **soles (PEN), dólares (USD) y pesos
chilenos (CLP)**. Los precios se guardan en una sola moneda base y se convierten al vuelo con el
último tipo de cambio, que se descarga cada día de una API gratuita o se escribe a mano desde un
panel de administración. Cada pedido guarda el tipo de cambio con el que se compró, así que su
importe no cambia aunque la tasa cambie después.

Los cálculos usan [brick/money](https://github.com/brick/money) y `BigDecimal`: nada de `float`,
nada de céntimos perdidos por redondeo.

![Sistema multimoneda en Laravel](docs/img/portada-sistema-multimoneda-laravel.png)

## Características

- Tres monedas listas para usar: **PEN** (moneda base), **USD** y **CLP**, y puedes añadir más.
- Selector de moneda en la cabecera, guardado en la sesión del visitante.
- Conversión con precisión decimal: se calcula con `BigDecimal` y se redondea una sola vez (`HalfUp`) a los decimales de cada moneda.
- El peso chileno se muestra sin decimales y con punto de miles (`$ 43.851`), el sol y el dólar con dos decimales (`S/ 149.90`, `US$ 43.15`).
- Formato de moneda configurable desde el panel (símbolo, decimales y separadores), sin depender de la extensión `intl`.
- Tipo de cambio automático desde la [Open Access API de ExchangeRate-API](https://www.exchangerate-api.com/docs/free) (gratis y sin API key), con un comando programado una vez al día.
- Protección frente a datos erróneos: si la tasa nueva varía más de un 15 % respecto a la anterior, se rechaza hasta que la revises (o la fuerces con `--forzar`).
- Si la API falla, se mantienen los últimos tipos de cambio guardados y la tienda sigue funcionando.
- Tipo de cambio manual en el panel, en la dirección que prefieras: «1 USD = 3.47 PEN» o «1 PEN = 0.2882 USD».
- Historial completo de tipos de cambio: cada actualización crea un registro nuevo con su origen (`api` o `manual`) y el usuario que la hizo.
- Carrito y checkout: el total es siempre la suma de las líneas que ve el cliente, y el pedido congela la moneda, la tasa y los importes.
- La página del pedido compara el importe pagado con lo que costaría hoy, para ver el efecto del tipo de cambio congelado.
- Panel de administración con monedas, tasas en las dos direcciones, avisos de tasas desactualizadas, historial y pedidos.
- 35 pruebas con PHPUnit, con la API simulada mediante `Http::fake()`: no necesitan conexión.
- Interfaz en español con Blade y Bootstrap 5 por CDN (no hay que compilar nada).

## Requisitos

- PHP 8.3 o superior con las extensiones `pdo_sqlite`, `mbstring` y `curl`
- Composer
- SQLite (o MySQL/MariaDB si prefieres, cambiando `DB_CONNECTION` en `.env`)

## Instalación

1. Clona el repositorio:
   ```bash
   git clone https://github.com/Baulcode/sistema-multimoneda-laravel.git
   ```
2. Entra en la carpeta:
   ```bash
   cd sistema-multimoneda-laravel
   ```
3. Instala las dependencias:
   ```bash
   composer install
   ```
4. Crea el archivo de entorno:
   ```bash
   cp .env.example .env
   ```
5. Genera la clave de la aplicación:
   ```bash
   php artisan key:generate
   ```
6. Crea la base de datos SQLite (si no existe):
   ```bash
   touch database/database.sqlite
   ```
7. Ejecuta las migraciones y carga los datos de prueba (monedas, historial de tipos de cambio y productos):
   ```bash
   php artisan migrate --seed
   ```
8. Descarga los tipos de cambio reales del día (opcional, los datos de prueba ya traen unos):
   ```bash
   php artisan monedas:actualizar
   ```
9. Arranca el servidor:
   ```bash
   php artisan serve
   ```
10. Abre http://127.0.0.1:8000 en el navegador.

Usuario de prueba para el panel de administración:

| Email | Contraseña | Rol |
|---|---|---|
| `admin@ejemplo.com` | `password` | Administrador |

## Uso

### Cambiar de moneda

Pulsa **PEN**, **USD** o **CLP** en la cabecera. Los precios del catálogo, del detalle y del
carrito se convierten al instante. Solo aparecen las monedas activas que tienen tipo de cambio.

### Actualizar los tipos de cambio

```bash
php artisan monedas:actualizar            # descarga y guarda las tasas del día
php artisan monedas:actualizar --forzar   # guarda aunque la variación supere el máximo
```

El comando está programado en `routes/console.php` para ejecutarse cada día a las 06:00 (hora de
Lima). En el servidor solo necesitas el cron de Laravel:

```bash
* * * * * cd /ruta-del-proyecto && php artisan schedule:run >> /dev/null 2>&1
```

También puedes actualizar desde el panel con el botón **Actualizar desde la API**.

### Tipo de cambio manual

En **Monedas › Editar** escribe el valor en la dirección que te resulte cómoda y desactiva
«Actualizar automáticamente» para que la API no lo sobrescriba al día siguiente.

### Configuración

Todos los valores tienen un valor por defecto en `config/monedas.php` y se pueden cambiar en `.env`:

| Variable | Por defecto | Para qué sirve |
|---|---|---|
| `MONEDA_BASE` | `PEN` | Moneda en la que se guardan los precios |
| `MONEDA_POR_DEFECTO` | `PEN` | Moneda que ve un visitante nuevo |
| `TIPO_CAMBIO_VARIACION_MAXIMA` | `15` | % máximo de variación aceptado en una actualización automática |
| `TIPO_CAMBIO_HORAS_VALIDEZ` | `48` | Horas tras las que una tasa se marca como desactualizada |
| `TIPO_CAMBIO_HORA` | `06:00` | Hora de la actualización diaria |
| `TIPO_CAMBIO_ZONA` | `America/Lima` | Zona horaria de esa hora |

Para usar otro proveedor de tipos de cambio, crea una clase que implemente
`App\Monedas\Proveedores\ProveedorTipoCambio` y enlázala en `AppServiceProvider`.

### Atribución

La Open Access API de ExchangeRate-API exige mostrar un enlace de atribución en las páginas que
usan sus tipos de cambio. El proyecto lo incluye en el pie de página («Rates By Exchange Rate API»):
no lo quites si sigues usando ese proveedor.

### Pruebas

```bash
php artisan test
```

## Artículos relacionados

| Artículo | Enlace |
|---|---|
| Formatear números con PHP: Con símbolo moneda | https://www.baulphp.com/blog/formatear-numeros-con-php-con-simbolo-moneda/ |
| Convertir a formato de moneda en JavaScript | https://www.baulphp.com/blog/convertir-a-formato-de-moneda-en-javascript/ |
| Cómo consumir APIs externas en Laravel con HTTP Client | https://www.baulphp.com/blog/consumir-apis-externas-laravel-http-client/ |
| Cómo implementar un checkout de una sola página en Laravel 12 | https://www.baulphp.com/blog/checkout-una-sola-pagina-laravel-12/ |
| Integrar Transbank WebPay en Laravel: guía completa | https://www.baulphp.com/download/integrar-transbank-webpay-laravel/ |

## Licencia

Proyecto de código abierto bajo la licencia [MIT](https://opensource.org/licenses/MIT).
