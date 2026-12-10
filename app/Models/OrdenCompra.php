<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Models\ObraPlaneacionGasto;

class OrdenCompra extends Model
{
    public const ENTREGA_ALMACEN = 'almacen';
    public const ENTREGA_OBRA_DIRECTA = 'obra_directa';
    public const ENTREGA_OFICINA_DIRECTA = 'oficina_directa';
    public const MODALIDADES_ENTREGA = [self::ENTREGA_ALMACEN, self::ENTREGA_OBRA_DIRECTA, self::ENTREGA_OFICINA_DIRECTA];

    public function esEntregaOficina(): bool
    {
        return $this->modalidad_entrega === self::ENTREGA_OFICINA_DIRECTA;
    }

    public function esEntregaDirecta(): bool
    {
        return $this->esEntregaOficina() || $this->modalidad_entrega === self::ENTREGA_OBRA_DIRECTA;
    }

    public function scopeParaRecepcionAlmacen(Builder $query): Builder
    {
        return $query->where(fn ($ordenes) => $ordenes->whereNull('modalidad_entrega')
            ->orWhere('modalidad_entrega', self::ENTREGA_ALMACEN));
    }
    protected $table = 'ordenes_compra';

    protected $fillable = [
        'folio',
        'proveedor_id',
        'obra_id',
        'modalidad_entrega',
        'almacen_destino_id',
        'centro_costo_id',
        'area_id',
        'es_caja_chica',
        'gastos_sin_factura',
        'area',
        'cotizacion',
        'atencion',
        'tipo_pago',
        'forma_pago',
        'subtotal',
        'iva',
        'otros_impuestos',
        'total',
        'tipo_cambio',
        'moneda',
        'fecha',
        'estado',
        'estado_recepcion',
        'usuario_registro',
        'registrado_por',
        'usuario_autoriza',
        'autorizado_por',
        'fecha_autorizacion',
        'usuario_verifica',
        'verificado_por',
        'fecha_verificacion',
        'comentarios',
    ];

    protected $casts = [
        'almacen_destino_id' => 'integer',
        'fecha' => 'date',
        'fecha_autorizacion' => 'date',
        'fecha_verificacion' => 'datetime',
        'es_caja_chica' => 'boolean',
        'gastos_sin_factura' => 'boolean',
        'subtotal' => 'decimal:2',
        'iva' => 'decimal:2',
        'otros_impuestos' => 'decimal:2',
        'total' => 'decimal:2',
        'tipo_cambio' => 'decimal:4',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $orden) {
            if ($orden->isDirty(['modalidad_entrega', 'almacen_destino_id', 'obra_id', 'area_id'])
                && ($orden->recepcionesDirectas()->exists()
                    || $orden->detalles()->where('cantidad_recibida', '>', 0)->exists())) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'modalidad_entrega' => 'El destino de la OC no puede cambiar después de registrar una recepción.',
                ]);
            }
        });
    }

    public function almacenDestino()
    {
        return $this->belongsTo(Almacen::class, 'almacen_destino_id');
    }

    public function solicitudCompraRequisicion()
    {
        return $this->belongsTo(SolicitudCompraRequisicion::class, 'solicitud_compra_requisicion_id');
    }

    // Mapeo de estado legacy -> "nuevo"
    public function getEstadoNormalizadoAttribute(): string
    {
        $e = strtoupper((string)($this->estado ?? 'BORRADOR'));
        return match ($e) {
            'BORRADOR', 'PROGRAMADA' => 'programada',
            'AUTORIZADA' => 'autorizada',
            'VERIFICADA' => 'verificada',
            'CANCELADA' => 'cancelada',
            default => strtolower($e),
        };
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function obra()
    {
        return $this->belongsTo(Obra::class, 'obra_id');
    }

    public function centroCosto()
    {
        return $this->belongsTo(CentroCosto::class, 'centro_costo_id');
    }

    public function areaCatalogo()
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function detalles()
    {
        return $this->hasMany(OrdenCompraDetalle::class, 'orden_compra_id');
    }

    public function recepcionesDirectas()
    {
        return $this->hasMany(CompraRecepcionDirecta::class, 'orden_compra_id');
    }

    public function mantenimientoAbastecimiento()
    {
        return $this->belongsTo(\App\Models\MantenimientoAbastecimiento::class, 'mantenimiento_abastecimiento_id');
    }

    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function autorizadoPor()
    {
        return $this->belongsTo(User::class, 'autorizado_por');
    }

    public function verificadoPor()
    {
        return $this->belongsTo(User::class, 'verificado_por');
    }

    public function facturasProveedor()
    {
        return $this->hasMany(SatCfdi::class, 'orden_compra_id');
    }

    public function pagosProveedor()
    {
        return $this->hasMany(PagoProveedor::class, 'orden_compra_id');
    }

    public function pagoProveedorActivo()
    {
        return $this->hasOne(PagoProveedor::class, 'orden_compra_id')
            ->whereIn('estatus', ['programado', 'autorizado', 'pagado'])
            ->latestOfMany();
    }
    public function partida()
    {
        return $this->belongsTo(\App\Models\ObraPlaneacionGasto::class, 'planeacion_gasto_id');
    }
    public function planeacionGasto()
    {
        return $this->belongsTo(ObraPlaneacionGasto::class, 'planeacion_gasto_id');
    }

    public function scopeConCargoPlaneacion(Builder $query, int $obraId): Builder
    {
        return $query->where('obra_id', $obraId)
            ->whereIn('estado', ['AUTORIZADA', 'VERIFICADA'])
            ->whereNotNull('planeacion_gasto_id');
    }

    public function importePlaneacionMxn(): float
    {
        $tipoCambio = in_array($this->moneda, ['USD', 'EUR'], true) ? (float) $this->tipo_cambio : 1;

        return round((float) $this->total * ($tipoCambio > 0 ? $tipoCambio : 1), 2);
    }
 
    public function materialRequestLinks()
    {
        return $this->hasMany(ObraCivilMaterialRequestOrderLink::class, 'orden_compra_id');
    }

    public function materialRequests()
    {
        return $this->belongsToMany(
            ObraCivilMaterialRequest::class,
            'obra_civil_material_request_order_links',
            'orden_compra_id',
            'obra_civil_material_request_id'
        )
            ->withPivot(['status', 'created_by', 'metadata'])
            ->withTimestamps();
    }

    public function huentitanEntradas()
    {
        return $this->hasMany(HuentitanEntrada::class, 'orden_compra_id');
    }
}

