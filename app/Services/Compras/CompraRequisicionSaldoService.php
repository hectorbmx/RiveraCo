<?php

namespace App\Services\Compras;

use App\Models\ObraRequisicion;
use App\Models\ObraRequisicionDetalle;
use App\Models\OrdenCompra;
use App\Models\OrdenCompraDetalle;
use App\Models\Producto;
use App\Support\Inventario\UnidadMedidaCatalogo;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CompraRequisicionSaldoService
{
    public const ESTADOS_SURTIBLES = ['autorizada', 'en_surtido', 'surtida_parcial'];

    // Invocar dentro de la transacción de OC/recepción. Orden global: cabeceras y después partidas.
    private function bloquear(Collection $ids): Collection
    {
        $cabeceras = ObraRequisicionDetalle::whereIn('id', $ids)->pluck('obra_requisicion_id');
        $requisiciones = ObraRequisicion::whereIn('id', $cabeceras)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        return ObraRequisicionDetalle::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()
            ->each(fn ($detalle) => $detalle->setRelation('requisicion', $requisiciones->get($detalle->obra_requisicion_id)))
            ->keyBy('id');
    }

    private function comprobar(OrdenCompra $orden, OrdenCompraDetalle $compra, ?ObraRequisicionDetalle $partida, string $unidad): void
    {
        $requisicion = $partida?->requisicion;
        $origenCoincide = match ($partida?->item_type) {
            ObraRequisicionDetalle::TIPO_INSUMO_CIVIL => $partida->obra_civil_insumo_id
                && (int) $partida->obra_civil_insumo_id === (int) $compra->obra_civil_insumo_id,
            'producto' => (int) $partida->item_id === (int) $compra->producto_id,
            default => false,
        };
        if ($orden->modalidad_entrega !== OrdenCompra::ENTREGA_OBRA_DIRECTA
            || ! $requisicion || (int) $requisicion->obra_id !== (int) $orden->obra_id
            || ($orden->solicitud_compra_requisicion_id
                && (int) $orden->solicitudCompraRequisicion->obra_requisicion_id !== (int) $requisicion->id)
            || !$origenCoincide
            || ! in_array($requisicion->estado, self::ESTADOS_SURTIBLES, true)
            || ! $requisicion->autorizado_por || ! $requisicion->autorizado_at
            || (int) $requisicion->autorizado_por === (int) $requisicion->solicitado_por
            || in_array($partida->estado, ['rechazada', 'cancelada'], true)
            || (float) $partida->cantidad_autorizada <= 0
            || UnidadMedidaCatalogo::equivalente($partida->unidad) !== UnidadMedidaCatalogo::equivalente($unidad)) {
            $this->error('Selecciona una partida de material autorizada por otro usuario, de la misma obra y producto, en unidad base.');
        }
    }

    public function validarVinculo(OrdenCompra $orden, OrdenCompraDetalle $compra): void
    {
        if (! $compra->obra_requisicion_detalle_id) return;
        if ((float) $compra->cantidad_recibida > 0) {
            $this->error('No puedes modificar una partida vinculada que ya tiene recepciones.');
        }
        $partida = $this->bloquear(collect([$compra->obra_requisicion_detalle_id]))->get($compra->obra_requisicion_detalle_id);
        $esCivil = $partida?->item_type === ObraRequisicionDetalle::TIPO_INSUMO_CIVIL;
        $producto = $esCivil ? null : $compra->producto()->first();
        if (!$producto && !$esCivil) $this->error('La requisición requiere un producto de catálogo.');
        $base = UnidadMedidaCatalogo::normalizar($producto ? ($producto->unidad_base ?: $producto->unidad) : $partida->unidad);
        $unidad = UnidadMedidaCatalogo::normalizar($compra->unidad) ?: $base;
        if (!$base || !$unidad) $this->error('El producto debe tener una unidad de inventario compatible con el insumo.');
        $mismaUnidad = UnidadMedidaCatalogo::equivalente($unidad) === UnidadMedidaCatalogo::equivalente($base);
        $factor = $mismaUnidad ? 1 : (float) $producto?->cantidad_por_unidad_compra;
        if (! $mismaUnidad && ($esCivil || UnidadMedidaCatalogo::equivalente($unidad) !== UnidadMedidaCatalogo::equivalente($producto?->unidad_compra) || $factor <= 0)) {
            $this->error('Configura la conversión de compra a la unidad base del producto.');
        }
        $this->comprobar($orden, $compra, $partida, $base);
        $cantidad = $compra->cantidadImputableRequisicion((float) $compra->cantidad) * $factor;
        $this->comprobarSaldo($partida, $cantidad);
        $compras = $this->comprasActivas(collect([$partida->id]), true, $compra->id);
        if ($cantidad > $this->saldoPendienteCompra($partida, $producto, $compras->get($partida->id, collect())) + 0.000001) {
            $this->error('La cantidad excede el saldo pendiente de compra. Revisa las demás órdenes vinculadas.');
        }
    }

    public function comprasActivas(Collection $partidas, bool $bloquear = false, ?int $excluirDetalle = null): Collection
    {
        return OrdenCompraDetalle::query()
            ->whereIn('obra_requisicion_detalle_id', $partidas)
            ->whereHas('orden', fn ($q) => $q->whereRaw("UPPER(estado) <> 'CANCELADA'"))
            ->when($excluirDetalle !== null, fn ($q) => $q->whereKeyNot($excluirDetalle))
            ->when($bloquear, fn ($q) => $q->lockForUpdate())
            ->get()->groupBy('obra_requisicion_detalle_id');
    }

    public function saldoPendienteCompra(ObraRequisicionDetalle $partida, ?Producto $producto, Collection $compras): float
    {
        $unidad = UnidadMedidaCatalogo::equivalente($partida->unidad);
        $comprometido = $compras->sum(function (OrdenCompraDetalle $detalle) use ($producto, $unidad) {
            $mismaUnidad = !$detalle->unidad || UnidadMedidaCatalogo::equivalente($detalle->unidad) === $unidad;
            $factor = $mismaUnidad ? 1 : (float) $producto?->cantidad_por_unidad_compra;

            $imputable = $detalle->cantidadImputableRequisicion((float) $detalle->cantidad);

            return max(0, $imputable - (float) $detalle->cantidad_recibida) * $factor;
        });

        return round((float) $partida->cantidad_autorizada - (float) $partida->cantidad_surtida - $comprometido, 3);
    }

    public function aplicarEntrega(OrdenCompra $orden, Collection $lineas): void
    {
        $vinculadas = $lineas->filter(fn ($linea) => $linea['detalle']->obra_requisicion_detalle_id)
            ->map(function ($linea) {
                $detalle = $linea['detalle'];
                $antes = (float) $detalle->cantidad_recibida;
                $linea['cantidad_imputable'] = $this->diferenciaImputable($detalle, $antes, $antes + $linea['cantidad'], $linea['factor_inventario']);

                return $linea;
            })->filter(fn ($linea) => $linea['cantidad_imputable'] > 0);
        if ($vinculadas->isEmpty()) return;
        $partidas = $this->bloquear($vinculadas->pluck('detalle.obra_requisicion_detalle_id')->unique());
        foreach ($vinculadas->groupBy(fn ($linea) => $linea['detalle']->obra_requisicion_detalle_id) as $id => $grupo) {
            $partida = $partidas->get($id);
            foreach ($grupo as $linea) $this->comprobar($orden, $linea['detalle'], $partida, $linea['unidad_inventario']);
            $cantidad = round((float) $grupo->sum('cantidad_imputable'), 3);
            $this->comprobarSaldo($partida, $cantidad);
            $partida->cantidad_surtida = round((float) $partida->cantidad_surtida + $cantidad, 3);
            $partida->estado = (float) $partida->cantidad_surtida >= (float) $partida->cantidad_autorizada ? 'surtida' : 'surtida_parcial';
            $partida->save();
        }
    }

    public function diferenciaImputable(OrdenCompraDetalle $detalle, float $desde, float $hasta, float $factor): float
    {
        $antes = round($detalle->cantidadImputableRequisicion($desde) * $factor, 3);
        $despues = round($detalle->cantidadImputableRequisicion($hasta) * $factor, 3);

        return round($despues - $antes, 3);
    }

    private function comprobarSaldo(ObraRequisicionDetalle $partida, float $cantidad): void
    {
        $saldo = round((float) $partida->cantidad_autorizada - (float) $partida->cantidad_surtida, 3);
        if (! is_finite($cantidad) || $cantidad <= 0 || $cantidad > $saldo + 0.000001) {
            $this->error('La cantidad excede el saldo autorizado pendiente de surtir de la requisición.');
        }
    }

    private function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['obra_requisicion_detalle_id' => $mensaje]);
    }
}
