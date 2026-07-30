<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTipoProductoRequest;
use App\Models\TipoProducto;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TipoProductoController extends Controller
{
    /** Catálogo de tipos de producto: las categorías con que se agrupa la venta. */
    public function index(): Response
    {
        return Inertia::render('TiposProducto/Index', [
            // El conteo dice de un vistazo qué tipos están en uso y, por lo
            // tanto, cuáles no se pueden eliminar.
            'tiposProducto' => TipoProducto::withCount('productos')->orderBy('nombre')->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('TiposProducto/Form', ['tipoProducto' => null]);
    }

    public function store(StoreTipoProductoRequest $request): RedirectResponse
    {
        $tipo = TipoProducto::create($request->validated());

        return to_route('tipos-producto.index')
            ->with('success', "Tipo de producto «{$tipo->nombre}» creado.");
    }

    public function edit(TipoProducto $tipoProducto): Response
    {
        return Inertia::render('TiposProducto/Form', ['tipoProducto' => $tipoProducto]);
    }

    public function update(StoreTipoProductoRequest $request, TipoProducto $tipoProducto): RedirectResponse
    {
        $tipoProducto->update($request->validated());

        return to_route('tipos-producto.index')
            ->with('success', "Tipo de producto «{$tipoProducto->nombre}» actualizado.");
    }

    public function destroy(TipoProducto $tipoProducto): RedirectResponse
    {
        // Eliminarlo dejaría productos apuntando a una categoría inexistente.
        // La llave foránea ya lo impide; el aviso explica qué hacer en su lugar.
        $enUso = $tipoProducto->productos()->count();

        if ($enUso > 0) {
            $productos = $enUso === 1 ? '1 producto' : "{$enUso} productos";

            return back()->with(
                'error',
                "«{$tipoProducto->nombre}» está asignado a {$productos}: reasígnelos antes de eliminar el tipo."
            );
        }

        $nombre = $tipoProducto->nombre;
        $tipoProducto->delete();

        return to_route('tipos-producto.index')
            ->with('success', "Tipo de producto «{$nombre}» eliminado.");
    }
}
