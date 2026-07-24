<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVentaRequest extends FormRequest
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
            // RN-07: si viene vacío se registra como "Cliente Anónimo".
            'nombre_cliente' => ['nullable', 'string', 'max:255'],
            // RN-06: la forma de pago es obligatoria.
            'id_tipo_pago' => ['required', 'integer', 'exists:tipos_pago,id'],
            // Solo se usa al corregir una venta: si viene marcado, se abre el ticket
            // corregido y se manda a imprimir.
            'reimprimir' => ['boolean'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.id_producto' => ['required', 'integer', 'distinct', 'exists:productos,id'],
            // RN-10: la cantidad nunca es cero ni negativa (al llegar a 0 la línea desaparece).
            'lineas.*.cantidad' => ['required', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'id_tipo_pago' => 'forma de pago',
            'lineas' => 'productos de la venta',
        ];
    }

    public function messages(): array
    {
        return [
            'lineas.required' => 'Agregue al menos un producto a la venta.',
            'lineas.min' => 'Agregue al menos un producto a la venta.',
        ];
    }
}
