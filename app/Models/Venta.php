<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venta extends Model
{
    protected $table = 'ventas';

    public $timestamps = false;

    protected $fillable = ['total', 'id_tipo_pago', 'nombre_cliente', 'fecha_venta'];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'fecha_venta' => 'datetime',
        ];
    }

    public function tipoPago(): BelongsTo
    {
        return $this->belongsTo(TipoPago::class, 'id_tipo_pago');
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(VentaProducto::class, 'id_venta');
    }
}
