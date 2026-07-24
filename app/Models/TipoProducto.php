<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoProducto extends Model
{
    protected $table = 'tipos_producto';

    public $timestamps = false;

    protected $fillable = ['nombre', 'color'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'id_tipo_producto');
    }
}
