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
| `/ventas/create` | **Caja**: tarjetas de productos activos con +/−, total, cliente, forma de pago, paga con y vuelto. |
| `/ventas` | Historial con totales, reimpresión de ticket y borrado. |
| `/ventas/{id}` | Detalle de la venta. |
| `/ventas/{id}/ticket` | Ticket imprimible (76.2 mm). Con `?nueva=1` se imprime solo y vuelve a la caja. |
| `/totales` | Total general, desglose por forma de pago y por producto. |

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

18 pruebas de feature cubren las reglas de negocio: cálculo del total en el servidor, precio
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
- Búsqueda de productos, confirmación antes de borrar y mensajes de estado
  (RD-10, RD-11, RD-12 del roadmap de la v1).

Del roadmap de la v1 siguen **pendientes**: inventario/stock (RD-01), descuentos e impuestos
(RD-02), devoluciones (RD-03), CRUD de tipos de producto y de pago (RD-04, RD-05), cierre de
caja (RD-06), reportes por rango de fechas y exportación (RD-07, RD-08), edición de ventas
(RD-13) y usuarios/roles (RD-14).
