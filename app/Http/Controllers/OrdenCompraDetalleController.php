<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrdenCompraDetalleRequest;
use App\Http\Requests\UpdateOrdenCompraDetalleRequest;
use App\Models\OrdenCompra;
use App\Models\OrdenCompraDetalle;
use App\Models\ObraCivilInsumo;
use App\Models\Producto;
use App\Models\TipoRetencion;
use App\Services\OrdenCompraTotalesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Support\Inventario\UnidadMedidaCatalogo;


class OrdenCompraDetalleController extends Controller
{
    public function store(StoreOrdenCompraDetalleRequest $request, $ordenCompraId)
{
    $oc = OrdenCompra::findOrFail($ordenCompraId);

    if (in_array($oc->estado_normalizado, ['autorizada', 'verificada', 'cancelada'], true)) {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'La orden ya no permite agregar partidas.'], 409);
        }
        return back()->with(
            'error',
            'No puedes modificar detalles en una orden autorizada, verificada o cancelada.'
        );
    }

    logger()->info('OC Detalle request', $request->all());

    return DB::transaction(function () use ($request, $oc) {
        $oc = OrdenCompra::whereKey($oc->id)->lockForUpdate()->firstOrFail();
        if (in_array($oc->estado_normalizado, ['autorizada', 'verificada', 'cancelada'], true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'La orden ya no permite agregar partidas.'], 409);
            }
            return back()->with('error', 'No puedes modificar una orden autorizada, verificada o cancelada.');
        }
        $fuente = $request->input('fuente_material');
        if ($fuente) {
            $request->validate(match ($fuente) {
                'explosion' => ['obra_civil_insumo_id' => ['required'], 'producto_id' => ['prohibited']],
                'catalogo' => ['producto_id' => ['required'], 'obra_civil_insumo_id' => ['prohibited']],
            } + ['civil_concept_id' => ['prohibited'], 'unidad' => ['required']], [], ['obra_civil_insumo_id' => 'insumo de la explosión', 'producto_id' => 'producto del catálogo']);
        }
        $fueraExplosion = $request->boolean('fuera_explosion_civil');
        if ($fueraExplosion && ($fuente !== 'catalogo' || $request->filled('obra_requisicion_detalle_id')
            || !$oc->obra?->admiteExplosionInsumos())) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'fuera_explosion_civil' => 'Selecciona un producto del catálogo para agregarlo como insumo extra de la obra.',
            ]);
        }
        if ($fueraExplosion || ($oc->solicitud_compra_requisicion_id && !$request->filled('obra_requisicion_detalle_id'))) {
            $request->validate(['notas' => ['required']], [], ['notas' => 'motivo del material adicional']);
        }

        $cantidad = (float) $request->cantidad;
        $precio = (float) $request->precio_unitario;
        $importes = $this->calcularImportesPartida($cantidad, $precio, (float) $request->descuento_porcentaje, $request->filled('importe') ? (float) $request->importe : null);
        $descuentoPorcentaje = $importes['descuento_porcentaje'];
        $descuentoImporte = $importes['descuento_importe'];
        $importe = $importes['importe'];

        $tipoRetencion = null;
        $retencionPorcentaje = 0;
        $retencionImporte = 0;

        if ($request->filled('tipo_retencion_id')) {
            $tipoRetencion = TipoRetencion::query()
                ->where('activo', true)
                ->findOrFail($request->integer('tipo_retencion_id'));

            $retencionPorcentaje = (float) $tipoRetencion->porcentaje;

            $retencionImporte = round(
                $importe * ($retencionPorcentaje / 100),
                2
            );
        }

        $civilConcept = null;
        $obraCivilInsumo = $this->resolveObraCivilInsumo($request, $oc);

        if (!$obraCivilInsumo && $request->filled('civil_concept_id')) {
            $civilConcept = \App\Models\CivilConcept::query()
                ->with('partida.building.catalogImport')
                ->where('id', $request->integer('civil_concept_id'))
                ->where('is_active', true)
                ->whereHas('partida.building.catalogImport', function ($query) use ($oc) {
                    $query->where('obra_id', $oc->obra_id)
                        ->whereIn('status', ['imported', 'validated']);
                })
                ->firstOrFail();
        }

        $producto = ($civilConcept || $obraCivilInsumo)
            ? null
            : $this->resolveProductoDetalleCompra($request, $oc);

        $detalle = new OrdenCompraDetalle();
        $detalle->orden_compra_id = $oc->id;
        $detalle->obra_requisicion_detalle_id = $request->input('obra_requisicion_detalle_id');
        $detalle->producto_id = $producto?->id;
        $detalle->civil_concept_id = $obraCivilInsumo ? null : $civilConcept?->id;
        $detalle->obra_civil_insumo_id = $obraCivilInsumo?->id;
        if ($fueraExplosion) {
            $detalle->fuera_explosion_civil = true;
        }
        $detalle->legacy_prod_id = ($civilConcept || $obraCivilInsumo) ? null : $request->legacy_prod_id;
        $detalle->descripcion = $request->descripcion;
        $unidadInsumo = $fuente === 'explosion' ? UnidadMedidaCatalogo::normalizar($obraCivilInsumo->unidad) : null;
        if ($unidadInsumo && UnidadMedidaCatalogo::equivalente($unidadInsumo) !== UnidadMedidaCatalogo::equivalente($request->unidad)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'unidad' => 'Captura el insumo en la unidad de la explosión: '.$unidadInsumo.'.',
            ]);
        }
        $detalle->unidad = $unidadInsumo ?: $request->unidad;
        $detalle->cantidad = $cantidad;
        $detalle->precio_unitario = $precio;
        $detalle->descuento_porcentaje = $descuentoPorcentaje;
        $detalle->descuento_importe = $descuentoImporte;
        $detalle->importe = $importe;
        $detalle->iva = $request->filled('iva')
            ? (float) $request->iva
            : 0;
        $detalle->iva_importe_manual = $request->filled('iva_importe_manual')
            ? (float) $request->iva_importe_manual
            : null;

        $detalle->tipo_retencion_id = $tipoRetencion?->id;
        $detalle->retencion_porcentaje = $retencionPorcentaje;
        $detalle->retenciones = $retencionImporte;

        $detalle->otros_impuestos = $request->filled('otros_impuestos')
            ? (float) $request->otros_impuestos
            : 0;

        if (is_null($detalle->tipo_cambio)) {
            $detalle->tipo_cambio = $oc->tipo_cambio;
        }

        $detalle->notas = $request->notas;

        if ($civilConcept) {
            $detalle->obra_civil_insumo_snapshot = null;
            $partida = $civilConcept->partida;
            $building = $partida?->building;
            $import = $building?->catalogImport;

            $detalle->civil_concept_snapshot = [
                'civil_catalog_import_id' => $import?->id,
                'filename' => $import?->filename,
                'building' => $building?->name,
                'partida_id' => $partida?->id,
                'partida_code' => $partida?->code,
                'partida_name' => $partida?->name,
                'excel_code' => $civilConcept->excel_code,
                'description' => $civilConcept->description,
                'unit' => $civilConcept->unit,
                'budget_quantity' => (float) $civilConcept->budget_quantity,
                'unit_price' => (float) $civilConcept->unit_price,
                'budget_amount' => (float) $civilConcept->budget_amount,
            ];
        }

        if ($obraCivilInsumo) {
            $detalle->civil_concept_snapshot = null;
            $detalle->obra_civil_insumo_snapshot = $this->buildObraCivilInsumoSnapshot($obraCivilInsumo);
        }

        app(\App\Services\Compras\CompraRequisicionSaldoService::class)->validarVinculo($oc, $detalle);
        $detalle->save();

        logger()->info('OC Detalle guardado', [
            'oc_id' => $oc->id,
            'detalle_id' => $detalle->id,
            'proveedor_id' => $oc->proveedor_id,
            'producto_id' => $detalle->producto_id,
            'civil_concept_id' => $detalle->civil_concept_id,
            'obra_civil_insumo_id' => $detalle->obra_civil_insumo_id,
            'legacy_prod_id' => $detalle->legacy_prod_id,
            'descripcion' => $detalle->descripcion,
            'precio_unitario' => $detalle->precio_unitario,
            'tipo_retencion_id' => $detalle->tipo_retencion_id,
            'retencion_porcentaje' => $detalle->retencion_porcentaje,
            'retenciones' => $detalle->retenciones,
        ]);

        $this->syncProductoProveedorDesdeDetalle($oc, $detalle);

        OrdenCompraTotalesService::recalcular($oc);

        if ($request->expectsJson()) {
            $detalle->loadMissing(['producto', 'tipoRetencion', 'requisicionDetalle']);
            $detalle->forceFill(OrdenCompraTotalesService::importesDetalle($detalle));

            return response()->json([
                'id' => $detalle->id,
                'fila' => view('ordencompra.partials.partida', [
                    'oc' => $oc,
                    'd' => $detalle,
                    'bloqueado' => false,
                    'requisicionOrigen' => $oc->solicitudCompraRequisicion?->requisicion,
                ])->render(),
            ], 201);
        }

        return back()->with(
            'success',
            'Detalle agregado y totales recalculados.'
        );
    }, 3);
}


    private function resolveObraCivilInsumo(Request $request, OrdenCompra $oc): ?ObraCivilInsumo
    {
        if (!$request->filled('obra_civil_insumo_id')) {
            return null;
        }

        return ObraCivilInsumo::query()
            ->with('import')
            ->where('id', $request->integer('obra_civil_insumo_id'))
            ->where('obra_id', $oc->obra_id)
            ->where('is_active', true)
            ->where('tipo', 'material')
            ->firstOrFail();
    }

    private function resolveProductoDetalleCompra(Request $request, OrdenCompra $oc): Producto
    {
        $contexto = $this->contextoProductoOrdenCompra($oc);

        if ($request->filled('producto_id')) {
            $query = Producto::query()
                ->where('activo', true);

            $this->aplicarAlcanceProductoContexto($query, $contexto);

            return $query
                ->findOrFail($request->integer('producto_id'));
        }

        $nombre = $this->normalizarNombreProducto($request->input('descripcion', ''));
        $unidad = $this->normalizarUnidadProducto($request->input('unidad', ''));

        $productoQuery = Producto::query()
            ->where('activo', true);

        $this->aplicarAlcanceProductoContexto($productoQuery, $contexto);

        $producto = $productoQuery
            ->whereRaw('UPPER(TRIM(nombre)) = ?', [mb_strtoupper($nombre, 'UTF-8')])
            ->when(
                $unidad !== '',
                fn ($query) => $query->whereRaw("UPPER(TRIM(COALESCE(unidad, ''))) = ?", [$unidad]),
                fn ($query) => $query->where(fn ($unitQuery) => $unitQuery->whereNull('unidad')->orWhere('unidad', ''))
            )
            ->first();

        if ($producto) {
            return $producto;
        }

        $attributes = [
            'nombre' => $nombre,
            'descripcion' => $nombre,
            'sku' => $this->generarSkuProductoAutoOc($contexto),
            'unidad' => $unidad !== '' ? $unidad : null,
            'unidad_compra' => $unidad !== '' ? $unidad : null,
            'cantidad_por_unidad_compra' => 1,
            'unidad_base' => $unidad !== '' ? $unidad : null,
            'iva_default' => $request->filled('iva') ? (float) $request->iva : null,
            'activo' => true,
        ];

        if ($contexto === 'huentitan') {
            $attributes = array_merge($attributes, [
                'tipo_inventario' => 'materia_prima',
                'origen_abastecimiento' => 'compra',
                'requiere_formula' => false,
                'stock_minimo' => 0,
                'punto_reorden' => 0,
            ]);
        }

        return Producto::create($attributes);
    }

    private function contextoProductoOrdenCompra(OrdenCompra $oc): string
    {
        $oc->loadMissing('areaCatalogo');

        $codigoArea = mb_strtoupper(trim((string) ($oc->areaCatalogo?->codigo ?? '')), 'UTF-8');
        $nombreArea = mb_strtoupper(trim((string) ($oc->areaCatalogo?->nombre ?? $oc->area ?? '')), 'UTF-8');

        if ($codigoArea === 'HT' || str_contains($nombreArea, 'HUENTITAN') || str_contains($nombreArea, 'HUNTITAN')) {
            return 'huentitan';
        }

        return 'general';
    }

    private function aplicarAlcanceProductoContexto($query, string $contexto): void
    {
        if ($contexto === 'huentitan') {
            $query->where('sku', 'like', 'HUE-%');

            return;
        }

        $query->where(function ($scope) {
            $scope->whereNull('sku')
                ->orWhere('sku', 'not like', 'HUE-%');
        });
    }

    private function normalizarNombreProducto(?string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }

    private function normalizarUnidadProducto(?string $value): string
    {
        return mb_strtoupper(trim((string) preg_replace('/\s+/u', ' ', (string) $value)), 'UTF-8');
    }

    private function generarSkuProductoAutoOc(string $contexto = 'general'): string
    {
        $prefix = $contexto === 'huentitan' ? 'HUE-' : 'OC-AUTO-';
        $padding = 6;
        $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)$/';

        $lastSku = Producto::query()
            ->where('sku', 'like', $prefix . '%')
            ->whereRaw('sku REGEXP ?', ['^' . preg_quote($prefix, '/') . '[0-9]+$'])
            ->orderByRaw('CAST(SUBSTRING(sku, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
            ->value('sku');

        $next = 1;
        if (preg_match($pattern, (string) $lastSku, $matches)) {
            $next = ((int) $matches[1]) + 1;
            $padding = max($padding, strlen($matches[1]));
        }

        do {
            $sku = $prefix . str_pad((string) $next, $padding, '0', STR_PAD_LEFT);
            $next++;
        } while (Producto::query()->where('sku', $sku)->exists());

        return $sku;
    }
    private function buildObraCivilInsumoSnapshot(ObraCivilInsumo $insumo): array
    {
        $import = $insumo->import;

        return [
            'obra_civil_insumo_import_id' => $import?->id,
            'filename' => $import?->filename,
            'sheet_name' => $import?->sheet_name,
            'source_row' => $insumo->source_row,
            'tipo' => $insumo->tipo,
            'codigo' => $insumo->codigo,
            'concepto' => $insumo->concepto,
            'unidad' => $insumo->unidad,
            'cantidad_presupuestada' => (float) $insumo->cantidad_presupuestada,
            'precio_unitario' => (float) $insumo->precio_unitario,
            'importe_importado' => (float) $insumo->importe_importado,
            'importe_calculado' => (float) $insumo->importe_calculado,
        ];
    }
    private function calcularImportesPartida(float $cantidad, float $precio, float $descuentoPorcentaje, ?float $importeCapturado = null): array
    {
        $bruto = round($cantidad * $precio, 2);
        $descuentoPorcentaje = min(100, max(0, $descuentoPorcentaje));
        $descuentoImporte = round($bruto * ($descuentoPorcentaje / 100), 2);

        $importe = $importeCapturado ?? round($bruto - $descuentoImporte, 2);

        return [
            'bruto' => $bruto,
            'descuento_porcentaje' => $descuentoPorcentaje,
            'descuento_importe' => $descuentoImporte,
            'importe' => max(0, $importe),
        ];
    }
private function syncProductoProveedorDesdeDetalle(OrdenCompra $oc, OrdenCompraDetalle $detalle): void
{
    $proveedorId = (int) $oc->proveedor_id;
    $productoId  = (int) $detalle->producto_id;

    if (!$proveedorId || !$productoId) return;

    $precio = (float) $detalle->precio_unitario;
    $moneda = (string) ($oc->moneda ?? 'MXN');

    // registro actual del pivot (si existe)
    $actual = DB::table('producto_proveedor')
        ->where('proveedor_id', $proveedorId)
        ->where('producto_id', $productoId)
        ->first();

    // Si no existe: crear pivot + historial
    if (!$actual) {
        DB::table('producto_proveedor')->insert([
            'proveedor_id' => $proveedorId,
            'producto_id' => $productoId,
            'precio_lista' => $precio,
            'moneda' => $moneda,
            'tiempo_entrega_dias' => null,
            'activo' => 1,
            'notas' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Historial (si ya creaste la tabla)
        if (Schema::hasTable('producto_proveedor_precios')) {
            DB::table('producto_proveedor_precios')->insert([
                'proveedor_id' => $proveedorId,
                'producto_id' => $productoId,
                'precio' => $precio,
                'moneda' => $moneda,
                'orden_compra_id' => $oc->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return;
    }

    // Si existe: comparar y actualizar si cambió
    $precioActual = (float) $actual->precio_lista;
    $monedaActual = (string) ($actual->moneda ?? 'MXN');

    $cambio = ($precioActual != $precio) || ($monedaActual !== $moneda);

    if ($cambio) {
        DB::table('producto_proveedor')
            ->where('proveedor_id', $proveedorId)
            ->where('producto_id', $productoId)
            ->update([
                'precio_lista' => $precio,
                'moneda' => $moneda,
                'updated_at' => now(),
            ]);

        // Historial (si ya creaste la tabla)
        if (Schema::hasTable('producto_proveedor_precios')) {
            // opcional: evitar duplicar el mismo precio consecutivo
            $ultimo = DB::table('producto_proveedor_precios')
                ->where('proveedor_id', $proveedorId)
                ->where('producto_id', $productoId)
                ->orderByDesc('id')
                ->first();

            $duplicado = $ultimo && ((float)$ultimo->precio == $precio) && ((string)$ultimo->moneda === $moneda);

            if (!$duplicado) {
                DB::table('producto_proveedor_precios')->insert([
                    'proveedor_id' => $proveedorId,
                    'producto_id' => $productoId,
                    'precio' => $precio,
                    'moneda' => $moneda,
                    'orden_compra_id' => $oc->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}

    public function ajustarCantidad(Request $request, int $orden, int $detalle)
    {
        abort_unless(auth()->user()?->canAny(['ordenes_compra.edit.access', 'ordenes de compra.access']), 403);

        $datos = $request->validate([
            'cantidad_ajuste' => ['required', 'numeric', 'gt:0', 'decimal:0,3', 'max:99999999999.999'],
            'motivo_ajuste_cantidad' => ['required', 'string', 'max:255'],
        ], [], ['cantidad_ajuste' => 'cantidad de compra', 'motivo_ajuste_cantidad' => 'motivo del ajuste']);

        DB::transaction(function () use ($orden, $detalle, $datos) {
            $oc = OrdenCompra::whereKey($orden)->lockForUpdate()->firstOrFail();
            $partida = $oc->detalles()->whereKey($detalle)->lockForUpdate()->firstOrFail();
            if (in_array($oc->estado_normalizado, ['autorizada', 'verificada', 'cancelada'], true)
                || !$partida->obra_requisicion_detalle_id || (float) $partida->cantidad_recibida > 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cantidad_ajuste' => 'Solo se puede ajustar una partida requisitada de una orden en borrador que aún no se ha recibido.',
                ]);
            }

            $cantidad = (float) $datos['cantidad_ajuste'];
            if ($cantidad === (float) $partida->cantidad) {
                return;
            }

            $partida->cantidad_antes_ajuste ??= $partida->cantidad;
            $partida->cantidad = $cantidad;
            $partida->motivo_ajuste_cantidad = $datos['motivo_ajuste_cantidad'];
            $importes = $this->calcularImportesPartida($cantidad, (float) $partida->precio_unitario, (float) $partida->descuento_porcentaje);
            $partida->descuento_importe = $importes['descuento_importe'];
            $partida->importe = $importes['importe'];
            $partida->retenciones = round($importes['importe'] * (float) $partida->retencion_porcentaje / 100, 2);

            try {
                app(\App\Services\Compras\CompraRequisicionSaldoService::class)->validarVinculo($oc, $partida);
            } catch (\Illuminate\Validation\ValidationException $error) {
                throw \Illuminate\Validation\ValidationException::withMessages(['cantidad_ajuste' => $error->validator->errors()->first()]);
            }
            $partida->save();
            OrdenCompraTotalesService::recalcular($oc);
        }, 3);

        return back()->with('success', 'Cantidad de compra actualizada.');
    }

    public function update(UpdateOrdenCompraDetalleRequest $request, $ordenCompraId, $detalleId)
    {
        $oc = OrdenCompra::findOrFail($ordenCompraId);

        if (in_array($oc->estado_normalizado, ['autorizada','verificada','cancelada'], true)) {
            return back()->with('error', 'No puedes modificar detalles en una orden autorizada, verificada o cancelada.');
        }

        $detalle = OrdenCompraDetalle::where('orden_compra_id', $oc->id)->findOrFail($detalleId);

        return DB::transaction(function () use ($request, $oc, $detalle) {

            $oc = OrdenCompra::whereKey($oc->id)->lockForUpdate()->firstOrFail();
            if (in_array($oc->estado_normalizado, ['autorizada', 'verificada', 'cancelada'], true)) {
                return back()->with('error', 'No puedes modificar una orden autorizada, verificada o cancelada.');
            }
            $detalle = $oc->detalles()->whereKey($detalle->id)->lockForUpdate()->firstOrFail();

            if ((float) $detalle->cantidad_recibida > 0 && $detalle->obra_requisicion_detalle_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'obra_requisicion_detalle_id' => 'No puedes editar una partida vinculada que ya tiene recepciones.',
                ]);
            }
            if ($request->filled('unidad_cotizacion')) {
                return $this->guardarCotizacion($request, $oc, $detalle);
            }

            if ($request->exists('obra_requisicion_detalle_id')) {
                $detalle->obra_requisicion_detalle_id = $request->input('obra_requisicion_detalle_id');
            }
            $vinculadoAInsumoRequisitado = $detalle->obra_civil_insumo_id && $detalle->getOriginal('obra_requisicion_detalle_id');
            if (($vinculadoAInsumoRequisitado || $detalle->cantidad_antes_ajuste !== null) && ($detalle->isDirty('obra_requisicion_detalle_id')
                || UnidadMedidaCatalogo::equivalente($request->unidad) !== UnidadMedidaCatalogo::equivalente($detalle->unidad))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'unidad' => 'Conserva la partida de requisición y su unidad para recibir el insumo de obra.',
                ]);
            }

            $partidaRequisitada = (bool) $detalle->getOriginal('obra_requisicion_detalle_id');
            $cantidad = $partidaRequisitada ? (float) $detalle->cantidad : (float) $request->cantidad;
            $precio = (float) $request->precio_unitario;
            $importeCapturado = !$partidaRequisitada && $request->filled('importe') ? (float) $request->importe : null;
            $importes = $this->calcularImportesPartida($cantidad, $precio, (float) $request->descuento_porcentaje, $importeCapturado);
            $descuentoPorcentaje = $importes['descuento_porcentaje'];
            $descuentoImporte = $importes['descuento_importe'];
            $importe = $importes['importe'];

            if (!$vinculadoAInsumoRequisitado) {
                $obraCivilInsumo = $this->resolveObraCivilInsumo($request, $oc);
                $producto = $obraCivilInsumo
                    ? null
                    : $this->resolveProductoDetalleCompra($request, $oc);

                $detalle->producto_id     = $producto?->id;
                $detalle->civil_concept_id = $obraCivilInsumo ? null : $request->civil_concept_id;
                $detalle->obra_civil_insumo_id = $obraCivilInsumo?->id;
                $detalle->legacy_prod_id  = $obraCivilInsumo ? null : $request->legacy_prod_id;
                if ($obraCivilInsumo) {
                    $snapshotPrecioTope = $detalle->obra_civil_insumo_snapshot['precio_unitario'] ?? null;
                    $detalle->precio_tope = $detalle->precio_tope
                        ?? (is_numeric($snapshotPrecioTope) ? (float) $snapshotPrecioTope : (float) $obraCivilInsumo->precio_unitario);
                    $detalle->civil_concept_snapshot = null;
                    $snapshot = $this->buildObraCivilInsumoSnapshot($obraCivilInsumo);
                    if ((int) $detalle->getOriginal('obra_civil_insumo_id') === (int) $obraCivilInsumo->id) {
                        $snapshot += array_intersect_key($detalle->obra_civil_insumo_snapshot ?? [], array_flip([
                            'commercial_request', 'unidad_cotizacion',
                        ]));
                    }
                    $detalle->obra_civil_insumo_snapshot = $snapshot;
                } else {
                    $detalle->obra_civil_insumo_snapshot = null;
                }
            }

            $detalle->descripcion     = $request->descripcion;
            $detalle->unidad          = $request->unidad;

            $detalle->cantidad        = $cantidad;
            if ($vinculadoAInsumoRequisitado && (float) $detalle->precio_unitario !== $precio) {
                $detalle->sobreprecio_autorizado_por = null;
                $detalle->sobreprecio_autorizado_at = null;
            }
            $detalle->precio_unitario = $precio;
            $detalle->descuento_porcentaje = $descuentoPorcentaje;
            $detalle->descuento_importe = $descuentoImporte;

            $detalle->importe         = $importe;
            $detalle->iva             = $request->filled('iva') ? (float)$request->iva : 0;
            $detalle->iva_importe_manual = $request->filled('iva_importe_manual') ? (float) $request->iva_importe_manual : null;

            $tipoRetencion = null;
            $retencionPorcentaje = 0;
            $retencionImporte = 0;

            if ($request->filled('tipo_retencion_id')) {
                $tipoRetencion = TipoRetencion::query()
                    ->where('activo', true)
                    ->findOrFail($request->integer('tipo_retencion_id'));

                $retencionPorcentaje = (float) $tipoRetencion->porcentaje;
                $retencionImporte = round($importe * ($retencionPorcentaje / 100), 2);
            }

            $detalle->tipo_retencion_id = $tipoRetencion?->id;
            $detalle->retencion_porcentaje = $retencionPorcentaje;
            $detalle->retenciones     = $retencionImporte;
            $detalle->otros_impuestos = $request->filled('otros_impuestos') ? (float)$request->otros_impuestos : 0;

            $detalle->notas           = $request->notas;

            // si quieres forzar que siempre siga el tipo_cambio del encabezado:
            $detalle->tipo_cambio = $oc->tipo_cambio;

            app(\App\Services\Compras\CompraRequisicionSaldoService::class)->validarVinculo($oc, $detalle);
            $detalle->save();

            if (!$vinculadoAInsumoRequisitado) {
                $this->syncProductoProveedorDesdeDetalle($oc, $detalle);
            }

            OrdenCompraTotalesService::recalcular($oc);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'detalle' => OrdenCompraTotalesService::importesDetalle($detalle) + [
                        'retenciones' => (float) $detalle->retenciones,
                        'iva_importe_manual' => $detalle->iva_importe_manual,
                        'cantidad' => $detalle->cantidad,
                        'precio_unitario' => $detalle->precio_unitario,
                    ],
                    'total_orden' => (float) $oc->total,
                ]);
            }

            return back()->with('success', 'Detalle actualizado y totales recalculados.');
        }, 3);
    }

    private function guardarCotizacion(UpdateOrdenCompraDetalleRequest $request, OrdenCompra $orden, OrdenCompraDetalle $detalle)
    {
        $unidadProveedor = $request->input('unidad_cotizacion');
        $snapshot = $detalle->obra_civil_insumo_snapshot ?? [];
        $compraEnKg = (bool) ($snapshot['presentacion_por_piezas'] ?? false);
        if (!in_array($unidadProveedor, $compraEnKg ? ['KG', 'TON'] : ['KG', 'PZA'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['unidad_cotizacion' => 'Selecciona una unidad de cotización válida para esta partida.']);
        }
        $cotizacion = $detalle->presentacionCotizacion($unidadProveedor);
        if (!$cotizacion || (float) $detalle->cantidad_recibida > 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'unidad_cotizacion' => 'La partida debe tener una presentación por piezas y estar pendiente de recibir.',
            ]);
        }

        $precioBase = round((float) $request->precio_unitario * $cotizacion['factor'], 4);
        if (!is_finite($precioBase) || $precioBase > 99999999.9999) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'precio_unitario' => 'El precio convertido supera el máximo permitido para la partida.',
            ]);
        }

        if ((float) $detalle->precio_unitario !== $precioBase) {
            $detalle->sobreprecio_autorizado_por = null;
            $detalle->sobreprecio_autorizado_at = null;
        }

        if ($compraEnKg) {
            $cantidadCotizada = (float) $request->input('cantidad_cotizada');
            if ($cantidadCotizada <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages(['cantidad_cotizada' => 'Captura la cantidad indicada en la cotización del proveedor.']);
            }
            $kgCotizados = $cantidadCotizada * ($unidadProveedor === 'TON' ? 1000 : 1);
            $snapshot['cotizacion_proveedor'] = [
                'articulo' => $request->input('articulo_proveedor'),
                'unidad' => $unidadProveedor,
                'cantidad' => $cantidadCotizada,
                'precio_unitario' => (float) $request->precio_unitario,
                'diferencia_kg' => round($kgCotizados - (float) $detalle->cantidad, 3),
            ];
        }
        $snapshot['unidad_cotizacion'] = $compraEnKg ? 'KG' : $cotizacion['unidad'];
        $bruto = round((float) $detalle->cantidad * $precioBase, 2);
        $descuento = round($bruto * (float) $detalle->descuento_porcentaje / 100, 2);
        $importe = $bruto - $descuento;

        $detalle->obra_civil_insumo_snapshot = $snapshot;
        $detalle->precio_unitario = $precioBase;
        $detalle->descuento_importe = $descuento;
        $detalle->importe = $importe;
        $detalle->retenciones = round($importe * (float) $detalle->retencion_porcentaje / 100, 2);
        $detalle->save();
        OrdenCompraTotalesService::recalcular($orden);

        return back()->with('success', 'Cotización actualizada.');
    }

    public function destroy(Request $request, $ordenCompraId, $detalleId)
    {
        $oc = OrdenCompra::findOrFail($ordenCompraId);

        if (in_array($oc->estado_normalizado, ['autorizada','verificada','cancelada'], true)) {
            return back()->with('error', 'No puedes modificar detalles en una orden autorizada, verificada o cancelada.');
        }

        $detalle = OrdenCompraDetalle::where('orden_compra_id', $oc->id)->findOrFail($detalleId);

        return DB::transaction(function () use ($oc, $detalle) {
            $detalle->delete();
            OrdenCompraTotalesService::recalcular($oc);
            return back()->with('success', 'Detalle eliminado y totales recalculados.');
        });
    }
}





