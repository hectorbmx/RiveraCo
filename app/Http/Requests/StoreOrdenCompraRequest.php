<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\OrdenCompra;

class StoreOrdenCompraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // luego lo amarramos a permisos/roles
    }

    public function rules(): array
    {
       return [
        'es_caja_chica'        => ['nullable', 'boolean'],
        'gastos_sin_factura'   => ['nullable', 'boolean'],
        'proveedor_id'         => ['nullable', Rule::requiredIf(fn() => !$this->boolean('es_caja_chica') && !$this->boolean('gastos_sin_factura')), 'integer', 'exists:proveedores,id'],
        'obra_id'              => ['nullable', 'integer', 'exists:obras,id'],
        'modalidad_entrega' => ['nullable', Rule::in(OrdenCompra::MODALIDADES_ENTREGA)],
        'almacen_destino_id' => ['nullable', 'integer', 'exists:almacenes,id'],
        'mantenimiento_abastecimiento_id' => ['nullable', 'integer', 'exists:mantenimiento_abastecimientos,id'],
        'centro_costo_id'      => ['nullable', 'integer', 'exists:centros_costo,id'],
        'planeacion_gasto_id'  => ['nullable', 'integer', 'exists:obra_planeacion_gastos,id'],
        'civil_partida_id'     => ['nullable', 'integer', 'exists:civil_partidas,id'],
        'obra_requisicion_id'  => ['nullable', 'integer', 'exists:obra_requisiciones,id'],
        'solicitud_compra_requisicion_id' => ['nullable', 'integer', 'exists:solicitudes_compra_requisicion,id'],
        'obra_civil_material_request_id' => ['nullable', 'integer', 'exists:obra_civil_material_requests,id'],
        'obra_civil_material_request_items' => ['nullable', 'array'],
        'obra_civil_material_request_items.*.id' => ['required_with:obra_civil_material_request_items', 'integer', 'exists:obra_civil_material_request_items,id'],
        'obra_civil_material_request_items.*.quantity' => ['required_with:obra_civil_material_request_items', 'numeric', 'gt:0'],
        'obra_civil_material_request_items.*.price' => ['nullable', 'numeric', 'min:0'],
        'huentitan_orden_fabricacion_materiales' => ['nullable', 'array'],
        'huentitan_orden_fabricacion_materiales.*.id' => ['required_with:huentitan_orden_fabricacion_materiales', 'integer', 'exists:huentitan_orden_fabricacion_materiales,id'],
        'huentitan_orden_fabricacion_materiales.*.quantity' => ['nullable', 'numeric', 'gt:0'],
        'huentitan_orden_fabricacion_materiales.*.price' => ['nullable', 'numeric', 'min:0'],
 
        'area_id'              => ['required', 'integer', 'exists:areas,id'],
 
        'moneda'               => ['required', Rule::in(['MXN', 'USD', 'EUR'])],
        'tipo_cambio'          => ['nullable', 'numeric', 'min:0'],
        'iva'                  => ['nullable', 'numeric', 'min:0', 'max:100'],
 
        'fecha'                => ['required', 'date'],
 
        'cotizacion'           => ['nullable', 'string', 'max:50'],
        'atencion'             => ['nullable', 'string', 'max:100'],
        'tipo_pago'            => ['nullable', Rule::in(['PUE', 'PPD'])],
        'forma_pago'           => ['nullable', Rule::in(['01', '02', '03', '04', '28', '99'])],
        'comentarios'          => ['nullable', 'string'],
    ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            if ($this->input('modalidad_entrega') === OrdenCompra::ENTREGA_OFICINA_DIRECTA) {
                foreach (['obra_id', 'almacen_destino_id', 'mantenimiento_abastecimiento_id', 'planeacion_gasto_id',
                    'civil_partida_id', 'obra_requisicion_id', 'solicitud_compra_requisicion_id',
                    'obra_civil_material_request_id', 'obra_civil_material_request_items',
                    'huentitan_orden_fabricacion_id', 'huentitan_salida_id',
                    'huentitan_orden_fabricacion_materiales', 'huentitan_salida_materiales'] as $campo) {
                    if (filled($this->input($campo))) {
                        $v->errors()->add('modalidad_entrega', 'La entrega a oficina requiere una orden sin vínculos de obra, almacén o mantenimiento.');
                        break;
                    }
                }
            }
            $moneda = $this->input('moneda', 'MXN');
            $tc     = $this->input('tipo_cambio');

            if ($moneda !== 'MXN' && (is_null($tc) || $tc === '' || (float)$tc <= 0)) {
                $v->errors()->add('tipo_cambio', 'El tipo de cambio del día es obligatorio y debe ser mayor a 0 cuando la moneda es diferente a MXN.');
            }

            if ($this->filled('obra_id') && $this->filled('centro_costo_id')) {
                $v->errors()->add('centro_costo_id', 'Selecciona obra o centro de costo, no ambos.');
            }

            if ($this->filled('centro_costo_id') && $this->filled('planeacion_gasto_id')) {
                $v->errors()->add('planeacion_gasto_id', 'La partida presupuestal solo aplica cuando la orden pertenece a una obra.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'proveedor_id.required' => 'Selecciona un proveedor.',
            'proveedor_id.required_if' => 'Selecciona un proveedor o marca la orden como caja chica / gastos sin factura.',
            'proveedor_id.required_unless' => 'Selecciona un proveedor o marca la orden como caja chica / gastos sin factura.',
            'area_id.required'      => 'Selecciona un área.',
            'fecha.required'        => 'La fecha es obligatoria.',
            'obra_civil_material_request_items.*.quantity.gt' => 'La cantidad a cargar debe ser mayor a cero.',
            'obra_civil_material_request_items.*.price.min' => 'El precio negociado no puede ser negativo.',
        ];
    }
}
