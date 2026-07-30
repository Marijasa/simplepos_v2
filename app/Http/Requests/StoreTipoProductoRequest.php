<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTipoProductoRequest extends FormRequest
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
            // El nombre es lo que distingue una categoría de otra al clasificar
            // un producto: dos «Bebida» no dejarían saber cuál elegir.
            'nombre' => [
                'required',
                'string',
                'max:50',
                Rule::unique('tipos_producto', 'nombre')->ignore($this->route('tipoProducto')),
            ],
            // El color pinta las pestañas de la pantalla de venta; sin él se usa
            // el gris por defecto.
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'color.regex' => 'El color debe ser hexadecimal, como #ffc107.',
        ];
    }
}
