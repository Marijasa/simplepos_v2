<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVentaRequest;
use App\Models\Producto;
use App\Models\TipoPago;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
            'venta' => null,
            // Burbuja de la última venta: permite corregirla sin salir de la caja.
            'ultimaVenta' => $this->ultimaVenta(),
        ]);
    }

    /** RF-15 */
    public function store(StoreVentaRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $venta = DB::transaction(function () use ($datos) {
            $lineas = $this->lineasConPrecio($datos['lineas']);

            $venta = Venta::create([
                // RN-09: el total lo calcula el servidor como suma de precio × cantidad.
                'total' => $this->totalDe($lineas),
                'id_tipo_pago' => $datos['id_tipo_pago'],
                // RN-07
                'nombre_cliente' => $this->nombreCliente($datos),
                // RN-08
                'fecha_venta' => now(),
            ]);

            $venta->lineas()->createMany($lineas->all());

            return $venta;
        });

        // CU-01 paso 10: tras guardar se abre el ticket y se manda a imprimir solo.
        return to_route('ventas.ticket', ['venta' => $venta, 'nueva' => 1])
            ->with('success', "Venta #{$venta->id} registrada por ".$this->colones($venta->total).'.');
    }

    /** RF-21 */
    public function show(Venta $venta): Response
    {
        return Inertia::render('Ventas/Show', [
            'venta' => $this->ventaConDetalle($venta),
        ]);
    }

    /** RD-13: se corrige una venta ya registrada en la misma pantalla de caja. */
    public function edit(Request $request, Venta $venta): Response
    {
        $venta->load('lineas');
        $vendidos = $venta->lineas->pluck('id_producto');

        return Inertia::render('Ventas/Create', [
            // Un producto desactivado después de la venta sigue visible mientras se corrige,
            // de lo contrario su línea desaparecería sin que el cajero lo note.
            'productos' => Producto::with('tipoProducto')
                ->where(fn ($query) => $query->where('activo', true)->orWhereIn('id', $vendidos))
                ->ordenCatalogo()
                ->get(),
            'tiposPago' => TipoPago::orderBy('id')->get(),
            'venta' => $venta,
            'ultimaVenta' => null,
            // Se vuelve a donde se empezó a corregir: al historial o a la caja.
            'desde' => $this->origen($request),
        ]);
    }

    public function update(StoreVentaRequest $request, Venta $venta): RedirectResponse
    {
        $datos = $request->validated();

        DB::transaction(function () use ($datos, $venta) {
            // RN-11: las líneas que ya existían conservan el precio del momento de la venta;
            // las que se agregan ahora toman el precio vigente del catálogo.
            $historicos = $venta->lineas()->pluck('precio', 'id_producto');
            $lineas = $this->lineasConPrecio($datos['lineas'], $historicos);

            $venta->lineas()->delete();
            $venta->lineas()->createMany($lineas->all());

            $venta->update([
                'total' => $this->totalDe($lineas),
                'id_tipo_pago' => $datos['id_tipo_pago'],
                'nombre_cliente' => $this->nombreCliente($datos),
                // fecha_venta no se toca: es la hora en que se cobró (RN-08).
            ]);
        });

        $aviso = "Venta #{$venta->id} actualizada: ".$this->colones($venta->fresh()->total).'.';

        // La reimpresión es opcional: sin marcarla, la caja queda lista para el
        // siguiente cliente en vez de interrumpir con el ticket.
        if ($datos['reimprimir'] ?? false) {
            return to_route('ventas.ticket', ['venta' => $venta, 'nueva' => 1])->with('success', $aviso);
        }

        return to_route($this->origen($request) === 'historial' ? 'ventas.index' : 'ventas.create')
            ->with('success', $aviso);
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

    /**
     * Resuelve el precio de cada línea en el servidor: el navegador solo manda
     * producto y cantidad.
     *
     * @param  array<int, array{id_producto: int, cantidad: int}>  $lineas
     * @param  Collection<int, string>|null  $historicos  precios ya cobrados, por producto
     * @return Collection<int, array{id_producto: int, cantidad: int, precio: string}>
     */
    private function lineasConPrecio(array $lineas, ?Collection $historicos = null): Collection
    {
        $catalogo = Producto::whereIn('id', collect($lineas)->pluck('id_producto'))
            ->pluck('precio', 'id');

        return collect($lineas)->map(fn (array $linea) => [
            'id_producto' => $linea['id_producto'],
            'cantidad' => $linea['cantidad'],
            'precio' => $historicos[$linea['id_producto']] ?? $catalogo[$linea['id_producto']],
        ]);
    }

    /** RN-09 */
    private function totalDe(Collection $lineas): float
    {
        return $lineas->sum(fn (array $linea) => (float) $linea['precio'] * $linea['cantidad']);
    }

    /** Desde dónde se entró a corregir: 'historial' o la caja por defecto. */
    private function origen(Request $request): ?string
    {
        return $request->query('desde') === 'historial' ? 'historial' : null;
    }

    /** RN-20: mismo formato de colones que muestra la interfaz (es-CR). */
    private function colones(float|string $monto): string
    {
        return '₡'.number_format((float) $monto, 2, ',', ' ');
    }

    /** RN-07 */
    private function nombreCliente(array $datos): string
    {
        return trim((string) ($datos['nombre_cliente'] ?? '')) ?: 'Cliente Anónimo';
    }

    private function ultimaVenta(): ?Venta
    {
        return Venta::with('tipoPago')
            ->withSum('lineas as unidades', 'cantidad')
            ->orderByDesc('id')
            ->first();
    }

    private function ventaConDetalle(Venta $venta): Venta
    {
        return $venta->load(['tipoPago', 'lineas.producto']);
    }
}
