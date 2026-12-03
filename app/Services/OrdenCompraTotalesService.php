<?php

namespace App\Services;

use App\Models\OrdenCompra;
use App\Models\OrdenCompraDetalle;
use Illuminate\Support\Facades\DB;

class OrdenCompraTotalesService
{
    public static function importesDetalle(OrdenCompraDetalle $detalle): array
    {
        $bruto = round((float) $detalle->precio_unitario * (float) $detalle->cantidad, 2);
        $descuento = round((float) $detalle->descuento_importe, 2);
        $subtotal = round((float) ($detalle->importe ?? ($bruto - $descuento)), 2);
        $ivaCalculado = round(($subtotal * (float) $detalle->iva) / 100, 2);
        $ivaEfectivo = $detalle->iva_importe_manual === null ? $ivaCalculado : (float) $detalle->iva_importe_manual;

        return [
            'subtotal_bruto' => $bruto,
            'descuento_calculado' => $descuento,
            'subtotal' => $subtotal,
            'iva_calculado' => $ivaCalculado,
            'iva_efectivo' => $ivaEfectivo,
            'total' => round($subtotal + $ivaEfectivo + (float) $detalle->otros_impuestos - (float) $detalle->retenciones, 2),
        ];
    }

    public static function recalcular(OrdenCompra $oc): void
    {
        $partidas = DB::table('orden_compra_detalles')->where('orden_compra_id', $oc->id)
            ->selectRaw('COALESCE(importe, ROUND(precio_unitario * cantidad, 2) - COALESCE(descuento_importe, 0)) as subtotal, iva, iva_importe_manual, otros_impuestos, retenciones');

        $totales = DB::query()->fromSub($partidas, 'partidas')->selectRaw('
            COALESCE(SUM(subtotal), 0) as subtotal,
            COALESCE(SUM(ROUND(COALESCE(iva_importe_manual, subtotal * iva / 100.0), 2)), 0) as iva_monto,
            COALESCE(SUM(otros_impuestos), 0) as otros_impuestos,
            COALESCE(SUM(retenciones), 0) as retenciones
        ')->first();

        $oc->subtotal = (float) $totales->subtotal;
        $oc->otros_impuestos = (float) $totales->otros_impuestos;
        $oc->total = max(0, round($totales->subtotal + $totales->iva_monto + $totales->otros_impuestos - $totales->retenciones, 2));
        $oc->save();
    }
}
