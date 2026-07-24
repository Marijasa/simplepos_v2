<?php

namespace Database\Seeders;

use App\Models\TipoProducto;
use Illuminate\Database\Seeder;

class TipoProductoSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            ['id' => 1, 'nombre' => 'Bebida', 'color' => '#ffc107'],
            ['id' => 2, 'nombre' => 'Comida Salada', 'color' => '#999999'],
            ['id' => 3, 'nombre' => 'Comida Dulce', 'color' => '#198754'],
        ];

        foreach ($tipos as $tipo) {
            TipoProducto::updateOrCreate(['id' => $tipo['id']], $tipo);
        }
    }
}
