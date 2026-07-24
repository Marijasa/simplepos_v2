<?php

namespace App\Http\Controllers;

use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TotalesController extends Controller
{
    /** CU-08: reporte consolidado de ventas (RF-23, RF-24, RF-25). */
    public function index(): Response
    {
        // RF-24 / RN-15: desglose por forma de pago.
        $porFormaPago = Venta::query()
            ->join('tipos_pago', 'tipos_pago.id', '=', 'ventas.id_tipo_pago')
            ->groupBy('tipos_pago.id', 'tipos_pago.nombre')
            ->orderBy('tipos_pago.id')
            ->get([
                'tipos_pago.id',
                'tipos_pago.nombre',
                DB::raw('COUNT(*) as ventas'),
                DB::raw('SUM(ventas.total) as monto'),
            ]);

        // RF-25 / RN-16: por producto, ordenado de mayor a menor monto.
        $porProducto = DB::table('venta_producto')
            ->join('productos', 'productos.id', '=', 'venta_producto.id_producto')
            ->groupBy('productos.id', 'productos.nombre')
            ->orderByDesc('monto')
            ->get([
                'productos.id',
                'productos.nombre',
                DB::raw('SUM(venta_producto.cantidad) as cantidad'),
                DB::raw('SUM(venta_producto.cantidad * venta_producto.precio) as monto'),
            ]);

        return Inertia::render('Totales/Index', [
            // RF-23: total general.
            'totalGeneral' => (float) Venta::sum('total'),
            'cantidadVentas' => Venta::count(),
            // MySQL devuelve los SUM como string y SQLite como número: se normalizan aquí.
            'porFormaPago' => $porFormaPago->map(fn ($fila) => [
                'id' => (int) $fila->id,
                'nombre' => $fila->nombre,
                'ventas' => (int) $fila->ventas,
                'monto' => (float) $fila->monto,
            ]),
            'porProducto' => $porProducto->map(fn ($fila) => [
                'id' => (int) $fila->id,
                'nombre' => $fila->nombre,
                'cantidad' => (int) $fila->cantidad,
                'monto' => (float) $fila->monto,
            ]),
        ]);
    }
}
