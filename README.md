# SimplePOS v2

Punto de venta para eventos cortos (ferias, bingos, sodas). Es la versión 2 de
[SimplePOS](../SimplePOS) (Angular 17 + PHP plano), reconstruida como **monolito Laravel + Inertia + Vue**
según las decisiones registradas en [`docs/07-decisiones-nueva-version.md`](../SimplePOS/docs/07-decisiones-nueva-version.md)
de la v1.

Toda la aplicación corre en la PC de la caja: **no depende de internet**.

## Stack

| Capa | Tecnología |
|------|-----------|
| Backend | Laravel 13 (PHP 8.4) |
| Puente / Frontend | Inertia 3 + Vue 3 (`<script setup>`) |
| Estilos | Tailwind CSS 4 |
| Build | Vite 8 |
| Base de datos | MySQL 8 local (`simplepos_v2`) |

Sin autenticación: el alcance es una caja operada por un cajero, igual que la v1.

## Puesta en marcha

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate

# Requiere MySQL local corriendo (Laragon) y la base creada:
#   mysql -u root -e "CREATE DATABASE simplepos_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed

npm run build          # o `npm run dev` mientras se desarrolla
php artisan serve
```

La caja queda en `http://127.0.0.1:8000`. Con Laragon también funciona como host virtual
(`simplepos_v2.test`) apuntando a `public/`.

Catálogo de ejemplo opcional (12 productos de un evento real de la v1):

```bash
php artisan db:seed --class=ProductosDemoSeeder
```

## Operación entre eventos

Cada evento dura como máximo 3 días y luego la base se limpia. Antes de borrar, conviene
guardar el histórico:

```bash
# 1. Respaldo del evento que termina
mysqldump -u root simplepos_v2 > "respaldos/2026-07-24 evento.sql"

# 2. Base limpia con los datos iniciales (tipos de producto y de pago)
php artisan migrate:fresh --seed
```

`migrate:fresh --seed` deja las 5 tablas vacías y vuelve a cargar
`Bebida`/`Comida Salada`/`Comida Dulce` y `Efectivo`/`Sinpe`. El catálogo de productos se
carga aparte, porque cambia en cada evento.

## Mapa del código

| Qué | Dónde |
|-----|-------|
| Rutas | [`routes/web.php`](routes/web.php) |
| Controladores | [`app/Http/Controllers/`](app/Http/Controllers/) — `ProductoController`, `VentaController`, `TotalesController` |
| Validación | [`app/Http/Requests/`](app/Http/Requests/) |
| Modelos | [`app/Models/`](app/Models/) — `Producto`, `TipoProducto`, `Venta`, `VentaProducto`, `TipoPago` |
| Esquema | [`database/migrations/`](database/migrations/) |
| Datos iniciales | [`database/seeders/`](database/seeders/) |
| Pantallas | [`resources/js/Pages/`](resources/js/Pages/) — `Productos/`, `Ventas/`, `Totales/` |
| Componentes | [`resources/js/Components/`](resources/js/Components/) — burbuja de la última venta |
| Layout y navegación | [`resources/js/Layouts/AppLayout.vue`](resources/js/Layouts/AppLayout.vue) |
| CSS de impresión 76 mm | [`resources/css/app.css`](resources/css/app.css) |
| Pruebas | [`tests/Feature/`](tests/Feature/) |

## Pantallas

| Ruta | Función |
|------|---------|
| `/` | Redirige a `/productos`. |
| `/productos` | Catálogo con búsqueda, estado activo/inactivo y color por categoría. |
| `/productos/create`, `/productos/{id}/edit` | Alta y edición. |
| `/productos/{id}` | Detalle. |
| `/ventas/create` | **Caja**: productos activos en pestañas por categoría, con +/−, total, cliente, forma de pago, paga con y vuelto. Muestra una burbuja con la última venta cobrada y un acceso para corregirla. |
| `/ventas` | Historial con totales, reimpresión de ticket y borrado. |
| `/ventas/{id}` | Detalle de la venta. |
| `/ventas/{id}/edit` | Corrección de una venta ya cobrada, en la misma pantalla de caja. |
| `/ventas/{id}/ticket` | Ticket imprimible (76.2 mm). Con `?nueva=1` se imprime solo y vuelve a la caja. |
| `/totales` | Total general, desglose por forma de pago y por producto. |

## Pestañas por categoría en la caja

Los productos se agrupan en pestañas por tipo de producto, más una pestaña **Todos**. Cada
pestaña lleva el color de su categoría y un contador con las unidades que ya se agregaron en
ella, para no perder de vista lo cobrado en una categoría que no está a la vista.

La búsqueda es la excepción: mientras se escribe, los resultados salen de **todas** las
categorías, porque filtrarlos por la pestaña activa haría parecer inexistente un producto que
está en otra. Al limpiar la búsqueda se vuelve a la pestaña seleccionada.

## Corrección de la última venta

El error típico en caja es cobrar de más o de menos y darse cuenta con el cliente todavía
enfrente. Por eso la pantalla de venta muestra una burbuja con la última venta registrada
(número, cliente, total, unidades y forma de pago) y un botón para editarla sin pasar por el
historial.

La edición reutiliza la misma pantalla de caja: carga las cantidades cobradas y permite
agregar, quitar o cambiar productos, cliente y forma de pago. Al guardar:

- El total se recalcula en el servidor.
- Las líneas que ya estaban en el ticket **conservan el precio con que se cobraron**; las que
  se agregan durante la corrección toman el precio vigente del catálogo (RN-11).
- `fecha_venta` no se modifica: sigue siendo la hora del cobro (RN-08).
- Un producto desactivado después de la venta sigue visible mientras se corrige, para que su
  línea no desaparezca sin aviso.

La reimpresión es opcional: el formulario de corrección trae un check **Reimprimir el
ticket**, desmarcado por defecto. Sin marcarlo, al guardar se vuelve directo a la caja; si se
marca, se abre el ticket corregido y se manda a la impresora.

## Impresión del ticket

El ticket se imprime con `window.print()` y una regla `@media print` que fija el ancho de
página en 76.2 mm y oculta todo lo que no sea el ticket (`.ticket-imprimible`). Lo que se ve
en pantalla es exactamente lo que sale en el rollo. Al guardar una venta, la app abre el
ticket y lanza el diálogo de impresión sola; al cerrarlo vuelve a la pantalla de venta lista
para el siguiente cliente.

## Pruebas

```bash
php artisan test
```

25 pruebas de feature cubren las reglas de negocio: cálculo del total en el servidor, precio
histórico por línea, cliente anónimo, forma de pago obligatoria, borrado en cascada de las
líneas, orden del catálogo, productos activos en la caja y consolidación del reporte.

## Diferencias respecto a la v1

- **Un solo proyecto** en vez de SPA Angular + API PHP: se acabaron los contratos
  desalineados (`cliente` vs `nombre_cliente`) y el CORS.
- **El total lo calcula el servidor** a partir de los precios del catálogo; antes llegaba
  desde el navegador.
- **Esquema versionado** en migraciones en lugar de scripts SQL sueltos.
- `tipos_producto.nombre` pasa de `VARCHAR(10)` a `VARCHAR(50)`: en la v1 no cabía
  `"Comida Salada"`.
- **Un producto ya vendido no se puede eliminar**; se marca inactivo para no romper el
  histórico.
- Búsqueda de productos, confirmación antes de borrar, mensajes de estado y **edición de
  ventas** (RD-10, RD-11, RD-12 y RD-13 del roadmap de la v1).

Del roadmap de la v1 siguen **pendientes**: inventario/stock (RD-01), descuentos e impuestos
(RD-02), devoluciones (RD-03), CRUD de tipos de producto y de pago (RD-04, RD-05), cierre de
caja (RD-06), reportes por rango de fechas y exportación (RD-07, RD-08) y usuarios/roles
(RD-14).
