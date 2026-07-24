<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VentaProducto extends Model
{
    protected $table = 'venta_producto';

    public $timestamps = false;

    protected $fillable = ['id_venta', 'id_producto', 'cantidad', 'precio'];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'precio' => 'decimal:2',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'id_venta');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto');
    }

    /** RN-09: el subtotal de la línea es precio × cantidad. */
    public function subtotal(): float
    {
        return (float) $this->precio * $this->cantidad;
    }
}
