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
            ['nombre' => 'CHIFRIJO', 'precio' => 2000, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'EMPANADA POLLO', 'precio' => 500, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'EMPANADA QUESO', 'precio' => 500, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'EMPANADA FRIJOL', 'precio' => 500, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'EMPANADA CHIVERRE', 'precio' => 250, 'activo' => true, 'id_tipo_producto' => 3],
            ['nombre' => 'CHALUPA', 'precio' => 1500, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'NACHO POLLO', 'precio' => 2000, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'AGUADULCE', 'precio' => 500, 'activo' => true, 'id_tipo_producto' => 1],
            ['nombre' => 'CAFE', 'precio' => 500, 'activo' => true, 'id_tipo_producto' => 1],
            ['nombre' => 'GASEOSA', 'precio' => 500, 'activo' => true, 'id_tipo_producto' => 1],
            ['nombre' => 'PINCHO', 'precio' => 1000, 'activo' => true, 'id_tipo_producto' => 2],
            ['nombre' => 'SOBRANTE DE QUESO', 'precio' => 1000, 'activo' => false, 'id_tipo_producto' => 2],
        ];

        foreach ($productos as $producto) {
            Producto::updateOrCreate(['nombre' => $producto['nombre']], $producto);
        }
    }
}
