<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenCompraDetalle extends Model
{
    protected $table = 'orden_compra_detalles';

    // protected $fillable = [
    //     'orden_compra_id',
    //     'producto_id',
    //     'civil_concept_id',
    //     'civil_concept_snapshot',
    //     'legacy_prod_id',
    //     'descripcion',
    //     'unidad',
    //     'cantidad',
    //     'precio_unitario',
    //     'importe',
    //     'iva',
    //     'retenciones',
    //     'otros_impuestos',
    //     'tipo_cambio',
    //     'notas',
    // ];
    protected $fillable = [
    'orden_compra_id',
    'obra_requisicion_detalle_id',
    'mantenimiento_abastecimiento_detalle_id',
    'producto_id',
    'civil_concept_id',
    'civil_concept_snapshot',
    'obra_civil_insumo_id',
    'obra_civil_insumo_snapshot',
    'obra_civil_material_request_item_id',
    'huentitan_orden_fabricacion_material_id',
    'huentitan_salida_detalle_id',
    'legacy_prod_id',
    'descripcion',
    'unidad',
    'cantidad',
    'cantidad_recibida',
    'estado_recepcion',
    'precio_unitario',
    'precio_tope',
    'sobreprecio_autorizado_por',
    'sobreprecio_autorizado_at',
    'sobreprecio_autorizacion_motivo',
    'descuento_porcentaje',
    'descuento_importe',
    'importe',
    'iva',
    'iva_importe_manual',
    'tipo_retencion_id',
    'retencion_porcentaje',
    'retenciones',
    'otros_impuestos',
    'tipo_cambio',
    'notas',
];

    protected $casts = [
        'cantidad' => 'decimal:3',
        'cantidad_recibida' => 'decimal:3',
        'cantidad_antes_ajuste' => 'decimal:3',
        'precio_unitario' => 'decimal:4',
        'precio_tope' => 'decimal:4',
        'sobreprecio_autorizado_por' => 'integer',
        'sobreprecio_autorizado_at' => 'datetime',
        'descuento_porcentaje' => 'decimal:2',
        'descuento_importe' => 'decimal:2',
        'importe' => 'decimal:2',
        'iva' => 'decimal:2',
        'iva_importe_manual' => 'decimal:2',
        'retenciones' => 'decimal:2',
        'otros_impuestos' => 'decimal:2',
        'tipo_cambio' => 'decimal:4',
        'civil_concept_snapshot' => 'array',
        'obra_civil_insumo_id' => 'integer',
        'fuera_explosion_civil' => 'boolean',
        'obra_civil_insumo_snapshot' => 'array',
        'obra_civil_material_request_item_id' => 'integer',
        'huentitan_orden_fabricacion_material_id' => 'integer',
        'huentitan_salida_detalle_id' => 'integer',
        'tipo_retencion_id' => 'integer',
        'retencion_porcentaje' => 'decimal:4',
    ];

    public function orden()
    {
        return $this->belongsTo(OrdenCompra::class, 'orden_compra_id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function esInsumoCivil(): bool
    {
        return $this->obra_civil_insumo_id && (!$this->obra_requisicion_detalle_id
            || $this->requisicionDetalle?->item_type === ObraRequisicionDetalle::TIPO_INSUMO_CIVIL);
    }

    public function requisicionDetalle()
    {
        return $this->belongsTo(ObraRequisicionDetalle::class, 'obra_requisicion_detalle_id');
    }
    public function tipoRetencion()
    {
        return $this->belongsTo(TipoRetencion::class, 'tipo_retencion_id');
    }
    public function sobreprecioAutorizadoPor()
    {
        return $this->belongsTo(User::class, 'sobreprecio_autorizado_por');
    }
    public function civilConcept()
    {
        return $this->belongsTo(CivilConcept::class, 'civil_concept_id');
    }

    public function obraCivilInsumo()
    {
        return $this->belongsTo(ObraCivilInsumo::class, 'obra_civil_insumo_id');
    }
    public function obraCivilMaterialRequestItem()
    {
        return $this->belongsTo(ObraCivilMaterialRequestItem::class, 'obra_civil_material_request_item_id');
    }

    public function huentitanSalidaDetalle()
    {
        return $this->belongsTo(HuentitanSalidaDetalle::class, 'huentitan_salida_detalle_id');
    }

    public function mantenimientoAbastecimientoDetalle()
    {
        return $this->belongsTo(\App\Models\MantenimientoAbastecimientoDetalle::class, 'mantenimiento_abastecimiento_detalle_id');
    }

    public function huentitanOrdenFabricacionMaterial()
    {
        return $this->belongsTo(HuentitanOrdenFabricacionMaterial::class, 'huentitan_orden_fabricacion_material_id');
    }

    public function huentitanEntradaDetalles()
    {
        return $this->hasMany(HuentitanEntradaDetalle::class, 'orden_compra_detalle_id');
    }

    public function presentacionCotizacion(?string $unidad = null): ?array
    {
        $snapshot = $this->obra_civil_insumo_snapshot ?? [];
        $solicitud = $snapshot['commercial_request'] ?? [];
        $lineas = array_values($solicitud['items'] ?? []);
        $linea = $lineas[0] ?? [];
        $cantidadSolicitud = (float) ($solicitud['converted_quantity'] ?? 0);
        $piezasSolicitud = (float) ($linea['commercial_quantity'] ?? 0);
        $pesoPorPieza = (float) ($linea['peso_por_pieza'] ?? 0);
        if ($pesoPorPieza <= 0) {
            $pesoPorPieza = (float) ($linea['factor_conversion'] ?? 0);
        }

        if (count($lineas) !== 1 || strtoupper(trim((string) ($linea['unidad_compra'] ?? ''))) !== 'PZA'
            || $cantidadSolicitud <= 0 || $piezasSolicitud <= 0 || $pesoPorPieza <= 0 || (float) $this->cantidad <= 0) {
            return null;
        }

        $piezasPorUnidad = $piezasSolicitud / $cantidadSolicitud;
        $kgPorUnidad = $piezasPorUnidad * $pesoPorPieza;
        $unidadBase = strtoupper(trim((string) $this->unidad));
        $kgPorUnidad = match ($unidadBase) {
            'KG', 'KGS', 'KILO', 'KILOS', 'KILOGRAMO', 'KILOGRAMOS' => 1.0,
            'TON', 'T', 'TONS', 'TONELADA', 'TONELADAS' => 1000.0,
            default => $kgPorUnidad,
        };
        $piezasPorUnidad = $kgPorUnidad / $pesoPorPieza;
        $unidad = $unidad ?? ($snapshot['unidad_cotizacion'] ?? 'PZA');
        $factor = match ($unidad) {
            'KG' => $kgPorUnidad,
            'TON' => $kgPorUnidad / 1000,
            default => $piezasPorUnidad,
        };

        return [
            'unidad' => $unidad,
            'factor' => $factor,
            'cantidad' => round((float) $this->cantidad * $factor, 4),
            'precio' => (float) $this->precio_unitario / $factor,
            'piezas' => ($snapshot['presentacion_por_piezas'] ?? false) ? round($piezasSolicitud) : round((float) $this->cantidad * $piezasPorUnidad, 4),
            'kg' => round((float) $this->cantidad * $kgPorUnidad, 4),
            'descripcion' => $linea['descripcion'] ?? $this->descripcion,
        ];
    }

    public function cantidadImputableRequisicion(float $cantidad): float
    {
        return min($cantidad, (float) ($this->cantidad_antes_ajuste ?? $this->cantidad));
    }

    public function getCantidadPendienteAttribute(): float
    {
        return max(0, (float) $this->cantidad - (float) $this->cantidad_recibida);
    }
}




