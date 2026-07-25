<?php

namespace Database\Seeders;

use App\Models\Producto;
use Illuminate\Database\Seeder;

/**
 * Catálogo de ejemplo tomado de un evento real de la v1.
 * No se ejecuta con `db:seed`; se invoca a propósito:
 *
 *   php artisan db:seed --class=ProductosDemoSeeder
 */
class ProductosDemoSeeder extends Seeder
{
    public function run(): void
    {
        $productos = [
            ['nombre' => 'CHORREADA', 'precio' => 1000, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'EMPANADAS', 'precio' => 1000, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'ARROZ MAIZ peq', 'precio' => 2000, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'ARROZ MAIZ gde', 'precio' => 3500, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'ARROZ PICADILLO', 'precio' => 2500, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'CASADO', 'precio' => 3000, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'NACHO', 'precio' => 2000, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'CHALUPA', 'precio' => 1500, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'CHIFRIJO', 'precio' => 2000, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'GALLO FAJITAS', 'precio' => 2000, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'GALLO PICADILLO', 'precio' => 1500, 'activo' => true, 'id_tipo_producto' => 2],

            ['nombre' => 'ARROZ CON LECHE', 'precio' => 1000, 'activo' => true, 'id_tipo_producto' => 3],
            ['nombre' => 'PRESTIÑOS', 'precio' => 1000, 'activo' => true, 'id_tipo_producto' => 3],
            ['nombre' => 'GRANIZADOS', 'precio' => 1000, 'activo' => true, 'id_tipo_producto' => 3],
			
            ['nombre' => 'CAFÉ', 'precio' => 500, 'activo' => true, 'id_tipo_producto' => 1],
            ['nombre' => 'HORCHATA', 'precio' => 500, 'activo' => true, 'id_tipo_producto' => 1],
            ['nombre' => 'FRESCO FRUTAS', 'precio' => 500, 'activo' => true, 'id_tipo_producto' => 1],
            ['nombre' => 'AGUA DULCE', 'precio' => 500, 'activo' => true, 'id_tipo_producto' => 1],
        ];

        foreach ($productos as $producto) {
            Producto::updateOrCreate(['nombre' => $producto['nombre']], $producto);
        }
    }
}
