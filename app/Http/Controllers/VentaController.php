<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVentaRequest;
use App\Models\Producto;
use App\Models\TipoPago;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class VentaController extends Controller
{
    /** RF-20 */
    public function index(): Response
    {
        return Inertia::render('Ventas/Index', [
            'ventas' => Venta::with('tipoPago')
                ->withSum('lineas as unidades', 'cantidad')
                ->orderByDesc('fecha_venta')
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    /** RF-08: pantalla de venta con los productos activos. */
    public function create(): Response
    {
        return Inertia::render('Ventas/Create', [
            'productos' => Producto::with('tipoProducto')->activos()->ordenCatalogo()->get(),
            'tiposPago' => TipoPago::orderBy('id')->get(),
        ]);
    }

    /** RF-15 */
    public function store(StoreVentaRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $venta = DB::transaction(function () use ($datos) {
            // RN-11: el precio se toma del catálogo en el servidor, no del cliente.
            $precios = Producto::whereIn('id', collect($datos['lineas'])->pluck('id_producto'))
                ->pluck('precio', 'id');

            $lineas = collect($datos['lineas'])->map(fn (array $linea) => [
                'id_producto' => $linea['id_producto'],
                'cantidad' => $linea['cantidad'],
                'precio' => $precios[$linea['id_producto']],
            ]);

            // RN-09: el total lo calcula el servidor como suma de precio × cantidad.
            $total = $lineas->sum(fn (array $linea) => (float) $linea['precio'] * $linea['cantidad']);

            $venta = Venta::create([
                'total' => $total,
                'id_tipo_pago' => $datos['id_tipo_pago'],
                // RN-07
                'nombre_cliente' => trim((string) ($datos['nombre_cliente'] ?? '')) ?: 'Cliente Anónimo',
                // RN-08
                'fecha_venta' => now(),
            ]);

            $venta->lineas()->createMany($lineas->all());

            return $venta;
        });

        // CU-01 paso 10: tras guardar se abre el ticket y se manda a imprimir solo.
        return to_route('ventas.ticket', ['venta' => $venta, 'nueva' => 1])
            ->with('success', "Venta #{$venta->id} registrada por ₡".number_format((float) $venta->total, 2).'.');
    }

    /** RF-21 */
    public function show(Venta $venta): Response
    {
        return Inertia::render('Ventas/Show', [
            'venta' => $this->ventaConDetalle($venta),
        ]);
    }

    /** RF-17 / CU-09: ticket imprimible (también sirve para reimprimir). */
    public function ticket(Request $request, Venta $venta): Response
    {
        return Inertia::render('Ventas/Ticket', [
            'venta' => $this->ventaConDetalle($venta),
            // RF-18/RF-19: solo la venta recién guardada se imprime sola y vuelve a la caja.
            'autoImprimir' => $request->boolean('nueva'),
        ]);
    }

    /** RF-22 */
    public function destroy(Venta $venta): RedirectResponse
    {
        // RN-13: las líneas se borran con la venta (cascada en la FK).
        $id = $venta->id;
        $venta->delete();

        return to_route('ventas.index')->with('success', "Venta #{$id} eliminada.");
    }

    private function ventaConDetalle(Venta $venta): Venta
    {
        return $venta->load(['tipoPago', 'lineas.producto']);
    }
}
