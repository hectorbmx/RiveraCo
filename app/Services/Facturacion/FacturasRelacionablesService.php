<?php

namespace App\Services\Facturacion;

use App\Models\Cliente;
use App\Models\SatCfdi;
use App\Models\SatEmpresa;
use App\Models\SatFactura;
use Illuminate\Support\Collection;

class FacturasRelacionablesService
{
    public function buscar(array $data, ?Cliente $cliente, ?SatEmpresa $empresa = null, bool $anticipo = false): Collection
    {
        $q = trim((string) ($data['q'] ?? ''));
        $clienteRfc = $cliente ? self::normalizarRfc($cliente->rfc) : null;
        $empresaRfc = $empresa ? self::normalizarRfc($empresa->rfc) : null;

        $facturas = SatFactura::query()
            ->with(['empresa', 'cliente'])
            ->when(!empty($data['tipo_comprobante']), fn ($query) => $query->where('tipo_comprobante', $data['tipo_comprobante']))
            ->whereNotNull('uuid')
            ->where('uuid', '!=', '')
            ->whereIn('estado', $anticipo ? ['timbrada'] : ['timbrada', 'cancelacion_solicitada'])
            ->when($cliente, fn ($query) => $query->where('cliente_id', $cliente->id))
            ->when($empresa, fn ($query) => $query->where('sat_empresa_id', $empresa->id))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($subquery) use ($q) {
                    $subquery
                        ->where('uuid', 'like', "%{$q}%")
                        ->orWhere('serie', 'like', "%{$q}%")
                        ->orWhere('folio', 'like', "%{$q}%")
                        ->orWhere('receptor_rfc', 'like', "%{$q}%")
                        ->orWhere('receptor_nombre', 'like', "%{$q}%");
                });
            })
            ->latest('fecha_emision')
            ->limit(30)
            ->get()
            ->map(fn (SatFactura $factura) => [
                'source' => 'sat_facturas',
                'source_label' => 'Facturapi',
                'id' => $factura->id,
                'uuid' => $factura->uuid,
                'serie' => $factura->serie,
                'folio' => $factura->folio,
                'fecha' => optional($factura->fecha_emision)->format('Y-m-d'),
                'fecha_formateada' => optional($factura->fecha_emision)->format('d/m/Y'),
                'emisor_rfc' => $factura->empresa?->rfc,
                'emisor_nombre' => $factura->empresa?->nombre,
                'receptor_rfc' => $factura->receptor_rfc,
                'receptor_nombre' => $factura->receptor_nombre,
                'tipo_comprobante' => $factura->tipo_comprobante,
                'subtotal' => (float) $factura->subtotal,
                'total' => (float) $factura->total,
                'moneda' => $factura->moneda ?? 'MXN',
                'estado' => $factura->estado,
            ]);

        $cfdis = SatCfdi::query()
            ->when($anticipo, function ($query) use ($clienteRfc, $empresa) {
                if (! $clienteRfc) {
                    $query->whereRaw('1 = 0');
                }
                if (! $empresa) {
                    $emisores = SatEmpresa::query()->select('rfc');
                    $query->where(fn ($q) => $q->whereIn('rfc_emisor', $emisores)->orWhereIn('emisor_rfc', $emisores));
                }
                $query->whereNotIn('uuid', SatFactura::query()->select('uuid')->whereNotNull('uuid')->where('estado', '!=', 'timbrada'));
            })
            ->when(!empty($data['tipo_comprobante']), fn ($query) => $query->where('tipo_comprobante', $data['tipo_comprobante']))
            ->whereNotNull('uuid')
            ->where('uuid', '!=', '')
            ->when($clienteRfc, function ($query) use ($clienteRfc) {
                $query->where(function ($subquery) use ($clienteRfc) {
                    $subquery
                        ->where('receptor_rfc', $clienteRfc)
                        ->orWhere('rfc_receptor', $clienteRfc);
                });
            })
            ->when($empresaRfc, function ($query) use ($empresaRfc) {
                $query->where(function ($subquery) use ($empresaRfc) {
                    $subquery
                        ->where('rfc_emisor', $empresaRfc)
                        ->orWhere('emisor_rfc', $empresaRfc);
                });
            })
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($subquery) use ($q) {
                    $subquery
                        ->where('uuid', 'like', "%{$q}%")
                        ->orWhere('serie', 'like', "%{$q}%")
                        ->orWhere('folio', 'like', "%{$q}%")
                        ->orWhere('receptor_rfc', 'like', "%{$q}%")
                        ->orWhere('receptor_nombre', 'like', "%{$q}%")
                        ->orWhere('emisor_rfc', 'like', "%{$q}%")
                        ->orWhere('emisor_nombre', 'like', "%{$q}%");
                });
            })
            ->latest('fecha_emision')
            ->limit(30)
            ->get()
            ->map(fn (SatCfdi $cfdi) => [
                'source' => 'sat_cfdis',
                'source_label' => 'SAT',
                'id' => $cfdi->id,
                'uuid' => $cfdi->uuid,
                'serie' => $cfdi->serie,
                'folio' => $cfdi->folio,
                'fecha' => optional($cfdi->fecha_emision)->format('Y-m-d'),
                'fecha_formateada' => optional($cfdi->fecha_emision)->format('d/m/Y'),
                'emisor_rfc' => $cfdi->emisor_rfc ?: $cfdi->rfc_emisor,
                'emisor_nombre' => $cfdi->emisor_nombre,
                'receptor_rfc' => $cfdi->receptor_rfc ?: $cfdi->rfc_receptor,
                'receptor_nombre' => $cfdi->receptor_nombre,
                'tipo_comprobante' => $cfdi->tipo_comprobante,
                'subtotal' => (float) $cfdi->subtotal,
                'total' => (float) $cfdi->total,
                'moneda' => $cfdi->moneda ?? 'MXN',
                'estado' => null,
            ]);

        $items = $facturas
            ->concat($cfdis)
            ->filter(fn ($item) => !empty($item['uuid']))
            ->unique(fn ($item) => strtoupper($item['uuid']))
            ->sortByDesc(fn ($item) => $item['fecha'] ?? '')
            ->take(30)
            ->values();

        return $items;
    }

    private static function normalizarRfc(?string $rfc): string
    {
        return preg_replace('/[^A-Z0-9&Ñ]/u', '', strtoupper(trim((string) $rfc))) ?? '';
    }
}
