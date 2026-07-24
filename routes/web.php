<?php

use App\Http\Controllers\ProductoController;
use Illuminate\Support\Facades\Route;

// RF-27: al ingresar, la aplicación abre la lista de productos.
Route::redirect('/', '/productos');

Route::resource('productos', ProductoController::class)
    ->parameters(['productos' => 'producto']);
