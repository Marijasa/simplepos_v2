<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductoRequest;
use App\Models\Producto;
use App\Models\TipoProducto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProductoController extends Controller
{
    /** RF-01 */
    public function index(): Response
    {
        return Inertia::render('Productos/Index', [
            'productos' => Producto::with('tipoProducto')->ordenCatalogo()->get(),
        ]);
    }

    /** RF-02 */
    public function create(): Response
    {
        return Inertia::render('Productos/Form', [
            'producto' => null,
            'tiposProducto' => TipoProducto::orderBy('nombre')->get(),
        ]);
    }

    public function store(StoreProductoRequest $request): RedirectResponse
    {
        $producto = Producto::create($request->validated());

        return to_route('productos.index')
            ->with('success', "Producto «{$producto->nombre}» creado.");
    }

    /** RF-03 */
    public function show(Producto $producto): Response
    {
        return Inertia::render('Productos/Show', [
            'producto' => $producto->load('tipoProducto'),
        ]);
    }

    /** RF-04 */
    public function edit(Producto $producto): Response
    {
        return Inertia::render('Productos/Form', [
            'producto' => $producto,
            'tiposProducto' => TipoProducto::orderBy('nombre')->get(),
        ]);
    }

    public function update(StoreProductoRequest $request, Producto $producto): RedirectResponse
    {
        $producto->update($request->validated());

        return to_route('productos.index')
            ->with('success', "Producto «{$producto->nombre}» actualizado.");
    }

    /** RF-05 */
    public function destroy(Producto $producto): RedirectResponse
    {
        // Un producto vendido no puede borrarse sin romper el histórico de ventas;
        // en ese caso se desactiva (RN-04) en lugar de eliminarse.
        $tieneVentas = DB::table('venta_producto')->where('id_producto', $producto->id)->exists();

        if ($tieneVentas) {
            return back()->with(
                'error',
                "«{$producto->nombre}» ya tiene ventas registradas: márquelo como inactivo en lugar de eliminarlo."
            );
        }

        $nombre = $producto->nombre;
        $producto->delete();

        return to_route('productos.index')->with('success', "Producto «{$nombre}» eliminado.");
    }
}
