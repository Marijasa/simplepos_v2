<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'precio' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            // RN-03: un producto nuevo se crea activo por defecto.
            'activo' => ['boolean'],
            'id_tipo_producto' => ['required', 'integer', 'exists:tipos_producto,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'id_tipo_producto' => 'tipo de producto',
        ];
    }
}
