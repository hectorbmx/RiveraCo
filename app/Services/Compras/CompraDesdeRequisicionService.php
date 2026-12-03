<?php

namespace App\Services\Compras;

use App\Models\Obra;
use App\Models\ObraRequisicion;
use App\Models\ObraRequisicionDetalle;
use App\Models\OrdenCompra;
use App\Models\Producto;
use App\Services\OrdenCompraTotalesService;
use App\Support\Inventario\UnidadMedidaCatalogo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompraDesdeRequisicionService
{
    public function __construct(private CompraRequisicionSaldoService $saldos)
    {
    }

    public function opciones(Obra $obra): Collection
    {
        return $this->autorizadas()->where('obra_id', $obra->id)
            ->with(['tipo', 'partidaPresupuestal', 'detalles' => fn ($q) => $q->whereIn('item_type', ObraRequisicionDetalle::TIPOS_COMPRABLES)->whereColumn('cantidad_autorizada', '>', 'cantidad_surtida')])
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
                    'es_civil' => $requisicion->esDeInsumosCiviles(),
                    'almacen_id' => $requisicion->tipo?->almacen_id,
                    'partida_id' => $partida?->id,
                    'partida' => $partida ? $partida->partida . ' · ' . $partida->concepto : null,
                    'materiales' => $materiales,
                ];
            })->filter(fn (array $item) => $item['materiales']->isNotEmpty())->values();
    }

    public function solicitudesPendientes(): Collection
    {
        $solicitudes = collect();

        $this->autorizadas()
            ->whereHas('solicitudCompra')
            ->whereHas('obra')
            ->with([
                'obra:id,nombre,clave_obra',
                'solicitudCompra',
                'detalles' => fn ($q) => $q->whereIn('item_type', ObraRequisicionDetalle::TIPOS_COMPRABLES)
                    ->whereColumn('cantidad_autorizada', '>', 'cantidad_surtida'),
            ])
            ->chunkByIdDesc(100, function (Collection $requisiciones) use ($solicitudes) {
                $materiales = $this->pendientes($requisiciones->flatMap->detalles)
                    ->groupBy('partida.obra_requisicion_id');

                foreach ($requisiciones as $requisicion) {
                    if ($lineas = $materiales->get($requisicion->id)) {
                        $solicitudes->push([
                            'solicitud' => $requisicion->solicitudCompra,
                            'requisicion' => $requisicion,
                            'materiales' => $lineas,
                        ]);
                    }
                }
            });

        return $solicitudes;
    }

    public function bloquear(int $obraId, int $requisicionId): ObraRequisicion
    {
        $requisicion = $this->autorizadas()->where('obra_id', $obraId)->whereKey($requisicionId)->lockForUpdate()->first();
        if (!$requisicion) {
            $this->error('Selecciona una requisición autorizada de la obra.');
        }

        return $requisicion;
    }

    public function cargar(OrdenCompra $orden, ObraRequisicion $requisicion): void
    {
        $partidas = $requisicion->detalles()->whereIn('item_type', ObraRequisicionDetalle::TIPOS_COMPRABLES)
            ->with('insumoCivil.import')->orderBy('id')->lockForUpdate()->get();
        $lineas = $this->pendientes($partidas, true);
        if ($lineas->isEmpty()) {
            $this->error('La requisición ya no tiene materiales pendientes de compra.');
        }

        $productoIds = $lineas->pluck('producto.id')->filter()->unique();
        $precios = $productoIds->isEmpty() ? collect() : DB::table('producto_proveedor')
            ->where('proveedor_id', $orden->proveedor_id)->where('moneda', $orden->moneda)->where('activo', true)
            ->whereIn('producto_id', $productoIds)->pluck('precio_lista', 'producto_id');

        foreach ($lineas as $linea) {
            $producto = $linea['producto'];
            $partida = $linea['partida'];
            $cantidad = $linea['cantidad'];
            $insumo = $partida->insumoCivil;
            $esCivil = $partida->item_type === ObraRequisicionDetalle::TIPO_INSUMO_CIVIL;
            $presentacion = $partida->presentacion_comercial;
            $comercial = [];
            if ($presentacion) {
                $piezas = (int) round($partida->piezasEquivalentes($cantidad));
                $comercial = [
                    'unidad_cotizacion' => 'KG',
                    'presentacion_por_piezas' => true,
                    'commercial_request' => [
                        'items' => [$presentacion + ['commercial_quantity' => $piezas, 'unidad_compra' => 'PZA']],
                        'total_commercial_quantity' => $piezas,
                        'total_kg' => $cantidad,
                        'converted_quantity' => $cantidad,
                        'converted_unit' => 'KG',
                    ],
                ];
            }
            $precio = $producto && (!$producto->unidad_compra || UnidadMedidaCatalogo::equivalente($producto->unidad_compra) === UnidadMedidaCatalogo::equivalente($partida->unidad))
                ? max(0, (float) ($precios[$producto->id] ?? 0))
                : 0;

            $orden->detalles()->create([
                'obra_requisicion_detalle_id' => $partida->id,
                ...($insumo ? [
                    'obra_civil_insumo_id' => $insumo->id,
                    'obra_civil_insumo_snapshot' => [
                        ...$insumo->only(['obra_civil_insumo_import_id', 'source_row', 'tipo', 'codigo', 'concepto', 'unidad', 'cantidad_presupuestada', 'precio_unitario', 'importe_importado', 'importe_calculado']),
                        'filename' => $insumo->import?->filename,
                        'sheet_name' => $insumo->import?->sheet_name,
                        ...$comercial,
                    ],
                ] : []),
                'producto_id' => $producto?->id,
                'legacy_prod_id' => $producto?->legacy_prod_id,
                'descripcion' => $partida->descripcion,
                'unidad' => $esCivil ? UnidadMedidaCatalogo::equivalente($partida->unidad) : $partida->unidad,
                'cantidad' => $cantidad,
                'precio_unitario' => $precio,
                'importe' => round($cantidad * $precio, 2),
                'iva' => $orden->iva,
                'tipo_cambio' => $orden->tipo_cambio,
                'notas' => 'Requisición ' . $requisicion->folio,
            ]);
        }

        if ($requisicion->solicitudCompra) {
            $orden->solicitudCompraRequisicion()->associate($requisicion->solicitudCompra);
        }
        OrdenCompraTotalesService::recalcular($orden);
    }

    private function autorizadas(): Builder
    {
        return ObraRequisicion::query()
            ->whereIn('estado', CompraRequisicionSaldoService::ESTADOS_SURTIBLES)
            ->whereNotNull('autorizado_at')->whereColumn('autorizado_por', '<>', 'solicitado_por');
    }

    private function pendientes(Collection $partidas, bool $bloquear = false): Collection
    {
        if ($partidas->isEmpty()) {
            return collect();
        }

        $productoIds = $partidas->where('item_type', 'producto')->pluck('item_id')->filter()->unique();
        $productos = $productoIds->isEmpty() ? collect() : Producto::query()->whereIn('id', $productoIds)->get()->keyBy('id');
        $compras = $this->saldos->comprasActivas($partidas->pluck('id'), $bloquear);

        return $partidas->map(function ($partida) use ($productos, $compras) {
            $esCivil = $partida->item_type === ObraRequisicionDetalle::TIPO_INSUMO_CIVIL;
            $producto = $esCivil ? null : $productos->get($partida->item_id);
            $unidad = UnidadMedidaCatalogo::equivalente($partida->unidad);
            if (!$unidad || in_array($partida->estado, ['cancelada', 'rechazada'], true)
                || ($esCivil && !$partida->obra_civil_insumo_id)
                || (!$esCivil && (!$producto || $unidad !== UnidadMedidaCatalogo::equivalente($producto->unidad_base ?: $producto->unidad)))) {
                return null;
            }

            return [
                'partida' => $partida,
                'producto' => $producto,
                'cantidad' => $this->saldos->saldoPendienteCompra($partida, $producto, $compras->get($partida->id, collect())),
            ];
        })->filter(fn (?array $linea) => $linea && $linea['cantidad'] > 0);
    }

    private function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['obra_requisicion_id' => $mensaje]);
    }
}
