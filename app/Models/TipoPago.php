<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoPago extends Model
{
    protected $table = 'tipos_pago';

    public $timestamps = false;

    protected $fillable = ['nombre'];

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'id_tipo_pago');
    }
}
