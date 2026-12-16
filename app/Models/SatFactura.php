<?php

namespace App\Models;
use App\Models\Cliente;
use App\Models\Obra;
use App\Models\OrdenCompra;
use App\Models\SatFacturaConcepto;
use Illuminate\Database\Eloquent\Model;
use App\Models\SatFacturaPago;

class SatFactura extends Model
{
    public function tipoAcuseCancelacion(): ?string
    {
        if (blank($this->facturapi_invoice_id)) {
            return null;
        }

        return match (true) {
            $this->estado === 'cancelada' => 'cancelacion',
            $this->estado === 'cancelacion_solicitada'
                && in_array(data_get($this->facturapi_response, 'cancellation_status'), ['pending', 'verifying', 'accepted'], true) => 'solicitud',
            default => null,
        };
    }
    protected $table = 'sat_facturas';

    protected $fillable = [

        // Relaciones
        'sat_empresa_id',
        'cliente_id',
        'obra_id',
        'orden_compra_id',

        // PAC
        'facturapi_invoice_id',
        'facturapi_customer_id',

        // CFDI
        'uuid',
        'serie',
        'folio',
        'tipo_comprobante',
        'cfdi_version',

        // Receptor
        'receptor_rfc',
        'receptor_nombre',
        'receptor_regimen',
        'receptor_cp',
        'uso_cfdi',

        // Pago
        'metodo_pago',
        'forma_pago',
        'moneda',
        'tipo_cambio',

        // Importes
        'subtotal',
        'descuento',
        'amortizacion',
        'iva',
        'retenciones',
        'total',

        // Estado
        'estado',
        'timbrado_por',
        'fecha_emision',
        'fecha_timbrado',
        'fecha_cancelacion',

        // Archivos
        'xml_path',
        'pdf_path',

        // Debug
        'facturapi_response',
        'error_message',
        // Email
        'email_enviado_at',
'email_destino',
    ];

    protected $casts = [
        'facturapi_response' => 'array',

        'fecha_emision' => 'datetime',
        'fecha_timbrado' => 'datetime',
        'fecha_cancelacion' => 'datetime',

        'subtotal' => 'decimal:2',
        'descuento' => 'decimal:2',
        'amortizacion' => 'decimal:2',
        'iva' => 'decimal:2',
        'retenciones' => 'decimal:2',
        'total' => 'decimal:2',
        'tipo_cambio' => 'decimal:6',
        'email_enviado_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function empresa()
    {
        return $this->belongsTo(SatEmpresa::class, 'sat_empresa_id');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function obra()
    {
        return $this->belongsTo(Obra::class);
    }

    public function ordenCompra()
    {
        return $this->belongsTo(OrdenCompra::class);
    }
    public function conceptos()
    {
        return $this->hasMany(SatFacturaConcepto::class, 'sat_factura_id');
    }
    public function pagos()
    {
        return $this->belongsToMany(SatFacturaPago::class, 'sat_factura_pago_documentos', 'sat_factura_id', 'sat_factura_pago_id')
            ->withPivot(['importe_aplicado', 'saldo_anterior', 'saldo_insoluto', 'numero_parcialidad']);
    }

    public function cobrosLocales()
    {
        return $this->hasMany(ObraFacturaPago::class, 'factura_uuid', 'uuid')
            ->where('requiere_complemento_pago', false);
    }

    public function admiteCobroLocal(): bool
    {
        return $this->tipo_comprobante === 'I'
            && $this->estado === 'timbrada'
            && strtoupper((string) $this->metodo_pago) === 'PUE'
            && filled($this->uuid);
    }

    public function notasCreditoRelacionadas()
    {
        return self::query()
            ->where('tipo_comprobante', 'E')
            ->where('sat_empresa_id', $this->sat_empresa_id)
            ->whereExists(function ($consulta) {
                $consulta->selectRaw('1')->from('sat_factura_relaciones as relacion')
                    ->whereColumn('relacion.sat_factura_id', 'sat_facturas.id')
                    ->where(function ($origen) {
                        $origen->where('relacion.factura_relacionada_id', $this->id);
                        if (filled($this->uuid)) {
                            $origen->orWhere(fn ($sinId) => $sinId->whereNull('relacion.factura_relacionada_id')
                                ->where('relacion.uuid_relacionado', $this->uuid));
                        }
                    });
            });
    }

    public function scopeConSaldoPendiente($query)
    {
        $notasAplicadas = self::query()->from('sat_facturas as nota')
            ->selectRaw('COALESCE(SUM(nota.total), 0)')
            ->where('nota.tipo_comprobante', 'E')
            ->whereIn('nota.estado', ['timbrada', 'cancelacion_solicitada'])
            ->whereColumn('nota.sat_empresa_id', 'sat_facturas.sat_empresa_id')
            ->whereRaw("COALESCE(nota.moneda, 'MXN') = COALESCE(sat_facturas.moneda, 'MXN')")
            ->whereExists(function ($relaciones) {
                $relaciones->selectRaw('1')->from('sat_factura_relaciones as relacion')
                    ->whereColumn('relacion.sat_factura_id', 'nota.id')
                    ->where(function ($origen) {
                        $origen->whereColumn('relacion.factura_relacionada_id', 'sat_facturas.id')
                            ->orWhere(fn ($porUuid) => $porUuid->whereNull('relacion.factura_relacionada_id')
                                ->whereColumn('relacion.uuid_relacionado', 'sat_facturas.uuid'));
                    })
                    // El esquema guarda el total por nota, sin desglose por factura.
                    ->whereNotExists(fn ($otros) => $otros->selectRaw('1')->from('sat_factura_relaciones as otra')
                        ->whereColumn('otra.sat_factura_id', 'relacion.sat_factura_id')
                        ->whereColumn('otra.uuid_relacionado', '<>', 'relacion.uuid_relacionado'));
            });

        return $query->withSum([
            'pagos as pagos_aplicados_sum' => fn ($pagos) => $pagos
                ->whereIn('estado', \App\Services\Facturacion\SatComplementoPagoService::RESERVADOS),
        ], 'sat_factura_pago_documentos.importe_aplicado')
            ->withSum('cobrosLocales as cobros_locales_sum', 'monto')
            ->withMax('cobrosLocales as ultimo_cobro_local', 'fecha_pago')
            ->withCasts(['ultimo_cobro_local' => 'date'])
            ->addSelect(['notas_aplicadas_sum' => $notasAplicadas]);
    }

    public function getSaldoPendienteAttribute(): float
    {
        $pagos = strtoupper((string) $this->metodo_pago) === 'PUE'
            ? $this->cobros_locales_sum
            : $this->pagos_aplicados_sum;

        return max(0, round((float) $this->total - (float) $pagos - (float) $this->notas_aplicadas_sum, 2));
    }

    public function timbradoPor()
    {
        return $this->belongsTo(User::class, 'timbrado_por');
    }
}
