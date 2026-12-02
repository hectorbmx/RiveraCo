<?php

namespace App\Services\Compras;

use App\Models\Obra;
use App\Models\ObraRequisicion;
use App\Models\OrdenCompra;
use App\Models\OrdenCompraDetalle;
use App\Models\Producto;
use App\Services\OrdenCompraTotalesService;
use App\Support\Inventario\UnidadMedidaCatalogo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompraDesdeRequisicionService
{
    public function opciones(Obra $obra): Collection
    {
        return $this->autorizadas($obra->id)
            ->with(['tipo', 'partidaPresupuestal', 'detalles' => fn ($q) => $q->where('item_type', 'producto')->whereColumn('cantidad_autorizada', '>', 'cantidad_surtida')])
            ->orderByDesc('id')->get()
            ->map(function (ObraRequisicion $requisicion) {
                $partida = $requisicion->partidaPresupuestal;
                $materiales = $this->pendientes($requisicion->detalles)->map(fn (array $linea) => [
                    'descripcion' => $linea['partida']->descripcion,
                    'cantidad' => $linea['cantidad'],
                    'unidad' => $linea['partida']->unidad,
                ])->values();

                return [
                    'id' => $requisicion->id,
                    'folio' => $requisicion->folio,
                    'almacen_id' => $requisicion->tipo?->almacen_id,
                    'partida_id' => $partida?->id,
                    'partida' => $partida ? $partida->partida . ' · ' . $partida->concepto : null,
                    'materiales' => $materiales,
                ];
            })->filter(fn (array $item) => $item['materiales']->isNotEmpty())->values();
    }

    public function bloquear(int $obraId, int $requisicionId): ObraRequisicion
    {
        $requisicion = $this->autorizadas($obraId)->whereKey($requisicionId)->lockForUpdate()->first();
        if (!$requisicion) {
            $this->error('Selecciona una requisición autorizada de la obra.');
        }

        return $requisicion;
    }

    public function cargar(OrdenCompra $orden, ObraRequisicion $requisicion): void
    {
        $partidas = $requisicion->detalles()->where('item_type', 'producto')->orderBy('id')->lockForUpdate()->get();
        $lineas = $this->pendientes($partidas, true);
        if ($lineas->isEmpty()) {
            $this->error('La requisición ya no tiene materiales pendientes de compra.');
        }

        $precios = DB::table('producto_proveedor')
            ->where('proveedor_id', $orden->proveedor_id)->where('moneda', $orden->moneda)->where('activo', true)
            ->whereIn('producto_id', $lineas->pluck('producto.id'))->pluck('precio_lista', 'producto_id');

        foreach ($lineas as $linea) {
            $producto = $linea['producto'];
            $partida = $linea['partida'];
            $cantidad = $linea['cantidad'];
            $precio = !$producto->unidad_compra || UnidadMedidaCatalogo::equivalente($producto->unidad_compra) === UnidadMedidaCatalogo::equivalente($partida->unidad)
                ? max(0, (float) ($precios[$producto->id] ?? 0))
                : 0;

            $orden->detalles()->create([
                'obra_requisicion_detalle_id' => $partida->id,
                'producto_id' => $producto->id,
                'legacy_prod_id' => $producto->legacy_prod_id,
                'descripcion' => $partida->descripcion,
                'unidad' => $partida->unidad,
                'cantidad' => $cantidad,
                'precio_unitario' => $precio,
                'importe' => round($cantidad * $precio, 2),
                'iva' => $orden->iva,
                'tipo_cambio' => $orden->tipo_cambio,
                'notas' => 'Requisición ' . $requisicion->folio,
            ]);
        }

        OrdenCompraTotalesService::recalcular($orden);
    }

    private function autorizadas(int $obraId)
    {
        return ObraRequisicion::query()->where('obra_id', $obraId)
            ->whereIn('estado', CompraRequisicionSaldoService::ESTADOS_SURTIBLES)
            ->whereNotNull('autorizado_at')->whereColumn('autorizado_por', '<>', 'solicitado_por');
    }

    private function pendientes(Collection $partidas, bool $bloquear = false): Collection
    {
        if ($partidas->isEmpty()) {
            return collect();
        }

        $productos = Producto::query()->whereIn('id', $partidas->pluck('item_id'))->get()->keyBy('id');
        $compras = OrdenCompraDetalle::query()->whereIn('obra_requisicion_detalle_id', $partidas->pluck('id'))
            ->whereHas('orden', fn ($q) => $q->whereRaw("UPPER(estado) <> 'CANCELADA'"))
            ->when($bloquear, fn ($q) => $q->lockForUpdate())->get()
            ->groupBy('obra_requisicion_detalle_id');

        return $partidas->map(function ($partida) use ($productos, $compras) {
            $producto = $productos->get($partida->item_id);
            $unidad = UnidadMedidaCatalogo::equivalente($partida->unidad);
            if (!$producto || !$unidad || in_array($partida->estado, ['cancelada', 'rechazada'], true)
                || $unidad !== UnidadMedidaCatalogo::equivalente($producto->unidad_base ?: $producto->unidad)) {
                return null;
            }

            $comprometido = ($compras->get($partida->id) ?? collect())->sum(function ($detalle) use ($producto, $unidad) {
                $mismaUnidad = !$detalle->unidad || UnidadMedidaCatalogo::equivalente($detalle->unidad) === $unidad;
                $factor = $mismaUnidad ? 1 : (float) $producto->cantidad_por_unidad_compra;

                return max(0, (float) $detalle->cantidad - (float) $detalle->cantidad_recibida) * $factor;
            });

            return [
                'partida' => $partida,
                'producto' => $producto,
                'cantidad' => round((float) $partida->cantidad_autorizada - (float) $partida->cantidad_surtida - $comprometido, 3),
            ];
        })->filter(fn (?array $linea) => $linea && $linea['cantidad'] > 0);
    }

    private function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['obra_requisicion_id' => $mensaje]);
    }
}
