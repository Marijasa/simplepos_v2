<?php

namespace Database\Seeders;

use App\Models\TipoPago;
use Illuminate\Database\Seeder;

class TipoPagoSeeder extends Seeder
{
    public function run(): void
    {
        // RN-15: el id 1 (Efectivo) se desglosa aparte en el reporte de totales.
        $tipos = [
            ['id' => 1, 'nombre' => 'Efectivo'],
            ['id' => 2, 'nombre' => 'Sinpe'],
        ];

        foreach ($tipos as $tipo) {
            TipoPago::updateOrCreate(['id' => $tipo['id']], $tipo);
        }
    }
}
