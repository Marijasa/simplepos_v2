<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Producto extends Model
{
    protected $table = 'productos';

    public $timestamps = false;

    protected $fillable = ['nombre', 'precio', 'activo', 'id_tipo_producto'];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    public function tipoProducto(): BelongsTo
    {
        return $this->belongsTo(TipoProducto::class, 'id_tipo_producto');
    }

    /** RN-04: solo los productos activos se ofrecen en la pantalla de venta. */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /** RF-01: orden de catálogo por tipo de producto y nombre. */
    public function scopeOrdenCatalogo(Builder $query): Builder
    {
        return $query->orderBy('id_tipo_producto')->orderBy('nombre');
    }
}
