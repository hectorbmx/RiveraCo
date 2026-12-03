<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Support\Inventario\UnidadMedidaCatalogo;

class UpdateOrdenCompraDetalleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'obra_requisicion_detalle_id' => ['nullable', 'integer', 'exists:obra_requisicion_detalles,id'],
            'producto_id'     => ['nullable','integer','exists:productos,id'],
            'civil_concept_id' => ['nullable','integer','exists:civil_concepts,id'],
            'obra_civil_insumo_id' => ['nullable','integer','exists:obra_civil_insumos,id'],
            'legacy_prod_id'  => ['nullable','string','max:50'],

            'unidad_cotizacion' => ['nullable', 'in:KG,TON,PZA'],
            'cantidad_cotizada' => ['nullable', 'numeric', 'gt:0', 'max:999999.999999', 'decimal:0,6'],
            'articulo_proveedor' => ['nullable', 'string', 'max:100'],
            'descripcion'     => ['required_without:unidad_cotizacion','string','max:5000'],
            'unidad'          => ['nullable', UnidadMedidaCatalogo::regla()],

            'cantidad'        => ['required_without:unidad_cotizacion','numeric','min:0.0001'],
            'precio_unitario' => ['required','numeric','min:0'],

            'descuento_porcentaje' => ['nullable','numeric','min:0','max:100'],
            'importe'         => ['nullable','numeric','min:0'],
            'iva'             => ['nullable','numeric','min:0','max:100'],
            'iva_importe_manual' => ['nullable','numeric','min:0'],
            'retenciones'     => ['nullable','numeric','min:0'],
            'otros_impuestos' => ['nullable','numeric','min:0'],

            'notas'           => ['nullable','string','max:255'],
        ];
    }
}

