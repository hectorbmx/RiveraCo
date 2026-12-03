<?php
namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Http\Requests\StoreOrdenCompraRequest;
use App\Http\Requests\UpdateOrdenCompraRequest;
use App\Models\Area;
use App\Models\Proveedor;
use App\Models\Obra;
use App\Models\ObraPlaneacionGasto;
use App\Models\NominaRecibo;
use App\Models\ObraCivilInsumo;
use App\Models\ObraCivilMaterialRequest;
use App\Models\OrdenCompra;
use App\Models\OrdenCompraDetalle;
use App\Models\ObraRequisicionDetalle;
use App\Models\Producto;
use App\Models\SolicitudCompraRequisicion;
use App\Models\CentroCosto;
use App\Models\HuentitanOrdenFabricacion;
use App\Models\HuentitanOrdenFabricacionMaterial;
use App\Models\HuentitanSalida;
use App\Models\HuentitanSalidaDetalle;
use App\Models\MantenimientoAbastecimiento;
use App\Models\TipoIva;
use App\Models\TipoRetencion;
use App\Models\DocumentoFirmante;
use App\Services\CivilConceptBalanceService;
use App\Services\Compras\CompraDesdeRequisicionService;
use App\Services\ObraCivilInsumoBalanceService;
use App\Services\ObraCivil\ObraCivilMaterialRequestOrderService;
use App\Services\OrdenCompraNotificationService;
use App\Services\OrdenCompraTotalesService;
use App\Services\Mantenimiento\MantenimientoCompraEstadoService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use FDPF;

class OrdenCompraController extends Controller
{
    /**
     * Listado básico
     */
    public function index(Request $request)
{
    $this->authorizeAny([
        'ordenes_compra.view.access',
        'ordenes de compra.access',
    ]);

    $search = $request->query('search');
    $estado = $request->query('estado');
    $resumenSemanaGl = null;

    /*
     * Navegación semanal.
     *
     * El parámetro "semana" puede contener cualquier fecha,
     * pero se normaliza siempre al lunes de esa semana.
     */
    try {
        $fechaSemana = $request->filled('semana')
            ? Carbon::createFromFormat(
                'Y-m-d',
                (string) $request->query('semana')
            )->startOfWeek(Carbon::MONDAY)
            : now()->startOfWeek(Carbon::MONDAY);
    } catch (\Throwable $e) {
        $fechaSemana = now()->startOfWeek(Carbon::MONDAY);
    }

    $inicioSemanaActual = now()
        ->startOfWeek(Carbon::MONDAY)
        ->startOfDay();

    /*
     * No permitir navegar a semanas futuras.
     */
    if ($fechaSemana->greaterThan($inicioSemanaActual)) {
        $fechaSemana = $inicioSemanaActual->copy();
    }

    $inicioSemana = $fechaSemana
        ->copy()
        ->startOfDay();

    $finSemana = $fechaSemana
        ->copy()
        ->endOfWeek(Carbon::SUNDAY)
        ->endOfDay();

    $semanaAnterior = $inicioSemana
        ->copy()
        ->subWeek()
        ->format('Y-m-d');

    $semanaSiguienteCarbon = $inicioSemana
        ->copy()
        ->addWeek();

    $esSemanaActual = $inicioSemana->isSameDay(
        $inicioSemanaActual
    );

    /*
     * La semana siguiente solo se habilita cuando
     * estamos consultando una semana anterior.
     */
    $semanaSiguiente = $esSemanaActual
        ? null
        : $semanaSiguienteCarbon->format('Y-m-d');

    /*
     * Código de área normalizado.
     */
    $areaCodigo = strtoupper(
        trim((string) $request->query('area_codigo'))
    );

    $q = OrdenCompra::query()
        ->with([
            'proveedor',
            'obra',
            'centroCosto',
            'areaCatalogo',
            'detalles',
            'pagoProveedorActivo',
        ])
        ->when($search, function ($query, $search) {
            $query->whereHas(
                'proveedor',
                function ($q) use ($search) {
                    $q->where(
                        'nombre',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'razon_social',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'rfc',
                        'like',
                        "%{$search}%"
                    );
                }
            );
        })
        ->when($estado, function ($query, $estado) {
            $legacyStatus = $this->estadoToLegacy($estado);

            $query->where(
                'estado',
                $legacyStatus
            );
        })
        ->orderByDesc('fecha')
        ->orderByDesc('id');

    $proveedores = Proveedor::where('activo', 1)
        ->orderBy('nombre')
        ->get();

    $areas = Area::orderBy('nombre')
        ->get();

    $obras = Obra::orderBy('nombre')
        ->get();

    $centrosCosto = CentroCosto::where('activo', true)
        ->orderBy('nombre')
        ->get();

    /*
     * Filtro por proveedor.
     */
    if ($request->filled('proveedor_id')) {
        $q->where(
            'proveedor_id',
            $request->proveedor_id
        );
    }

    /*
     * Filtro directo por area_id.
     */
    if ($request->filled('area_id')) {
        $q->where(
            'area_id',
            $request->area_id
        );
    }

    /*
     * Filtro por código de área.
     */
    if ($areaCodigo !== '') {
        $areaFiltro = Area::query()
            ->where('codigo', $areaCodigo)
            ->first();

        if ($areaFiltro) {
            $q->where(
                'area_id',
                $areaFiltro->id
            );
        }
    }

    /*
     * Filtro por obra.
     */
    if ($request->filled('obra_id')) {
        $q->where(
            'obra_id',
            $request->obra_id
        );
    }

    /*
     * El filtro semanal solo aplica al listado especial
     * del área Giralda.
     *
     * Se utiliza la fecha capturada en la orden.
     */
    if ($areaCodigo === 'GL') {
        $q->whereBetween('fecha', [
            $inicioSemana->toDateString(),
            $finSemana->toDateString(),
        ]);
    }

    if ($areaCodigo === 'GL') {
        $ordenesResumen = OrdenCompra::query()
            ->with('detalles')
            ->whereHas('areaCatalogo', function ($query) {
                $query->where('codigo', 'GL');
            })
            ->whereBetween('fecha', [
                $inicioSemana->toDateString(),
                $finSemana->toDateString(),
            ])
            ->whereIn('estado', ['AUTORIZADA', 'VERIFICADA'])
            ->get();

        $totalAutorizado = 0.0;
        $totalVerificado = 0.0;
        $pendientesVerificar = 0;
        $verificadas = 0;

        foreach ($ordenesResumen as $ordenResumen) {
            $totalOrden = 0.0;

            foreach ($ordenResumen->detalles as $detalle) {
                $lineaSubtotal = (float) ($detalle->importe ?? ((float) $detalle->precio_unitario * (float) $detalle->cantidad));
                $lineaIva = $this->ivaEfectivoDetalle($detalle, $lineaSubtotal);
                $totalOrden += $lineaSubtotal + $lineaIva + (float) ($detalle->otros_impuestos ?? 0) - (float) ($detalle->retenciones ?? 0);
            }

            if ($ordenResumen->estado === 'VERIFICADA') {
                $totalVerificado += $totalOrden;
                $verificadas++;
            } else {
                $totalAutorizado += $totalOrden;
                $pendientesVerificar++;
            }
        }

        $resumenSemanaGl = [
            'total_acumulado' => $totalAutorizado + $totalVerificado,
            'total_pendiente_verificar' => $totalAutorizado,
            'total_verificado' => $totalVerificado,
            'pendientes_verificar' => $pendientesVerificar,
            'verificadas' => $verificadas,
            'reposicion_sugerida' => $finSemana->copy()->next(Carbon::TUESDAY),
        ];
    }

    $ordenes = $q
        ->paginate(20)
        ->withQueryString();

    $solicitudesMantenimientoPendientes = $this->solicitudesMantenimientoConSaldoCompra()->count();

    /*
     * Recalcular totales mostrados en el listado
     * a partir de los detalles.
     */
    foreach ($ordenes as $oc) {
        $subtotal = 0.0;
        $iva = 0.0;

        $otros = 0.0;
        $retenciones = 0.0;

        foreach ($oc->detalles as $detalle) {
            $lineaSubtotal = (float) ($detalle->importe ?? ((float) $detalle->precio_unitario * (float) $detalle->cantidad));
            $lineaIva = $this->ivaEfectivoDetalle($detalle, $lineaSubtotal);

            $subtotal += $lineaSubtotal;
            $iva += $lineaIva;
            $otros += (float) ($detalle->otros_impuestos ?? 0);
            $retenciones += (float) ($detalle->retenciones ?? 0);
        }

        $oc->subtotal = $subtotal;
        $oc->iva = $iva;
        $oc->otros_impuestos = $otros;
        $oc->total = $subtotal + $iva + $otros - $retenciones;
    }

    return view(
        'ordencompra.index',
        compact(
            'ordenes',
            'areas',
            'obras',
            'proveedores',
            'centrosCosto',
            'search',
            'estado',
            'inicioSemana',
            'finSemana',
            'semanaAnterior',
            'semanaSiguiente',
            'esSemanaActual',
            'resumenSemanaGl',
            'solicitudesMantenimientoPendientes'
        )
    );
}
public function solicitudesCompraRequisicion(CompraDesdeRequisicionService $compras)
{
    $this->authorizeAny(['ordenes_compra.create.access', 'ordenes de compra.access']);

    return view('ordencompra.solicitudes_requisicion', ['solicitudes' => $compras->solicitudesPendientes()]);
}

public function create(Request $request)
{
    $this->authorizeAny(['ordenes_compra.create.access', 'ordenes de compra.access']);
    $proveedores = Proveedor::where('activo', 1)
        ->orderBy('nombre')
        ->get();

    $areas = Area::orderBy('nombre')->get();

    $solicitudId = filter_var(
        old('solicitud_compra_requisicion_id', $request->query('solicitud_compra_requisicion_id')),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $solicitudCompra = $solicitudId
        ? SolicitudCompraRequisicion::with('requisicion')->findOrFail($solicitudId)
        : null;
    $obraId = $solicitudCompra?->requisicion->obra_id
        ?? filter_var(old('obra_id', $request->query('obra_id')), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $selectedObra = $obraId ? Obra::find($obraId, ['id', 'nombre', 'clave_obra', 'tipo_obra', 'area_id']) : null;
    $centrosCosto = CentroCosto::where('activo', true)->orderBy('nombre')->get();
    $tiposIva = TipoIva::where('activo', true)->orderBy('porcentaje')->get();
    $selectedAreaId = $selectedObra?->area_id;
    $huentitanAreaId = Area::where('codigo', 'HT')->value('id');
    $almacenesEntrega = \App\Models\Almacen::where('activo', true)->orderBy('nombre')->get();

    $solicitudesMantenimientoPendientes = $this->solicitudesMantenimientoConSaldoCompra();

    if ($request->filled('area_codigo')) {
        $selectedAreaId = Area::where('codigo', $request->input('area_codigo'))->value('id') ?? $selectedAreaId;
    }

    return view('ordencompra.create', compact(
        'proveedores',
        'areas',
        'selectedObra',
        'solicitudCompra',
        'centrosCosto',
        'tiposIva',
        'selectedAreaId',
        'huentitanAreaId',
        'almacenesEntrega',

        'solicitudesMantenimientoPendientes'
    ));
}

    public function buscarObras(Request $request)
    {
        $this->authorizeAny(['ordenes_compra.create.access', 'ordenes de compra.access']);
        $term = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        $term = trim($term);
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $pattern = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $obras = Obra::query()
            ->where(fn ($query) => $query
                ->whereRaw("nombre LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("clave_obra LIKE ? ESCAPE '!'", [$pattern]))
            ->orderBy('nombre')
            ->orderBy('id')
            ->limit(20)
            ->get(['id', 'nombre', 'clave_obra', 'tipo_obra']);

        return response()->json($obras);
    }

    public function buscarSolicitudesMantenimiento(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $solicitudes = MantenimientoAbastecimiento::query()
            ->with(['mantenimiento.maquina'])
            ->where('tipo', MantenimientoAbastecimiento::TIPO_COMPRA)
            ->whereIn('estado', ['pendiente', 'parcial', 'en_compra'])
            ->where(function ($query) use ($q) {
                $query->where('folio', 'like', "%{$q}%")
                    ->orWhereHas('mantenimiento.maquina', function ($machine) use ($q) {
                        $machine->where('codigo', 'like', "%{$q}%")
                            ->orWhere('nombre', 'like', "%{$q}%");
                    });
            })
            ->latest('id')
            ->get()
            ->filter(fn (MantenimientoAbastecimiento $solicitud) => $solicitud->detalles()->get()->contains(
                fn ($detalle) => $this->saldoCompraDetalle($detalle) > 0.0005
            ))
            ->take(10);

        return response()->json($solicitudes->map(fn ($solicitud) => [
            'id' => $solicitud->id,
            'folio' => $solicitud->folio,
            'estado' => $solicitud->estado,
            'maquina' => $solicitud->mantenimiento?->maquina?->codigo
                ?: $solicitud->mantenimiento?->maquina?->nombre
                ?: 'Máquina',
        ])->values());
    }

    /**
     * Guardar OC (estado inicial: programada -> legacy BORRADOR)
     */
    public function store(StoreOrdenCompraRequest $request, OrdenCompraNotificationService $notifications, ObraCivilMaterialRequestOrderService $materialRequestOrderService, CompraDesdeRequisicionService $compraDesdeRequisicion)
    {
        $this->authorizeAny(['ordenes_compra.create.access', 'ordenes de compra.access']);
        return DB::transaction(function () use ($request, $notifications, $materialRequestOrderService, $compraDesdeRequisicion) {

            $area = Area::findOrFail($request->area_id);
            $esCajaChica = $request->boolean('es_caja_chica');
            $gastosSinFactura = $request->boolean('gastos_sin_factura');

            $oc = new OrdenCompra();

            $oc->folio        = $this->generarFolioPorArea($area); // folio por área
            $oc->proveedor_id = $request->filled('proveedor_id') ? (int) $request->proveedor_id : null;
            $oc->obra_id      = $request->obra_id ? (int)$request->obra_id : null;
            $oc->mantenimiento_abastecimiento_id = $request->filled('mantenimiento_abastecimiento_id')
                ? (int) $request->mantenimiento_abastecimiento_id
                : null;
            $oc->centro_costo_id = $request->centro_costo_id ? (int)$request->centro_costo_id : null;
            $requisicionCompra = null;
            if ($request->filled('obra_requisicion_id')) {
                foreach (['mantenimiento_abastecimiento_id', 'obra_civil_material_request_id', 'obra_civil_material_request_items', 'huentitan_orden_fabricacion_materiales', 'huentitan_salida_materiales'] as $otroOrigen) {
                    if ($request->filled($otroOrigen)) {
                        throw ValidationException::withMessages(['obra_requisicion_id' => 'Selecciona un solo origen para las partidas de la orden.']);
                    }
                }
                $requisicionCompra = $compraDesdeRequisicion->bloquear((int) $oc->obra_id, $request->integer('obra_requisicion_id'));
            }
            if ($request->filled('solicitud_compra_requisicion_id')
                && $request->integer('solicitud_compra_requisicion_id') !== (int) $requisicionCompra?->solicitudCompra?->id) {
                throw ValidationException::withMessages([
                    'obra_requisicion_id' => 'Selecciona la requisición vinculada a esta solicitud de compra.',
                ]);
            }
            $oc->planeacion_gasto_id = $requisicionCompra?->planeacion_gasto_id
                ?? $this->partidaPlaneacionSeleccionada($oc, $request);

            // nuevo
            $oc->area_id      = (int) $request->area_id;
            $oc->es_caja_chica = $esCajaChica;
            $oc->gastos_sin_factura = $gastosSinFactura;
            $oc->moneda       = $request->moneda;
            $oc->tipo_cambio  = $request->moneda === 'MXN' ? ($request->tipo_cambio ?: 1) : $request->tipo_cambio;

            // legacy útil
            $oc->area         = $area->nombre; // mantenemos el texto por compatibilidad/histórico
            $oc->cotizacion   = $request->cotizacion;
            $oc->atencion     = $request->atencion;
            $oc->tipo_pago    = $request->tipo_pago;
            $oc->forma_pago   = $request->forma_pago;
            $oc->comentarios  = $request->comentarios;

            $oc->fecha        = $request->fecha;

            // Estado inicial
            $oc->estado = 'BORRADOR';

            // Usuario registro (si hay auth)
            $oc->usuario_registro = $this->usuarioActualNombre();
            $oc->registrado_por = auth()->id();

            // Totales iniciales (0). Se recalcularán al guardar detalles.
            $oc->subtotal = 0;
            // $oc->iva = 0;
            $oc->iva = (float) $request->iva; // IVA base (%)

            $oc->otros_impuestos = 0;
            $oc->total = 0;

            $entrega = $request->all();
            if ($requisicionCompra) {
                $entrega['modalidad_entrega'] = OrdenCompra::ENTREGA_OBRA_DIRECTA;
                $entrega['almacen_destino_id'] = $request->filled('almacen_destino_id')
                    ? $request->integer('almacen_destino_id')
                    : $requisicionCompra->tipo?->almacen_id;
            }
            app(\App\Services\Compras\OrdenCompraEntregaService::class)->asignar($oc, $entrega);

            $oc->save();

            if ($requisicionCompra) {
                $compraDesdeRequisicion->cargar($oc, $requisicionCompra);
            }

            if ($oc->mantenimiento_abastecimiento_id) {
                $solicitud = MantenimientoAbastecimiento::query()
                    ->with('detalles')
                    ->whereKey($oc->mantenimiento_abastecimiento_id)
                    ->where('tipo', MantenimientoAbastecimiento::TIPO_COMPRA)
                    ->whereIn('estado', ['pendiente', 'parcial', 'en_compra'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $detallesCargados = 0;
                foreach ($solicitud->detalles as $detalleSolicitud) {
                    $pendiente = $this->saldoCompraDetalle($detalleSolicitud);
                    if ($pendiente <= 0) {
                        continue;
                    }

                    $oc->detalles()->create([
                        'mantenimiento_abastecimiento_detalle_id' => $detalleSolicitud->id,
                        'producto_id' => $detalleSolicitud->producto_id,
                        'descripcion' => $detalleSolicitud->producto_nombre_snapshot,
                        'unidad' => $detalleSolicitud->unidad,
                        'cantidad' => $pendiente,
                        'cantidad_recibida' => 0,
                        'precio_unitario' => 0,
                        'importe' => 0,
                        'notas' => 'Solicitud ' . $solicitud->folio,
                    ]);
                    $detallesCargados++;
                }

                if ($detallesCargados === 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'mantenimiento_abastecimiento_id' => 'La solicitud ya no tiene cantidades pendientes para comprar.',
                    ]);
                }

                app(MantenimientoCompraEstadoService::class)->sincronizar($oc);
            }

            if ($request->filled('obra_civil_material_request_items')) {
                $materialRequestOrderService->attachApprovedItemsToOrder(
                    $request->input('obra_civil_material_request_items', []),
                    $oc,
                    $request->user()
                );
            } elseif ($request->filled('obra_civil_material_request_id')) {
                // Compatibilidad temporal con el selector anterior.
                $materialRequest = ObraCivilMaterialRequest::findOrFail((int) $request->obra_civil_material_request_id);
                $materialRequestOrderService->attachApprovedRequestToOrder($materialRequest, $oc, $request->user());
            }

            if ($request->filled('huentitan_orden_fabricacion_materiales')) {
                $this->attachHuentitanMaterialesToOrder(
                    $request->input('huentitan_orden_fabricacion_materiales', []),
                    $oc
                );
            }

            if ($request->filled('huentitan_salida_materiales')) {
                $this->attachHuentitanSalidaMaterialesToOrder(
                    $request->input('huentitan_salida_materiales', []),
                    $oc
                );
            }

            $notifications->creada($oc);

            return redirect()
                ->route('ordenes_compra.edit', $oc->id)
                ->with('success', 'Orden de compra creada (programada).');
        }, 3);
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeAny(['delete_ordenes_compra'], 'No tienes permiso para eliminar ordenes de compra.');

        $oc = OrdenCompra::findOrFail($id);

        if (in_array($oc->estado_normalizado, ['autorizada', 'verificada', 'cancelada'], true)) {
            return back()->with('error', 'No puedes eliminar una orden autorizada, verificada o cancelada.');
        }

        if ($oc->pagosProveedor()->exists()) {
            return back()->with('error', 'No puedes eliminar una orden con pagos de proveedor ligados.');
        }

        DB::transaction(function () use ($oc) {
            $oc->delete();
        });

        return redirect()
            ->route('ordenes_compra.index', $request->query())
            ->with('success', 'Orden de compra eliminada correctamente.');
    }

public function edit($id)
{
    $this->authorizeAny([
        'ordenes_compra.edit.access',
        'ordenes de compra.access',
    ]);

    $oc = OrdenCompra::with([
        'detalles.producto',
        'detalles.requisicionDetalle',
        'detalles.tipoRetencion',
        'proveedor',
        'obra',
        'centroCosto',
        'areaCatalogo',
        'solicitudCompraRequisicion.requisicion',
    ])->findOrFail($id);

    $areas = Area::where('activo', 1)
        ->orderBy('nombre')
        ->get();

    $proveedores = Proveedor::where('activo', 1)
        ->orderBy('nombre')
        ->get();

    $obras = Obra::orderBy('nombre')->get();

    $centrosCosto = CentroCosto::where('activo', true)
        ->orderBy('nombre')
        ->get();

    $tiposIva = TipoIva::where('activo', true)
        ->orderBy('porcentaje')
        ->get();

    $tiposRetencion = TipoRetencion::where('activo', true)
        ->orderBy('nombre')
        ->get();

    $subtotalGeneral = 0;
    $ivaMontoGeneral = 0;
    $otrosGeneral = 0;
    $retencionesGeneral = 0;

    foreach ($oc->detalles as $detalle) {
        $detalle->subtotal_bruto = round(
            (float) $detalle->precio_unitario * (float) $detalle->cantidad,
            2
        );

        $detalle->descuento_calculado = round(
            (float) ($detalle->descuento_importe ?? 0),
            2
        );

        $detalle->subtotal = round(
            (float) ($detalle->importe ?? ($detalle->subtotal_bruto - $detalle->descuento_calculado)),
            2
        );

        $detalle->iva_calculado = round(
            ($detalle->subtotal * (float) $detalle->iva) / 100,
            2
        );

        $detalle->iva_efectivo = ! is_null($detalle->iva_importe_manual)
            ? round((float) $detalle->iva_importe_manual, 2)
            : $detalle->iva_calculado;

        $detalle->total = round(
            $detalle->subtotal
            + $detalle->iva_efectivo
            + (float) $detalle->otros_impuestos
            - (float) $detalle->retenciones,
            2
        );

        $subtotalGeneral += $detalle->subtotal;
        $ivaMontoGeneral += $detalle->iva_efectivo;
        $otrosGeneral += (float) $detalle->otros_impuestos;
        $retencionesGeneral += (float) $detalle->retenciones;
    }

    $oc->subtotal_calc = round($subtotalGeneral, 2);
    $oc->iva_monto_calc = round($ivaMontoGeneral, 2);
    $oc->otros_monto_calc = round($otrosGeneral, 2);
    $oc->retenciones_monto_calc = round($retencionesGeneral, 2);

    $oc->total_calc = round(
        $subtotalGeneral
        + $ivaMontoGeneral
        + $otrosGeneral
        - $retencionesGeneral,
        2
    );

    $almacenesEntrega = \App\Models\Almacen::where('activo', true)->orderBy('nombre')->get();
    $partidasRequisicion = \App\Models\ObraRequisicionDetalle::with('requisicion')
        ->where('item_type', 'producto')->whereColumn('cantidad_autorizada', '>', 'cantidad_surtida')
        ->whereHas('requisicion', fn ($q) => $q->where('obra_id', $oc->obra_id)
            ->whereIn('estado', \App\Services\Compras\CompraRequisicionSaldoService::ESTADOS_SURTIBLES)
            ->whereNotNull('autorizado_por')->whereNotNull('autorizado_at')
            ->whereColumn('autorizado_por', '<>', 'solicitado_por'))
        ->orderBy('id')->get();
    $entregaBloqueada = $oc->recepcionesDirectas()->exists()
        || $oc->detalles->contains(fn ($detalle) => (float) $detalle->cantidad_recibida > 0);
    $recepcionesDirectas = null;
    if (auth()->user()?->can(\App\Models\CompraRecepcionDirecta::PERMISO_VER)) {
        $oc->loadMissing('detalles.requisicionDetalle.requisicion');
        $recepcionesDirectas = app(\App\Services\Compras\CompraRecepcionDirectaConsultaService::class)->porOrden((int) $oc->id);
    }

    return view('ordencompra.edit', compact(
        'oc',
        'areas',
        'proveedores',
        'obras',
        'centrosCosto',
        'tiposIva',
        'tiposRetencion',
        'almacenesEntrega',
        'partidasRequisicion',
        'recepcionesDirectas',
        'entregaBloqueada'
    ));
}



    /**
     * Actualizar encabezado (solo si no está autorizada/cancelada)
     */
    public function update(UpdateOrdenCompraRequest $request, $id)
    {
        $this->authorizeAny(['ordenes_compra.edit.access', 'ordenes de compra.access']);
        $oc = OrdenCompra::findOrFail($id);

        // Regla: si ya está autorizada o cancelada, no se edita encabezado
        $estadoNorm = $oc->estado_normalizado;
        if (in_array($estadoNorm, ['autorizada','verificada','cancelada'], true)) {
            return back()->with('error', 'No puedes editar una orden autorizada o cancelada.');
        }

        return DB::transaction(function () use ($request, $oc) {

            $oc = OrdenCompra::query()->whereKey($oc->id)->lockForUpdate()->firstOrFail();
            if (in_array($oc->estado_normalizado, ['autorizada', 'verificada', 'cancelada'], true)) {
                return back()->with('error', 'No puedes editar una orden autorizada o cancelada.');
            }

            $area = Area::findOrFail($request->area_id);
            $esCajaChica = $request->boolean('es_caja_chica');
            $gastosSinFactura = $request->boolean('gastos_sin_factura');

            $oc->proveedor_id = $request->filled('proveedor_id') ? (int) $request->proveedor_id : null;
            $oc->obra_id      = $request->obra_id ? (int)$request->obra_id : null;
            $oc->centro_costo_id = $request->centro_costo_id ? (int)$request->centro_costo_id : null;
            $partidaHeredada = $oc->detalles()->whereHas('requisicionDetalle.requisicion', fn ($q) => $q->whereNotNull('planeacion_gasto_id'))->exists();
            if (($partidaHeredada || $oc->solicitud_compra_requisicion_id) && $oc->isDirty('obra_id')) {
                throw ValidationException::withMessages(['obra_id' => 'La obra debe coincidir con la requisición vinculada.']);
            }
            $oc->planeacion_gasto_id = $partidaHeredada
                ? $oc->getOriginal('planeacion_gasto_id')
                : $this->partidaPlaneacionSeleccionada($oc, $request);

            $oc->area_id      = (int) $request->area_id;
            $oc->es_caja_chica = $esCajaChica;
            $oc->gastos_sin_factura = $gastosSinFactura;
            $oc->moneda       = $request->moneda;
            $oc->tipo_cambio  = $request->moneda === 'MXN' ? ($request->tipo_cambio ?: 1) : $request->tipo_cambio;

            $oc->area         = $area->nombre;
            $oc->cotizacion   = $request->cotizacion;
            $oc->atencion     = $request->atencion;
            $oc->tipo_pago    = $request->tipo_pago;
            $oc->forma_pago   = $request->forma_pago;
            $oc->comentarios  = $request->comentarios;

            $oc->fecha        = $request->fecha;

            $entrega = $request->all();
            if ($oc->solicitud_compra_requisicion_id) {
                $entrega['modalidad_entrega'] = OrdenCompra::ENTREGA_OBRA_DIRECTA;
            }
            app(\App\Services\Compras\OrdenCompraEntregaService::class)->asignar($oc, $entrega);
            $oc->save();

            $actualizoIvaManual = false;

            foreach ($request->input('detalles', []) as $detalleId => $detalleData) {
                $detalle = $oc->detalles()->whereKey($detalleId)->first();

                if (! $detalle) {
                    continue;
                }

                $valorIvaManual = $detalleData['iva_importe_manual'] ?? null;
                $valorIvaOriginal = $detalleData['iva_importe_manual_original'] ?? null;
                $ivaCalculado = $detalleData['iva_calculado'] ?? null;

                if ($valorIvaManual === '' || is_null($valorIvaManual)) {
                    $nuevoIvaManual = null;
                } elseif (($valorIvaOriginal === '' || is_null($valorIvaOriginal)) && is_numeric($ivaCalculado) && round((float) $valorIvaManual, 2) === round((float) $ivaCalculado, 2)) {
                    $nuevoIvaManual = null;
                } else {
                    $nuevoIvaManual = (float) $valorIvaManual;
                }

                if ((string) ($detalle->iva_importe_manual ?? '') !== (string) ($nuevoIvaManual ?? '')) {
                    $detalle->iva_importe_manual = $nuevoIvaManual;
                    $detalle->save();
                    $actualizoIvaManual = true;
                }
            }

            if ($actualizoIvaManual) {
                OrdenCompraTotalesService::recalcular($oc);
            }

            return back()->with('success', 'Encabezado actualizado.');
        });
    }

    /**
     * Autorizar OC
     */
    // public function autorizar($id)
    // {
    //     $oc = OrdenCompra::findOrFail($id);

    //     if ($oc->estado_normalizado === 'cancelada') {
    //         return back()->with('error', 'No puedes autorizar una orden cancelada.');
    //     }

    //     if ($oc->estado_normalizado === 'autorizada') {
    //         return back()->with('success', 'La orden ya estaba autorizada.');
    //     }

    //     // Validación mínima: debe tener al menos 1 detalle
    //     if ($oc->detalles()->count() === 0) {
    //         return back()->with('error', 'No puedes autorizar una orden sin detalles.');
    //     }

    //     $oc->estado = 'AUTORIZADA';
    //     $oc->fecha_autorizacion = now()->toDateString();
    //     $oc->usuario_autoriza = $this->usuarioActualNombre();
    //     $oc->save();

    //     return back()->with('success', 'Orden autorizada.');
    // }
//    public function autorizar($id)
// {
//     $user = auth()->user();
//     if (!auth()->user()->can('ordenes_compra.autorizar')) {
//         abort(403, 'No tienes permiso para autorizar órdenes de compra.');
//     }
//     // if (!in_array($user->rol ?? null, ['admin', 'compras'])) {
//     //     abort(403, 'No tienes permiso para autorizar órdenes de compra.');
//     // }

//     $oc = OrdenCompra::findOrFail($id);

//     if ($oc->estado_normalizado === 'cancelada') {
//         return back()->with('error', 'No puedes autorizar una orden cancelada.');
//     }

//     if ($oc->estado_normalizado === 'autorizada') {
//         return back()->with('success', 'La orden ya estaba autorizada.');
//     }

//     if ($oc->detalles()->count() === 0) {
//         return back()->with('error', 'No puedes autorizar una orden sin detalles.');
//     }

//     $oc->estado = 'AUTORIZADA';
//     $oc->fecha_autorizacion = now()->toDateString();
//     $oc->usuario_autoriza = $this->usuarioActualNombre();
//     $oc->save();

//     return back()->with('success', 'Orden autorizada.');
// }
//nueva funcion autorizar con la parte de las partidas
public function vincularProductoInsumo(Request $request, OrdenCompra $ordenCompra, int $detalle)
{
    $this->authorizeAny(['ordenes_compra.edit.access', 'ordenes de compra.access']);
    $data = $request->validate(['producto_id' => ['required', 'integer']]);

    DB::transaction(function () use ($ordenCompra, $detalle, $data) {
        $orden = OrdenCompra::whereKey($ordenCompra->id)->lockForUpdate()->firstOrFail();
        $partida = $orden->detalles()->with('requisicionDetalle')->whereKey($detalle)->lockForUpdate()->firstOrFail();
        if ($orden->estado_normalizado !== 'programada'
            || $partida->requisicionDetalle?->item_type !== ObraRequisicionDetalle::TIPO_INSUMO_CIVIL) {
            throw ValidationException::withMessages(['producto_id' => 'Solo puedes vincular productos a insumos requisitados de un borrador.']);
        }

        $producto = Producto::query()->where('activo', true)->find($data['producto_id']);
        if (!$producto) {
            throw ValidationException::withMessages(['producto_id' => 'Selecciona un producto activo de inventario.']);
        }
        $esHuentitan = strtoupper((string) $orden->almacenDestino?->codigo) === 'AL-HUENTITAN';
        if (str_starts_with(strtoupper((string) $producto->sku), 'HUE-') !== $esHuentitan) {
            throw ValidationException::withMessages(['producto_id' => 'Selecciona un producto del catálogo del almacén de entrega.']);
        }

        $partida->producto()->associate($producto);
        $partida->legacy_prod_id = $producto->legacy_prod_id;
        app(\App\Services\Compras\CompraRequisicionSaldoService::class)->validarVinculo($orden, $partida);
        $partida->save();
    }, 3);

    return $request->expectsJson() ? response()->json(['ok' => true])
        : redirect()->route('ordenes_compra.edit', $ordenCompra)->with('success', 'Producto vinculado al insumo.');
}

public function autorizar(Request $request, $id, OrdenCompraNotificationService $notifications)
{
    $this->authorizeAny(['ordenes_compra.authorize.access', 'ordenes_compra.autorizar'], 'No tienes permiso para autorizar ordenes de compra.');

    $oc = OrdenCompra::findOrFail($id);

    if ($oc->estado_normalizado === 'cancelada') {
        return back()->with('error', 'No puedes autorizar una orden cancelada.');
    }

    if (in_array($oc->estado_normalizado, ['autorizada', 'verificada'], true)) {
        return back()->with('success', 'La orden ya estaba autorizada.');
    }

    if ($oc->detalles()->count() === 0) {
        return back()->with('error', 'No puedes autorizar una orden sin detalles.');
    }

    if ($oc->detalles()->whereNotNull('obra_requisicion_detalle_id')->whereNotNull('obra_civil_insumo_id')
        ->whereDoesntHave('producto', fn ($query) => $query->where('activo', true))->exists()) {
        return back()->with('error', 'Vincula un producto activo a cada insumo requisitado antes de autorizar la orden.');
    }

    if ($oc->detalles()->whereNotNull('obra_requisicion_detalle_id')->where('precio_unitario', '<=', 0)->exists()) {
        return back()->with('error', 'Captura el precio de las partidas de requisición antes de autorizar la orden.');
    }

    $partidasSinVinculo = $oc->detalles()
        ->whereNull('producto_id')
        ->whereNull('civil_concept_id')
        ->whereNull('obra_civil_insumo_id')
        ->count();

    if ($partidasSinVinculo > 0) {
        return back()->with(
            'error',
            "No puedes autorizar esta orden: tiene {$partidasSinVinculo} partida(s) sin producto o insumo vinculado. Edita las partidas para vincularlas antes de autorizar."
        );
    }

    // ── NUEVO: validación de saldo disponible ────────────────────────────────
    if ($oc->planeacion_gasto_id) {
        $gasto = \App\Models\ObraPlaneacionGasto::find($oc->planeacion_gasto_id);

        if ($gasto) {
            $tope = (float) $gasto->monto_programado;

            // Suma de OCs ya autorizadas para esta partida (excluyendo la actual)
            $gastadoPrevio = OrdenCompra::query()->conCargoPlaneacion((int) $oc->obra_id)
                ->where('planeacion_gasto_id', $gasto->id)
                ->where('id', '!=', $oc->id)
                ->get(['total', 'moneda', 'tipo_cambio'])
                ->sum(fn (OrdenCompra $orden) => $orden->importePlaneacionMxn());

            $sueldos = NominaRecibo::conCostoDeObra((int) $oc->obra_id)
                ->where('costo_obra_concepto_id', $gasto->id)->sum('costo_obra_sueldo');
            $totalConEsta = round($gastadoPrevio + $sueldos + $oc->importePlaneacionMxn(), 2);

            if ($totalConEsta > $tope) {
                $exceso = number_format($totalConEsta - $tope, 2);
                $topeF  = number_format($tope, 2);
                return back()->with(
                    'error',
                    "No se puede autorizar: se excede el presupuesto de la partida \"{$gasto->concepto}\" "
                    . "por \${$exceso} (tope: \${$topeF})."
                );
            }
        }
    }
    // ── FIN validación ───────────────────────────────────────────────────────

    $civilExcesses = $this->civilAuthorizationExcesses($oc);

    if (!empty($civilExcesses) && !$request->boolean('confirmar_sobregiro_civil')) {
        return back()
            ->with('error', $this->civilAuthorizationExcessMessage($civilExcesses))
            ->with('civil_sobregiro_confirm_oc_id', $oc->id);
    }
    DB::transaction(function () use ($oc) {
        $oc->estado             = 'AUTORIZADA';
        $oc->fecha_autorizacion = now()->toDateString();
        $oc->usuario_autoriza   = $this->usuarioActualNombre();
        $oc->autorizado_por     = auth()->id();
        $oc->save();
        app(MantenimientoCompraEstadoService::class)->sincronizar($oc);
    });

    $notifications->autorizada($oc);

    return back()->with('success', 'Orden autorizada.');
}

public function revocarAutorizacion(Request $request, $id)
{
    $this->authorizeAny([
        'ordenes_compra.revoke_authorization',
        'ordenes_compra.revoke_authorization.access',
    ], 'No tienes permiso para revocar autorizaciones de ordenes de compra.');

    $oc = OrdenCompra::findOrFail($id);
    $estadoNorm = $oc->estado_normalizado;

    if ($estadoNorm === 'verificada') {
        return back()->with('error', 'No puedes revocar una orden verificada.');
    }

    if ($estadoNorm === 'cancelada') {
        return back()->with('error', 'No puedes revocar una orden cancelada.');
    }

    if ($estadoNorm !== 'autorizada') {
        return back()->with('success', 'La orden no esta autorizada.');
    }

    if ($oc->pagosProveedor()->exists()) {
        return back()->with('error', 'No puedes revocar la autorizacion de una orden con pagos de proveedor ligados.');
    }

    DB::transaction(function () use ($oc) {
        $oc->estado = 'BORRADOR';
        $oc->fecha_autorizacion = null;
        $oc->usuario_autoriza = null;
        $oc->autorizado_por = null;
        $oc->save();
        app(MantenimientoCompraEstadoService::class)->sincronizar($oc);
    });

    return back()->with('success', 'Autorizacion revocada. La orden vuelve a borrador y puede editarse.');
}
private function civilAuthorizationExcessMessage(array $excesses): string
{
    $first = $excesses[0] ?? [];
    $total = count($excesses);
    $code = $first['code'] ?? ('ID ' . ($first['civil_concept_id'] ?? '-'));
    $description = $first['description'] ?? 'Concepto civil';
    $unit = $first['unit'] ?? '';
    $requestedQuantity = number_format((float) ($first['requested_quantity'] ?? 0), 4);
    $availableQuantity = number_format((float) ($first['available_quantity'] ?? 0), 4);
    $requestedAmount = number_format((float) ($first['requested_amount'] ?? 0), 2);
    $availableAmount = number_format((float) ($first['available_amount'] ?? 0), 2);
    $extra = $total > 1 ? ' Hay ' . ($total - 1) . ' concepto(s) adicional(es) excedidos.' : '';

    return 'No se puede autorizar: la OC excede el disponible del concepto civil '
        . $code . ' - ' . $description . '. Solicitado: '
        . $requestedQuantity . ($unit ? ' ' . $unit : '') . ' / $' . $requestedAmount
        . '. Disponible: ' . $availableQuantity . ($unit ? ' ' . $unit : '') . ' / $' . $availableAmount
        . '. Para continuar se requiere confirmacion de sobregiro.' . $extra;
}
private function civilAuthorizationExcesses(OrdenCompra $oc): array
{
    if (!$oc->obra || !$this->esObraCivil($oc->obra)) {
        return [];
    }

    $detalles = $oc->detalles()
        ->with('civilConcept')
        ->whereNotNull('civil_concept_id')
        ->get();

    if ($detalles->isEmpty()) {
        return [];
    }

    $conceptIds = $detalles->pluck('civil_concept_id')->filter()->unique()->values();
    $balances = app(CivilConceptBalanceService::class)->summaries($conceptIds, $oc->id);

    return $detalles
        ->groupBy('civil_concept_id')
        ->map(function ($items, $conceptId) use ($balances) {
            $first = $items->first();
            $concept = $first?->civilConcept;
            $balance = $balances->get((int) $conceptId, []);

            $requestedQuantity = (float) $items->sum('cantidad');
            $requestedAmount = (float) $items->sum('importe');
            $availableQuantity = (float) ($balance['available_quantity'] ?? 0);
            $availableAmount = (float) ($balance['available_amount'] ?? 0);
            $exceedsQuantity = $requestedQuantity > $availableQuantity;
            $exceedsAmount = $requestedAmount > $availableAmount;

            if (!$exceedsQuantity && !$exceedsAmount) {
                return null;
            }

            return [
                'civil_concept_id' => (int) $conceptId,
                'code' => $concept?->excel_code,
                'description' => $concept?->description ?? $first?->descripcion,
                'unit' => $concept?->unit ?? $first?->unidad,
                'requested_quantity' => $requestedQuantity,
                'available_quantity' => $availableQuantity,
                'excess_quantity' => $requestedQuantity - $availableQuantity,
                'requested_amount' => $requestedAmount,
                'available_amount' => $availableAmount,
                'excess_amount' => $requestedAmount - $availableAmount,
                'exceeds_quantity' => $exceedsQuantity,
                'exceeds_amount' => $exceedsAmount,
            ];
        })
        ->filter()
        ->values()
        ->all();
}
/**
 * Imprimir OC en PDF
 */
/**
 * Imprimir OC en PDF
 */
public function print(OrdenCompra $orden_compra)
{
    $this->authorizeAny(
        [
            'ordenes_compra.print.access',
            'ordenes_compra.imprimir',
        ],
        'No tienes permiso para imprimir ordenes de compra.'
    );

    $oc = $orden_compra->load([
        'proveedor',
        'obra',
        'centroCosto',
        'areaCatalogo',
        'registradoPor',
        'autorizadoPor',
        'detalles.producto',
        'detalles.tipoRetencion',
    ]);

    /*
     * La columna de retención solo se muestra cuando al menos una
     * partida tiene un tipo de retención o un importe retenido.
     */
    $mostrarRetenciones = $oc->detalles->contains(function ($detalle) {
        return ! empty($detalle->tipo_retencion_id)
            || (float) $detalle->retenciones > 0;
    });

    $mostrarDescuentos = $oc->detalles->contains(function ($detalle) {
        return (float) ($detalle->descuento_importe ?? 0) > 0
            || (float) ($detalle->descuento_porcentaje ?? 0) > 0;
    });

    $pdf = new \FPDF('P', 'mm', 'Letter');
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(true, 12);

    $utf8 = fn ($texto) => utf8_decode((string) $texto);
    $esBorrador = in_array($oc->estado_normalizado, ['programada'], true)
        || in_array(strtoupper((string) $oc->estado), ['BORRADOR', 'PROGRAMADA'], true);

    if ($esBorrador) {
        $pdf->SetFont('Arial', 'B', 46);
        $pdf->SetTextColor(225, 225, 225);
        $pdf->SetXY(10, 118);
        $pdf->Cell(196, 24, $utf8('BORRADOR'), 0, 0, 'C');
        $pdf->SetTextColor(0, 0, 0);
    }

    // ====== Configuración del layout ======
    $M = 10;
    $W = 216 - ($M * 2);
    $X0 = $M;
    $Y = $M;

    $BLUE = [0, 74, 173];
    $GRAY = [240, 240, 240];

    $setBlue = function () use ($pdf, $BLUE) {
        $pdf->SetDrawColor($BLUE[0], $BLUE[1], $BLUE[2]);
    };

    $setFillBlue = function () use ($pdf, $BLUE) {
        $pdf->SetFillColor($BLUE[0], $BLUE[1], $BLUE[2]);
    };

    $setFillGray = function () use ($pdf, $GRAY) {
        $pdf->SetFillColor($GRAY[0], $GRAY[1], $GRAY[2]);
    };

    $money = fn ($numero) => '$' . number_format((float) $numero, 2);

    $fecha = (string) ($oc->fecha ?? '');

    if ($fecha) {
        $fecha = substr($fecha, 0, 10);
    }

    $proveedorNombre = $oc->proveedor->nombre ?? '-';
    $proveedorRazonSocial = trim((string) ($oc->proveedor->razon_social ?? ''));
    $area = $oc->areaCatalogo->nombre ?? ($oc->area ?? '-');

    $centroCostoNombre = $oc->centroCosto
        ? trim(
            ($oc->centroCosto->codigo
                ? $oc->centroCosto->codigo . ' - '
                : '')
            . $oc->centroCosto->nombre
        )
        : null;

    $obraNombre = $oc->obra
        ? trim(
            ($oc->obra->clave_obra
                ? $oc->obra->clave_obra . ' - '
                : '')
            . ($oc->obra->nombre ?? '')
        )
        : (
            $centroCostoNombre
                ? 'Compra general / ' . $centroCostoNombre
                : 'Compra general'
        );

    $obraFolio = $oc->obra->clave_obra
        ?? ($centroCostoNombre ?: 'Compra general');

    $datoBancario = function ($valor): string {
        $valor = trim((string) $valor);

        return $valor === '0' ? '' : $valor;
    };

    $proveedorBanco = $datoBancario(
        $oc->proveedor->banco ?? ''
    );

    $proveedorCuenta = $datoBancario(
        $oc->proveedor->cuenta ?? ''
    );

    $proveedorClabe = $datoBancario(
        $oc->proveedor->clabe ?? ''
    );

    $proveedorCuentaLabel = $proveedorCuenta
        ? 'CUENTA: ' . $proveedorCuenta
        : (
            $proveedorClabe
                ? 'CLABE: ' . $proveedorClabe
                : 'CUENTA: -'
        );

    // ====== HEADER ======
    $pdf->SetXY($X0, $Y);

    $logoPath = public_path('images/logoAzul.png');

    if (is_file($logoPath)) {
        $pdf->Image($logoPath, $X0, $Y, 35);
    }

    $pdf->SetXY($X0 + 40, $Y + 2);
    $pdf->SetFont('Arial', 'B', 18);
    $pdf->SetTextColor($BLUE[0], $BLUE[1], $BLUE[2]);
    $pdf->Cell(
        90,
        8,
        $utf8('ORDEN DE COMPRA'),
        0,
        0,
        'L'
    );

    if (!empty($oc->gastos_sin_factura)) {
        $pdf->SetXY($X0 + 40, $Y + 11);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(220, 38, 38);
        $pdf->Cell(
            90,
            5,
            $utf8('GASTO SIN FACTURA'),
            0,
            0,
            'L'
        );
    }

    if ($esBorrador) {
        $pdf->SetXY($X0 + 40, $Y + 17);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(220, 38, 38);
        $pdf->Cell(90, 5, $utf8('BORRADOR - NO AUTORIZADA'), 0, 0, 'L');
    }

    // Datos de empresa
    $pdf->SetTextColor(60, 60, 60);
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetXY($X0 + 135, $Y + 2);

    $pdf->MultiCell(
        0,
        4,
        $utf8(
            "JUSTO SIERRA NO. 2469 COL. LADRON DE GUEVARA\n"
            . "GUADALAJARA, JALISCO, MEXICO C.P. 44600\n"
            . "TEL: 33) 3615-0741 3630-1056"
        ),
        0,
        'R'
    );

    // ====== DATOS DEL PROVEEDOR ======
    $Y += 34;

    $pdf->SetTextColor($BLUE[0], $BLUE[1], $BLUE[2]);
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetXY($X0, $Y);
    $pdf->Cell(35);
    $pdf->Cell(
        85,
        5,
        $utf8('DATOS PROVEEDOR'),
        0,
        0,
        'L'
    );

    // Número de orden y obra
    $pdf->SetDrawColor(255, 0, 0);
    $pdf->SetFont('Arial', 'B', 9);

    $pdf->SetXY($X0 + 125, $Y - 4);
    $pdf->Cell(
        71,
        6,
        $utf8('NO. DE ORDEN: ') . $utf8($oc->folio),
        1,
        1,
        'L'
    );

    $pdf->SetXY($X0 + 125, $Y + 2);
    $pdf->Cell(
        71,
        6,
        $utf8('NO. DE OBRA: ') . $utf8($obraFolio),
        1,
        1,
        'L'
    );

    $setBlue();
    $pdf->SetDrawColor(
        $BLUE[0],
        $BLUE[1],
        $BLUE[2]
    );

    // Caja del proveedor
    $Y += 8;
    $boxH = 32;

    $pdf->Rect($X0, $Y, $W, $boxH);

    $midX = $X0 + 125;

    $pdf->Line(
        $midX,
        $Y,
        $midX,
        $Y + $boxH
    );

    $row1 = $Y + 8;
    $row2 = $Y + 16;
    $row3 = $Y + 24;

    $pdf->Line($X0, $row1, $X0 + $W, $row1);
    $pdf->Line($X0, $row2, $X0 + $W, $row2);
    $pdf->Line($X0, $row3, $X0 + $W, $row3);

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('Arial', 'B', 9);

    // Columna izquierda: cuatro filas fijas para evitar que el RFC quede separado.
    $leftWidth = $midX - $X0 - 4;

    $pdf->SetXY($X0 + 2, $Y + 2);
    $pdf->SetFont('Arial', 'B', 8.2);
    $pdf->Cell(
        88,
        5,
        $utf8('NOMBRE COMERCIAL: ') . $utf8($proveedorNombre ?: '-'),
        0,
        0,
        'L'
    );

    $pdf->SetFont('Arial', 'B', 7.5);
    $pdf->Cell(
        $leftWidth - 88,
        5,
        $utf8('RFC: ') . $utf8($oc->proveedor->rfc ?? '-'),
        0,
        0,
        'L'
    );

    $pdf->SetXY($X0 + 2, $Y + 10);
    $pdf->SetFont('Arial', 'B', 7.5);
    $pdf->Cell(
        $leftWidth,
        5,
        $utf8('RAZON SOCIAL: ') . $utf8($proveedorRazonSocial ?: '-'),
        0,
        0,
        'L'
    );

    $pdf->SetXY($X0 + 2, $Y + 18);
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->Cell(
        $leftWidth,
        5,
        $utf8('ATENCION: ') . $utf8(
            $oc->atencion
            ?? ($oc->proveedor->contacto ?? '')
        ),
        0,
        0,
        'L'
    );

    $pdf->SetXY($X0 + 2, $Y + 26);
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->Cell(
        $leftWidth,
        5,
        $utf8('DOMICILIO: ') . $utf8($oc->proveedor->domicilio ?? '-'),
        0,
        0,
        'L'
    );
    // Columna derecha
    $pdf->SetFont('Arial', 'B', 8.5);

    $pdf->SetXY($midX + 2, $Y + 2);
    $pdf->Cell(
        0,
        5,
        $utf8('FECHA: ') . $utf8($fecha),
        0,
        0,
        'L'
    );

    $pdf->SetXY($midX + 2, $Y + 10);
    $pdf->Cell(
        0,
        6,
        $utf8('AREA: ') . $utf8($area),
        0,
        0,
        'L'
    );

    $pdf->SetXY($midX + 2, $Y + 18);
    $pdf->Cell(
        0,
        6,
        $utf8('OBRA: ') . $utf8($obraNombre),
        0,
        0,
        'L'
    );

    $pdf->SetXY($midX + 2, $Y + 26);
    $pdf->SetFont('Arial', '', 7.5);

    $pdf->MultiCell(
        $X0 + $W - $midX - 4,
        3.5,
        $utf8('BANCO: ')
        . $utf8($proveedorBanco ?: '-')
        . "\n"
        . $utf8($proveedorCuentaLabel),
        0,
        'L'
    );

    // ====== TABLA DE DETALLES ======
$Y += $boxH + 6;
$pdf->SetXY($X0, $Y);

$wCant = 13;
$wUni  = 16;
$wPU   = 23;
$wDescuento = $mostrarDescuentos ? 18 : 0;
$wIVA  = 18;
$wRet  = $mostrarRetenciones ? 19 : 0;
$wImp  = 23;

// Todo el espacio restante se entrega a la descripción.
$wDesc = $W - (
    $wCant
    + $wUni
    + $wPU
    + $wDescuento
    + $wIVA
    + $wRet
    + $wImp
);

// Encabezado
$setFillBlue();
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 7.5);

$pdf->Cell($wCant, 7, $utf8('CANT'), 1, 0, 'C', true);
$pdf->Cell($wUni,  7, $utf8('UNIDAD'), 1, 0, 'C', true);
$pdf->Cell($wDesc, 7, $utf8('DESCRIPCION'), 1, 0, 'C', true);
$pdf->Cell($wPU,   7, $utf8('P. UNIT.'), 1, 0, 'C', true);

if ($mostrarDescuentos) {
    $pdf->Cell($wDescuento, 7, $utf8('DESC.'), 1, 0, 'C', true);
}

$pdf->Cell($wIVA,  7, $utf8('IVA'), 1, 0, 'C', true);

if ($mostrarRetenciones) {
    $pdf->Cell($wRet, 7, $utf8('RET.'), 1, 0, 'C', true);
}

$pdf->Cell($wImp, 7, $utf8('IMPORTE'), 1, 1, 'C', true);

// Cuerpo
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 8);

$subCalc   = 0.0;
$ivaCalc   = 0.0;
$retCalc   = 0.0;
$otrosCalc = 0.0;

/*
 * Calcula aproximadamente la cantidad de líneas que ocupará
 * un texto dentro de un ancho determinado.
 */
$calcularLineas = function (
    \FPDF $pdf,
    string $texto,
    float $ancho
): int {
    $texto = trim($texto);

    if ($texto === '') {
        return 1;
    }

    $anchoUtil = $ancho - 4;
    $palabras = preg_split('/\s+/', $texto);
    $lineas = 1;
    $lineaActual = '';

    foreach ($palabras as $palabra) {
        $prueba = $lineaActual === ''
            ? $palabra
            : $lineaActual . ' ' . $palabra;

        if ($pdf->GetStringWidth($prueba) <= $anchoUtil) {
            $lineaActual = $prueba;
        } else {
            $lineas++;
            $lineaActual = $palabra;
        }
    }

    return max(1, $lineas);
};

foreach ($oc->detalles as $detalle) {
    $cant = (float) ($detalle->cantidad ?? 0);
    $uni  = (string) ($detalle->unidad ?? '');
    $desc = (string) ($detalle->descripcion ?? '');
    $notaDetalle = trim((string) ($detalle->notas ?? ''));
    $pu   = (float) ($detalle->precio_unitario ?? 0);
    $brutoLinea = round($cant * $pu, 2);
    $descuentoPctLinea = (float) ($detalle->descuento_porcentaje ?? 0);
    $descuentoLinea = round((float) ($detalle->descuento_importe ?? 0), 2);
    $displayCant = $cant;
    $displayUni = $uni;
    $displayPu = $pu;

    $commercialRequest = is_array($detalle->obra_civil_insumo_snapshot['commercial_request'] ?? null)
        ? $detalle->obra_civil_insumo_snapshot['commercial_request']
        : null;
    $commercialLines = collect($commercialRequest['items'] ?? [])->filter(fn ($line) => is_array($line));
    $commercialTotal = (float) ($commercialRequest['total_commercial_quantity'] ?? $commercialLines->sum(fn ($line) => (float) ($line['commercial_quantity'] ?? 0)));
    $convertedTotal = (float) ($commercialRequest['converted_quantity'] ?? 0);

    $cotizacion = isset($detalle->obra_civil_insumo_snapshot['unidad_cotizacion'])
        ? $detalle->presentacionCotizacion()
        : null;

    if ($cotizacion) {
        $displayCant = $cotizacion['cantidad'];
        $displayUni = $cotizacion['unidad'];
        $displayPu = $cotizacion['precio'];
        if ($desc !== $cotizacion['descripcion']) {
            $desc .= "\n" . $cotizacion['descripcion'];
        }
        if ($displayUni === 'KG') {
            $desc .= "\nEquivalente a " . rtrim(rtrim(number_format($cotizacion['piezas'], 4), '0'), '.') . " piezas";
        }
        $articuloProveedor = $detalle->obra_civil_insumo_snapshot['cotizacion_proveedor']['articulo'] ?? null;
        if ($articuloProveedor) {
            $desc .= "\nArtículo del proveedor " . $articuloProveedor;
        }
    } elseif ($commercialLines->isNotEmpty() && $commercialTotal > 0 && $convertedTotal > 0) {
        $displayCant = round(($cant / $convertedTotal) * $commercialTotal, 4);
        $displayUni = $commercialLines->pluck('unidad_compra')->filter()->unique()->count() === 1
            ? (string) $commercialLines->pluck('unidad_compra')->filter()->first()
            : 'PZA';
        $displayPu = $displayCant > 0 ? $brutoLinea / $displayCant : $pu;
    }

    if ($descuentoLinea <= 0 && $descuentoPctLinea > 0) {
        $descuentoLinea = round($brutoLinea * ($descuentoPctLinea / 100), 2);
    }

    $subtotalLinea = (float) (
        $detalle->importe
        ?? max(0, $brutoLinea - $descuentoLinea)
    );

    $ivaPctLinea = is_numeric($detalle->iva ?? null)
        ? (float) $detalle->iva
        : (float) ($oc->iva ?? 0);

    $ivaLinea = $this->ivaEfectivoDetalle($detalle, $subtotalLinea);

    $retencionLinea = round(
        (float) ($detalle->retenciones ?? 0),
        2
    );

    $otrosLinea = round(
        (float) ($detalle->otros_impuestos ?? 0),
        2
    );

    $importeLinea = round(
        $subtotalLinea
        + $ivaLinea
        + $otrosLinea
        - $retencionLinea,
        2
    );

    $subCalc   += $subtotalLinea;
    $ivaCalc   += $ivaLinea;
    $retCalc   += $retencionLinea;
    $otrosCalc += $otrosLinea;

    /*
     * Primero calculamos la altura requerida por la descripción.
     * Todas las celdas usarán exactamente esta misma altura.
     */
    $lineHeight = 6;
    $descripcionImpresion = $notaDetalle !== ''
        ? $desc . "\nNota: " . $notaDetalle
        : $desc;

    $lineasDescripcion = collect(explode("\n", $descripcionImpresion))
        ->sum(fn ($linea) => $calcularLineas(
            $pdf,
            $utf8($linea),
            $wDesc
        ));

    $lineasDescripcion = max(1, (int) $lineasDescripcion);

    $rowH = max(
        7,
        $lineasDescripcion * $lineHeight
    );

    $x = $pdf->GetX();
    $y = $pdf->GetY();

    /*
     * FPDF no parte los rectángulos que dibujamos manualmente; si la fila
     * completa no cabe, movemos la partida a la siguiente hoja.
     */
    if (($y + $rowH) > 255) {
        $pdf->AddPage();
        $pdf->SetXY($X0, $M);
        $x = $pdf->GetX();
        $y = $pdf->GetY();
    }

    /*
     * Dibujamos primero todos los bordes con la misma altura.
     */
    $cursorX = $x;

    $pdf->Rect($cursorX, $y, $wCant, $rowH);
    $cursorX += $wCant;

    $pdf->Rect($cursorX, $y, $wUni, $rowH);
    $cursorX += $wUni;

    $pdf->Rect($cursorX, $y, $wDesc, $rowH);
    $cursorX += $wDesc;

    $pdf->Rect($cursorX, $y, $wPU, $rowH);
    $cursorX += $wPU;

    if ($mostrarDescuentos) {
        $pdf->Rect($cursorX, $y, $wDescuento, $rowH);
        $cursorX += $wDescuento;
    }

    $pdf->Rect($cursorX, $y, $wIVA, $rowH);
    $cursorX += $wIVA;

    if ($mostrarRetenciones) {
        $pdf->Rect($cursorX, $y, $wRet, $rowH);
        $cursorX += $wRet;
    }

    $pdf->Rect($cursorX, $y, $wImp, $rowH);

    /*
     * Cantidad
     */
    $pdf->SetXY($x, $y);
    $pdf->Cell(
        $wCant,
        $rowH,
        $cotizacion ? rtrim(rtrim(number_format($displayCant, 4), '0'), '.') : number_format($displayCant, 1),
        0,
        0,
        'C'
    );

    /*
     * Unidad
     */
    $pdf->SetXY($x + $wCant, $y);
    $pdf->Cell(
        $wUni,
        $rowH,
        $utf8($displayUni ?: '-'),
        0,
        0,
        'C'
    );

    /*
     * Descripción y nota del detalle. El borde ya fue dibujado con Rect(),
     * por eso MultiCell no lleva borde.
     */
    $pdf->SetXY(
        $x + $wCant + $wUni + 1,
        $y + 1
    );

    $pdf->MultiCell(
        $wDesc - 2,
        $lineHeight,
        $utf8($descripcionImpresion),
        0,
        'L'
    );

    /*
     * Precio unitario
     */
    $precioX = $x
        + $wCant
        + $wUni
        + $wDesc;

    $pdf->SetXY($precioX, $y);
    $pdf->Cell(
        $wPU,
        $rowH,
        $cotizacion ? '$' . number_format($displayPu, 4) : $money($displayPu),
        0,
        0,
        'R'
    );

    $descuentoX = $precioX + $wPU;

    if ($mostrarDescuentos) {
        $pdf->SetXY($descuentoX, $y);
        $pdf->SetFont('Arial', '', 7.5);

        $textoDescuento = $descuentoLinea > 0
            ? '-$' . number_format($descuentoLinea, 2)
            : '-';

        $pdf->Cell(
            $wDescuento,
            $rowH,
            $textoDescuento,
            0,
            0,
            $descuentoLinea > 0 ? 'R' : 'C'
        );

        $pdf->SetFont('Arial', '', 8);
    }

    /*
     * IVA: solo importe.
     */
    $ivaX = $descuentoX + $wDescuento;

    $pdf->SetXY($ivaX, $y);
    $pdf->Cell(
        $wIVA,
        $rowH,
        $money($ivaLinea),
        0,
        0,
        'R'
    );

    /*
     * Retención: únicamente el importe para ahorrar espacio.
     */
    $siguienteX = $ivaX + $wIVA;

    if ($mostrarRetenciones) {
        $pdf->SetXY($siguienteX, $y);

        $textoRetencion = $retencionLinea > 0
            ? '-$' . number_format($retencionLinea, 2)
            : '-';

        $pdf->SetFont('Arial', '', 7.5);

        $pdf->Cell(
            $wRet,
            $rowH,
            $textoRetencion,
            0,
            0,
            $retencionLinea > 0 ? 'R' : 'C'
        );

        $pdf->SetFont('Arial', '', 8);

        $siguienteX += $wRet;
    }

    /*
     * Importe final.
     */
    $pdf->SetXY($siguienteX, $y);
    $pdf->SetFont('Arial', 'B', 8);

    $pdf->Cell(
        $wImp,
        $rowH,
        $money($importeLinea),
        0,
        0,
        'R'
    );

    $pdf->SetFont('Arial', '', 8);

    /*
     * Avanzamos manualmente exactamente la altura de la fila.
     */
    $pdf->SetXY(
        $X0,
        $y + $rowH
    );
}

    // ====== NOTAS Y TOTALES ======
    $Y = $pdf->GetY() + 6;

    $subtotal = round($subCalc, 2);
    $ivaMonto = round($ivaCalc, 2);
    $retencionesMonto = round($retCalc, 2);
    $otrosMonto = round($otrosCalc, 2);

    $total = round(
        $subtotal
        + $ivaMonto
        + $otrosMonto
        - $retencionesMonto,
        2
    );

    $ivaPctMostrado = (float) ($oc->iva ?? 0);

    /*
     * Notas.
     * Se imprimen en una columna acotada para que nunca invadan el cuadro de
     * totales. Si el comentario es muy largo, se corta con elipsis; el texto
     * completo queda persistido en ordenes_compra.comentarios.
     */
    $totW = 54;
    $totX = $X0 + $W - $totW;
    $notasLabelW = 25;
    $notasGap = 4;
    $notasX = $X0 + $notasLabelW + 1;
    $notasW = $totX - $notasX - $notasGap;
    $notasLineH = 5;
    $notasMaxLineas = 4;

    $partirTexto = function (string $texto, float $anchoMax) use ($pdf): array {
        $texto = trim(preg_replace('/\s+/', ' ', $texto));

        if ($texto === '') {
            return [];
        }

        $lineas = [];
        $linea = '';

        foreach (explode(' ', $texto) as $palabra) {
            $candidata = $linea === '' ? $palabra : $linea . ' ' . $palabra;

            if ($pdf->GetStringWidth($candidata) <= $anchoMax) {
                $linea = $candidata;
                continue;
            }

            if ($linea !== '') {
                $lineas[] = $linea;
            }

            $linea = $palabra;
        }

        if ($linea !== '') {
            $lineas[] = $linea;
        }

        return $lineas;
    };

    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetXY($X0, $Y);
    $pdf->Cell(
        $notasLabelW,
        6,
        $utf8('COMENTARIOS:'),
        0,
        0,
        'L'
    );

    $pdf->SetFont('Arial', '', 8);

    $notasLineas = $partirTexto((string) ($oc->comentarios ?? ''), $notasW);
    $notasTruncadas = count($notasLineas) > $notasMaxLineas;
    $notasLineas = array_slice($notasLineas, 0, $notasMaxLineas);

    if ($notasTruncadas && ! empty($notasLineas)) {
        $ultima = rtrim($notasLineas[count($notasLineas) - 1]);

        while ($ultima !== '' && $pdf->GetStringWidth($ultima . '...') > $notasW) {
            $ultima = rtrim(substr($ultima, 0, -1));
        }

        $notasLineas[count($notasLineas) - 1] = $ultima . '...';
    }

    $notaY = $Y;

    foreach ($notasLineas as $notaLinea) {
        $pdf->SetXY($notasX, $notaY);
        $pdf->Cell(
            $notasW,
            $notasLineH,
            $utf8($notaLinea),
            0,
            0,
            'L'
        );

        $notaY += $notasLineH;
    }

    /*
     * Construcción dinámica de las filas del resumen.
     * Retenciones y otros impuestos solamente aparecen cuando existen.
     */
    $tieneIvaManual = $oc->detalles->contains(fn ($detalle) => ! is_null($detalle->iva_importe_manual));

    $filasTotales = [
        [
            'label' => 'Subtotal:',
            'monto' => $subtotal,
            'total' => false,
        ],
        [
            'label' => $tieneIvaManual
                ? 'IVA:'
                : 'IVA (' . number_format($ivaPctMostrado, 0) . '%):',
            'monto' => $ivaMonto,
            'total' => false,
        ],
    ];

    if ($retencionesMonto > 0) {
        $filasTotales[] = [
            'label' => 'Retenciones:',
            'monto' => -$retencionesMonto,
            'total' => false,
        ];
    }

    if ($otrosMonto != 0) {
        $filasTotales[] = [
            'label' => 'Otros impuestos:',
            'monto' => $otrosMonto,
            'total' => false,
        ];
    }

    $monedaStr = strtoupper(trim((string) ($oc->moneda ?? 'MXN')));

    if (in_array($monedaStr, ['USD', 'DOLARES', 'DÓLARES'], true)) {
        $labelTotal = 'Total USD:';
    } elseif (in_array($monedaStr, ['EUR', 'EUROS'], true)) {
        $labelTotal = 'Total EUR:';
    } elseif ($monedaStr !== '' && ! in_array($monedaStr, ['MXN', 'MXP', 'PESOS', 'MN', 'M.N.'], true)) {
        $labelTotal = 'Total ' . $monedaStr . ':';
    } else {
        $labelTotal = 'Total:';
    }

    $filasTotales[] = [
        'label' => $labelTotal,
        'monto' => $total,
        'total' => true,
    ];

    // Caja de totales compacta
    $totY = $Y;
    $altoFilaTotal = 6.5;
    $totH = count($filasTotales) * $altoFilaTotal;

    $pdf->SetDrawColor(
        $BLUE[0],
        $BLUE[1],
        $BLUE[2]
    );

    $pdf->Rect(
        $totX,
        $totY,
        $totW,
        $totH
    );

    $pdf->SetXY($totX, $totY);

    foreach ($filasTotales as $fila) {
        $esTotal = $fila['total'];

        $pdf->SetX($totX);
        $pdf->SetFont(
            'Arial',
            'B',
            $esTotal ? 10 : 9
        );

        $pdf->Cell(
            30,
            $altoFilaTotal,
            $utf8($fila['label']),
            0,
            0,
            'R'
        );

        /*
         * Las retenciones se imprimen con signo negativo.
         */
        $montoTexto = $fila['monto'] < 0
            ? '-'
                . $money(abs($fila['monto']))
            : $money($fila['monto']);

        $pdf->SetFont(
            'Arial',
            $esTotal ? 'B' : '',
            $esTotal ? 9 : 8
        );

        $pdf->Cell(
            20,
            $altoFilaTotal,
            $montoTexto,
            0,
            1,
            'R'
        );
    }

    // ====== DATOS DE FACTURACIÓN ======
    $Y = max(
        $pdf->GetY() + 8,
        $notaY + 8,
        $totY + $totH + 4
    );

    $pdf->SetXY($X0, $Y);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetTextColor(
        $BLUE[0],
        $BLUE[1],
        $BLUE[2]
    );

    $pdf->Cell(
        0,
        6,
        $utf8('DATOS DE FACTURACION:'),
        0,
        1,
        'L'
    );

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetDrawColor(
        $BLUE[0],
        $BLUE[1],
        $BLUE[2]
    );

    $pdf->Rect(
        $X0,
        $Y + 6,
        $W,
        22
    );

    $tiposPagoMap = [
        'PUE' => 'PUE - Pago en una sola exhibicion',
        'PPD' => 'PPD - Pago en parcialidades o diferido',
    ];

    $formasPagoMap = [
        '01' => '01 - Efectivo',
        '02' => '02 - Cheque nominativo',
        '03' => '03 - Transferencia electronica de fondos',
        '04' => '04 - Tarjeta de credito',
        '28' => '28 - Tarjeta de debito',
        '99' => '99 - Por definir',
    ];

    $tipoPagoTexto  = $tiposPagoMap[$oc->tipo_pago] ?? ($oc->tipo_pago ?: '-');
    $formaPagoTexto = $formasPagoMap[$oc->forma_pago] ?? ($oc->forma_pago ?: '-');

    $pdf->SetFont('Arial', '', 8);
    $pdf->SetXY($X0 + 2, $Y + 8);

    $pdf->MultiCell(
        100,
        4,
        $utf8(
            "Razon Social: Rivera Construcciones\n"
            . "RFC: RCO820921T86\n"
            . "Domicilio: Justo Sierra #2469, Col. Ladron de Guevara\n"
            . "Uso del CFDI: G03 Gastos en general"
        ),
        0,
        'L'
    );

    $pdf->SetXY($X0 + 105, $Y + 8);

    $pdf->MultiCell(
        0,
        4,
        $utf8(
            "Regimen del Capital: S.A. de C.V.\n"
            . "Regimen fiscal: General de ley\n"
            . "Metodo de pago: " . $tipoPagoTexto . "\n"
            . "Forma de pago: " . $formaPagoTexto
        ),
        0,
        'L'
    );

    // ====== Firmas ======
    $Y += 34;

    $pdf->SetDrawColor(120, 120, 120);

    $pdf->Line(
        $X0 + 5,
        $Y + 12,
        $X0 + 55,
        $Y + 12
    );

    $pdf->Line(
        $X0 + 60,
        $Y + 12,
        $X0 + 110,
        $Y + 12
    );

    $pdf->Line(
        $X0 + 115,
        $Y + 12,
        $X0 + 165,
        $Y + 12
    );

    $pdf->Line(
        $X0 + 170,
        $Y + 12,
        $X0 + 205,
        $Y + 12
    );

    $solicitaNombre = $oc->registradoPor->name
        ?? $oc->usuario_registro
        ?? '';

    $firmaSolicitante = \App\Support\Impresion\FirmaUsuario::ruta($oc->registradoPor);
    if ($firmaSolicitante) {
        [$anchoFirma, $altoFirma] = getimagesize($firmaSolicitante);
        $escalaFirma = min(46 / $anchoFirma, 10 / $altoFirma);
        $anchoFirmaMm = $anchoFirma * $escalaFirma;
        $altoFirmaMm = $altoFirma * $escalaFirma;
        try {
            $pdf->Image($firmaSolicitante, $X0 + 5 + (50 - $anchoFirmaMm) / 2, $Y + 12 - $altoFirmaMm, $anchoFirmaMm, $altoFirmaMm, 'PNG');
        } catch (\Exception $e) {
            \Log::warning('No se pudo incluir la firma del creador en la orden de compra.', ['orden_compra_id' => $oc->id]);
        }
    }

    $autorizaNombre = $oc->autorizadoPor->name
        ?? $oc->usuario_autoriza
        ?? '';

    $firmasImpresas = DocumentoFirmante::query()
        ->with('user:id,name')
        ->where('documento', DocumentoFirmante::DOCUMENTO_ORDEN_COMPRA)
        ->where('activo', true)
        ->whereIn('campo', [
            DocumentoFirmante::CAMPO_VOBO_1,
            DocumentoFirmante::CAMPO_VOBO_2,
            DocumentoFirmante::CAMPO_ENTERADO,
        ])
        ->get()
        ->keyBy('campo');

    $vobo1Nombre = $firmasImpresas->get(DocumentoFirmante::CAMPO_VOBO_1)?->user?->name ?? '';
    $vobo2Nombre = $firmasImpresas->get(DocumentoFirmante::CAMPO_VOBO_2)?->user?->name ?? '';

    $voboNombres = array_values(array_filter(
        array_map(fn ($nombre) => trim((string) $nombre), [$vobo1Nombre, $vobo2Nombre]),
        fn ($nombre) => $nombre !== ''
    ));

    $enteradoNombre = $firmasImpresas
        ->get(DocumentoFirmante::CAMPO_ENTERADO)
        ?->user
        ?->name
        ?? '';

    $pdf->SetFont('Arial', 'B', 8);

    $pdf->SetXY($X0 + 5, $Y + 13);
    $pdf->Cell(
        50,
        5,
        $utf8($solicitaNombre),
        0,
        0,
        'C'
    );

    $pdf->SetXY($X0 + 60, $Y + 13);
    $pdf->Cell(
        50,
        5,
        $utf8($autorizaNombre),
        0,
        0,
        'C'
    );

    $pdf->SetXY($X0 + 115, $Y + 14);
    foreach ($voboNombres ?: [''] as $nombre) {
        $pdf->SetX($X0 + 115);
        $pdf->MultiCell(50, 5, $utf8($nombre), 0, 'C');
    }
    $voboEtiquetaY = $pdf->GetY() + 2;

    $pdf->SetXY($X0 + 170, $Y + 14);
    $pdf->MultiCell(
        35,
        5,
        $utf8($enteradoNombre),
        0,
        'C'
    );
    $enteradoEtiquetaY = $pdf->GetY() + 2;

    $pdf->SetTextColor(200, 0, 0);
    $pdf->SetFont('Arial', 'B', 8);

    $pdf->SetXY($X0 + 5, $Y + 18);
    $pdf->Cell(
        50,
        5,
        $utf8('SOLICITA'),
        0,
        0,
        'C'
    );

    $pdf->SetXY($X0 + 60, $Y + 18);
    $pdf->Cell(
        50,
        5,
        $utf8('AUTORIZA'),
        0,
        0,
        'C'
    );

    $pdf->SetXY($X0 + 115, $voboEtiquetaY);
    $pdf->Cell(
        50,
        5,
        $utf8('VoBo'),
        0,
        0,
        'C'
    );

    $pdf->SetXY($X0 + 170, $enteradoEtiquetaY);
    $pdf->Cell(
        35,
        5,
        $utf8('ENTERADO'),
        0,
        0,
        'C'
    );

    // Pie de página
    $pdf->SetTextColor(120, 120, 120);
    $pdf->SetFont('Arial', 'I', 8);
    $pdf->SetXY($X0, 270);

    $pdf->Cell(
        0,
        5,
        $utf8('Page 1/1'),
        0,
        0,
        'C'
    );

    return response($pdf->Output('S'))
        ->header('Content-Type', 'application/pdf')
        ->header(
            'Content-Disposition',
            'inline; filename="OC_'
            . $oc->folio
            . '.pdf"'
        );
}
// public function print(OrdenCompra $orden_compra)
// {
//     if (!auth()->user()->can('ordenes_compra.imprimir')) {
//         abort(403, 'No tienes permiso para imprimir órdenes de compra.');
//     }

//     $oc = $orden_compra->load(['proveedor', 'areaCatalogo', 'detalles']);

//     $pdf = new \FPDF('P', 'mm', 'Letter');
//     $pdf->AddPage();
//     $pdf->SetAutoPageBreak(true, 12);

//     $utf8 = fn($t) => utf8_decode((string) $t);

//     // ===== Encabezado =====
//     $pdf->SetFont('Arial', 'B', 14);
//     $pdf->Cell(0, 8, $utf8('ORDEN DE COMPRA'), 0, 1, 'L');

//     $pdf->SetFont('Arial', '', 10);
//     $pdf->Cell(0, 6, $utf8('Folio: ') . $utf8($oc->folio), 0, 1, 'L');

//     $estado = ucfirst((string) $oc->estado_normalizado);
//     $pdf->Cell(0, 6, $utf8('Estado: ') . $utf8($estado), 0, 1, 'L');

//     $fecha = (string) ($oc->fecha ?? '');
//     if ($fecha) $fecha = substr($fecha, 0, 10);

//     $pdf->Cell(0, 6, $utf8('Fecha: ') . $utf8($fecha), 0, 1, 'L');

//     $pdf->Ln(2);

//     // ===== Datos proveedor / area =====
//     $proveedor = $oc->proveedor->nombre ?? '-';
//     $area = $oc->areaCatalogo->nombre ?? ($oc->area ?? '-');

//     $pdf->SetFont('Arial', 'B', 10);
//     $pdf->Cell(30, 6, $utf8('Proveedor:'), 0, 0, 'L');
//     $pdf->SetFont('Arial', '', 10);
//     $pdf->Cell(0, 6, $utf8($proveedor), 0, 1, 'L');

//     $pdf->SetFont('Arial', 'B', 10);
//     $pdf->Cell(30, 6, $utf8('Área:'), 0, 0, 'L');
//     $pdf->SetFont('Arial', '', 10);
//     $pdf->Cell(0, 6, $utf8($area), 0, 1, 'L');

//     $pdf->Ln(4);

//     // ===== Tabla detalles =====
//     $pdf->SetFont('Arial', 'B', 9);

//     $wCant = 15;
//     $wUni  = 20;
//     $wDesc = 95;
//     $wPU   = 22;
//     $wIVA  = 22;
//     $wImp  = 22;

//     $pdf->Cell($wCant, 7, $utf8('Cant'), 1, 0, 'C');
//     $pdf->Cell($wUni,  7, $utf8('Unidad'), 1, 0, 'C');
//     $pdf->Cell($wDesc, 7, $utf8('Descripción'), 1, 0, 'C');
//     $pdf->Cell($wPU,   7, $utf8('P. Unit'), 1, 0, 'C');
//     $pdf->Cell($wIVA,  7, $utf8('IVA'), 1, 0, 'C');

//     $pdf->Cell($wImp,  7, $utf8('Importe'), 1, 1, 'C');

//     $pdf->SetFont('Arial', '', 9);

//     // Subtotal desde detalles (por si hay inconsistencias)
//     $subCalc = 0.0;
//     $ivaCalc = 0.0;

//     foreach ($oc->detalles as $d) {
//         $iva = $d->precio_unitario * $d->iva / 100;

//          $wImp  = 22;
//         $cant = (float) ($d->cantidad ?? 0);
//         $uni  = (string) ($d->unidad ?? '');
//         $desc = (string) ($d->descripcion ?? '');
//         $pu   = (float) ($d->precio_unitario ?? 0);
//         $imp = (float) ($d->importe ?? ($cant * $pu));

//         $ivaPctLinea = is_numeric($d->iva ?? null) ? (float) $d->iva : (float) ($oc->iva ?? 0);
//         $ivaLinea = $imp * ($ivaPctLinea / 100);


//         $subCalc += $imp;
//         $ivaCalc += $ivaLinea;
//         // MultiCell para descripción
//         $x = $pdf->GetX();
//         $y = $pdf->GetY();

//          $pdf->Cell($wCant, 7, number_format($cant, 3), 1, 0, 'R');
//             $pdf->Cell($wUni,  7, $utf8($uni ?: '-'), 1, 0, 'C');

//             $pdf->SetXY($x + $wCant + $wUni, $y);
//             $pdf->MultiCell($wDesc, 7, $utf8($desc), 1, 'L');

//             $newY = $pdf->GetY();
//             $rowH = $newY - $y;

//             // P. Unit
//             $pdf->SetXY($x + $wCant + $wUni + $wDesc, $y);
//             $pdf->Cell($wPU,  $rowH, '$' . number_format($pu, 2), 1, 0, 'R');

//             // IVA (monto)
//             $pdf->Cell($wIVA, $rowH, '$' . number_format($ivaLinea, 2), 1, 0, 'R');

//             // Importe (base)
//             $pdf->Cell($wImp, $rowH, '$' . number_format($imp, 2), 1, 1, 'R');
//     }

//     // ===== Totales =====
//     $pdf->Ln(3);

//     // Usa totales guardados si existen, si no usa calculado
//     $subtotal = $subCalc;
//     $ivaMonto = $ivaCalc;
//     $total    = $subtotal + $ivaMonto;

//     $ivaPctMostrado = (float) ($oc->iva ?? 0);

//     // $ivaMonto = max(0, $total - $subtotal);

//     $pdf->SetFont('Arial', '', 10);
//     $pdf->Cell(140, 6, '', 0, 0);
//     $pdf->Cell(25, 6, $utf8('Subtotal:'), 0, 0, 'R');
//     $pdf->Cell(25, 6, '$' . number_format($subtotal, 2), 0, 1, 'R');

//     $pdf->Cell(140, 6, '', 0, 0);
//     $pdf->Cell(25, 6, $utf8('IVA ') . $utf8('(' . number_format($ivaPctMostrado, 2) . '%):'), 0, 0, 'R');
//     $pdf->Cell(25, 6, '$' . number_format($ivaMonto, 2), 0, 1, 'R');

//     $pdf->SetFont('Arial', 'B', 11);
//     $pdf->Cell(140, 7, '', 0, 0);
//     $pdf->Cell(25, 7, $utf8('Total:'), 0, 0, 'R');
//     $pdf->Cell(25, 7, '$' . number_format($total, 2), 0, 1, 'R');

//     return response($pdf->Output('S'))
//         ->header('Content-Type', 'application/pdf')
//         ->header('Content-Disposition', 'inline; filename="OC_'.$oc->folio.'.pdf"');
// }

    /**
     * Cancelar OC
     */
    public function cancelar(Request $request, $id)
    {
        $oc = OrdenCompra::findOrFail($id);

        if (in_array($oc->estado_normalizado, ['autorizada', 'verificada'], true)) {
            return back()->with('error', 'No puedes cancelar una orden autorizada o verificada.');
        }

        if ($oc->estado_normalizado === 'cancelada') {
            return back()->with('success', 'La orden ya estaba cancelada.');
        }

        $motivo = $request->input('motivo');
        if ($motivo) {
            $oc->comentarios = trim(($oc->comentarios ?? '') . "\n[CANCELACIÓN] " . $motivo);
        }

        DB::transaction(function () use ($oc) {
            $oc->estado = 'CANCELADA';
            $oc->save();
            app(MantenimientoCompraEstadoService::class)->sincronizar($oc);
        });

        return back()->with('success', 'Orden cancelada.');
    }
    /**
     * Verificar OC de almacen para corte semanal.
     */
    public function verificar($id)
    {
        $this->authorizeAny(
            ['ordenes_compra.verify.access'],
            'No tienes permiso para verificar ordenes de compra.'
        );

        $oc = OrdenCompra::with('areaCatalogo')->findOrFail($id);

        if ($oc->estado_normalizado === 'cancelada') {
            return back()->with('error', 'No puedes verificar una orden cancelada.');
        }

        if ($oc->estado_normalizado === 'verificada') {
            return back()->with('success', 'La orden ya estaba verificada.');
        }

        if ($oc->estado_normalizado !== 'autorizada') {
            return back()->with('error', 'Solo puedes verificar ordenes autorizadas.');
        }

        $areaCodigo = strtoupper(trim((string) ($oc->areaCatalogo->codigo ?? '')));
        if ($areaCodigo !== 'GL') {
            return back()->with('error', 'La verificacion semanal aplica solo para ordenes del almacen GL.');
        }

        if (! $oc->es_caja_chica) {
            return back()->with('error', 'Solo puedes verificar ordenes marcadas como caja chica.');
        }

        $oc->estado = 'VERIFICADA';
        $oc->fecha_verificacion = now();
        $oc->usuario_verifica = $this->usuarioActualNombre();
        $oc->verificado_por = auth()->id();
        $oc->save();

        return back()->with('success', 'Orden verificada para el corte semanal.');
    }
    // ============================
    // Helpers
    // ============================

    private function estadoToLegacy(string $estado): string
    {
        return match ($estado) {
            'programada' => 'BORRADOR',
            'autorizada' => 'AUTORIZADA',
            'verificada' => 'VERIFICADA',
            'cancelada'  => 'CANCELADA',
            default      => strtoupper($estado),
        };
    }


    private function authorizeAny(array $permissions, string $message = 'No tienes permiso para realizar esta accion.'): void
    {
        $user = auth()->user();

        if (!$user || !$user->canAny($permissions)) {
            throw new AuthorizationException($message);
        }
    }

    private function usuarioActualNombre(): ?string
    {
        try {
            $u = auth()->user();
            if (!$u) return null;

            // ajusta si tu user tiene name distinto
            return $u->name ?? $u->email ?? (string)$u->id;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Folio por área (sin tabla de folios por ahora):
     * Genera consecutivo consultando último folio del área.
     * IMPORTANTE: si habrá alta concurrencia, luego migramos al esquema con lock/tabla folios.
     */
    private function generarFolioPorArea(Area $area): string
    {
        $pref = 'OC-' . strtoupper($area->codigo) . '-';

        $ultimo = OrdenCompra::where('folio', 'like', $pref . '%')
            ->orderByDesc('id')
            ->value('folio');

        $num = 0;
        if ($ultimo) {
            $part = str_replace($pref, '', $ultimo);
            $num = (int) ltrim($part, '0');
        }

        $num++;

        return $pref . str_pad((string)$num, 6, '0', STR_PAD_LEFT);
    }

    public function partidasPorObra($obra_id)
{
    $obra = \App\Models\Obra::findOrFail($obra_id);

    if ($this->esObraCivil($obra)) {
        return response()->json($this->partidasCivilPorObra($obra));
    }

    return response()->json($this->partidasPlaneacionPorObra($obra));
}

private function partidaPlaneacionSeleccionada(OrdenCompra $orden, Request $request): ?int
{
    if (!$request->filled('planeacion_gasto_id')) {
        return null;
    }

    $conceptoId = $request->integer('planeacion_gasto_id');
    if ($orden->exists && (int) $orden->getOriginal('planeacion_gasto_id') === $conceptoId) {
        return $orden->isDirty('obra_id') ? null : $conceptoId;
    }

    $obra = $orden->obra;
    if (!$obra || !ObraPlaneacionGasto::query()->paraObra($obra)->porSemana(0)->whereKey($conceptoId)->exists()) {
        throw ValidationException::withMessages([
            'planeacion_gasto_id' => 'Selecciona un concepto de Planeación de la obra elegida.',
        ]);
    }

    return $conceptoId;
}

private function partidasPlaneacionPorObra(Obra $obra)
{
    // Filas base (numero_semana = 0) de la planeacion de esta obra
    $gastos = \App\Models\ObraPlaneacionGasto::query()
        ->paraObra($obra)
        ->where('numero_semana', 0)
        ->get();

    // Para cada partida calculamos el gastado autorizado sumando OCs autorizadas
    $gastadoPorPartida = OrdenCompra::query()->conCargoPlaneacion($obra->id)
        ->whereIn('planeacion_gasto_id', $gastos->pluck('id'))
        ->get(['planeacion_gasto_id', 'total', 'moneda', 'tipo_cambio'])
        ->groupBy('planeacion_gasto_id')
        ->map(fn ($ordenes) => $ordenes->sum(fn (OrdenCompra $orden) => $orden->importePlaneacionMxn()));

    $sueldosPorConcepto = NominaRecibo::sueldosPorConcepto($obra->id);

    return $gastos->map(function ($g) use ($gastadoPorPartida, $sueldosPorConcepto) {
        $tope     = (float) $g->monto_programado;
        $gastado  = (float) ($gastadoPorPartida[$g->id] ?? 0) + (float) ($sueldosPorConcepto[$g->id] ?? 0);
        $disponible = max(0, $tope - $gastado);

        return [
            'id'         => $g->id,
            'source'     => 'planeacion',
            'partida'    => $g->partida,
            'concepto'   => $g->concepto,
            'tope'       => $tope,
            'gastado'    => $gastado,
            'disponible' => $disponible,
        ];
    })->values();
}

private function partidasCivilPorObra(Obra $obra)
{
    $import = \App\Models\CivilCatalogImport::query()
        ->where('obra_id', $obra->id)
        ->whereIn('status', ['imported', 'validated'])
        ->latest()
        ->first();

    if (!$import) {
        return collect();
    }

    $partidas = \App\Models\CivilPartida::query()
        ->with('building')
        ->whereHas('building', function ($query) use ($import) {
            $query->where('civil_catalog_import_id', $import->id);
        })
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get();

    $gastadoPorPartida = DB::table('orden_compra_detalles as ocd')
        ->join('civil_concepts as cc', 'cc.id', '=', 'ocd.civil_concept_id')
        ->join('ordenes_compra as oc', 'oc.id', '=', 'ocd.orden_compra_id')
        ->whereIn('cc.civil_partida_id', $partidas->pluck('id'))
        ->where('oc.estado', 'AUTORIZADA')
        ->selectRaw('cc.civil_partida_id, SUM(ocd.importe) as total_gastado')
        ->groupBy('cc.civil_partida_id')
        ->pluck('total_gastado', 'cc.civil_partida_id');

    return $partidas->map(function ($partida) use ($gastadoPorPartida) {
        $tope = (float) $partida->budget_amount;
        $gastado = (float) ($gastadoPorPartida[$partida->id] ?? 0);

        return [
            'id'         => $partida->id,
            'source'     => 'civil',
            'partida'    => $partida->building?->name ?: 'Obra civil',
            'concepto'   => trim(($partida->code ? $partida->code . ' ' : '') . $partida->name),
            'tope'       => $tope,
            'gastado'    => $gastado,
            'disponible' => max(0, $tope - $gastado),
        ];
    })->values();
}

private function ivaEfectivoDetalle($detalle, float $subtotal): float
{
    if (! is_null($detalle->iva_importe_manual)) {
        return round((float) $detalle->iva_importe_manual, 2);
    }

    return round($subtotal * ((float) ($detalle->iva ?? 0) / 100), 2);
}

private function esObraCivil(Obra $obra): bool
{
    return in_array(strtoupper((string) $obra->tipo_obra), ['OBRA_CIVIL', 'CIVIL'], true);
}

public function buscarConceptosCivil(Request $request, OrdenCompra $orden_compra)
{
    $term = trim((string) $request->get('q', ''));

    if (mb_strlen($term) < 2 || !$orden_compra->obra_id || !$orden_compra->obra || !$this->esObraCivil($orden_compra->obra)) {
        return response()->json([]);
    }

    $import = \App\Models\CivilCatalogImport::query()
        ->where('obra_id', $orden_compra->obra_id)
        ->whereIn('status', ['imported', 'validated'])
        ->latest()
        ->first();

    if (!$import) {
        return response()->json([]);
    }

    $conceptos = \App\Models\CivilConcept::query()
        ->with('partida.building')
        ->where('is_active', true)
        ->whereHas('partida.building', function ($query) use ($import) {
            $query->where('civil_catalog_import_id', $import->id);
        })
        ->where(function ($query) use ($term) {
            $query->where('description', 'like', "%{$term}%")
                ->orWhere('excel_code', 'like', "%{$term}%");
        })
        ->orderBy('sort_order')
        ->orderBy('id')
        ->limit(20)
        ->get();

    $balances = app(CivilConceptBalanceService::class)->summaries($conceptos->pluck('id'));

    return response()->json($conceptos->map(function ($concepto) use ($balances) {
        $partida = $concepto->partida;
        $building = $partida?->building;
        $balance = $balances->get($concepto->id, []);

        return [
            'id' => $concepto->id,
            'civil_concept_id' => $concepto->id,
            'legacy_prod_id' => null,
            'nombre' => $concepto->description,
            'descripcion' => trim(($building?->name ? $building->name . ' / ' : '') . (($partida?->code || $partida?->name) ? trim(($partida?->code ? $partida->code . ' ' : '') . ($partida?->name ?? '')) : '')),
            'unidad' => $concepto->unit,
            'sku' => $concepto->excel_code,
            'ultimo_precio' => (float) $concepto->unit_price,
            'moneda_precio' => 'MXN',
            'cantidad_presupuesto' => (float) $concepto->budget_quantity,
            'importe_presupuesto' => (float) $concepto->budget_amount,
            'cantidad_usada' => (float) ($balance['used_quantity'] ?? 0),
            'importe_usado' => (float) ($balance['used_amount'] ?? 0),
            'cantidad_disponible' => (float) ($balance['available_quantity'] ?? $concepto->budget_quantity),
            'importe_disponible' => (float) ($balance['available_amount'] ?? $concepto->budget_amount),
            'ordenes_count' => (int) ($balance['orders_count'] ?? 0),
        ];
    }));
}

private function attachHuentitanMaterialesToOrder(array $selectedItems, OrdenCompra $orden): void
{
    $normalized = collect($selectedItems)
        ->map(function ($item) {
            $id = (int) ($item['id'] ?? 0);
            $quantity = isset($item['quantity']) && $item['quantity'] !== ''
                ? (float) $item['quantity']
                : null;
            $price = isset($item['price']) && $item['price'] !== ''
                ? (float) $item['price']
                : null;

            return compact('id', 'quantity', 'price');
        })
        ->filter(fn ($item) => $item['id'] > 0)
        ->keyBy('id');

    if ($normalized->isEmpty()) {
        return;
    }

    $materials = HuentitanOrdenFabricacionMaterial::query()
        ->with(['orden.producto', 'material'])
        ->whereIn('id', $normalized->keys()->all())
        ->where('requiere_compra', true)
        ->lockForUpdate()
        ->get()
        ->keyBy('id');

    foreach ($normalized as $materialId => $selection) {
        $material = $materials->get($materialId);

        if (! $material) {
            continue;
        }

        $producto = $material->material;
        $quantity = $selection['quantity']
            ?? (float) ($material->cantidad_sugerida_compra ?: $material->faltante_calculado ?: $material->cantidad_requerida);
        $price = $selection['price'] ?? (float) ($material->costo_unitario_estimado ?? 0);
        $importe = round(max($quantity, 0) * max($price, 0), 2);

        $detail = OrdenCompraDetalle::query()
            ->where('orden_compra_id', $orden->id)
            ->where('huentitan_orden_fabricacion_material_id', $material->id)
            ->first();

        $payload = [
            'orden_compra_id' => $orden->id,
            'producto_id' => $material->material_producto_id,
            'civil_concept_id' => null,
            'civil_concept_snapshot' => null,
            'obra_civil_insumo_id' => null,
            'obra_civil_insumo_snapshot' => null,
            'obra_civil_material_request_item_id' => null,
            'huentitan_orden_fabricacion_material_id' => $material->id,
            'legacy_prod_id' => $producto?->legacy_prod_id,
            'descripcion' => $material->material_nombre,
            'unidad' => $material->unidad,
            'cantidad' => $quantity,
            'precio_unitario' => $price,
            'precio_tope' => $price,
            'descuento_porcentaje' => 0,
            'descuento_importe' => 0,
            'importe' => $importe,
            'iva' => (float) ($orden->iva ?? 0),
            'tipo_retencion_id' => null,
            'retencion_porcentaje' => 0,
            'retenciones' => 0,
            'otros_impuestos' => 0,
            'tipo_cambio' => (float) ($orden->tipo_cambio ?? 1),
            'notas' => trim(sprintf(
                'Origen HUENTITAN: %s. Producto a fabricar: %s.',
                $material->orden?->folio ?? '-',
                $material->orden?->producto?->nombre ?? '-'
            )),
        ];

        if ($detail) {
            $detail->fill($payload)->save();
        } else {
            OrdenCompraDetalle::create($payload);
        }
    }

    OrdenCompraTotalesService::recalcular($orden);
}
private function attachHuentitanSalidaMaterialesToOrder(array $selectedItems, OrdenCompra $orden): void
{
    $normalized = collect($selectedItems)
        ->map(function ($item) {
            $id = (int) ($item['id'] ?? 0);
            $quantity = isset($item['quantity']) && $item['quantity'] !== ''
                ? (float) $item['quantity']
                : null;
            $price = isset($item['price']) && $item['price'] !== ''
                ? (float) $item['price']
                : null;

            return compact('id', 'quantity', 'price');
        })
        ->filter(fn ($item) => $item['id'] > 0)
        ->keyBy('id');

    if ($normalized->isEmpty()) {
        return;
    }

    $detalles = HuentitanSalidaDetalle::query()
        ->with(['salida.obra', 'producto'])
        ->whereIn('id', $normalized->keys()->all())
        ->where('requiere_compra', true)
        ->lockForUpdate()
        ->get()
        ->keyBy('id');

    foreach ($normalized as $detalleId => $selection) {
        $detalleSalida = $detalles->get($detalleId);

        if (! $detalleSalida || ! $detalleSalida->salida || $detalleSalida->salida->estado !== 'borrador') {
            continue;
        }

        $producto = $detalleSalida->producto;
        $quantity = $selection['quantity']
            ?? (float) ($detalleSalida->cantidad_sugerida_compra ?: $detalleSalida->cantidad_faltante ?: $detalleSalida->cantidad_salida);
        $price = $selection['price'] ?? (float) ($detalleSalida->costo_unitario ?? 0);
        $importe = round(max($quantity, 0) * max($price, 0), 2);
        $salida = $detalleSalida->salida;
        $obra = $salida->obra;

        $detail = OrdenCompraDetalle::query()
            ->where('orden_compra_id', $orden->id)
            ->where('huentitan_salida_detalle_id', $detalleSalida->id)
            ->first();

        $payload = [
            'orden_compra_id' => $orden->id,
            'producto_id' => $detalleSalida->producto_id,
            'civil_concept_id' => null,
            'civil_concept_snapshot' => null,
            'obra_civil_insumo_id' => null,
            'obra_civil_insumo_snapshot' => null,
            'obra_civil_material_request_item_id' => null,
            'huentitan_orden_fabricacion_material_id' => null,
            'huentitan_salida_detalle_id' => $detalleSalida->id,
            'legacy_prod_id' => $producto?->legacy_prod_id,
            'descripcion' => $producto?->nombre ?? $detalleSalida->descripcion,
            'unidad' => $detalleSalida->unidad ?: $producto?->unidad,
            'cantidad' => $quantity,
            'precio_unitario' => $price,
            'precio_tope' => $price,
            'descuento_porcentaje' => 0,
            'descuento_importe' => 0,
            'importe' => $importe,
            'iva' => (float) ($orden->iva ?? 0),
            'tipo_retencion_id' => null,
            'retencion_porcentaje' => 0,
            'retenciones' => 0,
            'otros_impuestos' => 0,
            'tipo_cambio' => (float) ($orden->tipo_cambio ?? 1),
            'notas' => trim(sprintf(
                'Origen HUENTITAN: salida a obra %s. Obra: %s.',
                $salida->folio ?? '-',
                $obra ? trim(($obra->clave_obra ? $obra->clave_obra . ' - ' : '') . $obra->nombre) : '-'
            )),
        ];

        if ($detail) {
            $detail->fill($payload)->save();
        } else {
            OrdenCompraDetalle::create($payload);
        }
    }

    OrdenCompraTotalesService::recalcular($orden);
}
public function requisicionesAutorizadasPorObra(Obra $obra, \App\Services\Compras\CompraDesdeRequisicionService $service)
{
    $this->authorizeAny(['ordenes_compra.create.access', 'ordenes de compra.access']);

    return response()->json($service->opciones($obra));
}

public function solicitudesMaterialAprobadasPorObra(Obra $obra, ObraCivilMaterialRequestOrderService $materialRequestOrderService)
{
    $this->authorizeAny(['ordenes_compra.create.access', 'ordenes de compra.access']);

    return response()->json([
        'ok' => true,
        'data' => $materialRequestOrderService->approvedPendingItemOptions($obra),
    ]);
}

public function materialesHuentitanPendientesCompra()
{
    $this->authorizeAny(['ordenes_compra.create.access', 'ordenes de compra.access']);

    $ordenes = HuentitanOrdenFabricacion::query()
        ->with(['producto:id,sku,nombre,unidad', 'materiales' => function ($query) {
            $query->where('requiere_compra', true)
                ->orderBy('material_nombre');
        }])
        ->whereHas('materiales', function ($query) {
            $query->where('requiere_compra', true);
        })
        ->whereIn('estado', ['calculada', 'pendiente_material', 'lista_para_apartar', 'en_produccion'])
        ->orderByDesc('fecha')
        ->orderByDesc('id')
        ->limit(50)
        ->get();

    $salidas = HuentitanSalida::query()
        ->with(['obra:id,nombre,clave_obra', 'detalles' => function ($query) {
            $query->with('producto:id,sku,nombre,unidad')
                ->where('requiere_compra', true)
                ->orderBy('descripcion');
        }])
        ->where('estado', 'borrador')
        ->whereHas('detalles', function ($query) {
            $query->where('requiere_compra', true);
        })
        ->orderByDesc('fecha')
        ->orderByDesc('id')
        ->limit(50)
        ->get();

    return response()->json([
        'ok' => true,
        'data' => $ordenes->map(function ($orden) {
            return [
                'id' => $orden->id,
                'folio' => $orden->folio,
                'producto' => $orden->producto?->nombre,
                'producto_sku' => $orden->producto?->sku,
                'cantidad_solicitada' => (float) $orden->cantidad_solicitada,
                'unidad' => $orden->formula_unidad_base ?: $orden->producto?->unidad,
                'fecha' => optional($orden->fecha)->format('Y-m-d'),
                'materiales' => $orden->materiales->map(function ($material) {
                    return [
                        'id' => $material->id,
                        'codigo' => $material->material_sku,
                        'material' => $material->material_nombre,
                        'cantidad_requerida' => (float) $material->cantidad_requerida,
                        'faltante' => (float) $material->faltante_calculado,
                        'cantidad_sugerida' => (float) $material->cantidad_sugerida_compra,
                        'unidad' => $material->unidad,
                        'costo_unitario_estimado' => (float) $material->costo_unitario_estimado,
                    ];
                })->values(),
            ];
        })->values(),
        'salidas_obra' => $salidas->map(function ($salida) {
            return [
                'id' => $salida->id,
                'folio' => $salida->folio,
                'obra' => $salida->obra ? trim(($salida->obra->clave_obra ? $salida->obra->clave_obra . ' - ' : '') . $salida->obra->nombre) : 'Sin obra',
                'fecha' => optional($salida->fecha)->format('Y-m-d'),
                'materiales' => $salida->detalles->map(function ($detalle) {
                    return [
                        'id' => $detalle->id,
                        'codigo' => $detalle->producto?->sku,
                        'material' => $detalle->producto?->nombre ?? $detalle->descripcion,
                        'cantidad_requerida' => (float) $detalle->cantidad_salida,
                        'faltante' => (float) $detalle->cantidad_faltante,
                        'cantidad_sugerida' => (float) ($detalle->cantidad_sugerida_compra ?: $detalle->cantidad_faltante),
                        'unidad' => $detalle->unidad ?: $detalle->producto?->unidad,
                        'costo_unitario_estimado' => (float) $detalle->costo_unitario,
                    ];
                })->values(),
            ];
        })->values(),
    ]);
}
public function buscarInsumosObra(Request $request, OrdenCompra $orden_compra)
{
    $term = trim((string) $request->get('q', ''));

    if (mb_strlen($term) < 2 || !$orden_compra->obra_id || !$orden_compra->obra || !$this->esObraCivil($orden_compra->obra)) {
        return response()->json([]);
    }

    $insumos = ObraCivilInsumo::query()
        ->where('obra_id', $orden_compra->obra_id)
        ->where('is_active', true)
        ->where('tipo', 'material')
        ->where(function ($query) use ($term) {
            $query->where('concepto', 'like', "%{$term}%")
                ->orWhere('codigo', 'like', "%{$term}%");
        })
        ->orderBy('sort_order')
        ->orderBy('id')
        ->limit(20)
        ->get();

    $balances = app(ObraCivilInsumoBalanceService::class)->summaries($insumos->pluck('id'));

    return response()->json($insumos->map(function (ObraCivilInsumo $insumo) use ($balances) {
        $balance = $balances->get($insumo->id, []);
        $budgetAmount = (float) ($insumo->importe_importado ?? $insumo->importe_calculado ?? 0);

        return [
            'id' => $insumo->id,
            'obra_civil_insumo_id' => $insumo->id,
            'civil_concept_id' => null,
            'legacy_prod_id' => null,
            'nombre' => $insumo->concepto,
            'descripcion' => $insumo->concepto,
            'unidad' => $insumo->unidad,
            'sku' => $insumo->codigo,
            'tipo' => $insumo->tipo,
            'ultimo_precio' => (float) $insumo->precio_unitario,
            'moneda_precio' => 'MXN',
            'cantidad_presupuesto' => (float) $insumo->cantidad_presupuestada,
            'importe_presupuesto' => $budgetAmount,
            'cantidad_usada' => (float) ($balance['used_quantity'] ?? 0),
            'importe_usado' => (float) ($balance['used_amount'] ?? 0),
            'cantidad_disponible' => (float) ($balance['available_quantity'] ?? $insumo->cantidad_presupuestada),
            'importe_disponible' => (float) ($balance['available_amount'] ?? $budgetAmount),
            'ordenes_count' => (int) ($balance['ordenes_count'] ?? 0),
        ];
    }));
}
public function exportarListaPagos(
    Request $request,
    string $formaPago
) {
    $this->authorizeAny([
        'ordenes_compra.view.access',
        'ordenes_compra.print.access',
        'ordenes_compra.imprimir',
        'ordenes de compra.access',
    ]);

    /*
     * Formas de pago permitidas.
     */
    $formasPago = [
        '01' => 'PAGOS EN EFECTIVO',
        '04' => 'PAGOS CON TARJETA DE CREDITO',
    ];

    if (!array_key_exists($formaPago, $formasPago)) {
        abort(404, 'Forma de pago no válida.');
    }

    /*
     * Área permitida.
     */
    $areaCodigo = strtoupper(
        trim((string) $request->query('area_codigo'))
    );

    if ($areaCodigo !== 'GL') {
        abort(
            403,
            'Este reporte solamente está disponible para el área Giralda.'
        );
    }

    $areaCatalogo = Area::query()
        ->where('codigo', $areaCodigo)
        ->firstOrFail();

    /*
     * Semana seleccionada.
     *
     * Si no viene el parámetro, se utiliza la semana actual.
     * Cualquier fecha válida se normaliza al lunes de su semana.
     */
    try {
        $fechaSemana = $request->filled('semana')
            ? Carbon::createFromFormat(
                'Y-m-d',
                (string) $request->query('semana')
            )->startOfWeek(Carbon::MONDAY)
            : now()->startOfWeek(Carbon::MONDAY);
    } catch (\Throwable $e) {
        abort(422, 'La semana seleccionada no tiene un formato válido.');
    }

    $inicioSemanaActual = now()
        ->startOfWeek(Carbon::MONDAY)
        ->startOfDay();

    /*
     * No permitir exportar semanas futuras.
     */
    if ($fechaSemana->greaterThan($inicioSemanaActual)) {
        abort(422, 'No se pueden exportar semanas futuras.');
    }

    $inicioSemana = $fechaSemana
        ->copy()
        ->startOfDay();

    $finSemana = $fechaSemana
        ->copy()
        ->endOfWeek(Carbon::SUNDAY)
        ->endOfDay();

    $titulo = $formasPago[$formaPago];

    /*
     * Solo se exportan órdenes:
     *
     * - Autorizadas o verificadas.
     * - De la forma de pago solicitada.
     * - Del área Giralda.
     * - Marcadas como caja chica.
     * - Con folio OC-GL-%.
     * - Con fecha dentro de la semana seleccionada.
     */
    $ordenes = OrdenCompra::query()
        ->with([
            'proveedor',
            'obra',
            'centroCosto',
            'areaCatalogo',
        ])
        ->whereIn('estado', ['AUTORIZADA', 'VERIFICADA'])
        ->where('es_caja_chica', true)
        ->where('forma_pago', $formaPago)
        ->where('area_id', $areaCatalogo->id)
        ->where('folio', 'like', 'OC-GL-%')
        ->whereBetween('fecha', [
            $inicioSemana->toDateString(),
            $finSemana->toDateString(),
        ])
        ->orderBy('fecha')
        ->orderBy('folio')
        ->get();

    /*
     * PDF horizontal tamaño carta.
     */
    $pdf = new \FPDF('L', 'mm', 'Letter');

    $pdf->SetMargins(10, 10, 10);
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->AddPage();

    $utf8 = fn ($texto) => utf8_decode((string) $texto);

    $money = fn ($cantidad) => '$' . number_format(
        (float) $cantidad,
        2
    );

    $BLUE = [0, 74, 173];
    $GRAY = [240, 240, 240];

    /*
     * Encabezado reutilizable.
     */
    $imprimirEncabezado = function () use (
        $pdf,
        $utf8,
        $titulo,
        $formaPago,
        $areaCatalogo,
        $inicioSemana,
        $finSemana,
        $BLUE
    ) {
        $pdf->SetTextColor(
            $BLUE[0],
            $BLUE[1],
            $BLUE[2]
        );

        $pdf->SetFont('Arial', 'B', 16);

        $pdf->Cell(
            0,
            8,
            $utf8($titulo),
            0,
            1,
            'C'
        );

        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(70, 70, 70);

        $pdf->Cell(
            0,
            6,
            $utf8(
                'Área: '
                . $areaCatalogo->nombre
                . ' | Forma de pago: '
                . $formaPago
                . ' | Periodo: '
                . $inicioSemana->format('d/m/Y')
                . ' al '
                . $finSemana->format('d/m/Y')
                . ' | Solo caja chica autorizada/verificada'
                . ' | Generado: '
                . now()->format('d/m/Y H:i')
            ),
            0,
            1,
            'C'
        );

        $pdf->Ln(4);

        /*
         * Cabecera de la tabla.
         */
        $pdf->SetFillColor(
            $BLUE[0],
            $BLUE[1],
            $BLUE[2]
        );

        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 8);

        $pdf->Cell(30, 8, $utf8('FOLIO'), 1, 0, 'C', true);
        $pdf->Cell(68, 8, $utf8('PROVEEDOR'), 1, 0, 'C', true);
        $pdf->Cell(30, 8, $utf8('AREA'), 1, 0, 'C', true);
        $pdf->Cell(65, 8, $utf8('DESTINO'), 1, 0, 'C', true);
        $pdf->Cell(25, 8, $utf8('FECHA'), 1, 0, 'C', true);
        $pdf->Cell(38, 8, $utf8('TOTAL'), 1, 1, 'C', true);

        $pdf->SetTextColor(0, 0, 0);
    };

    $imprimirEncabezado();

    $totalGeneral = 0.0;

    /*
     * Mensaje cuando no existen órdenes.
     */
    if ($ordenes->isEmpty()) {
        $pdf->SetFont('Arial', '', 10);

        $pdf->Cell(
            0,
            12,
            $utf8(
                'No existen órdenes de caja chica autorizadas o verificadas con esta forma de pago '
                . 'para el área '
                . $areaCatalogo->nombre
                . ' en el periodo '
                . $inicioSemana->format('d/m/Y')
                . ' al '
                . $finSemana->format('d/m/Y')
                . '.'
            ),
            1,
            1,
            'C'
        );
    }

    /*
     * Cuerpo del reporte.
     */
    foreach ($ordenes as $indice => $oc) {
        if ($pdf->GetY() > 185) {
            $pdf->AddPage();
            $imprimirEncabezado();
        }

        $proveedorNombre = $oc->proveedor?->nombre
            ?: $oc->proveedor?->razon_social
            ?: 'SIN PROVEEDOR';

        $areaNombre = $oc->areaCatalogo?->nombre
            ?: $oc->area
            ?: '-';

        if ($oc->obra) {
            $destino = trim(
                (
                    $oc->obra->clave_obra
                        ? $oc->obra->clave_obra . ' - '
                        : ''
                )
                . ($oc->obra->nombre ?? '')
            );
        } elseif ($oc->centroCosto) {
            $destino = trim(
                (
                    $oc->centroCosto->codigo
                        ? $oc->centroCosto->codigo . ' - '
                        : ''
                )
                . ($oc->centroCosto->nombre ?? '')
            );
        } else {
            $destino = 'Compra general';
        }

        $fecha = $oc->fecha
            ? $oc->fecha->format('d/m/Y')
            : '-';

        $total = (float) $oc->total;

        $totalGeneral += $total;

        $relleno = ($indice % 2) !== 0;

        if ($relleno) {
            $pdf->SetFillColor(
                $GRAY[0],
                $GRAY[1],
                $GRAY[2]
            );
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }

        $pdf->SetFont('Arial', '', 8);

        $pdf->Cell(
            30,
            8,
            $utf8($oc->folio),
            1,
            0,
            'L',
            true
        );

        $pdf->Cell(
            68,
            8,
            $utf8(
                mb_strimwidth(
                    $proveedorNombre,
                    0,
                    42,
                    '...'
                )
            ),
            1,
            0,
            'L',
            true
        );

        $pdf->Cell(
            30,
            8,
            $utf8(
                mb_strimwidth(
                    $areaNombre,
                    0,
                    18,
                    '...'
                )
            ),
            1,
            0,
            'L',
            true
        );

        $pdf->Cell(
            65,
            8,
            $utf8(
                mb_strimwidth(
                    $destino,
                    0,
                    39,
                    '...'
                )
            ),
            1,
            0,
            'L',
            true
        );

        $pdf->Cell(
            25,
            8,
            $utf8($fecha),
            1,
            0,
            'C',
            true
        );

        $pdf->SetFont('Arial', 'B', 8);

        $pdf->Cell(
            38,
            8,
            $money($total),
            1,
            1,
            'R',
            true
        );
    }

    /*
     * Resumen final.
     */
    if ($ordenes->isNotEmpty()) {
        if ($pdf->GetY() > 188) {
            $pdf->AddPage();
            $imprimirEncabezado();
        }

        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'B', 11);

        $pdf->Cell(
            218,
            9,
            $utf8('TOTAL GENERAL:'),
            1,
            0,
            'R'
        );

        $pdf->Cell(
            38,
            9,
            $money($totalGeneral),
            1,
            1,
            'R'
        );

        $pdf->SetFont('Arial', '', 9);

        $pdf->Cell(
            218,
            7,
            $utf8('Número de órdenes:'),
            0,
            0,
            'R'
        );

        $pdf->Cell(
            38,
            7,
            (string) $ordenes->count(),
            0,
            1,
            'R'
        );
    }

    /*
     * Nombre del archivo con periodo.
     */
    $tipoArchivo = $formaPago === '01'
        ? 'efectivo'
        : 'tarjeta_credito';

    $nombreArchivo =
        'OC_Giralda_'
        . $tipoArchivo
        . '_'
        . $inicioSemana->format('Y-m-d')
        . '_al_'
        . $finSemana->format('Y-m-d')
        . '.pdf';

    return response($pdf->Output('S'))
        ->header('Content-Type', 'application/pdf')
        ->header(
            'Content-Disposition',
            'inline; filename="' . $nombreArchivo . '"'
        );
}

    public function exportarGastosSinFactura(Request $request)
    {
        $this->authorizeAny([
            'ordenes_compra.view.access',
            'ordenes_compra.print.access',
            'ordenes_compra.imprimir',
            'ordenes de compra.access',
        ]);

        $areaCodigo = strtoupper(trim((string) $request->query('area_codigo')));

        if ($areaCodigo !== 'GL') {
            abort(403, 'Este reporte solamente está disponible para el área Giralda.');
        }

        $areaCatalogo = Area::query()
            ->where('codigo', $areaCodigo)
            ->firstOrFail();

        try {
            $fechaSemana = $request->filled('semana')
                ? Carbon::createFromFormat('Y-m-d', (string) $request->query('semana'))->startOfWeek(Carbon::MONDAY)
                : now()->startOfWeek(Carbon::MONDAY);
        } catch (\Throwable $e) {
            abort(422, 'La semana seleccionada no tiene un formato válido.');
        }

        $inicioSemanaActual = now()->startOfWeek(Carbon::MONDAY)->startOfDay();

        if ($fechaSemana->greaterThan($inicioSemanaActual)) {
            abort(422, 'No se pueden exportar semanas futuras.');
        }

        $inicioSemana = $fechaSemana->copy()->startOfDay();
        $finSemana = $fechaSemana->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
        $titulo = 'GASTOS SIN FACTURA';

        $ordenes = OrdenCompra::query()
            ->with([
                'proveedor',
                'obra',
                'centroCosto',
                'areaCatalogo',
            ])
            ->whereIn('estado', ['AUTORIZADA', 'VERIFICADA'])
            ->where('gastos_sin_factura', true)
            ->where('area_id', $areaCatalogo->id)
            ->where('folio', 'like', 'OC-GL-%')
            ->whereBetween('fecha', [
                $inicioSemana->toDateString(),
                $finSemana->toDateString(),
            ])
            ->orderBy('fecha')
            ->orderBy('folio')
            ->get();

        $pdf = new \FPDF('L', 'mm', 'Letter');
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();

        $utf8 = fn ($texto) => utf8_decode((string) $texto);
        $money = fn ($cantidad) => '$' . number_format((float) $cantidad, 2);

        $BLUE = [0, 74, 173];
        $GRAY = [240, 240, 240];

        $imprimirEncabezado = function () use (
            $pdf,
            $utf8,
            $titulo,
            $areaCatalogo,
            $inicioSemana,
            $finSemana,
            $BLUE
        ) {
            $pdf->SetTextColor($BLUE[0], $BLUE[1], $BLUE[2]);
            $pdf->SetFont('Arial', 'B', 16);
            $pdf->Cell(0, 8, $utf8($titulo), 0, 1, 'C');

            $pdf->SetFont('Arial', '', 9);
            $pdf->SetTextColor(70, 70, 70);

            $pdf->Cell(
                0,
                6,
                $utf8(
                    'Área: '
                    . $areaCatalogo->nombre
                    . ' | Periodo: '
                    . $inicioSemana->format('d/m/Y')
                    . ' al '
                    . $finSemana->format('d/m/Y')
                    . ' | Solo gastos sin factura autorizados/verificados'
                    . ' | Generado: '
                    . now()->format('d/m/Y H:i')
                ),
                0,
                1,
                'C'
            );

            $pdf->Ln(4);

            $pdf->SetFillColor($BLUE[0], $BLUE[1], $BLUE[2]);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('Arial', 'B', 8);

            $pdf->Cell(30, 8, $utf8('FOLIO'), 1, 0, 'C', true);
            $pdf->Cell(68, 8, $utf8('PROVEEDOR'), 1, 0, 'C', true);
            $pdf->Cell(30, 8, $utf8('AREA'), 1, 0, 'C', true);
            $pdf->Cell(65, 8, $utf8('DESTINO'), 1, 0, 'C', true);
            $pdf->Cell(25, 8, $utf8('FECHA'), 1, 0, 'C', true);
            $pdf->Cell(38, 8, $utf8('TOTAL'), 1, 1, 'C', true);

            $pdf->SetTextColor(0, 0, 0);
        };

        $imprimirEncabezado();
        $totalGeneral = 0.0;

        if ($ordenes->isEmpty()) {
            $pdf->SetFont('Arial', '', 10);
            $pdf->Cell(
                0,
                12,
                $utf8(
                    'No existen órdenes de gastos sin factura autorizadas o verificadas para el área '
                    . $areaCatalogo->nombre
                    . ' en el periodo '
                    . $inicioSemana->format('d/m/Y')
                    . ' al '
                    . $finSemana->format('d/m/Y')
                    . '.'
                ),
                1,
                1,
                'C'
            );
        }

        foreach ($ordenes as $indice => $oc) {
            if ($pdf->GetY() > 185) {
                $pdf->AddPage();
                $imprimirEncabezado();
            }

            $proveedorNombre = $oc->proveedor?->nombre
                ?: $oc->proveedor?->razon_social
                ?: 'SIN PROVEEDOR';

            $areaNombre = $oc->areaCatalogo?->nombre
                ?: $oc->area
                ?: '-';

            if ($oc->obra) {
                $destino = trim(
                    ($oc->obra->clave_obra ? $oc->obra->clave_obra . ' - ' : '')
                    . ($oc->obra->nombre ?? '')
                );
            } elseif ($oc->centroCosto) {
                $destino = trim(
                    ($oc->centroCosto->codigo ? $oc->centroCosto->codigo . ' - ' : '')
                    . ($oc->centroCosto->nombre ?? '')
                );
            } else {
                $destino = 'Compra general';
            }

            $fecha = $oc->fecha ? $oc->fecha->format('d/m/Y') : '-';
            $total = (float) $oc->total;
            $totalGeneral += $total;

            $relleno = ($indice % 2) !== 0;
            if ($relleno) {
                $pdf->SetFillColor($GRAY[0], $GRAY[1], $GRAY[2]);
            } else {
                $pdf->SetFillColor(255, 255, 255);
            }

            $pdf->SetFont('Arial', '', 8);
            $pdf->Cell(30, 8, $utf8($oc->folio), 1, 0, 'L', true);
            $pdf->Cell(68, 8, $utf8(mb_strimwidth($proveedorNombre, 0, 42, '...')), 1, 0, 'L', true);
            $pdf->Cell(30, 8, $utf8(mb_strimwidth($areaNombre, 0, 18, '...')), 1, 0, 'L', true);
            $pdf->Cell(65, 8, $utf8(mb_strimwidth($destino, 0, 39, '...')), 1, 0, 'L', true);
            $pdf->Cell(25, 8, $utf8($fecha), 1, 0, 'C', true);

            $pdf->SetFont('Arial', 'B', 8);
            $pdf->Cell(38, 8, $money($total), 1, 1, 'R', true);
        }

        if ($ordenes->isNotEmpty()) {
            if ($pdf->GetY() > 188) {
                $pdf->AddPage();
                $imprimirEncabezado();
            }

            $pdf->Ln(3);
            $pdf->SetFont('Arial', 'B', 11);
            $pdf->Cell(218, 9, $utf8('TOTAL GENERAL:'), 1, 0, 'R');
            $pdf->Cell(38, 9, $money($totalGeneral), 1, 1, 'R');

            $pdf->SetFont('Arial', '', 9);
            $pdf->Cell(218, 7, $utf8('Número de órdenes:'), 0, 0, 'R');
            $pdf->Cell(38, 7, (string) $ordenes->count(), 0, 1, 'R');
        }

        $nombreArchivo = 'OC_Giralda_gastos_sin_factura_'
            . $inicioSemana->format('Y-m-d')
            . '_al_'
            . $finSemana->format('Y-m-d')
            . '.pdf';

        return response($pdf->Output('S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $nombreArchivo . '"');
    }

    public function exportarCaratulaGiralda(Request $request)
    {
        $this->authorizeAny([
            'ordenes_compra.view.access',
            'ordenes_compra.print.access',
            'ordenes_compra.imprimir',
            'ordenes de compra.access',
        ]);

        $areaCodigo = strtoupper(trim((string) $request->query('area_codigo')));

        if ($areaCodigo !== 'GL') {
            abort(403, 'Esta caratula solamente esta disponible para el area Giralda.');
        }

        $areaCatalogo = Area::query()
            ->where('codigo', $areaCodigo)
            ->firstOrFail();

        try {
            $fechaSemana = $request->filled('semana')
                ? Carbon::createFromFormat('Y-m-d', (string) $request->query('semana'))->startOfWeek(Carbon::MONDAY)
                : now()->startOfWeek(Carbon::MONDAY);
        } catch (\Throwable $e) {
            abort(422, 'La semana seleccionada no tiene un formato valido.');
        }

        $inicioSemanaActual = now()->startOfWeek(Carbon::MONDAY)->startOfDay();

        if ($fechaSemana->greaterThan($inicioSemanaActual)) {
            abort(422, 'No se pueden imprimir semanas futuras.');
        }

        $inicioSemana = $fechaSemana->copy()->startOfDay();
        $finSemana = $fechaSemana->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();

        $ordenes = OrdenCompra::query()
            ->with(['proveedor', 'detalles'])
            ->where('area_id', $areaCatalogo->id)
            ->where('folio', 'like', 'OC-GL%')
            ->whereBetween('fecha', [
                $inicioSemana->toDateString(),
                $finSemana->toDateString(),
            ])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        foreach ($ordenes as $oc) {
            $subtotal = 0.0;
            $iva = 0.0;
            $otros = 0.0;
            $retenciones = 0.0;

            foreach ($oc->detalles as $detalle) {
                $lineaSubtotal = (float) ($detalle->importe ?? ((float) $detalle->precio_unitario * (float) $detalle->cantidad));
                $lineaIva = $this->ivaEfectivoDetalle($detalle, $lineaSubtotal);

                $subtotal += $lineaSubtotal;
                $iva += $lineaIva;
                $otros += (float) ($detalle->otros_impuestos ?? 0);
                $retenciones += (float) ($detalle->retenciones ?? 0);
            }

            $oc->total = $subtotal + $iva + $otros - $retenciones;
        }

        $pdf = new \FPDF('L', 'mm', 'Letter');
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 12);
        $pdf->AddPage();

        $utf8 = fn ($texto) => utf8_decode((string) $texto);
        $money = fn ($cantidad) => '$' . number_format((float) $cantidad, 2);
        $formaPagoTexto = function ($formaPago) {
            return match ((string) $formaPago) {
                '01' => 'Efectivo',
                '02' => 'Cheque nominativo',
                '03' => 'Transferencia electronica',
                '04' => 'Tarjeta de credito',
                '28' => 'Tarjeta de debito',
                '99' => 'Por definir',
                default => 'Sin definir',
            };
        };
        $tipoOcTexto = function ($oc) {
            if ($oc->es_caja_chica) {
                return 'Caja chica';
            }

            if ($oc->gastos_sin_factura) {
                return 'Sin factura';
            }

            return 'Proveedor';
        };
        $estadoAutorizacionTexto = function ($oc) {
            return in_array($oc->estado_normalizado, ['autorizada', 'verificada'], true)
                ? 'Autorizada'
                : 'No autorizada';
        };
        $BLUE = [0, 74, 173];
        $GRAY = [248, 250, 252];

        $resumenTipos = [
            'Caja chica' => ['ordenes' => 0, 'total' => 0.0],
            'Sin factura' => ['ordenes' => 0, 'total' => 0.0],
            'Proveedores' => ['ordenes' => 0, 'total' => 0.0],
        ];

        foreach ($ordenes as $oc) {
            if ($oc->es_caja_chica) {
                $resumenKey = 'Caja chica';
            } elseif ($oc->gastos_sin_factura) {
                $resumenKey = 'Sin factura';
            } else {
                $resumenKey = 'Proveedores';
            }

            $resumenTipos[$resumenKey]['ordenes']++;
            $resumenTipos[$resumenKey]['total'] += (float) $oc->total;
        }

        $pdf->SetTextColor($BLUE[0], $BLUE[1], $BLUE[2]);
        $pdf->SetFont('Arial', 'B', 18);
        $pdf->Cell(0, 9, $utf8('CARATULA DE ORDENES DE COMPRA'), 0, 1, 'C');

        $pdf->SetFont('Arial', '', 10);
        $pdf->SetTextColor(70, 70, 70);
        $pdf->Cell(0, 6, $utf8('Area: ' . $areaCatalogo->nombre . ' | Periodo: ' . $inicioSemana->format('d/m/Y') . ' al ' . $finSemana->format('d/m/Y')), 0, 1, 'C');
        $pdf->Cell(0, 6, $utf8('Generado: ' . now()->format('d/m/Y H:i')), 0, 1, 'C');
        $pdf->Ln(5);

        $imprimirEncabezadoTabla = function () use ($pdf, $utf8, $BLUE) {
            $pdf->SetFillColor($BLUE[0], $BLUE[1], $BLUE[2]);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(22, 8, $utf8('FECHA'), 1, 0, 'C', true);
            $pdf->Cell(32, 8, $utf8('FOLIO'), 1, 0, 'C', true);
            $pdf->Cell(72, 8, $utf8('PROVEEDOR'), 1, 0, 'C', true);
            $pdf->Cell(30, 8, $utf8('TIPO OC'), 1, 0, 'C', true);
            $pdf->Cell(30, 8, $utf8('ESTADO'), 1, 0, 'C', true);
            $pdf->Cell(43, 8, $utf8('F.PAGO'), 1, 0, 'C', true);
            $pdf->Cell(30, 8, $utf8('TOTAL'), 1, 1, 'C', true);
        };

        $imprimirEncabezadoTabla();

        $totalGeneral = 0.0;

        if ($ordenes->isEmpty()) {
            $pdf->SetFont('Arial', '', 8);
            $pdf->SetTextColor(90, 90, 90);
            $pdf->Cell(259, 8, $utf8('Sin ordenes registradas en esta semana.'), 1, 1, 'C');
        }

        foreach ($ordenes as $oc) {
            if ($pdf->GetY() > 177) {
                $pdf->AddPage();
                $imprimirEncabezadoTabla();
            }

            $proveedorNombre = $oc->proveedor?->nombre ?: $oc->proveedor?->razon_social ?: 'Sin proveedor';
            $totalGeneral += (float) $oc->total;

            $pdf->SetFillColor($GRAY[0], $GRAY[1], $GRAY[2]);
            $pdf->SetFont('Arial', '', 7);
            $pdf->SetTextColor(20, 20, 20);
            $pdf->Cell(22, 7, $utf8($oc->fecha ? $oc->fecha->format('d/m/Y') : '-'), 1, 0, 'C');
            $pdf->Cell(32, 7, $utf8($oc->folio), 1, 0, 'L');
            $pdf->Cell(72, 7, $utf8(mb_strimwidth($proveedorNombre, 0, 46, '...')), 1, 0, 'L');
            $pdf->Cell(30, 7, $utf8($tipoOcTexto($oc)), 1, 0, 'L');
            $pdf->Cell(30, 7, $utf8($estadoAutorizacionTexto($oc)), 1, 0, 'L');
            $pdf->Cell(43, 7, $utf8(mb_strimwidth($formaPagoTexto($oc->forma_pago), 0, 27, '...')), 1, 0, 'L');
            $pdf->SetFont('Arial', 'B', 7);
            $pdf->Cell(30, 7, $money($oc->total), 1, 1, 'R');
        }

        if ($pdf->GetY() > 166) {
            $pdf->AddPage();
        }

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(229, 8, $utf8('TOTAL GENERAL (' . $ordenes->count() . ' OC)'), 1, 0, 'R');
        $pdf->Cell(30, 8, $money($totalGeneral), 1, 1, 'R');
        $pdf->Ln(5);

        $pdf->SetFillColor($BLUE[0], $BLUE[1], $BLUE[2]);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(0, 8, $utf8('RESUMEN POR TIPO DE OC'), 1, 1, 'C', true);

        $pdf->SetFillColor($GRAY[0], $GRAY[1], $GRAY[2]);
        $pdf->SetTextColor(70, 70, 70);
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(139, 8, $utf8('TIPO'), 1, 0, 'C', true);
        $pdf->Cell(40, 8, $utf8('ORDENES'), 1, 0, 'C', true);
        $pdf->Cell(80, 8, $utf8('TOTAL'), 1, 1, 'C', true);

        foreach ($resumenTipos as $tipo => $resumen) {
            $pdf->SetFont('Arial', '', 8);
            $pdf->SetTextColor(20, 20, 20);
            $pdf->Cell(139, 8, $utf8($tipo), 1, 0, 'L');
            $pdf->Cell(40, 8, (string) $resumen['ordenes'], 1, 0, 'C');
            $pdf->SetFont('Arial', 'B', 8);
            $pdf->Cell(80, 8, $money($resumen['total']), 1, 1, 'R');
        }

        $nombreArchivo = 'OC_Giralda_caratula_'
            . $inicioSemana->format('Y-m-d')
            . '_al_'
            . $finSemana->format('Y-m-d')
            . '.pdf';

        return response($pdf->Output('S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $nombreArchivo . '"');
    }

    /**
     * Solicitudes de compra que todavía tienen al menos una partida sin cubrir.
     * La solicitud puede estar en_compra porque una OC anterior solo tomó parte
     * de sus partidas o cantidades.
     */
    private function solicitudesMantenimientoConSaldoCompra()
    {
        return MantenimientoAbastecimiento::query()
            ->with(['mantenimiento.maquina', 'mantenimiento.vehiculo', 'mantenimiento.servicioPreventivoTipo', 'detalles'])
            ->where('tipo', MantenimientoAbastecimiento::TIPO_COMPRA)
            ->whereIn('estado', ['pendiente', 'parcial', 'en_compra'])
            ->orderBy('id')
            ->get()
            ->filter(fn (MantenimientoAbastecimiento $solicitud) => $solicitud->detalles->contains(
                fn ($detalle) => $this->saldoCompraDetalle($detalle) > 0.0005
            ))
            ->values();
    }

    private function saldoCompraDetalle($detalle): float
    {
        $basePendiente = max(
            0,
            (float) $detalle->cantidad_solicitada - (float) $detalle->cantidad_atendida
        );

        if ($basePendiente <= 0) {
            return 0.0;
        }

        $comprometido = OrdenCompraDetalle::query()
            ->where('mantenimiento_abastecimiento_detalle_id', $detalle->id)
            ->whereHas('orden', fn ($query) => $query->whereNotIn('estado', ['CANCELADA', 'CANCELADO']))
            ->sum('cantidad');

        return max(0, $basePendiente - (float) $comprometido);
    }
}


