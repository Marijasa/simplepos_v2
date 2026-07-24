<?php

use App\Http\Controllers\ProductoController;
use App\Http\Controllers\TotalesController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

// RF-27: al ingresar, la aplicación abre la lista de productos.
Route::redirect('/', '/productos');

Route::resource('productos', ProductoController::class)
    ->parameters(['productos' => 'producto']);

Route::resource('ventas', VentaController::class)
    ->parameters(['ventas' => 'venta'])
    ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);

Route::get('ventas/{venta}/ticket', [VentaController::class, 'ticket'])->name('ventas.ticket');

Route::get('totales', [TotalesController::class, 'index'])->name('totales.index');
