<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Datos iniciales mínimos para operar una caja: tipos de producto y de pago.
     * El catálogo de productos se carga por evento (ver ProductosDemoSeeder).
     */
    public function run(): void
    {
        $this->call([
            TipoProductoSeeder::class,
            TipoPagoSeeder::class,
			ProductosDemoSeeder::class
        ]);
    }
}
