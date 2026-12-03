<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Support\Inventario\UnidadMedidaCatalogo;

class StoreOrdenCompraDetalleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fuente_material' => ['nullable', 'in:explosion,catalogo'],
            'fuera_explosion_civil' => ['sometimes', 'boolean'],
            'obra_requisicion_detalle_id' => ['nullable', 'integer', 'exists:obra_requisicion_detalles,id'],
            'producto_id' => [
                'nullable',
                'integer',
                'exists:productos,id',
            ],

            'civil_concept_id' => [
                'nullable',
                'integer',
                'exists:civil_concepts,id',
            ],

            'obra_civil_insumo_id' => [
                'nullable',
                'integer',
                'exists:obra_civil_insumos,id',
            ],

            'legacy_prod_id' => [
                'nullable',
                'string',
                'max:50',
            ],

            'descripcion' => [
                'required',
                'string',
                'max:5000',
            ],

            'unidad' => [
                'nullable',
                'string',
                'max:50',
            ],

            'cantidad' => [
                'required',
                'numeric',
                'min:0.0001',
            ],

            'precio_unitario' => [
                'required',
                'numeric',
                'min:0',
            ],

            'descuento_porcentaje' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'importe' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'iva' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'iva_importe_manual' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'tipo_retencion_id' => [
                'nullable',
                'integer',
                'exists:tipos_retencion,id',
            ],

            'retenciones' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'otros_impuestos' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'notas' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }
}

