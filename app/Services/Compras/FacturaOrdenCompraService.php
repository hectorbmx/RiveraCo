<?php

namespace App\Services\Compras;

use App\Models\OrdenCompra;
use App\Models\PagoProveedor;
use App\Models\SatCfdi;
use App\Services\Sat\CfdiXmlParserService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class FacturaOrdenCompraService
{
    public const RFC_RECEPTOR = 'RCO820921T66';

    public function esFacturable(OrdenCompra $orden): bool
    {
        return in_array($orden->estado_normalizado, ['autorizada', 'verificada'], true)
            && !$orden->es_caja_chica && !$orden->gastos_sin_factura
            && trim((string) $orden->proveedor?->rfc) !== '';
    }

    public function candidatas(OrdenCompra $orden): Builder
    {
        return SatCfdi::query()
            ->where('rfc_emisor', $this->rfcProveedor($orden))
            ->where('rfc_receptor', self::RFC_RECEPTOR)
            ->where('tipo_comprobante', 'I')
            ->whereNotNull('fecha_emision')
            ->where('total', '>', 0)
            ->whereNull('orden_compra_id')
            ->where(fn ($query) => $query->whereNull('obra_id')->orWhere('obra_id', $orden->obra_id));
    }

    public function relacionar(OrdenCompra $orden, ?int $facturaId, ?UploadedFile $xml = null): SatCfdi
    {
        $datosXml = $xml ? $this->leerXml($xml) : null;
        $archivoGuardado = null;

        try {
            return DB::transaction(function () use ($orden, $facturaId, $xml, $datosXml, &$archivoGuardado) {
                $orden = OrdenCompra::query()->lockForUpdate()->findOrFail($orden->id);
                if (!$this->esFacturable($orden)) {
                    $this->error('La orden debe estar autorizada y tener un proveedor con RFC para relacionar un CFDI.');
                }

                $factura = $facturaId
                    ? SatCfdi::query()->lockForUpdate()->findOrFail($facturaId)
                    : SatCfdi::query()->where('uuid', $datosXml['uuid'])->lockForUpdate()->first();
                $nueva = !$factura;
                $factura ??= new SatCfdi($datosXml['factura']);

                $this->validarDatos($orden, $factura);
                if (($factura->orden_compra_id && (int) $factura->orden_compra_id !== (int) $orden->id)
                    || ($factura->obra_id && (int) $factura->obra_id !== (int) $orden->obra_id)) {
                    $this->error('El CFDI ya está relacionado con otra orden u obra.');
                }

                if ($xml && !$factura->xml_path) {
                    $archivoGuardado = $xml->storeAs('compras/facturas', Str::uuid().'.xml', 'local');
                    if (!$archivoGuardado) {
                        throw new RuntimeException('No se pudo guardar el XML de la factura.');
                    }
                    $factura->xml_path = Storage::disk('local')->path($archivoGuardado);
                }

                $factura->orden_compra_id = $orden->id;
                $factura->obra_id = null;
                $factura->save();
                if ($nueva) {
                    $factura->conceptos()->createMany($datosXml['conceptos']);
                }

                return $factura;
            });
        } catch (Throwable $error) {
            if ($archivoGuardado) {
                Storage::disk('local')->delete($archivoGuardado);
            }
            throw $error;
        }
    }

    public function validarDatos(OrdenCompra $orden, SatCfdi $factura): void
    {
        if (strtoupper(trim((string) $factura->rfc_emisor)) !== $this->rfcProveedor($orden)
            || strtoupper(trim((string) $factura->rfc_receptor)) !== self::RFC_RECEPTOR) {
            $this->error('El RFC emisor debe coincidir con el proveedor de la orden y el receptor debe ser Rivera Construcciones.');
        }
        if ($factura->tipo_comprobante !== 'I' || !$factura->fecha_emision || round((float) $factura->total, 2) <= 0) {
            $this->error('Selecciona un CFDI de ingreso con fecha de emisión e importe válido.');
        }
    }

    public function conSaldos(Builder $query): Builder
    {
        return $query->withSum(['pagosProveedor as monto_comprometido' => fn ($pagos) => $pagos
                ->whereIn('estatus', PagoProveedor::ESTATUS_COMPROMETIDOS)], 'monto')
            ->withSum(['pagos as monto_sat' => fn ($pagos) => $pagos
                ->whereIn('estatus', ['activo', 'programado', 'autorizado', 'pagado'])], 'monto')
            ->withExists(['programaciones as programacion_sat_pendiente' => fn ($programaciones) => $programaciones
                ->whereNotIn('estatus', ['cancelada', 'pagada'])]);
    }

    public function saldoProgramable(SatCfdi $factura): float
    {
        if ($factura->programacion_sat_pendiente) {
            return 0;
        }

        return max(0, round((float) $factura->total - (float) $factura->monto_comprometido - (float) $factura->monto_sat, 2));
    }

    public function esProgramable(OrdenCompra $orden, SatCfdi $factura): bool
    {
        $monedaOrden = strtoupper(trim((string) ($orden->moneda ?: 'MXN')));
        $monedaFactura = strtoupper(trim((string) ($factura->moneda ?: 'MXN')));

        return $this->esFacturable($orden)
            && (int) $factura->orden_compra_id === (int) $orden->id
            && (bool) $factura->fecha_emision
            && $monedaFactura === $monedaOrden
            && $this->saldoProgramable($factura) > 0;
    }

    private function leerXml(UploadedFile $xml): array
    {
        $contenido = $xml->getContent();
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $contenido)) {
            $this->error('El XML contiene una declaración no admitida.', 'xml');
        }

        try {
            $datos = app(CfdiXmlParserService::class)->parse($contenido);
        } catch (Throwable) {
            $this->error('El archivo no contiene un CFDI XML válido.', 'xml');
        }

        $fecha = substr((string) $datos['fecha_emision'], 0, 10);
        validator(['uuid' => $datos['uuid'], 'fecha' => $fecha, 'total' => $datos['total']], [
            'uuid' => ['required', 'uuid'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'total' => ['required', 'numeric', 'between:0.01,999999999999.99'],
        ])->validate();

        return [
            'uuid' => strtoupper($datos['uuid']),
            'factura' => [
                'uuid' => strtoupper($datos['uuid']),
                'version' => $datos['version'],
                'serie' => $datos['serie'],
                'folio' => $datos['folio'],
                'fecha_emision' => $fecha,
                'tipo_comprobante' => $datos['tipo_comprobante'],
                'subtotal' => $datos['subtotal'],
                'descuento' => $datos['descuento'],
                'total' => $datos['total'],
                'moneda' => strtoupper($datos['moneda']),
                'tipo_cambio' => is_numeric($datos['tipo_cambio']) ? $datos['tipo_cambio'] : null,
                'forma_pago' => $datos['forma_pago_sat'],
                'metodo_pago' => $datos['metodo_pago'],
                'rfc_emisor' => $datos['emisor_rfc'],
                'emisor_rfc' => $datos['emisor_rfc'],
                'emisor_nombre' => $datos['emisor_nombre'],
                'rfc_receptor' => $datos['receptor_rfc'],
                'receptor_rfc' => $datos['receptor_rfc'],
                'receptor_nombre' => $datos['receptor_nombre'],
            ],
            'conceptos' => $datos['conceptos'],
        ];
    }

    private function rfcProveedor(OrdenCompra $orden): string
    {
        return strtoupper(trim((string) $orden->proveedor?->rfc));
    }

    private function error(string $mensaje, string $campo = 'factura_id'): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
