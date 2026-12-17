<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use App\Exports\ObrasExport;
use Illuminate\Support\Collection;
use App\Models\Obra;
use App\Models\Cliente;
use App\Models\SatCfdi;
use App\Models\SatFactura;
use App\Models\ObraFacturaPago;
use App\Models\ObraFacturaBorrador;
use App\Models\CuentaBancoEmpresa;
use App\Models\MetodoPagoEmpresa;
use App\Models\SatConcepto;
use App\Models\User;
use App\Models\Empleado;
use App\Models\EmpresaViaticoTarifa;
use App\Models\Area;
use App\Models\ObraTipoConfiguracion;
use App\Models\ObraEmpleado;
use App\Models\ObraPlaneacionGasto;
use App\Models\NominaRecibo;
use App\Models\ObraReposicionGasto;
use App\Models\ReposicionCajaChicaGasto;
use App\Models\gastosPlaneados;
use App\Models\Comision;
use App\Models\ComisionDetalle;
use App\Models\ObraMaquina;
use App\Models\Maquina;
use App\Models\Pila;
use App\Models\Presupuesto;
use App\Models\PresupuestoEvento;
use App\Models\ObraPila;
use App\Models\CatalogoPila;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use App\Models\ObraMaquinaRegistro;
use App\Models\CatalogoActividadComision;
use App\Models\ObraAsistencia;
use App\Models\ObraAsistenciaSemanalDetalle;
use App\Models\ObraAsistenciaSemanalReporte;
use App\Models\VehiculoEmpleado;
use App\Models\VehiculoEmpleadoKmLog;
use Carbon\Carbon;
use App\Models\OrdenCompra;
use App\Models\ObraFolio;
use App\Notifications\FacturaBorradorAutorizado;
use App\Notifications\FacturaBorradorCreado;
use App\Notifications\FacturaBorradorListoParaFacturar;
use App\Notifications\FacturaBorradorRechazado;
use App\Services\Maquinas\MaquinaService;
use App\Services\Mobile\AppMobileContextService;
use App\Services\Image\InterventionImageOptimizer;
use App\Support\PlaneacionVersionObra;
use App\Support\PerforacionesVersionObra;
use App\Services\NotificationRecipients;
use Illuminate\Support\Facades\Storage;





class ObraController extends Controller
{
    private const TIPOS_OBRA_FOLIO = [
        'PILAS' => 'PI',
        'POZOS' => 'PO',
    ];

    private const TIPOS_OBRA_AREA = [
        'PILAS' => ['PILAS', 'PI'],
        'POZOS' => ['POZOS', 'PO'],
    ];

    public function index(Request $request)
    {
        $search = $request->query('search');
        $status = $request->query('status');
        $areaId = $request->query('area_id');

        $statusMap = Obra::estatusSlugs();
        $areas = Area::orderBy('nombre')->get();

        $consultaObras = Obra::with([
            'cliente',
            'responsable',
            'area',
            'maquinasAsignadas' => function ($query) {
                $query->where('estado', 'activa')
                    ->whereNull('fecha_fin')
                    ->with('maquina:id,codigo,nombre,tipo,modelo');
            },
        ])
            ->tap(fn ($query) => $this->aplicarVisibilidadObras($query))
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nombre', 'like', "%{$search}%")
                      ->orWhere('clave_obra', 'like', "%{$search}%")
                      ->orWhereHas('cliente', function ($q2) use ($search) {
                          $q2->where('nombre_comercial', 'like', "%{$search}%")
                             ->orWhere('razon_social', 'like', "%{$search}%");
                      })
                      ->orWhereHas('responsable', function ($q2) use ($search) {
                          $q2->where('Nombre', 'like', "%{$search}%")
                             ->orWhere('Apellidos', 'like', "%{$search}%")
                             ->orWhere('id_Empleado', 'like', "%{$search}%")
                             ->orWhereRaw("CONCAT(COALESCE(Nombre, ''), ' ', COALESCE(Apellidos, '')) LIKE ?", ["%{$search}%"]);
                      })
                      ->orWhereHas('empleados', function ($q2) use ($search) {
                          $q2->where('obra_empleado.activo', true)
                             ->whereNull('obra_empleado.fecha_baja')
                             ->where(function ($empleadoQuery) use ($search) {
                                 $empleadoQuery->where('Nombre', 'like', "%{$search}%")
                                     ->orWhere('Apellidos', 'like', "%{$search}%")
                                     ->orWhere('id_Empleado', 'like', "%{$search}%")
                                     ->orWhereRaw("CONCAT(COALESCE(Nombre, ''), ' ', COALESCE(Apellidos, '')) LIKE ?", ["%{$search}%"]);
                             });
                      });
                });
            })
            ->when($status, function ($query, $status) use ($statusMap) {
                if (isset($statusMap[$status])) {
                    $query->where('estatus_nuevo', $statusMap[$status]);
                }
            })
            ->when($areaId, function ($query, $areaId) {
                $query->where('area_id', $areaId);
            })
            ->orderBy('created_at', 'desc')
            ->orderByDesc('id');

        if (in_array($request->query('exportar'), ['csv', 'xlsx'], true)) {
            $exportacion = new ObrasExport($consultaObras->get());

            return response()->streamDownload(function () use ($exportacion) {
                $archivo = fopen('php://output', 'w');
                $exportacion->escribirCsv($archivo);
                fclose($archivo);
            }, 'obras-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $obrasParaResumen = (clone $consultaObras)->setEagerLoads([])->get(['id', 'estatus_nuevo', 'tipo_obra']);
        $reporte = app(\App\Services\Obras\ReporteObrasService::class);
        $kpisObras = $reporte->resumen($obrasParaResumen);

        $visibles = Obra::query()->tap(fn ($query) => $this->aplicarVisibilidadObras($query))->pluck('id');
        $resumenPendientes = app(\App\Services\Obras\PendientesObraService::class)->porObras($visibles);
        $totalesPendientes = ['requisiciones' => $resumenPendientes->sum('requisiciones'),
            'ordenes' => $resumenPendientes->sum('ordenes'), 'borradores' => $resumenPendientes->sum('borradores')];

        $obras = $consultaObras->paginate(20)
            ->withQueryString();

        $pendientesObras = app(\App\Services\Obras\PendientesObraService::class)->porObras($obras->getCollection()->pluck('id'));
        $costos = app(\App\Services\Obras\CostosObraService::class)->porObra($obras->getCollection()->pluck('id'));
        $indicadoresObras = $obras->getCollection()->mapWithKeys(fn (Obra $obra) => [
            $obra->id => $reporte->indicadores($obra, $costos->get($obra->id)),
        ]);

        return view('obras.index', compact('obras', 'search', 'status', 'areaId', 'kpisObras', 'areas', 'indicadoresObras', 'pendientesObras', 'totalesPendientes'));
    }

    public function pendientes(Request $request)
    {
        $obras = Obra::query()->tap(fn ($query) => $this->aplicarVisibilidadObras($query))
            ->orderBy('nombre')->get(['id', 'nombre', 'clave_obra']);
        $counts = app(\App\Services\Obras\PendientesObraService::class)->porObras($obras->pluck('id'));
        $rows = $obras->filter(fn ($obra) => array_sum($counts[$obra->id]) > 0)->values();
        $page = max(1, (int) $request->query('page', 1));
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, 20)->values(), $rows->count(), 20, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        return view('obras.pendientes', ['obras' => $paginator, 'counts' => $counts]);
    }

    public function create()
    {
        $clientes = Cliente::orderBy('nombre_comercial')->get();
        $responsables = Empleado::where('Estatus', 1)
            ->orderBy('Nombre')
            ->orderBy('Apellidos')
            ->get();
        $tiposObraDisponibles = $this->tiposObraDisponibles();

        return view('obras.create', compact('clientes', 'responsables', 'tiposObraDisponibles'));
    }

    public function folioSiguiente(Request $request)
    {
        $data = $request->validate([
            'tipo_obra' => ['required', 'string', 'in:' . implode(',', array_keys($this->tiposObraDisponibles()))],
        ]);

        $anio = (int) Carbon::now('America/Mexico_City')->format('Y');
        $folio = $this->folioPreview($data['tipo_obra'], $anio);

        return response()->json([
            'folio' => $folio,
            'anio' => $anio,
        ]);
    }

    public function store(Request $request)
{
    $data = $request->validate([
        'cliente_id'               => ['required', 'exists:clientes,id'],
        'nombre'                   => ['required', 'string', 'max:255'],
        'clave_obra'               => ['nullable', 'string', 'max:100'],
        'descripcion'              => ['nullable', 'string'],
        'tipo_obra'                => ['required', 'string', 'in:' . implode(',', array_keys($this->tiposObraDisponibles()))],
        'estatus_nuevo'            => ['required', 'numeric', 'in:' . implode(',', array_keys(Obra::estatusLabels()))],
        'fecha_inicio_programada'  => ['nullable', 'date'],
        'fecha_inicio_real'        => ['nullable', 'date'],
        'fecha_fin_programada'     => ['nullable', 'date'],
        'fecha_fin_real'           => ['nullable', 'date'],
        'monto_contratado'         => ['nullable', 'numeric'],
        'monto_modificado'         => ['nullable', 'numeric'],
        'responsable_id'           => ['nullable', 'exists:empleados,id_Empleado'],
        'ubicacion'                => ['nullable', 'string', 'max:255'],
        'profundidad_total'        => ['nullable', 'numeric', 'min:0'],
        'kg_acero_total'           => ['nullable', 'numeric', 'min:0'],
        'usa_bentonita'            => ['nullable', 'boolean'],
        'bentonita_total'          => ['nullable', 'numeric', 'min:0'],
        'concreto_total'           => ['nullable', 'numeric', 'min:0'],
    ]);

    $obra = DB::transaction(fn () => $this->crearRegistroObra($data));

    return redirect()->route('obras.edit', $obra)
        ->with('success', 'Obra creada correctamente.');
}

    private function crearRegistroObra(array $datos): Obra
    {
        $datos['clave_obra'] = $this->resolverClaveObra($datos['tipo_obra'], $datos['clave_obra'] ?? null);
        $datos['area_id'] = $this->areaIdParaTipoObra($datos['tipo_obra']);

        if ($datos['clave_obra'] === '' || Obra::where('clave_obra', $datos['clave_obra'])->exists()) {
            throw ValidationException::withMessages(['clave_obra' => 'No se pudo generar una clave de obra disponible.']);
        }

        return Obra::create($datos);
    }

    public function confirmarAprobacionPresupuesto(Presupuesto $presupuesto, int $version)
    {
        $guardada = $presupuesto->versiones()->findOrFail($version);
        if ($presupuesto->estaAprobado()) {
            return redirect()->route('obras.edit', $presupuesto->obra_generada_id);
        }

        $guardada->setRelation('presupuesto', $presupuesto);
        $tipos = $this->tiposObraDisponibles();
        $responsables = Empleado::where('Estatus', 1)->orderBy('Nombre')->orderBy('Apellidos')->get();
        $obrasVinculadas = $presupuesto->obras()->orderBy('obras.nombre')->get(['obras.id', 'obras.nombre', 'obras.clave_obra']);

        return view('presupuesto.aprobar', compact('presupuesto', 'guardada', 'tipos', 'responsables', 'obrasVinculadas'));
    }

    public function aprobarPresupuesto(Request $request, Presupuesto $presupuesto, int $version)
    {
        $datos = $request->validate([
            'tipo_obra' => ['required', Rule::in(array_keys($this->tiposObraDisponibles()))],
            'responsable_id' => ['nullable', Rule::exists('empleados', 'id_Empleado')->where('Estatus', 1)],
            'fecha_inicio_programada' => ['nullable', 'date'],
        ]);

        [$obra, $creada, $planeada] = DB::transaction(function () use ($presupuesto, $version, $datos, $request): array {
            $actual = Presupuesto::lockForUpdate()->findOrFail($presupuesto->id);
            $guardada = $actual->versiones()->findOrFail($version);
            if ($actual->estaAprobado()) {
                return [$actual->obraGenerada, false, false];
            }
            if ($actual->obras()->exists()) {
                throw ValidationException::withMessages(['presupuesto' => 'Este presupuesto ya está vinculado a una obra. Revisa el vínculo antes de crear otra.']);
            }

            $captura = $guardada->datos;
            $clienteId = $captura['cliente']['id'] ?? null;
            $nombre = trim((string) ($captura['presupuesto']['nombre_obra'] ?? ''));
            if (!$clienteId || !Cliente::whereKey($clienteId)->exists() || $nombre === '') {
                throw ValidationException::withMessages(['presupuesto' => 'Captura el cliente oficial y el nombre de obra en el borrador, y guarda una versión con esos datos.']);
            }

            $presentacion = $captura['presentacion'] ?? [];
            $monto = $guardada->totalComercial();
            if ($monto <= 0 || $monto > 9999999999999.99) {
                throw ValidationException::withMessages(['presupuesto' => 'La versión debe tener un total de venta válido para crear la obra.']);
            }

            $totales = $captura['vol']['totales'] ?? [];
            $usaBentonita = collect($captura['apupi']['filas'] ?? [])->contains(
                fn (array $fila) => $fila['partida'] === 'BENTONITA' && $fila['cantidad'] > 0
            );
            $relacion = $captura['relacion_gastos'] ?? [];
            $planeada = (bool) ($relacion['planeacion']['publicable'] ?? false);
            $gastos = PlaneacionVersionObra::filas($relacion, 'presupuesto', 'default');
            if (mb_strlen($presentacion['ubicacion'] ?? '') > 255 || ($totales['metros_lineales'] ?? 0) > 99999999.99
                || max($totales['acero'] ?? 0, $totales['concreto'] ?? 0, $totales['bentonita'] ?? 0) > 9999999999999.99) {
                throw ValidationException::withMessages(['presupuesto' => 'La ubicación o la volumetría excede el espacio disponible en la ficha de obra.']);
            }

            $obra = $this->crearRegistroObra($datos + [
                'cliente_id' => $clienteId,
                'nombre' => $nombre,
                'descripcion' => $captura['presupuesto']['descripcion'] ?? null,
                'ubicacion' => $presentacion['ubicacion'] ?? null,
                'estatus_nuevo' => Obra::ESTATUS_PLANEACION,
                'monto_contratado' => $monto,
                'profundidad_total' => $totales['metros_lineales'] ?? null,
                'kg_acero_total' => $totales['acero'] ?? null,
                'concreto_total' => $totales['concreto'] ?? null,
                'usa_bentonita' => $usaBentonita,
                'bentonita_total' => $usaBentonita ? ($totales['bentonita'] ?? null) : null,
            ]);

            PerforacionesVersionObra::copiar($obra, $guardada);
            PlaneacionVersionObra::copiar($obra, $gastos, $planeada);
            $obra->presupuestos_vinculados()->attach($actual->id, [
                'planeacion_version_id' => $planeada ? $guardada->id : null,
            ]);
            $guardada->eventos()->create([
                'tipo' => PresupuestoEvento::APROBADO,
                'registrado_por' => $request->user()->getKey(),
                'nota' => 'Obra ' . $obra->clave_obra,
            ]);
            $actual->forceFill([
                'estatus' => PresupuestoEvento::APROBADO,
                'version_aprobada_id' => $guardada->id,
                'obra_generada_id' => $obra->id,
            ])->save();

            return [$obra, true, $planeada];
        }, 3);

        $mensaje = match (true) {
            !$creada => 'Este presupuesto ya fue aprobado. Aquí está su obra.',
            $planeada => 'Presupuesto aprobado. Obra creada con su planeación semanal.',
            default => 'Presupuesto aprobado. Obra creada con planeación semanal pendiente.',
        };

        return redirect()->route('obras.edit', $obra)->with('success', $mensaje);
    }

    public function cargarPerforacionesPresupuesto(Obra $obra)
    {
        $this->abortarSiObraFueraDeArea($obra);
        $cantidad = PerforacionesVersionObra::cargarAprobadas($obra);

        return redirect()->route('obras.edit', ['obra' => $obra, 'tab' => 'pilas'])
            ->with('success', "Se cargaron {$cantidad} tipos de perforación del presupuesto aprobado.");
    }

private function areaUsuarioActualId(): ?int
{
    return $this->empleadoUsuarioActual()?->area_id
        ? (int) $this->empleadoUsuarioActual()->area_id
        : null;
}

private function empleadoUsuarioActual(): ?Empleado
{
    return auth()->user()?->empleado;
}

private function usuarioActualEsResidente(): bool
{
    $empleado = $this->empleadoUsuarioActual();

    if (!$empleado) {
        return false;
    }

    $puesto = mb_strtoupper(trim(($empleado->puesto_base ?: $empleado->Puesto) ?? ''));

    return str_contains($puesto, 'RESIDENTE');
}

private function aplicarVisibilidadObras($query): void
{
    if ($user = auth()->user()) {
        $query->visiblePara($user);
    }
}

    private function tiposObraDisponibles(): array
    {
    $tipos = ObraTipoConfiguracion::query()
        ->where('activo', true)
        ->orderBy('tipo_obra')
        ->pluck('label', 'tipo_obra')
        ->all();

    if (!$tipos) {
        $tipos = [
            'PILAS' => 'Pilas',
            'POZOS' => 'Pozos',
        ];
    }

    $areaUsuarioId = $this->areaUsuarioActualId();

    if (!$areaUsuarioId || auth()->user()?->hasAnyRole(['super-admin', 'admin-rivera']) || $this->usuarioActualEsResidente()) {
        return $tipos;
    }

    return collect($tipos)
        ->filter(fn ($label, $tipo) => $this->areaIdParaTipoObra($tipo) === $areaUsuarioId)
        ->all();
}

private function tiposObraDisponiblesConActual(?string $tipoActual): array
{
    $tipos = $this->tiposObraDisponibles();
    $tipoActual = $tipoActual ? strtoupper(trim($tipoActual)) : null;

    if ($tipoActual && !array_key_exists($tipoActual, $tipos)) {
        $config = ObraTipoConfiguracion::where('tipo_obra', $tipoActual)->first();
        $tipos = [$tipoActual => $config?->label ?? ucfirst(strtolower($tipoActual))] + $tipos;
    }

    return $tipos;
}

private function areaIdParaTipoObra(string $tipoObra): ?int
{
    $tipoObra = strtoupper($tipoObra);

    $areaConfigurada = ObraTipoConfiguracion::where('tipo_obra', $tipoObra)->value('area_id');

    if ($areaConfigurada) {
        return (int) $areaConfigurada;
    }

    $codigos = self::TIPOS_OBRA_AREA[$tipoObra] ?? [];

    return Area::query()
        ->where(function ($query) use ($codigos, $tipoObra) {
            $query->whereIn('codigo', $codigos)
                ->orWhere('nombre', 'like', "%{$tipoObra}%")
                ->orWhere('nombre', 'like', '%' . ucfirst(strtolower($tipoObra)) . '%');
        })
        ->value('id');
}

private function abortarSiObraFueraDeArea(Obra $obra): void
{
    $user = auth()->user();

    if (!$user || $user->hasAnyRole(['super-admin', 'admin-rivera'])) {
        return;
    }

    $empleado = $this->empleadoUsuarioActual();

    if (!$empleado) {
        abort(403);
    }

    if ($this->usuarioActualEsResidente()) {
        $esResponsable = (int) $obra->responsable_id === (int) $empleado->id_Empleado;
        $estaAsignado = $obra->empleadosAsignados()
            ->where('empleado_id', $empleado->id_Empleado)
            ->where('activo', true)
            ->exists();

        if (!$esResponsable && !$estaAsignado) {
            abort(403);
        }

        return;
    }

    $areaUsuarioId = $this->areaUsuarioActualId();

    if (!$areaUsuarioId || (int) $obra->area_id !== $areaUsuarioId) {
        abort(403);
    }
}

private function prefijoParaTipoObra(string $tipoObra): ?string
{
    $tipoObra = strtoupper(trim($tipoObra));

    $prefijoConfigurado = ObraTipoConfiguracion::query()
        ->where('tipo_obra', $tipoObra)
        ->where('activo', true)
        ->value('prefijo');

    if ($prefijoConfigurado) {
        return strtoupper(trim($prefijoConfigurado));
    }

    return self::TIPOS_OBRA_FOLIO[$tipoObra] ?? null;
}

private function resolverClaveObra(?string $tipoObra, ?string $claveActual): string
{
    $tipoObra = $tipoObra ? strtoupper(trim($tipoObra)) : null;
    $claveActual = trim((string) $claveActual);

    if (!$tipoObra) {
        return $claveActual;
    }

    $prefijo = $this->prefijoParaTipoObra($tipoObra);

    if (!$prefijo) {
        return $claveActual;
    }

    $anio = (int) Carbon::now('America/Mexico_City')->format('Y');
    $patronAuto = '/^' . preg_quote($prefijo, '/') . '-' . $anio . '-\d+$/';

    if ($claveActual !== '' && !preg_match($patronAuto, $claveActual)) {
        return $claveActual;
    }

    return $this->reservarFolio($tipoObra, $anio);
}
private function folioPreview(string $tipoObra, int $anio): string
{
    $folio = $this->folioBase($tipoObra, $anio);

    return $this->formatearFolio($folio->prefijo, $folio->anio, $folio->ultimo_consecutivo + 1);
}

private function reservarFolio(string $tipoObra, int $anio): string
{
    $folio = $this->folioBase($tipoObra, $anio, true);
    $folio->ultimo_consecutivo++;
    $folio->save();

    return $this->formatearFolio($folio->prefijo, $folio->anio, $folio->ultimo_consecutivo);
}

private function folioBase(string $tipoObra, int $anio, bool $lock = false): ObraFolio
{
    $tipoObra = strtoupper(trim($tipoObra));
    $prefijo = $this->prefijoParaTipoObra($tipoObra);

    if (!$prefijo) {
        throw ValidationException::withMessages([
            'tipo_obra' => 'El tipo de obra seleccionado no tiene prefijo de folio configurado.',
        ]);
    }

    $query = ObraFolio::where('tipo_obra', $tipoObra)->where('anio', $anio);

    if ($lock) {
        $query->lockForUpdate();
    }

    $folio = $query->first();

    if ($folio) {
        return $folio;
    }

    return ObraFolio::create([
        'tipo_obra' => $tipoObra,
        'prefijo' => $prefijo,
        'anio' => $anio,
        'ultimo_consecutivo' => $this->ultimoConsecutivoExistente($prefijo, $anio),
    ]);
}
private function ultimoConsecutivoExistente(string $prefijo, int $anio): int
{
    return Obra::where('clave_obra', 'like', "{$prefijo}-{$anio}-%")
        ->pluck('clave_obra')
        ->map(function ($clave) use ($prefijo, $anio) {
            if (preg_match('/^' . preg_quote($prefijo, '/') . '-' . $anio . '-(\d+)$/', $clave, $matches)) {
                return (int) $matches[1];
            }

            return 0;
        })
        ->max() ?? 0;
}

private function formatearFolio(string $prefijo, int $anio, int $consecutivo): string
{
    return "{$prefijo}-{$anio}-{$consecutivo}";
}

private function kpisObrasEjecutivos(): array
{
    $obrasEjecucion = Obra::where('estatus_nuevo', Obra::ESTATUS_EJECUCION)->get([
        'id',
        'monto_contratado',
        'monto_modificado',
    ]);

    $montoVendido = $obrasEjecucion->sum(function (Obra $obra) {
        $montoModificado = (float) ($obra->monto_modificado ?? 0);

        return $montoModificado > 0
            ? $montoModificado
            : (float) ($obra->monto_contratado ?? 0);
    });

    $facturasFacturapi = SatFactura::query()
        ->where('tipo_comprobante', 'I')
        ->whereNotNull('obra_id')
        ->whereHas('obra')
        ->where(function ($query) {
            $query->whereNull('estado')
                ->orWhere('estado', '!=', 'cancelada');
        })
        ->get(['id', 'uuid', 'total'])
        ->map(fn (SatFactura $factura) => [
            'key' => $factura->uuid ? 'uuid:' . strtoupper($factura->uuid) : 'sat_factura:' . $factura->id,
            'total' => (float) ($factura->total ?? 0),
        ]);

    $facturasSat = SatCfdi::query()
        ->where('tipo_comprobante', 'I')
        ->whereNotNull('obra_id')
        ->whereHas('obra')
        ->get(['id', 'uuid', 'total'])
        ->map(fn (SatCfdi $cfdi) => [
            'key' => $cfdi->uuid ? 'uuid:' . strtoupper($cfdi->uuid) : 'sat_cfdi:' . $cfdi->id,
            'total' => (float) ($cfdi->total ?? 0),
        ]);

    $montoFacturado = $facturasFacturapi
        ->concat($facturasSat)
        ->unique('key')
        ->sum('total');

    $montoCobrado = (float) ObraFacturaPago::whereHas('obra')->sum('monto');

    return [
        'obras_ejecucion' => $obrasEjecucion->count(),
        'monto_vendido' => $montoVendido,
        'monto_facturado' => $montoFacturado,
        'monto_cobrado' => $montoCobrado,
        'pendiente_cobrar' => max(0, $montoFacturado - $montoCobrado),
    ];
}


public function finiquitoMateriales(Request $request, Obra $obra, \App\Services\Obras\FiniquitoMaterialConsultaService $consulta)
{
    $this->abortarSiObraFueraDeArea($obra);
    abort_unless($request->user()?->can('obra.devoluciones.view.access'), 403);
    $finiquito = $consulta->consultar($obra);
    return view('obras.devoluciones.finiquito', compact('obra', 'finiquito'));
}

public function imprimirFiniquitoMateriales(Request $request, Obra $obra, \App\Services\Obras\FiniquitoMaterialConsultaService $consulta)
{
    $this->abortarSiObraFueraDeArea($obra);
    abort_unless($request->user()?->can('obra.devoluciones.view.access'), 403);
    $finiquito = $consulta->consultar($obra);
    $generadoEn = now();
    return view('obras.devoluciones.finiquito_imprimir', compact('obra', 'finiquito', 'generadoEn'));
}

public function crearDevolucion(Request $request, Obra $obra, \App\Services\Obras\ObraDevolucionSolicitudService $service)
{
    $this->abortarSiObraFueraDeArea($obra);
    abort_unless($request->user()?->can('obra.devoluciones.create.access') && $request->user()?->can('obra.devoluciones.view.access'), 403);
    $lineas = collect($request->input('partidas', []))->filter(fn ($p) => is_array($p) && ($p['seleccionada'] ?? null) === '1')->values()->all();
    $solicitud = $service->crear($obra, $request->user(), ['operacion_uuid' => $request->input('operacion_uuid'), 'accion' => $request->input('accion'), 'observaciones' => $request->input('observaciones'), 'partidas' => $lineas]);
    return redirect()->route('obras.edit', ['obra' => $obra->id, 'tab' => 'materiales-obra'])->with('success', 'Solicitud '.$solicitud->folio.' registrada como '.$solicitud->estado.'.');
}

public function imprimirDevolucion(Request $request, Obra $obra, \App\Models\ObraDevolucion $devolucion)
{
    $this->abortarSiObraFueraDeArea($obra);
    abort_unless($request->user()?->can('obra.devoluciones.view.access'), 403);
    abort_unless((int) $devolucion->obra_id === (int) $obra->id, 404);
    $devolucion->load(['creadoPor', 'presentadoPor', 'detalles.recepcionDirectaDetalle.recepcion', 'detalles.movimientoOrigen.documento', 'detalles.salidaHuentitanDetalle.salida']);
    $requisicionesPorPartida = app(\App\Services\Obras\MaterialEntregadoTrazabilidadService::class)->requisicionesDeDevolucion($devolucion->id, $obra->id);
    return view('obras.devoluciones.imprimir', compact('obra', 'devolucion', 'requisicionesPorPartida'));
}

public function presentarDevolucion(Request $request, Obra $obra, \App\Models\ObraDevolucion $devolucion, \App\Services\Obras\ObraDevolucionSolicitudService $service)
{
    $this->abortarSiObraFueraDeArea($obra);
    abort_unless($request->user()?->can('obra.devoluciones.create.access') && $request->user()?->can('obra.devoluciones.view.access'), 403);
    abort_unless((int) $devolucion->obra_id === (int) $obra->id, 404);
    $service->presentar($obra, $devolucion, $request->user());
    return redirect()->route('obras.edit', ['obra' => $obra->id, 'tab' => 'materiales-obra'])->with('success', 'Solicitud '.$devolucion->folio.' presentada.');
}

public function actualizarDevolucion(Request $request, Obra $obra, \App\Models\ObraDevolucion $devolucion, \App\Services\Obras\ObraDevolucionSolicitudService $service)
{
    $this->abortarSiObraFueraDeArea($obra);
    abort_unless($request->user()?->can('obra.devoluciones.create.access') && $request->user()?->can('obra.devoluciones.view.access'), 403);
    abort_unless((int) $devolucion->obra_id === (int) $obra->id, 404);
    $datos = $request->validate(['cantidades' => ['required', 'array'], 'cantidades.*' => ['required', 'numeric', 'gt:0', 'decimal:0,3'], 'condiciones' => ['required', 'array'], 'condiciones.*' => ['required', 'in:bueno,danado,desgastado'], 'observaciones_partidas' => ['nullable', 'array'], 'observaciones_partidas.*' => ['nullable', 'string', 'max:2000'], 'observaciones' => ['nullable', 'string', 'max:2000']]);
    $service->actualizarBorrador($obra, $devolucion, $request->user(), $datos['cantidades'], $datos['observaciones'] ?? null, $datos['condiciones'], $datos['observaciones_partidas'] ?? []);
    return redirect()->route('obras.edit', ['obra' => $obra->id, 'tab' => 'materiales-obra'])->with('success', 'Borrador '.$devolucion->folio.' actualizado.');
}

public function cancelarDevolucion(Request $request, Obra $obra, \App\Models\ObraDevolucion $devolucion, \App\Services\Obras\ObraDevolucionSolicitudService $service)
{
    $this->abortarSiObraFueraDeArea($obra);
    abort_unless($request->user()?->can('obra.devoluciones.create.access') && $request->user()?->can('obra.devoluciones.view.access'), 403);
    abort_unless((int) $devolucion->obra_id === (int) $obra->id, 404);
    $datos = $request->validate(['motivo' => ['required', 'string', 'max:2000']]);
    $service->cancelar($obra, $devolucion, $request->user(), $datos['motivo']);
    return redirect()->route('obras.edit', ['obra' => $obra->id, 'tab' => 'materiales-obra'])->with('success', 'Solicitud '.$devolucion->folio.' cancelada.');
}

public function edit(Request $request, Obra $obra)
{
    $this->abortarSiObraFueraDeArea($obra);

    $roles = \DB::table('catalogo_roles')->orderBy('nombre')->get();
    $clientes     = Cliente::orderBy('nombre_comercial')->get();
    $responsables = Empleado::where('Estatus', 1)
        ->orderBy('Nombre')
        ->orderBy('Apellidos')
        ->get();
    $tiposObraDisponibles = $this->tiposObraDisponiblesConActual($obra->tipo_obra);

    $desde =$request->query('asist_desde');
    $hasta =$request->query('asist_hasta');
    $semanas = $obra->semanas_totales;
    $gastosBase = ObraPlaneacionGasto::query()->paraObra($obra)->porSemana(0)->get();

$cfdisDisponibles = $request->query('tab', 'general') === 'facturacion'
    ? SatCfdi::whereNull('obra_id')
        ->orderByDesc('fecha_emision')
        ->limit(300)
        ->get()
    : collect();

$planeacion = \App\Models\ObraPlaneacionSemanal::query()
    ->whereIn('planeacion_gasto_id', $gastosBase->pluck('id'))
    ->get()
    ->groupBy('planeacion_gasto_id')
    ->map(function ($group) {
        return $group->keyBy('numero_semana');
    });
    $semanas = max($semanas, (int) $planeacion->max(fn ($grupo) => $grupo->keys()->max()));

    if (!$desde && !$hasta) {
    $start = Carbon::now('America/Mexico_City')->startOfWeek(Carbon::MONDAY);
    $end   = Carbon::now('America/Mexico_City')->endOfWeek(Carbon::SUNDAY);

    $desde = $start->toDateString(); // YYYY-MM-DD
    $hasta = $end->toDateString();
}



    // Cargar relaciones principales de la obra
    $obra->load([
        'cliente',
        'gastosPlaneados',
        'contratos',
        'planos',
        'presupuestos',
        'empleadosAsignados.empleado.tipoSueldo',
        'empleadosAsignados.rol',
        'maquinasAsignadas.maquina',
        'presupuestos',
        'presupuestos_vinculados.resumenes',
        'presupuestos_vinculados.pilas',
        'presupuestos_vinculados.versionAprobada',
    ]);

    $tab = $request->query('tab', 'general');
    $conceptosSueldo = collect();
    $sueldosPorConcepto = collect();
    if ($tab === 'empleados') {
        $conceptosSueldo = ObraPlaneacionGasto::paraObra($obra)->conceptosSueldo()->orderBy('concepto')->get();
        $obra->empleadosAsignados->loadMissing('conceptoSueldo');
    }
    if ($tab === 'planeacion') {
        $sueldosPorConcepto = NominaRecibo::sueldosPorConcepto($obra->id);
    }
    if ($tab === 'materiales-obra') {
        abort_unless(auth()->user()?->can('obra.devoluciones.view.access'), 403);
    }

   // Cambiamos $id por $obra->id para evitar el error de variable indefinida
$presupuestosDisponibles = Presupuesto::whereNull('version_aprobada_id')->whereDoesntHave('obras', function($query) use ($obra) {
    $query->where('obras.id', $obra->id);
})
// Usamos el nombre del cliente de la relacion de la obra
// ->where('nombre_cliente', $obra->cliente->nombre) 
->get();

    // Asignaciones activas e historico (de esta obra)
    $asignaciones           = $obra->empleadosAsignados;

    $asignaciones->each(function (ObraEmpleado $asignacion) {
        $empleado = $asignacion->empleado;
        $tipoSueldo = $empleado?->tipoSueldo;
        ['base' => $sueldoBase, 'dias_periodo' => $diasPeriodo, 'diario' => $sueldoDiario]
            = \App\Services\Obras\CostosObraService::datosSueldo($empleado);
        $diasAsignados = (int) ($asignacion->dias_trabajados ?? 0);

        $asignacion->sueldo_base_calculo = $sueldoBase;
        $asignacion->sueldo_tipo_nombre = $tipoSueldo?->nombre;
        $asignacion->sueldo_dias_periodo = $diasPeriodo > 0 ? $diasPeriodo : null;
        $asignacion->sueldo_dias_asignados = $diasAsignados;
        $asignacion->falta_tipo_sueldo = $diasPeriodo <= 0;
        $asignacion->sueldo_diario_estimado = $sueldoDiario;
        $asignacion->sueldo_generado_estimado = $sueldoDiario !== null
            ? round($sueldoDiario * $diasAsignados, 2)
            : null;
    });

    $asignacionesActivas    = $asignaciones->where('activo', true);
    $asignacionesHistoricas = $asignaciones->where('activo', false);

    $sueldoObraResumen = [
        'activos' => $asignacionesActivas->sum(fn (ObraEmpleado $asignacion) => (float) ($asignacion->sueldo_generado_estimado ?? 0)),
        'historico' => $asignacionesHistoricas->sum(fn (ObraEmpleado $asignacion) => (float) ($asignacion->sueldo_generado_estimado ?? 0)),
        'total' => $asignaciones->sum(fn (ObraEmpleado $asignacion) => (float) ($asignacion->sueldo_generado_estimado ?? 0)),
        'sin_tipo_sueldo' => $asignaciones->where('falta_tipo_sueldo', true)->count(),
    ];

    $empleadosViaticosObra = $asignacionesActivas
        ->loadMissing(['empleado'])
        ->map(function (ObraEmpleado $asignacion) {
            $empleado = $asignacion->empleado;

            return [
                'obra_empleado_id' => $asignacion->id,
                'empleado_id' => $asignacion->empleado_id,
                'nombre' => trim(($empleado->Nombre ?? '') . ' ' . ($empleado->Apellidos ?? '')),
                'puesto' => $asignacion->puesto_en_obra ?: ($empleado->Puesto ?? ''),
                'fecha_alta' => optional($asignacion->fecha_alta)->toDateString(),
            ];
        })
        ->filter(fn (array $empleado) => $empleado['nombre'] !== '')
        ->values();

     $statuses = Obra::estatusLabels();
    $asistencias = collect();
    $weekDays = collect();
    $asistenciasSemana = collect();
    $asistenciaSemanalReporte = null;
    $asistenciaSemanalEstatus = ObraAsistenciaSemanalReporte::estatusLabels();
    $gastosOC = collect();
    $gastosPorPartida = collect();
    $daysCount = 0;
if (in_array($tab, ['gastos', 'planeacion'], true)) {
    $gastosOC = OrdenCompra::query()->conCargoPlaneacion($obra->id)
        ->with(['proveedor', 'planeacionGasto'])
        ->orderBy('fecha')
        ->get();
}
$gastosPorPartida = $gastosOC
    ->groupBy('planeacion_gasto_id')
    ->map(function ($ocs) {
        $gastoBase = $ocs->first()->planeacionGasto;

        $tope = (float) ($gastoBase->monto_programado ?? 0);
        $gastado = (float) $ocs->sum(fn (OrdenCompra $orden) => $orden->importePlaneacionMxn());
        $disponible = round($tope - $gastado, 2);

        return [
            'gasto_base' => $gastoBase,
            'tope' => $tope,
            'gastado' => $gastado,
            'disponible' => $disponible,
            'ordenes' => $ocs,
        ];
    });
if ($tab === 'asistencias') {

    $rawQuery = ObraAsistencia::query()
        ->where('obra_id', $obra->id)
        ->with('empleado');

    // Filtro por rango
    if ($desde && $hasta) {
        $request->validate([
            'asist_desde' => ['date'],
            'asist_hasta' => ['date', 'after_or_equal:asist_desde'],
        ]);

        $rawQuery->whereBetween('checked_date', [$desde, $hasta]);

    } elseif ($desde || $hasta) {
        $d = $desde ?: $hasta;

        $request->validate([
            $desde ? 'asist_desde' : 'asist_hasta' => ['date'],
        ]);

        $rawQuery->whereDate('checked_date', $d);

    } else {
        $rawQuery->whereDate('checked_date', now()->toDateString());
    }

    // AQUI se ejecuta el query
    $raw = $rawQuery
        ->orderByDesc('checked_date')
        ->orderBy('checked_at')
        ->get();

    /*
    |--------------------------------------------------------------------------
    | TABLA GENERAL (ya la tenias)
    |--------------------------------------------------------------------------
    */
    $asistencias = $raw
        ->groupBy(fn ($a) => $a->empleado_id . '|' . $a->checked_date)
        ->map(function (Collection $items) {
            $entrada = $items->firstWhere('tipo', 'entrada');
            $salida  = $items->firstWhere('tipo', 'salida');

            return (object) [
                    'empleado'      => $items->first()->empleado,
                    'checked_date'  => $items->first()->checked_date,

                    'entrada_hora'  => $entrada?->checked_at?->timezone('America/Mexico_City')->format('H:i'),
                    'salida_hora'   => $salida?->checked_at?->timezone('America/Mexico_City')->format('H:i'),

                    // estas 2 lineas son las que te faltan
                    'entrada_foto'  => $entrada?->photo_path,
                    'salida_foto'   => $salida?->photo_path,

                    'entrada_id'    => $entrada?->id,
                    'salida_id'     => $salida?->id,
                ];
        })
        ->values();

    /*
    |--------------------------------------------------------------------------
    | TABLA SEMANAL (NUEVA)
    |--------------------------------------------------------------------------
    */
    $start = Carbon::parse($desde, 'America/Mexico_City')->startOfDay();
    $end   = Carbon::parse($hasta, 'America/Mexico_City')->startOfDay();

    $daysCount = $start->diffInDays($end) + 1;

    $weekDays = collect();
    $diasSemanaCortos = [
        1 => 'LUN',
        2 => 'MAR',
        3 => 'MIE',
        4 => 'JUE',
        5 => 'VIE',
        6 => 'SAB',
        7 => 'DOM',
    ];

    if ($daysCount === 7) {
        for ($i = 0; $i < 7; $i++) {
            $d = $start->copy()->addDays($i);
            $weekDays->push([
                'date'  => $d->toDateString(),
                'label' => $d->format('d/m'),
                'dow'   => $diasSemanaCortos[$d->dayOfWeekIso] ?? mb_strtoupper($d->format('D')),
            ]);
        }
    }

    $getEmpId = function ($r) {
    // prioridad: si la relacion empleado existe, toma su PK real
    return $r->empleado?->id_Empleado ?? $r->empleado_id;
};

    // $index = $raw->groupBy(fn ($r) => $r->empleado_id . '|' . $r->checked_date);
    // $index = $raw->groupBy(fn ($r) => $getEmpId($r) . '|' . $r->checked_date);
    $index = $raw->groupBy(fn ($r) => $getEmpId($r) . '|' . Carbon::parse($r->checked_date)->toDateString());


    if ($daysCount === 7) {
        $asistenciaSemanalReporte = ObraAsistenciaSemanalReporte::query()
            ->with('detalles')
            ->where('obra_id', $obra->id)
            ->whereDate('semana_inicio', $start->toDateString())
            ->first();

        $asistenciasSemana = $this->buildAsistenciaSemanalRows(
            $asignacionesActivas,
            $weekDays,
            $index,
            $asistenciaSemanalReporte
        );
    }
}

$tarifaViaticoActual = EmpresaViaticoTarifa::actual();

$reposicionesGastos = ObraReposicionGasto::with([
             'partida',
        'detalles',
        'solicitadoPor',
        'revisadoPor',
        'aprobadoPor',
        'pagadoPor',
        ])
    ->where('obra_id', $obra->id)
    ->latest()
    ->get();
$reposicionesStats = [
    'total' => $reposicionesGastos->count(),

    'solicitadas' => $reposicionesGastos
        ->where('estatus', 'solicitado')
        ->count(),

    'en_revision' => $reposicionesGastos
        ->whereIn('estatus', [
            'en_revision_area',
            'programado_area',
            'en_revision_admin',
            'pendiente_autorizacion',
        ])
        ->count(),

    'autorizadas' => $reposicionesGastos
        ->whereIn('estatus', [
            'autorizado',
            'pagado',
            'cerrado',
        ])
        ->count(),
];
$reposicionesMontos = [

    'solicitado' => $reposicionesGastos
        ->whereIn('estatus', [
            'solicitado',
            'en_revision_area',
            'programado_area',
            'en_revision_admin',
            'pendiente_autorizacion',
        ])
        ->sum('total'),

    'autorizado' => $reposicionesGastos
        ->whereIn('estatus', [
            'autorizado',
            'pagado',
            'cerrado',
        ])
        ->sum('total'),

    'pagado' => $reposicionesGastos
        ->whereIn('estatus', [
            'pagado',
            'cerrado',
        ])
        ->sum('total'),
];

    // --- SOLICITUDES DE GASTO (NUEVO) ---
    $solicitudesGastos = \App\Models\ObraSolicitudGasto::with([
            'detalles.planeacionGasto',
            'solicitadoPor',
            'autorizadoPor',
            'pagadoPor'
        ])
        ->where('obra_id', $obra->id)
        ->latest()
        ->get();

    $solicitudesStats = [
        'total' => $solicitudesGastos->count(),
        'solicitadas' => $solicitudesGastos->where('estatus', 'solicitado')->count(),
        'autorizadas' => $solicitudesGastos->where('estatus', 'autorizado')->count(),
        'pagadas'     => $solicitudesGastos->where('estatus', 'pagado')->count(),
    ];

    $solicitudesMontos = [
        'solicitado' => $solicitudesGastos->where('estatus', 'solicitado')->sum('total'),
        'autorizado' => $solicitudesGastos->where('estatus', 'autorizado')->sum('total'),
        'pagado'     => $solicitudesGastos->where('estatus', 'pagado')->sum('total'),
    ];

    // Crear mapa de montos solicitados/autorizados por semana para Planeacion
    $montosSolicitadosMap = [];
    foreach ($solicitudesGastos as $sol) {
        if ($sol->estatus !== 'rechazado') {
            foreach ($sol->detalles as $det) {
                if (!isset($montosSolicitadosMap[$det->planeacion_gasto_id][$sol->semana])) {
                    $montosSolicitadosMap[$det->planeacion_gasto_id][$sol->semana] = 0;
                }
                $montosSolicitadosMap[$det->planeacion_gasto_id][$sol->semana] += (float) $det->monto_solicitado;
            }
        }
    }
    // ------------------------------------
$gastadoReposicionPorPartida = \App\Models\ObraReposicionGastoDetalle::query()
    ->whereHas('reposicion', function ($query) use ($obra) {
        $query->where('obra_id', $obra->id)
            ->whereNotIn('estatus', ['rechazado', 'cancelado']);
    })
    ->selectRaw('partida_id, SUM(monto) as total_gastado')
    ->whereNotNull('partida_id')
    ->groupBy('partida_id')
    ->pluck('total_gastado', 'partida_id');
$requisicionesObra = collect();
$requisicionesStats = [
    'total' => 0,
    'pendientes' => 0,
    'autorizadas' => 0,
    'en_surtido' => 0,
];

if ($tab === 'requisiciones') {
    $requisicionesObra = \App\Models\ObraRequisicion::query()
        ->with(['tipo', 'solicitadoPor', 'detalles'])
        ->where('obra_id', $obra->id)
        ->latest('id')
        ->get();

    $requisicionesStats = [
        'total' => $requisicionesObra->count(),
        'pendientes' => $requisicionesObra->where('estado', \App\Models\ObraRequisicion::ESTADO_PENDIENTE_REVISION)->count(),
        'autorizadas' => $requisicionesObra->where('estado', \App\Models\ObraRequisicion::ESTADO_AUTORIZADA)->count(),
        'en_surtido' => $requisicionesObra->whereIn('estado', [
            \App\Models\ObraRequisicion::ESTADO_EN_SURTIDO,
            \App\Models\ObraRequisicion::ESTADO_SURTIDA_PARCIAL,
        ])->count(),
    ];
}
$cajaChicaGastos = collect();
$cajaChicaStats = [
    'total' => 0,
    'registrado' => 0,
    'autorizado' => 0,
    'pendientes' => 0,
    'rechazados' => 0,
];

if ($tab === 'caja-chica') {
    $cajaChicaGastos = ReposicionCajaChicaGasto::query()
        ->with([
            'categoria',
            'subcategoria',
            'maquina',
            'vehiculo',
                'proveedor',
                'solicitadoPor',
            'resueltoPor',
        ])
        ->where('obra_id', $obra->id)
        ->where('origen_captura', 'obra_residente')
        ->latest('fecha_gasto')
        ->latest('id')
        ->get();

    $cajaChicaStats = [
        'total' => $cajaChicaGastos->count(),
        'registrado' => $cajaChicaGastos->sum('importe_registrado'),
        'autorizado' => $cajaChicaGastos->sum(fn ($gasto) => (float) ($gasto->importe_autorizado ?? 0)),
        'pendientes' => $cajaChicaGastos->where('estado_autorizacion', 'pendiente')->count(),
        'rechazados' => $cajaChicaGastos->where('estado_autorizacion', 'rechazado')->count(),
    ];
}

    $currentStatus = $obra->estatus_nuevo;
    if (!is_null($currentStatus) && !is_numeric($currentStatus)) {
            $reverse = array_flip($statuses); // ['planeacion' => 1, ...]
            $currentStatus = $reverse[$currentStatus] ?? null;
        }

    // Empleados activos para el buscador, incluyendo su asignacion actual si existe.
    $empleadosAsignables = Empleado::query()
        ->with([
            'asignaciones' => function ($query) {
                $query->where('activo', true)
                    ->whereNull('fecha_baja')
                    ->whereHas('obra', function ($obraQuery) {
                        $obraQuery->whereNotIn('estatus_nuevo', [
                            Obra::ESTATUS_TERMINADA,
                            Obra::ESTATUS_CANCELADA,
                        ]);
                    })
                    ->with('obra:id,nombre,clave_obra');
            },
        ])
        ->asignableAObra()
        ->orderBy('Apellidos')
        ->orderBy('Nombre')
        ->get([
            'id_Empleado',
            'Nombre',
            'Apellidos',
            'Puesto',
            'puesto_base',
        ])
        ->map(function ($empleado) use ($obra) {
            $asignacionesActivasEmpleado = $empleado->asignaciones;
            $asignacionActiva = $asignacionesActivasEmpleado->first();
            $obraActiva = $asignacionActiva?->obra;
            $asignadoEnEstaObra = $asignacionesActivasEmpleado
                ->contains(fn (ObraEmpleado $asignacion) => (int) $asignacion->obra_id === (int) $obra->id);
            $puestoEmpleado = mb_strtoupper(trim((string) $empleado->Puesto));
            $puestoBaseEmpleado = mb_strtoupper(trim((string) $empleado->puesto_base));
            $esResidente = str_contains($puestoEmpleado, 'RESIDENTE')
                || str_contains($puestoBaseEmpleado, 'RESIDENTE');

            return [
                'id_Empleado' => $empleado->id_Empleado,
                'Nombre' => $empleado->Nombre,
                'Apellidos' => $empleado->Apellidos,
                'Puesto' => $empleado->Puesto,
                'puesto_base' => $empleado->puesto_base,
                'es_residente' => $esResidente,
                'asignado' => $asignacionesActivasEmpleado->isNotEmpty(),
                'asignado_en_esta_obra' => $asignadoEnEstaObra,
                'obra_asignada' => $obraActiva ? [
                    'id' => $obraActiva->id,
                    'nombre' => $obraActiva->nombre,
                    'clave_obra' => $obraActiva->clave_obra,
                ] : null,
            ];
        })
        ->values();

    // Inicializamos vacíos por si no estamos en ese tab
    $maquinasAsignadasActivas    = collect();
    $maquinasAsignadasHistoricas = collect();
    $maquinasDisponibles         = collect();

    $registrosHorasMaquina = collect();
    $vehiculosObra = collect();
    $vehiculoKmLogs = collect();
    $vehiculoKmResumen = collect();

    $pilasAsignadasActivas       = collect();
    $pilasAsignadasHistoricas    = collect();
    $pilasCatalogo               = collect();
    $puedeCargarPerforacionesPresupuesto = false;

        if ($tab === 'pilas' || $tab === 'comisiones') {
        // Pilas de esta obra
        $pilasObra = $obra->pilas()
            ->withSum('detallesComision as cantidad_ejecutada', 'cantidad')
            ->orderBy('numero_pila')
            ->get();

        $cantPilasObra = $obra->pilas()
            ->orderBy('cantidad_programada')
            ->get();

        $pilasAsignadasActivas    = $pilasObra->where('activo', true);
        $pilasAsignadasHistoricas = $pilasObra->where('activo', false);
        $puedeCargarPerforacionesPresupuesto = $tab === 'pilas' && $pilasObra->isEmpty()
            && $request->user()->can('presupuestos.approve.access') && PerforacionesVersionObra::versionAprobada($obra) !== null;

        // Catálogo de pilas (para el <select> de asignacion)
        $pilasCatalogo = CatalogoPila::where('activa', true)
            ->orderBy('diametro_cm')
            ->orderBy('codigo')
            ->get();
    }

//tab maquionas
    //    if ($tab === 'maquinaria' || $tab === 'comisiones') {
    if (in_array($tab, ['maquinaria', 'horas-maquina', 'comisiones'], true)) {
        $horometroService = app(\App\Services\Maquinas\MaquinaHorometroService::class);

        // Asignaciones de maquinaria de esta obra
      $asignacionesMaquina = ObraMaquina::query()
                ->where('obra_id', $obra->id)
                ->with('maquina')
                ->select('obra_maquina.*')
                ->selectSub(function ($q) {
                    $q->from('obra_maquina_registros')
                        ->selectRaw('COALESCE(SUM(GREATEST(0, horometro_fin - horometro_inicio)),0)')
                        ->whereColumn('obra_maquina_registros.obra_maquina_id', 'obra_maquina.id');
                }, 'total_horas')
                ->selectSub(function ($q) {
                    $q->from('obra_maquina_registros')
                        ->select('horometro_fin')
                        ->whereColumn('obra_maquina_registros.obra_maquina_id', 'obra_maquina.id')
                        ->orderByDesc('fin')
                        ->orderByDesc('id')
                        ->limit(1);
                }, 'horometro_actual')
                ->orderBy('fecha_inicio')
                ->get();

        $asignacionesMaquina->each(function ($asignacion) use ($horometroService) {
            $asignacion->horometro_actual = $horometroService->horometroInicioParaRegistro($asignacion);
            $asignacion->fecha_ultima_lectura = $horometroService
                ->fechaUltimaLectura($asignacion->maquina)
                ?->toDateString();
        });

        $maquinasAsignadasActivas    = $asignacionesMaquina->where('estado', 'activa');
        $maquinasAsignadasHistoricas = $asignacionesMaquina->where('estado', 'finalizada');

        // La asignación abierta bloquea incluso si la obra fue cerrada o eliminada.
        $maquinasDisponibles = Maquina::query()
            ->where('estado', 'operativa')
            ->whereDoesntHave('asignacionesAbiertas')
            ->orderBy('nombre')
            ->get();

        $maquinasDisponibles->each(function ($maquina) use ($horometroService) {
            $maquina->horometro_actual_sugerido = $horometroService->horometroSugeridoParaAsignacion($maquina);
        });
    }
if ($tab === 'horas-maquina') {
    $registrosHorasMaquina = ObraMaquinaRegistro::query()
        ->where('obra_id', $obra->id)
        ->with([
            'asignacion.maquina', // para mostrar la máquina en cada registro
        ])
        ->orderByDesc('inicio')
        ->orderByDesc('created_at')
        ->orderByDesc('id')
        ->get();
}


$asignacionesVehiculoActivas = collect();
$maxKmPorVehiculo = collect();

if ($tab === 'vehiculos') {
    $empleadosActivosObraIds = ObraEmpleado::query()
        ->where('obra_id', $obra->id)
        ->where('activo', true)
        ->where(function ($query) {
            $query->whereNull('fecha_baja')
                ->orWhereDate('fecha_baja', '>=', now()->toDateString());
        })
        ->pluck('empleado_id')
        ->filter()
        ->unique()
        ->values();

    $asignacionesVehiculoActivas = VehiculoEmpleado::query()
        ->with(['vehiculo', 'empleado'])
        ->whereIn('empleado_id', $empleadosActivosObraIds)
        ->whereNull('fecha_fin')
        ->orderByDesc('fecha_asignacion')
        ->orderByDesc('id')
        ->get();

    $vehiculoKmLogs = VehiculoEmpleadoKmLog::query()
        ->with(['asignacion.vehiculo', 'asignacion.empleado'])
        ->where('obra_id', $obra->id)
        ->orderByDesc('fecha')
        ->orderByDesc('id')
        ->get()
        ->map(function ($log) {
            $log->foto_url = $log->foto ? Storage::disk('public')->url($log->foto) : null;
            $log->foto_ticket_gasolina_url = $log->foto_ticket_gasolina
                ? Storage::disk('public')->url($log->foto_ticket_gasolina)
                : null;

            return $log;
        });

    $vehiculoIds = $asignacionesVehiculoActivas->pluck('vehiculo_id')
        ->merge($vehiculoKmLogs->map(fn ($log) => $log->asignacion?->vehiculo_id))
        ->filter()
        ->unique()
        ->values();

    $maxKmPorVehiculo = $vehiculoIds->isEmpty()
        ? collect()
        : VehiculoEmpleadoKmLog::query()
            ->with('asignacion:id,vehiculo_id')
            ->whereHas('asignacion', fn ($query) => $query->whereIn('vehiculo_id', $vehiculoIds))
            ->get(['vehiculo_empleado_id', 'km'])
            ->filter(fn ($log) => $log->asignacion?->vehiculo_id !== null)
            ->groupBy(fn ($log) => $log->asignacion->vehiculo_id)
            ->map(fn ($logs) => $logs->max('km'));

    $vehiculoKmLogs
        ->groupBy(fn ($log) => $log->vehiculo_empleado_id)
        ->each(function ($logs) {
            $logsOrdenados = $logs->sortBy('fecha')->values();
            $kmAnterior = null;

            foreach ($logsOrdenados as $log) {
                if ($kmAnterior === null) {
                    $kmAnterior = $log->asignacion?->km_inicial !== null
                        ? (int) $log->asignacion->km_inicial
                        : null;
                }

                $log->km_anterior = $kmAnterior;
                $log->km_recorridos = $kmAnterior !== null
                    ? max(0, (int) $log->km - $kmAnterior)
                    : null;
                $kmAnterior = (int) $log->km;
            }
        });

    $asignacionesPorVehiculo = $asignacionesVehiculoActivas
        ->concat($vehiculoKmLogs->map(fn ($log) => $log->asignacion))
        ->filter()
        ->groupBy('vehiculo_id')
        ->map(function ($asignaciones) {
            return $asignaciones
                ->sortByDesc(fn ($asignacion) => $asignacion->fecha_asignacion?->timestamp ?? 0)
                ->sortByDesc(fn ($asignacion) => $asignacion->fecha_fin === null ? 1 : 0)
                ->first();
        });

    $vehiculosObra = $asignacionesPorVehiculo->values();
    $logsPorVehiculo = $vehiculoKmLogs->groupBy(fn ($log) => $log->asignacion?->vehiculo_id);

    $vehiculoKmResumen = $vehiculosObra
        ->map(function ($asignacion) use ($logsPorVehiculo) {
            $logsOrdenados = ($logsPorVehiculo->get($asignacion->vehiculo_id) ?? collect())
                ->sortBy('fecha')
                ->values();
            $primerLog = $logsOrdenados->first();
            $ultimoLog = $logsOrdenados->last();
            $kmInicio = $primerLog ? (int) $primerLog->km : ($asignacion->km_inicial !== null ? (int) $asignacion->km_inicial : null);
            $kmMaximo = $logsOrdenados->max(fn ($log) => (int) $log->km);
            $kmActual = $logsOrdenados->isNotEmpty()
                ? max((int) $kmMaximo, (int) ($asignacion->km_final ?? 0))
                : ($asignacion->km_final !== null ? (int) $asignacion->km_final : $kmInicio);
            $montoGasolina = $logsOrdenados->sum(fn ($log) => (float) ($log->monto_gasolina ?? 0));

            return (object) [
                'asignacion' => $asignacion,
                'lecturas' => $logsOrdenados->count(),
                'km_inicio' => $kmInicio,
                'km_actual' => $kmActual,
                'km_avanzados' => ($kmInicio !== null && $kmActual !== null) ? max(0, $kmActual - $kmInicio) : null,
                'monto_gasolina' => $montoGasolina,
                'ultima_fecha' => $ultimoLog?->fecha,
            ];
        })
        ->values();
}
    $comisiones =collect();
    $comisionesAgrupadas = collect();
    $fechasDisponibles =collect();
    $selectedFecha = null;
    $inicioSemanaComisiones = null;
    $finSemanaComisiones = null;

    if ($tab === 'comisiones') {

    $filtrosComisiones = $request->validate(['semana_comisiones' => ['nullable', 'date_format:Y-m-d']]);
    $inicioSemanaComisiones = Carbon::parse($filtrosComisiones['semana_comisiones'] ?? today()->toDateString())->startOfWeek(Carbon::MONDAY);
    $finSemanaComisiones = $inicioSemanaComisiones->copy()->addDays(6);

    // 3) Query base de comisiones de la obra
    $query = Comision::where('obra_id', $obra->id)
        ->with([
            'pila',
            // para poder mostrar la máquina sin N+1
            'detalles.asignacionMaquina.maquina',
            'personales',
        ])
        ->withCount('etapas')
        // suma de cantidad de TODAS las filas de detalle de esta comision
        ->withSum('detalles as total_pilas', 'cantidad')
        ->orderByDesc('fecha')
        ->orderByDesc('id');

    $query->whereDate('fecha', '>=', $inicioSemanaComisiones->toDateString())
        ->whereDate('fecha', '<=', $finSemanaComisiones->toDateString());

    // 5) Obtenemos el historico (sin paginar porque estás dentro de la misma vista)
    $comisiones = $query->get();
    $comisionesAgrupadas = $comisiones
    ->groupBy(function ($comision) {
        return $comision->fecha?->format('Y-m-d');
    })
    ->map(function ($items, $fecha) {
        $detalles = $items->flatMap(fn ($comision) => $comision->detalles ?? collect());
        $tiposPila = $items
            ->flatMap(function ($comision) {
                $desdePila = collect([$comision->pila?->tipo])->filter();
                $desdeDetalles = ($comision->detalles ?? collect())
                    ->pluck('diametro')
                    ->filter();

                return $desdePila->merge($desdeDetalles);
            })
            ->map(fn ($tipo) => trim((string) $tipo))
            ->filter()
            ->unique()
            ->values();

        return (object) [
            'fecha' => \Carbon\Carbon::parse($fecha),
            'total_pilas' => $items->sum('total_pilas'),
            'tipos_pila' => $tiposPila,
            'metros_perforados' => $detalles->sum('metros_sujetos_comision'),
            'importe_comisiones' => $items->sum(fn ($comision) => ($comision->personales ?? collect())->sum('importe_comision')),
            'importe_disponible' => $items->every(fn ($comision) => $comision->etapas_count === 0),
            'comisiones' => $items,
        ];
    })
    ->values();
}
  $tab = $request->query('tab', 'general');

  if ($tab === 'bentonita' && ! (bool) $obra->usa_bentonita) {
      return redirect()->route('obras.edit', ['obra' => $obra->id, 'tab' => 'general'])
          ->with('info', 'Activa Usa bentonita para consultar este tab.');
  }
  
  $bentonitaRegistros = collect();
  $avanceObra = [
        'profundidad' => 0.0,
        'profundidad_programada' => 0.0,
        'kg_acero'    => 0.0,
        'bentonita'   => 0.0,
        'concreto'    => 0.0,
        'pilas'       => [
            'programadas' => 0,
            'ejecutadas'  => 0,
            'detalle'     => collect(),
        ],
    ];

     if (in_array($tab, ['general', 'bentonita'], true)) {
        // Hacemos una sola consulta con SUMs agregados
        $totales = ComisionDetalle::selectRaw('
                COALESCE(SUM(COALESCE(cantidad, 1) * COALESCE(profundidad, 0)), 0) as total_profundidad,
                COALESCE(SUM(kg_acero), 0)       as total_kg_acero,
                COALESCE(SUM(vol_bentonita), 0)  as total_vol_bentonita,
                COALESCE(SUM(vol_concreto), 0)   as total_vol_concreto
            ')
            // Solo detalles de comisiones de ESTA obra
            ->whereHas('comision', function ($q) use ($obra) {
                $q->where('obra_id', $obra->id);
            })
            ->first();

        $avanceObra['profundidad'] = (float) $totales->total_profundidad;
        $avanceObra['profundidad_programada'] = (float) $obra->pilas()
            ->where('activo', true)
            ->selectRaw('COALESCE(SUM(COALESCE(cantidad_programada, 0) * COALESCE(profundidad_proyecto, 0)), 0) as total_profundidad_programada')
            ->value('total_profundidad_programada');
        $avanceObra['kg_acero']    = (float) $totales->total_kg_acero;
        $avanceObra['bentonita']   = (float) $totales->total_vol_bentonita;
        $avanceObra['concreto']    = (float) $totales->total_vol_concreto;

        $pilasAvance = $obra->pilas()
            ->withSum('detallesComision as cantidad_ejecutada', 'cantidad')
            ->where('activo', true)
            ->get()
            ->groupBy(fn ($pila) => $pila->tipo ?: 'Sin tipo')
            ->map(function ($items, $tipo) {
                $programadas = (int) $items->sum('cantidad_programada');
                $ejecutadas = (float) $items->sum(fn ($pila) => $pila->cantidad_ejecutada ?? 0);

                return [
                    'tipo' => $tipo,
                    'programadas' => $programadas,
                    'ejecutadas' => $ejecutadas,
                    'faltan' => max($programadas - $ejecutadas, 0),
                ];
            })
            ->values();

        $avanceObra['pilas'] = [
            'programadas' => (int) $pilasAvance->sum('programadas'),
            'ejecutadas'  => (float) $pilasAvance->sum('ejecutadas'),
            'detalle'     => $pilasAvance,
        ];

        if ($tab === 'bentonita') {
            $bentonitaRegistros = ComisionDetalle::query()
                ->with(['comision.residente', 'comision.pila'])
                ->whereHas('comision', function ($q) use ($obra) {
                    $q->where('obra_id', $obra->id);
                })
                ->where('vol_bentonita', '>', 0)
                ->orderByDesc('id')
                ->get();
        }
    }
        // Facturas de la obra (para el tab de facturacion)
        $facturas = $obra->facturas()
            ->orderByDesc('fecha_factura')
            ->orderByDesc('id')
            ->get();
        $totalFacturado = (float) $obra->facturas()
            ->where('estado', '!=', 'cancelada')
            ->sum('monto');
        $totalPagado = (float) $obra->facturas()
            ->where('estado', 'pagada')
            ->sum('monto');
        $totalPendiente = max(0, $totalFacturado - $totalPagado);

        $facturasSatObra = collect();
        $facturasDisponiblesRelacionar = collect();
        $cuentasBanco = collect();
        $metodosPago = collect();
        $facturaBorradores = collect();
        $facturaBorradoresHistoricos = collect();
        $satConceptos = collect();
        $usosCfdi = [];
        $metodosPagoCfdi = [];
        $formasPagoCfdi = [];
        $regimenesFiscales = [];

        if ($tab === 'facturacion') {
            $rfcCliente = $this->normalizeRfc($obra->cliente?->rfc);
            $clienteId = $obra->cliente_id;

            $facturasSatObra = $this->facturasSatObra($obra);
            $facturasDisponiblesRelacionar = $this->facturasDisponiblesParaObra($rfcCliente, $clienteId);
            $cuentasBanco = CuentaBancoEmpresa::where('activa', true)
                ->orderByDesc('principal')
                ->orderBy('banco')
                ->orderBy('nombre')
                ->get();
            $metodosPago = MetodoPagoEmpresa::where('activo', true)
                ->orderBy('nombre')
                ->get();
            $facturaBorradoresTodos = $obra->facturaBorradores()
                ->with(['conceptoSat', 'creador', 'autorizador'])
                ->latest()
                ->get();

            $facturaBorradores = $facturaBorradoresTodos
                ->where('estatus', ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION)
                ->values();

            $facturaBorradoresHistoricos = $facturaBorradoresTodos
                ->reject(fn (ObraFacturaBorrador $borrador) => $borrador->estatus === ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION)
                ->values();
            $satConceptos = SatConcepto::where('activo', true)
                ->orderBy('descripcion')
                ->get();
            $usosCfdi = config('sat_catalogs.usos_cfdi', []);
            $metodosPagoCfdi = config('sat_catalogs.metodos_pago', []);
            $formasPagoCfdi = config('sat_catalogs.formas_pago', []);
            $regimenesFiscales = config('sat_catalogs.regimenes_fiscales', []);

            $totalFacturadoSat = (float) $facturasSatObra
                ->where('estado', '!=', 'cancelada')
                ->sum('total');
            $totalPagadoSat = (float) $facturasSatObra
                ->where('afecta_saldo_obra', true)
                ->sum('pagado');

            if ($facturasSatObra->isNotEmpty()) {
                $totalFacturado = $totalFacturadoSat;
                $totalPagado = $totalPagadoSat;
                $totalPendiente = max(0, $totalFacturadoSat - $totalPagadoSat);
            }
        }

        $ordenesCompraObra = in_array($tab, ['facturacion', 'ordenes-compra'], true)
            ? OrdenCompra::with(['proveedor', 'areaCatalogo', 'centroCosto', 'pagoProveedorActivo'])
                ->withCount('detalles')
                ->where('obra_id', $obra->id)
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->get()
            : collect();
        $avisosRecepcionObra = $tab === 'ordenes-compra' && Schema::hasTable('obra_recepcion_avisos')
            ? \App\Models\ObraRecepcionAviso::with('registradoPor')->whereIn('orden_compra_id', $ordenesCompraObra->modelKeys())->orderByDesc('id')->get()->groupBy('orden_compra_id')
            : collect();

        $materialDirectoObra = $tab === 'ordenes-compra' && auth()->user()?->can(\App\Models\CompraRecepcionDirecta::PERMISO_VER)
            ? app(\App\Services\Compras\CompraRecepcionDirectaObraService::class)->resumen((int) $obra->id)
            : ['partidas' => collect(), 'total_mxn' => 0];

        $materialesObra = $tab === 'materiales-obra'
            ? app(\App\Services\Obras\MaterialDevolucionSaldoService::class)->porObra((int) $obra->id)
            : null;
        $herramientasObra = $tab === 'herramienta' && Schema::hasTable('giralda_bote_asignaciones')
            ? \App\Models\GiraldaBoteAsignacion::query()
                ->whereNull('cierre_at')
                ->whereHas('asignacionMaquina', fn ($query) => $query->where('obra_id', $obra->id))
                ->with(['bote.herramienta', 'asignacionMaquina.maquina'])
                ->withExists(['asignacionMaquina as maquina_en_obra' => fn ($query) => $query->activas()])
                ->latest('id')->get()
            : collect();
        $solicitudesDevolucion = $tab === 'materiales-obra'
            ? \App\Models\ObraDevolucion::where('obra_id', $obra->id)->with(['detalles.recepcionDirectaDetalle.recepcion', 'detalles.movimientoOrigen.documento', 'detalles.salidaHuentitanDetalle.salida', 'recepciones.detalles', 'recepciones.almacen'])->orderByDesc('id')->get()
            : collect();
        if ($tab === 'materiales-obra') app(\App\Services\Obras\ObraDevolucionDiferenciasConsultaService::class)->anexar($solicitudesDevolucion);

        $recepcionesPorOrden = $tab === 'ordenes-compra' && auth()->user()?->can(\App\Models\CompraRecepcionDirecta::PERMISO_VER)
            ? app(\App\Services\Compras\CompraRecepcionDirectaConsultaService::class)->todasPorObra((int) $obra->id)
            : collect();

        $documentosPorOrden = collect();
        $entradasHuentitanPorOrden = collect();
        $salidasHuentitanPorOrden = collect();
        if ($tab === 'ordenes-compra' && $ordenesCompraObra->isNotEmpty()) {
            $ordenIds = $ordenesCompraObra->modelKeys();
            $documentos = \App\Models\InventarioDocumento::query()->with('detalles')
                ->whereNull('compra_recepcion_directa_id')->whereIn('tipo', ['entrada', 'salida'])
                ->where(function ($q) use ($ordenIds) {
                    $q->whereIn('orden_compra_id', $ordenIds)->orWhereHas('detalles', fn ($d) => $d->whereIn('orden_compra_id', $ordenIds));
                })->where(fn ($q) => $q->where('tipo', 'entrada')->orWhere('obra_id', $obra->id))
                ->orderByDesc('id')->get();
            foreach ($documentos as $documento) {
                $ids = $documento->detalles->pluck('orden_compra_id')->push($documento->orden_compra_id)->filter()
                    ->map(fn ($id) => (int) $id)->unique()->intersect($ordenIds);
                foreach ($ids as $id) $documentosPorOrden->put($id, ($documentosPorOrden->get($id) ?? collect())->push($documento));
            }
            if (auth()->user()?->can('huentitan.entradas.view')) {
                $entradasHuentitanPorOrden = \App\Models\HuentitanEntrada::whereIn('orden_compra_id', $ordenIds)->orderByDesc('id')->get()->groupBy('orden_compra_id');
            }
            if (auth()->user()?->can('huentitan.salidas.view')) {
                $ordenesCompraObra->load('detalles.huentitanSalidaDetalle.salida');
                foreach ($ordenesCompraObra as $orden) {
                    $salidasHuentitanPorOrden->put($orden->id, $orden->detalles
                        ->map(fn ($detalle) => $detalle->huentitanSalidaDetalle?->salida)
                        ->filter(fn ($salida) => $salida && (int) $salida->obra_id === (int) $obra->id)
                        ->unique('id')->values());
                }
            }
        }

// Totales de facturacion (para resumen y barras)
// $totalFacturado = (float) $obra->facturas()->sum('monto');                         // todas las facturas emitidas
// $totalPagado    = (float) $obra->facturas()->whereNotNull('fecha_pago')->sum('monto'); // solo las pagadas
// $totalPendiente = max(0, $totalFacturado - $totalPagado);
$actividades = CatalogoActividadComision::where('activa', 1)
    ->orderBy('orden')
    ->get();

// Avance cobrado que usamos en el tab "Informacion general"
$avanceCobrado = 0;
if ($tab === 'general') {
    // reutilizamos el total pagado
    $avanceCobrado = $totalPagado;
}

return view('obras.edit', [
    'obra'                        => $obra,
    'pendientesTabs'              => app(\App\Services\Obras\PendientesObraService::class)->paraUsuario($obra->id, $request->user()),
    'reposicionesGastos'          => $reposicionesGastos,
    'reposicionesStats'           => $reposicionesStats,
    'reposicionesMontos'          => $reposicionesMontos,
    'gastadoReposicionPorPartida' => $gastadoReposicionPorPartida,
    'cajaChicaGastos'             => $cajaChicaGastos,
    'cajaChicaStats'              => $cajaChicaStats,
      'requisicionesObra'           => $requisicionesObra,
      'requisicionesStats'          => $requisicionesStats,
    
    'clientes'                    => $clientes,
    'responsables'                => $responsables,
    'tiposObraDisponibles'        => $tiposObraDisponibles,
    'tab'                         => $tab,
    'asignaciones'                => $asignaciones,
    'asignacionesActivas'         => $asignacionesActivas,
    'asignacionesHistoricas'      => $asignacionesHistoricas,
    'sueldoObraResumen'          => $sueldoObraResumen,
    'empleadosAsignables'         => $empleadosAsignables,
    'empleadosViaticosObra'       => $empleadosViaticosObra,
    'tarifaViaticoActual'         => $tarifaViaticoActual,
    'actividades'                 => $actividades,

    'maquinasAsignadasActivas'    => $maquinasAsignadasActivas,
    'maquinasAsignadasHistoricas' => $maquinasAsignadasHistoricas,
    'maquinasDisponibles'         => $maquinasDisponibles,
    'registrosHorasMaquina'       => $registrosHorasMaquina,
    'vehiculosObra'               => $vehiculosObra,
    'asignacionesVehiculoActivas' => $asignacionesVehiculoActivas,
    'vehiculoKmLogs'              => $vehiculoKmLogs,
    'maxKmPorVehiculo'            => $maxKmPorVehiculo,
    'vehiculoKmResumen'           => $vehiculoKmResumen,
    

    
    'pilasAsignadasActivas'       => $pilasAsignadasActivas,
    'pilasAsignadasHistoricas'    => $pilasAsignadasHistoricas,
    'pilasCatalogo'               => $pilasCatalogo,
    'puedeCargarPerforacionesPresupuesto' => $puedeCargarPerforacionesPresupuesto,

    'comisiones'                  => $comisiones,
    'comisionesAgrupadas'         => $comisionesAgrupadas,
    'fechasDisponibles'           => $fechasDisponibles,
    'selectedFecha'               => $selectedFecha,
    'inicioSemanaComisiones'      => $inicioSemanaComisiones,
    'finSemanaComisiones'         => $finSemanaComisiones,

    'statuses'                    => $statuses,
    'currentStatus'               => $currentStatus,

    'avanceObra'                  => $avanceObra,
    'bentonitaRegistros'          => $bentonitaRegistros,

    'facturas'                    => $facturas,
    'facturasSatObra'             => $facturasSatObra,
    'facturasDisponiblesRelacionar' => $facturasDisponiblesRelacionar,
    'cuentasBanco'                => $cuentasBanco,
    'metodosPago'                 => $metodosPago,
    'facturaBorradores'           => $facturaBorradores,
    'facturaBorradoresHistoricos' => $facturaBorradoresHistoricos,
    'ordenesCompraObra'           => $ordenesCompraObra,
    'avisosRecepcionObra'         => $avisosRecepcionObra,
    'materialDirectoObra'         => $materialDirectoObra,
    'materialesObra'              => $materialesObra,
    'herramientasObra'           => $herramientasObra,
    'solicitudesDevolucion'       => $solicitudesDevolucion,
    'recepcionesPorOrden'         => $recepcionesPorOrden,
    'documentosPorOrden'          => $documentosPorOrden,
    'entradasHuentitanPorOrden'   => $entradasHuentitanPorOrden,
    'salidasHuentitanPorOrden'    => $salidasHuentitanPorOrden,
    'satConceptos'                => $satConceptos,
    'usosCfdi'                    => $usosCfdi,
    'metodosPagoCfdi'             => $metodosPagoCfdi,
    'formasPagoCfdi'              => $formasPagoCfdi,
    'regimenesFiscales'           => $regimenesFiscales,

    // NUEVO: totales para el resumen de facturacion
    'totalFacturado'              => $totalFacturado,
    'totalPagado'                 => $totalPagado,
    'totalPendiente'              => $totalPendiente,

    // NUEVO: lo usamos en la barra de avance de cobro en Informacion general
    'avanceCobrado'                => $avanceCobrado,
    'roles'                        =>$roles,
    'asistencias'                  =>$asistencias,
    'asist_desde'                  => $desde,
    'asist_hasta'                  => $hasta,
    'weekDays' => $weekDays,
    'asistenciasSemana' => $asistenciasSemana,
    'asistenciaSemanalReporte' => $asistenciaSemanalReporte,
    'asistenciaSemanalEstatus' => $asistenciaSemanalEstatus,
    'daysCount' => $daysCount,
    'presupuestosDisponibles'     => $presupuestosDisponibles,


    'gastosBase' => $gastosBase,
    'planeacion' => $planeacion,
    'semanas'    => $semanas,
    'gastosOC'                    => $gastosOC,
    'gastosPorPartida' => $gastosPorPartida,
    'conceptosSueldo' => $conceptosSueldo,
    'sueldosPorConcepto' => $sueldosPorConcepto,

    'cfdisDisponibles' => $cfdisDisponibles,

    'solicitudesGastos' => $solicitudesGastos,
    'solicitudesStats' => $solicitudesStats,
    'solicitudesMontos' => $solicitudesMontos,
    'montosSolicitadosMap' => $montosSolicitadosMap,

    ]);
}


public function reporteAsistencias(Request $request, Obra $obra)
{
    $this->abortarSiObraFueraDeArea($obra);

    $desde = $request->query('asist_desde');
    $hasta = $request->query('asist_hasta');

    if (!$desde && !$hasta) {
        $start = Carbon::now('America/Mexico_City')->startOfWeek(Carbon::MONDAY);
        $end = Carbon::now('America/Mexico_City')->endOfWeek(Carbon::SUNDAY);
        $desde = $start->toDateString();
        $hasta = $end->toDateString();
    }

    $request->validate([
        'asist_desde' => ['nullable', 'date'],
        'asist_hasta' => ['nullable', 'date', 'after_or_equal:asist_desde'],
    ]);

    $desde = $desde ?: $hasta;
    $hasta = $hasta ?: $desde;

    $start = Carbon::parse($desde, 'America/Mexico_City')->startOfDay();
    $end = Carbon::parse($hasta, 'America/Mexico_City')->startOfDay();
    $daysCount = $start->diffInDays($end) + 1;

    if ($daysCount !== 7) {
        return redirect()
            ->route('obras.edit', [
                'obra' => $obra->id,
                'tab' => 'asistencias',
                'asist_desde' => $desde,
                'asist_hasta' => $hasta,
            ])
            ->withErrors(['asist_desde' => 'El reporte de asistencia se genera con un rango semanal de 7 dias.']);
    }

    $obra->load(['cliente', 'responsable']);

    $weekDays = collect();
    for ($i = 0; $i < 7; $i++) {
        $day = $start->copy()->addDays($i);
        $weekDays->push([
            'date' => $day->toDateString(),
            'day' => $day->format('d'),
            'dow' => mb_strtoupper($day->isoFormat('dd')),
        ]);
    }

    $raw = ObraAsistencia::query()
        ->where('obra_id', $obra->id)
        ->whereBetween('checked_date', [$desde, $hasta])
        ->with('empleado')
        ->orderBy('checked_date')
        ->orderBy('checked_at')
        ->get();

    $index = $raw->groupBy(function ($row) {
        $empleadoId = $row->empleado?->id_Empleado ?? $row->empleado_id;

        return $empleadoId . '|' . Carbon::parse($row->checked_date)->toDateString();
    });

    $empleados = $raw
        ->map(fn ($row) => $row->empleado)
        ->filter()
        ->unique(fn ($empleado) => $empleado->id_Empleado)
        ->sortBy(fn ($empleado) => trim(($empleado->Apellidos ?? '') . ' ' . ($empleado->Nombre ?? '')))
        ->values();

    $rows = $empleados->map(function ($empleado) use ($weekDays, $index) {
        $dias = [];
        $totalDias = 0;

        foreach ($weekDays as $day) {
            $items = $index->get($empleado->id_Empleado . '|' . $day['date'], collect());
            $entrada = $items->firstWhere('tipo', 'entrada');
            $salida = $items->firstWhere('tipo', 'salida');
            $presente = (bool) ($entrada || $salida);

            if ($presente) {
                $totalDias++;
            }

            $dias[$day['date']] = [
                'presente' => $presente,
                'entrada' => $entrada?->checked_at?->timezone('America/Mexico_City')->format('H:i'),
                'salida' => $salida?->checked_at?->timezone('America/Mexico_City')->format('H:i'),
            ];
        }

        $sueldoSemanal = (float) ($empleado->Sueldo ?: $empleado->Sueldo_real ?: 0);
        $sueldoDiario = $sueldoSemanal > 0 ? round($sueldoSemanal / 7, 2) : 0;
        $descuentoInfonavit = (float) ($empleado->infonavit ?? 0);
        $sueldoPeriodo = round($sueldoDiario * $totalDias, 2);

        return (object) [
            'empleado' => $empleado,
            'dias' => $dias,
            'total_dias' => $totalDias,
            'sueldo_semanal' => $sueldoSemanal,
            'sueldo_diario' => $sueldoDiario,
            'sueldo_periodo' => $sueldoPeriodo,
            'descuento_infonavit' => $descuentoInfonavit,
            'total_pagar' => max(0, $sueldoPeriodo - $descuentoInfonavit),
        ];
    });

    return view('obras.asistencias.reporte', [
        'obra' => $obra,
        'weekDays' => $weekDays,
        'rows' => $rows,
        'desde' => $start,
        'hasta' => $end,
        'generadoPor' => auth()->user()?->name ?? '',
    ]);
}


public function guardarAsistenciaManual(Request $request, Obra $obra)
    {
        $this->abortarSiObraFueraDeArea($obra);

        $data = $request->validate([
            'empleado_id' => ['required', 'integer'],
            'fecha' => ['required', 'date'],
            'entrada_hora' => ['nullable', 'date_format:H:i'],
            'salida_hora' => ['nullable', 'date_format:H:i'],
            'comio' => ['sometimes', 'boolean'],
            'solo_comida' => ['sometimes', 'boolean'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        $empleadoId = (int) $data['empleado_id'];
        $fecha = Carbon::parse($data['fecha'], 'America/Mexico_City')->startOfDay();
        $semanaDesde = $request->input('semana_desde') ?: $request->query('asist_desde');
        $semanaHasta = $request->input('semana_hasta') ?: $request->query('asist_hasta');

        if ($semanaDesde && $semanaHasta) {
            $inicioSemana = Carbon::parse($semanaDesde, 'America/Mexico_City')->startOfDay();
            $finSemana = Carbon::parse($semanaHasta, 'America/Mexico_City')->startOfDay();
        } else {
            $hoy = Carbon::now('America/Mexico_City')->startOfDay();
            $inicioSemana = $hoy->copy()->startOfWeek(Carbon::MONDAY);
            $finSemana = $hoy->copy()->endOfWeek(Carbon::SUNDAY);
        }

        $esAsignado = $obra->empleadosAsignados()
            ->where('empleado_id', $empleadoId)
            ->where('activo', true)
            ->exists();

        if (! $esAsignado) {
            throw ValidationException::withMessages([
                'empleado_id' => 'El empleado no está asignado activo a esta obra.',
            ]);
        }

        if ($fecha->isFuture()) {
            throw ValidationException::withMessages([
                'fecha' => 'No se permite capturar una fecha futura.',
            ]);
        }

        if ($fecha->lt($inicioSemana) || $fecha->gt($finSemana)) {
            throw ValidationException::withMessages([
                'fecha' => 'La fecha debe estar dentro de la semana actual.',
            ]);
        }

        $entradaHora = $data['entrada_hora'] ?? null;
        $salidaHora = $data['salida_hora'] ?? null;

        $soloComida = $request->boolean('solo_comida');
        if ($soloComida && (! array_key_exists('comio', $data) || ! ObraAsistencia::query()->where('obra_id', $obra->id)->where('empleado_id', $empleadoId)->whereDate('checked_date', $fecha->toDateString())->whereNull('deleted_at')->exists())) {
            throw ValidationException::withMessages(['comio' => 'Se necesita una asistencia registrada para actualizar la comida.']);
        }
        if ($soloComida && ($entradaHora || $salidaHora)) {
            throw ValidationException::withMessages(['comio' => 'La corrección de comida no modifica los horarios.']);
        }
        if (! $soloComida && ! $entradaHora && ! $salidaHora) {
            throw ValidationException::withMessages([
                'entrada_hora' => 'Debe registrar al menos una hora de entrada o salida.',
            ]);
        }

        if ($entradaHora && $salidaHora) {
            $entradaDt = Carbon::parse($fecha->toDateString() . ' ' . $entradaHora, 'America/Mexico_City');
            $salidaDt = Carbon::parse($fecha->toDateString() . ' ' . $salidaHora, 'America/Mexico_City');

            if ($salidaDt->lt($entradaDt)) {
                throw ValidationException::withMessages([
                    'salida_hora' => 'La salida no puede ser menor que la entrada.',
                ]);
            }
        }

        $meta = [
            'origen' => 'web_manual',
            'motivo' => $data['motivo'],
            'capturado_desde' => 'laravel',
            'capturado_por_user_id' => $request->user()?->id,
        ];

        DB::transaction(function () use ($obra, $empleadoId, $fecha, $entradaHora, $salidaHora, $meta, $request, $data) {
            $baseWhere = [
                'obra_id' => $obra->id,
                'empleado_id' => $empleadoId,
                'checked_date' => $fecha->toDateString(),
            ];

            if ($entradaHora) {
                ObraAsistencia::query()->updateOrCreate(
                    array_merge($baseWhere, ['tipo' => 'entrada']),
                    [
                        'registrado_por_user_id' => $request->user()?->id,
                        'checked_at' => Carbon::parse($fecha->toDateString() . ' ' . $entradaHora, 'America/Mexico_City')->toDateTimeString(),
                        'photo_path' => null,
                        'lat' => null,
                        'lng' => null,
                        'ubicacion_texto' => null,
                        'meta' => $meta,
                    ]
                );
            }

            if ($salidaHora) {
                ObraAsistencia::query()->updateOrCreate(
                    array_merge($baseWhere, ['tipo' => 'salida']),
                    [
                        'registrado_por_user_id' => $request->user()?->id,
                        'checked_at' => Carbon::parse($fecha->toDateString() . ' ' . $salidaHora, 'America/Mexico_City')->toDateTimeString(),
                        'photo_path' => null,
                        'lat' => null,
                        'lng' => null,
                        'ubicacion_texto' => null,
                        'meta' => $meta,
                    ]
                );
            }
            if (array_key_exists('comio', $data)) {
                $registros = ObraAsistencia::query()->where($baseWhere)->whereNull('deleted_at')->get();
                foreach ($registros as $registro) {
                    $metadatos = $registro->meta ?? [];
                    $metadatos['comio'] = (bool) $data['comio'];
                    $metadatos['comida_actualizada_por_user_id'] = $request->user()?->id;
                    $metadatos['comida_motivo'] = $data['motivo'];
                    $registro->meta = $metadatos;
                    $registro->save();
                }
            }
        });

        return redirect()->route('obras.edit', [
            'obra' => $obra->id,
            'tab' => 'asistencias',
            'asist_desde' => $inicioSemana->toDateString(),
            'asist_hasta' => $finSemana->toDateString(),
        ])->with('success', 'Asistencia manual guardada correctamente.');
    }

    public function guardarAsistenciaSemanal(Request $request, Obra $obra)
{
    $this->abortarSiObraFueraDeArea($obra);

    $data = $request->validate([
        'semana_inicio' => ['required', 'date'],
        'semana_fin' => ['required', 'date', 'after_or_equal:semana_inicio'],
        'asistencia' => ['nullable', 'array'],
        'accion' => ['nullable', 'string', 'in:guardar,generar'],
    ]);

    $start = Carbon::parse($data['semana_inicio'], 'America/Mexico_City')->startOfDay();
    $end = Carbon::parse($data['semana_fin'], 'America/Mexico_City')->startOfDay();

    if (($start->diffInDays($end) + 1) !== 7) {
        return back()->withErrors(['semana_inicio' => 'La lista semanal debe cubrir exactamente 7 dias.']);
    }

    $weekDays = collect(range(0, 6))->map(fn ($i) => $start->copy()->addDays($i)->toDateString());

    $asignaciones = $obra->empleadosAsignados()
        ->with('empleado')
        ->where('activo', true)
        ->get();

    $raw = ObraAsistencia::query()
        ->where('obra_id', $obra->id)
        ->whereBetween('checked_date', [$start->toDateString(), $end->toDateString()])
        ->get()
        ->groupBy(fn ($r) => ($r->empleado_id) . '|' . Carbon::parse($r->checked_date)->toDateString());

    $accion = $data['accion'] ?? 'guardar';
    $reporteExistente = ObraAsistenciaSemanalReporte::query()->with('detalles')
        ->where('obra_id', $obra->id)->whereDate('semana_inicio', $start->toDateString())->first();
    $detallesExistentes = $reporteExistente?->detalles?->keyBy(fn ($detalle) => $detalle->empleado_id.'|'.$detalle->fecha->toDateString()) ?? collect();
    foreach (($data['asistencia'] ?? []) as $empleadoId => $dias) {
        foreach ($dias as $fecha => $cellInput) {
            $estado = $cellInput['estado_admin'] ?? 'planeado';
            $detalle = $detallesExistentes->get($empleadoId.'|'.$fecha);
            if (! in_array($estado, ['planeado', 'falta_reportada'], true) && $estado !== $detalle?->estado_admin) {
                throw ValidationException::withMessages(['asistencia' => 'Estado de asistencia no válido.']);
            }
            if ($detalle?->ajuste_nomina_id && $estado !== $detalle->estado_admin) {
                throw ValidationException::withMessages(['asistencia' => 'Una falta aplicada a nómina no puede modificarse desde la lista.']);
            }
            if ($estado === 'falta_reportada' && $estado !== $detalle?->estado_admin) {
                $generado = $reporteExistente?->generado_at;
                $hayEvidencia = $raw->get($empleadoId.'|'.$fecha, collect())->isNotEmpty();
                if (! $detalle?->planeado_asistir || ! $generado || Carbon::parse($fecha)->startOfDay()->lte($generado->copy()->startOfDay()) || Carbon::parse($fecha)->startOfDay()->gte(Carbon::now('America/Mexico_City')->startOfDay()) || $hayEvidencia) {
                    throw ValidationException::withMessages(['asistencia' => 'Solo se puede confirmar una falta pasada, pagada de buena fe y sin asistencia registrada.']);
                }
            }
        }
    }

    $reporte = DB::transaction(function () use ($obra, $request, $data, $start, $end, $weekDays, $asignaciones, $raw, $accion, $reporteExistente) {
        $reporte = ObraAsistenciaSemanalReporte::query()->updateOrCreate(
            [
                'obra_id' => $obra->id,
                'semana_inicio' => $start->toDateString(),
            ],
            [
                'semana_fin' => $end->toDateString(),
                'generado_por_user_id' => $request->user()?->id,
                'estatus' => $reporteExistente && $reporteExistente->estatus !== ObraAsistenciaSemanalReporte::ESTATUS_BORRADOR
                    ? $reporteExistente->estatus
                    : ($accion === 'generar' ? ObraAsistenciaSemanalReporte::ESTATUS_GENERADO : ObraAsistenciaSemanalReporte::ESTATUS_BORRADOR),
                'generado_at' => $reporteExistente?->generado_at ?? ($accion === 'generar' ? now() : null),
            ]
        );

        $input = $data['asistencia'] ?? [];

        foreach ($asignaciones as $asignacion) {
            $empleadoId = (int) $asignacion->empleado_id;

            foreach ($weekDays as $fecha) {
                $cellInput = $input[$empleadoId][$fecha] ?? [];
                $items = $raw->get($empleadoId . '|' . $fecha, collect());
                $entrada = $items->firstWhere('tipo', 'entrada');
                $salida = $items->firstWhere('tipo', 'salida');
                $excepcionTipo = $cellInput['excepcion_tipo'] ?? null;
                $planeado = !empty($cellInput['planeado']);

                $estadoCampo = $this->resolverEstadoCampoSemanal($planeado, $entrada, $salida, $excepcionTipo);

                ObraAsistenciaSemanalDetalle::query()->updateOrCreate(
                    [
                        'reporte_id' => $reporte->id,
                        'empleado_id' => $empleadoId,
                        'fecha' => $fecha,
                    ],
                    [
                        'planeado_asistir' => $planeado,
                        'estado_admin' => $cellInput['estado_admin'] ?? 'planeado',
                        'estado_campo' => $estadoCampo,
                        'obra_asistencia_entrada_id' => $entrada?->id,
                        'obra_asistencia_salida_id' => $salida?->id,
                        'excepcion_tipo' => $excepcionTipo ?: null,
                        'excepcion_motivo' => $cellInput['excepcion_motivo'] ?? null,
                    ]
                );
            }
        }

        return $reporte;
    });

    if ($accion === 'generar') {
        return redirect()->route('obras.asistencias.semanal.imprimir', [$obra, $reporte]);
    }

    return redirect()
        ->route('obras.edit', [
            'obra' => $obra->id,
            'tab' => 'asistencias',
            'asist_desde' => $start->toDateString(),
            'asist_hasta' => $end->toDateString(),
        ])
        ->with('success', 'Lista semanal de asistencia guardada.');
}

public function imprimirAsistenciaSemanal(Obra $obra, ObraAsistenciaSemanalReporte $reporte)
{
    $this->abortarSiObraFueraDeArea($obra);

    if ((int) $reporte->obra_id !== (int) $obra->id) {
        abort(404);
    }

    $obra->load(['cliente', 'responsable']);
    $reporte->load(['detalles', 'generadoPor']);

    $start = $reporte->semana_inicio->copy()->startOfDay();
    $end = $reporte->semana_fin->copy()->startOfDay();

    $weekDays = collect(range(0, 6))->map(function ($i) use ($start) {
        $day = $start->copy()->addDays($i);

        return [
            'date' => $day->toDateString(),
            'day' => $day->format('d'),
            'label' => $day->format('d/m'),
            'dow' => mb_strtoupper($day->isoFormat('dd')),
        ];
    });

    $raw = ObraAsistencia::query()
        ->where('obra_id', $obra->id)
        ->whereBetween('checked_date', [$start->toDateString(), $end->toDateString()])
        ->with('empleado')
        ->get()
        ->groupBy(fn ($r) => ($r->empleado?->id_Empleado ?? $r->empleado_id) . '|' . Carbon::parse($r->checked_date)->toDateString());

    $asignaciones = $obra->empleadosAsignados()
        ->with('empleado')
        ->where('activo', true)
        ->get();

    $rows = $this->buildAsistenciaSemanalRows($asignaciones, $weekDays, $raw, $reporte);

    return view('obras.asistencias.semanal-imprimir', [
        'obra' => $obra,
        'reporte' => $reporte,
        'weekDays' => $weekDays,
        'rows' => $rows,
        'desde' => $start,
        'hasta' => $end,
        'generadoPor' => $reporte->generadoPor?->name ?? auth()->user()?->name ?? '',
    ]);
}

private function buildAsistenciaSemanalRows(Collection $asignaciones, Collection $weekDays, Collection $index, ?ObraAsistenciaSemanalReporte $reporte): Collection
{
    $detalles = $reporte?->detalles?->keyBy(fn ($d) => $d->empleado_id . '|' . $d->fecha->toDateString()) ?? collect();
        $modoSemana = $reporte && in_array($reporte->estatus, [
            ObraAsistenciaSemanalReporte::ESTATUS_GENERADO,
            ObraAsistenciaSemanalReporte::ESTATUS_REVISADO,
            ObraAsistenciaSemanalReporte::ESTATUS_AUTORIZADO,
            ObraAsistenciaSemanalReporte::ESTATUS_PAGADO,
        ], true) ? 'comprobacion' : 'administrativa';
        $hoy = Carbon::now('America/Mexico_City')->startOfDay();
        $inicioSemana = Carbon::parse($weekDays->first()['date'], 'America/Mexico_City')->startOfDay();
        $finSemana = Carbon::parse($weekDays->last()['date'], 'America/Mexico_City')->startOfDay();

        return $asignaciones
        ->loadMissing(['empleado'])
        ->filter(fn (ObraEmpleado $asignacion) => $asignacion->empleado)
        ->sortBy(fn (ObraEmpleado $asignacion) => trim(($asignacion->empleado->Apellidos ?? '') . ' ' . ($asignacion->empleado->Nombre ?? '')))
        ->map(function (ObraEmpleado $asignacion) use ($weekDays, $index, $detalles, $modoSemana, $hoy, $inicioSemana, $finSemana, $reporte) {
            $empleado = $asignacion->empleado;
            $dias = [];
            $totales = [
                'planeados' => 0,
                'confirmados' => 0,
                'sin_evidencia' => 0,
                'excepciones' => 0,
            ];

            foreach ($weekDays as $wd) {
                $fecha = $wd['date'];
                $dia = Carbon::parse($fecha, 'America/Mexico_City')->startOfDay();
                $items = $index->get($empleado->id_Empleado . '|' . $fecha, collect());
                $entrada = $items->firstWhere('tipo', 'entrada');
                $salida = $items->firstWhere('tipo', 'salida');
                $detalle = $detalles->get($empleado->id_Empleado . '|' . $fecha);
                $planeado = $detalle ? (bool) $detalle->planeado_asistir : true;
                $estadoCampo = $detalle?->estado_campo ?: $this->resolverEstadoCampoSemanal($planeado, $entrada, $salida, $detalle?->excepcion_tipo);
                $modoCelda = $modoSemana;
                $estadoVisual = $this->buildEstadoVisualSemanal(
                    $dia,
                    $planeado,
                    $entrada,
                    $salida,
                    $detalle?->excepcion_tipo,
                    $modoCelda,
                    $hoy
                );
                $origenEvidencia = $detalle?->excepcion_tipo
                    ? 'excepcion'
                    : ($entrada?->meta['origen'] ?? $salida?->meta['origen'] ?? 'sin_evidencia');
                $origenLabel = match ($origenEvidencia) {
                    'web_manual' => 'Manual',
                    'app' => 'App',
                    'excepcion' => 'Excepcion',
                    default => 'Sin evidencia',
                };
                $minutosTrabajados = ($entrada && $salida)
                    ? max(0, $entrada->checked_at->diffInMinutes($salida->checked_at, false))
                    : 0;
                $horasExtraMinutos = max(0, $minutosTrabajados - 480);

                if ($planeado) {
                    $totales['planeados']++;
                }
                if (in_array($estadoCampo, ['confirmado', 'confirmado_parcial'], true)) {
                    $totales['confirmados']++;
                }
                if ($estadoCampo === 'sin_evidencia') {
                    $totales['sin_evidencia']++;
                }
                if ($estadoCampo === 'excepcion') {
                    $totales['excepciones']++;
                }

                $dias[$fecha] = [
                    'planeado' => $planeado,
                    'estado_admin' => $detalle?->estado_admin ?? 'planeado',
                    'puede_confirmar_falta' => $detalle && $detalle->planeado_asistir && ! $detalle->ajuste_nomina_id && $reporte?->generado_at && $dia->gt($reporte->generado_at->copy()->startOfDay()) && $dia->lt($hoy) && ! $entrada && ! $salida,
                    'falta_aplicada' => (bool) $detalle?->ajuste_nomina_id,
                    'estado_campo' => $estadoCampo,
                    'estado_visual' => $estadoVisual['estado_visual'],
                    'label_visual' => $estadoVisual['label_visual'],
                    'capturable' => $estadoVisual['capturable'],
                    'bloqueada' => $estadoVisual['bloqueada'],
                    'origen_evidencia' => $origenEvidencia,
                    'origen_label' => $origenLabel,
                    'modo_celda' => $estadoVisual['modo_celda'],
                    'es_hoy' => $estadoVisual['es_hoy'],
                    'es_futuro' => $estadoVisual['es_futuro'],
                    'es_pasado' => $estadoVisual['es_pasado'],
                    'entrada' => $entrada?->checked_at?->timezone('America/Mexico_City')->format('H:i'),
                    'salida' => $salida?->checked_at?->timezone('America/Mexico_City')->format('H:i'),
                    'comio' => $entrada?->meta['comio'] ?? $salida?->meta['comio'] ?? true,
                    'entrada_foto' => $entrada?->photo_path,
                    'salida_foto' => $salida?->photo_path,
                    'excepcion_tipo' => $detalle?->excepcion_tipo,
                    'excepcion_motivo' => $detalle?->excepcion_motivo,
                ];
            }

            return (object) [
                'asignacion' => $asignacion,
                'empleado' => $empleado,
                'dias' => $dias,
                'totales' => $totales,
            ];
        })
        ->values();
}

private function formatMinutesAsHours(int $minutes): string
{
    if ($minutes <= 0) {
        return '0 h';
    }

    $hours = intdiv($minutes, 60);
    $remainingMinutes = $minutes % 60;

    if ($remainingMinutes === 0) {
        return $hours . ' h';
    }

    return $hours . ' h ' . $remainingMinutes . ' min';
}

private function resolverEstadoCampoSemanal(bool $planeado, $entrada, $salida, ?string $excepcionTipo = null): string
{
    if ($excepcionTipo) {
        return 'excepcion';
    }

    if (! $planeado) {
        return 'no_planeado';
    }

    if ($entrada && $salida) {
        return 'confirmado';
    }

    if ($entrada || $salida) {
        return 'confirmado_parcial';
    }

    return 'sin_evidencia';
}

    private function buildEstadoVisualSemanal(
        Carbon $dia,
        bool $planeado,
        $entrada,
        $salida,
        ?string $excepcionTipo,
        ?string $modoCelda = null,
        ?Carbon $hoy = null
    ): array {
        $hoy ??= Carbon::now('America/Mexico_City')->startOfDay();
        $esHoy = $dia->isSameDay($hoy);
        $esFuturo = $dia->isAfter($hoy);
        $esPasado = $dia->lt($hoy);
        $tieneEvidencia = (bool) ($entrada || $salida);
        $origenEvidencia = $entrada?->meta['origen'] ?? $salida?->meta['origen'] ?? null;

        if ($excepcionTipo) {
            return [
                'estado_visual' => 'excepcion',
                'label_visual' => 'Excepcion',
                'capturable' => false,
                'bloqueada' => true,
                'origen_evidencia' => 'excepcion',
                'modo_celda' => $modoCelda ?? 'comprobacion',
                'es_hoy' => $esHoy,
                'es_futuro' => $esFuturo,
                'es_pasado' => $esPasado,
            ];
        }

        if ($esFuturo) {
            return [
                'estado_visual' => 'futuro',
                'label_visual' => 'Futuro',
                'capturable' => false,
                'bloqueada' => true,
                'origen_evidencia' => 'sin_evidencia',
                'modo_celda' => $modoCelda ?? 'administrativa',
                'es_hoy' => false,
                'es_futuro' => true,
                'es_pasado' => false,
            ];
        }

        if ($entrada && $salida) {
            return [
                'estado_visual' => 'confirmado',
                'label_visual' => 'Comprobado',
                'capturable' => false,
                'bloqueada' => false,
                'origen_evidencia' => $origenEvidencia ?: 'app',
                'modo_celda' => $modoCelda ?? 'comprobacion',
                'es_hoy' => $esHoy,
                'es_futuro' => false,
                'es_pasado' => $esPasado,
            ];
        }

        if ($entrada || $salida) {
            return [
                'estado_visual' => 'confirmado_parcial',
                'label_visual' => 'Parcial',
                'capturable' => false,
                'bloqueada' => false,
                'origen_evidencia' => $origenEvidencia ?: 'app',
                'modo_celda' => $modoCelda ?? 'comprobacion',
                'es_hoy' => $esHoy,
                'es_futuro' => false,
                'es_pasado' => $esPasado,
            ];
        }

        if ($esHoy) {
            return [
                'estado_visual' => 'hoy_capturable',
                'label_visual' => 'Hoy',
                'capturable' => true,
                'bloqueada' => false,
                'origen_evidencia' => 'sin_evidencia',
                'modo_celda' => $modoCelda ?? 'comprobacion',
                'es_hoy' => true,
                'es_futuro' => false,
                'es_pasado' => false,
            ];
        }

        if ($esPasado && $planeado) {
            return [
                'estado_visual' => 'pendiente_vencido',
                'label_visual' => 'Pendiente',
                'capturable' => true,
                'bloqueada' => false,
                'origen_evidencia' => 'sin_evidencia',
                'modo_celda' => $modoCelda ?? 'comprobacion',
                'es_hoy' => false,
                'es_futuro' => false,
                'es_pasado' => true,
            ];
        }

        if (! $planeado) {
            return [
                'estado_visual' => 'no_planeado',
                'label_visual' => 'No planeado',
                'capturable' => false,
                'bloqueada' => true,
                'origen_evidencia' => 'sin_evidencia',
                'modo_celda' => $modoCelda ?? 'administrativa',
                'es_hoy' => false,
                'es_futuro' => false,
                'es_pasado' => $esPasado,
            ];
        }

        return [
            'estado_visual' => 'sin_evidencia',
            'label_visual' => 'Sin evidencia',
            'capturable' => false,
            'bloqueada' => false,
            'origen_evidencia' => 'sin_evidencia',
            'modo_celda' => $modoCelda ?? 'administrativa',
            'es_hoy' => $esHoy,
            'es_futuro' => $esFuturo,
            'es_pasado' => $esPasado,
        ];
    }

    public function updateBentonita(Request $request, Obra $obra)
{
    $this->abortarSiObraFueraDeArea($obra);

    if (! (bool) $obra->usa_bentonita) {
        return redirect()->route('obras.edit', ['obra' => $obra->id, 'tab' => 'general'])
            ->with('info', 'Activa Usa bentonita antes de configurar la base.');
    }

    $data = $request->validate([
        'bentonita_total' => ['nullable', 'numeric', 'min:0'],
    ]);

    $obra->update([
        'bentonita_total' => $data['bentonita_total'] ?? null,
    ]);

    return redirect()->route('obras.edit', ['obra' => $obra->id, 'tab' => 'bentonita'])
        ->with('success', 'Base de bentonita actualizada correctamente.');
}
   public function update(Request $request, Obra $obra, MaquinaService $maquinaService)
{
    $this->abortarSiObraFueraDeArea($obra);
  
    // 2) Validar
    $data = $request->validate([
        'cliente_id'               => ['required', 'exists:clientes,id'],
        'nombre'                   => ['required', 'string', 'max:255'],
        'clave_obra'               => ['required', 'string', 'max:100', 'unique:obras,clave_obra,' . $obra->id],
        'descripcion'              => ['nullable', 'string'],
        'tipo_obra'                => ['required', 'string', 'in:' . implode(',', array_keys($this->tiposObraDisponiblesConActual($obra->tipo_obra)))],
        'estatus_nuevo'            => ['required', 'numeric', 'in:' . implode(',', array_keys(Obra::estatusLabels()))],
        'fecha_inicio_programada'  => ['nullable', 'date'],
        'fecha_inicio_real'        => ['nullable', 'date'],
        'fecha_fin_programada'     => ['nullable', 'date'],
        'fecha_fin_real'           => ['nullable', 'date'],
        'monto_contratado'         => ['nullable', 'numeric'],
        'monto_modificado'         => ['nullable', 'numeric'],
        'responsable_id'           => ['nullable', 'exists:empleados,id_Empleado'],
        'ubicacion'                => ['nullable', 'string', 'max:255'],
        'profundidad_total'        => ['nullable', 'numeric', 'min:0'],
        'kg_acero_total'           => ['nullable', 'numeric', 'min:0'],
        'usa_bentonita'            => ['nullable', 'boolean'],
        'bentonita_total'          => ['nullable', 'numeric', 'min:0'],
        'concreto_total'           => ['nullable', 'numeric', 'min:0'],
    ]);

    // 3) Ver que datos SI estan pasando la validacion
    // dd($data);

    // 4) (Esto NO se va a ejecutar mientras esté el dd)
    $data['area_id'] = $this->areaIdParaTipoObra($data['tipo_obra']);
    $data['usa_bentonita'] = $request->boolean('usa_bentonita');

    DB::transaction(function () use ($obra, $data, $maquinaService) {
        $obra = Obra::query()->lockForUpdate()->findOrFail($obra->id);
        $obra->update($data);

        if (! in_array((int) $obra->estatus_nuevo, [Obra::ESTATUS_TERMINADA, Obra::ESTATUS_CANCELADA], true)) {
            return;
        }

        // El cierre y las bajas se guardan juntos; un error no debe dejar la obra cerrada
        // con máquinas aún asignadas. También regulariza pendientes al guardar una obra cerrada.
        $fechaLiberacion = $data['fecha_fin_real'] ?? now()->toDateString();
        $obra->empleadosAsignados()
            ->where('activo', true)
            ->whereNull('fecha_baja')
            ->update(['activo' => false, 'fecha_baja' => $fechaLiberacion]);

        $obra->maquinasAsignadas()
            ->where('estado', 'activa')
            ->whereNull('fecha_fin')
            ->orderBy('maquina_id')
            ->get()
            ->each(fn (ObraMaquina $asignacion) => $maquinaService->finalizarAsignacion($asignacion, [
                'fecha_fin' => $fechaLiberacion,
            ]));
    }, 3);

    return redirect()->route('obras.index')
        ->with('success', 'Obra actualizada correctamente.');
}



    public function destroy(Obra $obra)
    {
        $this->abortarSiObraFueraDeArea($obra);

        if (Presupuesto::where('obra_generada_id', $obra->id)->exists()) {
            return redirect()->route('obras.edit', $obra)
                ->with('error', 'La obra está vinculada a un presupuesto aprobado.');
        }

        $obra->delete();

        return redirect()->route('obras.index')
            ->with('success', 'Obra eliminada correctamente.');
    }

    // En ObraController.php

 public function vincularPresupuesto(Request $request, $id)
{
    $obra = \App\Models\Obra::findOrFail($id);
    $datos = $request->validate(['presupuestos' => ['sometimes', 'array'], 'presupuestos.*' => ['integer', 'exists:presupuestos,id']]);
    DB::transaction(function () use ($obra, $datos) {
        $presupuestos = Presupuesto::whereIn('id', $datos['presupuestos'] ?? [])->orderBy('id')->lockForUpdate()->get();
        foreach ($presupuestos as $presupuesto) {
            abort_if($presupuesto->estaAprobado(), 409, 'El presupuesto aprobado ya tiene obra asignada.');
        }
        $obra->presupuestos_vinculados()->syncWithoutDetaching($presupuestos->modelKeys());
    }, 3);

    return redirect()->route('obras.edit', ['obra' => $id, 'tab' => 'presupuestos'])
                     ->with('success', 'Presupuesto vinculado correctamente.');
}

// En app/Http/Controllers/ObraController.php
public function guardarPlaneacion(Request $request, $id)
{
    $obra = Obra::findOrFail($id);
    $datos = $request->input('plan', []);

    if (empty($datos)) {
        return redirect()->back()->with('info', 'No se enviaron datos para procesar.');
    }

    try {
        \DB::beginTransaction();

        Obra::query()->lockForUpdate()->findOrFail($obra->id);
        $gastosBase = ObraPlaneacionGasto::query()->paraObra($obra)->porSemana(0)->get(['id'])->keyBy('id');
        foreach ($datos as $gasto_id => $semanas) {
            $gastoBase = $gastosBase->get($gasto_id);

            if (!$gastoBase) {
                \Log::warning("No se encontró gasto base para ID: {$gasto_id}");
                continue;
            }

            foreach ($semanas as $numero_semana => $monto) {
                if ($monto === null || $monto === '') {
                    continue;
                }

                $montoLimpio = (float) preg_replace('/[^-0-9.]/', '', (string) $monto);

                \App\Models\ObraPlaneacionSemanal::updateOrCreate(
                    [
                        'planeacion_gasto_id' => $gastoBase->id,
                        'numero_semana'       => (int) $numero_semana,
                    ],
                    [
                        'monto_programado' => $montoLimpio,
                    ]
                );
            }
        }

        \DB::commit();

        return redirect()->route('obras.edit', [
            'obra' => $id,
            'tab'  => 'planeacion',
        ])->with('success', 'Planeacion guardada correctamente.');

    } catch (\Exception $e) {
        \DB::rollBack();

        \Log::error('Error guardando planeacion', [
            'obra_id' => $id,
            'message' => $e->getMessage(),
            'line'    => $e->getLine(),
            'file'    => $e->getFile(),
        ]);

        return redirect()->back()->with('error', 'Ocurrió un error al guardar los datos.');
    }
}
private function normalizeRfc(?string $rfc): string
{
    return preg_replace('/[^A-Z0-9&Ñ]/u', '', strtoupper(trim((string) $rfc))) ?? '';
}

private function facturasSatObra(Obra $obra): Collection
{
    $facturasApi = SatFactura::with([
            'empresa',
            'cliente',
            'pagos' => fn ($query) => $query->whereIn('estado', ['timbrado', 'registrado']),
        ])
        ->where('tipo_comprobante', 'I')
        ->where('obra_id', $obra->id)
        ->whereNotNull('uuid')
        ->conSaldoPendiente()
        ->orderByDesc('fecha_emision')
        ->get()
        ->map(fn (SatFactura $factura) => [
            'source' => 'sat_facturas',
            'source_label' => 'Facturapi',
            'id' => $factura->id,
            'uuid' => $factura->uuid,
            'serie' => $factura->serie,
            'folio' => $factura->folio,
            'fecha_emision' => optional($factura->fecha_emision)->format('Y-m-d'),
            'fecha_formateada' => optional($factura->fecha_emision)->format('d/m/Y'),
            'receptor_nombre' => $factura->receptor_nombre,
            'receptor_rfc' => $factura->receptor_rfc,
            'total' => (float) $factura->total,
            'moneda' => $factura->moneda ?? 'MXN',
            'estado' => $factura->estado,
            'estado_label' => $this->facturaSatEstadoLabel($factura->estado),
            'estado_badge_class' => $this->facturaSatEstadoBadgeClass($factura->estado),
            'es_cancelada' => $factura->estado === 'cancelada',
            'afecta_saldo_obra' => $factura->estado !== 'cancelada',
            'metodo_pago' => $factura->metodo_pago,
            'complementos_pago' => $factura->pagos,
            'saldo_pue' => strtoupper((string) $factura->metodo_pago) === 'PUE' ? $factura->saldo_pendiente : null,
            'pdf_route' => route('sat.facturacion.pdf', $factura),
        ]);

    $cfdisSat = SatCfdi::where('obra_id', $obra->id)
        ->where('tipo_comprobante', 'I')
        ->whereNotNull('uuid')
        ->orderByDesc('fecha_emision')
        ->get()
        ->map(fn (SatCfdi $cfdi) => [
            'source' => 'sat_cfdis',
            'source_label' => 'SAT',
            'id' => $cfdi->id,
            'uuid' => $cfdi->uuid,
            'serie' => $cfdi->serie,
            'folio' => $cfdi->folio,
            'fecha_emision' => optional($cfdi->fecha_emision)->format('Y-m-d'),
            'fecha_formateada' => optional($cfdi->fecha_emision)->format('d/m/Y'),
            'receptor_nombre' => $cfdi->receptor_nombre,
            'receptor_rfc' => $cfdi->receptor_rfc ?: $cfdi->rfc_receptor,
            'total' => (float) $cfdi->total,
            'moneda' => $cfdi->moneda ?? 'MXN',
            'estado' => null,
            'estado_label' => 'Relacionada',
            'estado_badge_class' => 'bg-slate-100 text-slate-700 border border-slate-200',
            'es_cancelada' => false,
            'afecta_saldo_obra' => true,
            'metodo_pago' => $cfdi->metodo_pago,
            'complementos_pago' => collect(),
            'pdf_route' => route('sat.cfdis.pdf', $cfdi),
        ]);

    $uuids = $facturasApi->pluck('uuid')->merge($cfdisSat->pluck('uuid'))->filter()->unique();
    $pagosPorUuid = ObraFacturaPago::with(['cuentaBanco', 'metodoPago', 'registradoPor', 'complementoPago'])
        ->whereIn('factura_uuid', $uuids)
        ->where(fn ($query) => $query->where('obra_id', $obra->id)->orWhereNull('obra_id'))
        ->orderByDesc('fecha_pago')
        ->get()
        ->groupBy(fn (ObraFacturaPago $pago) => strtoupper($pago->factura_uuid));

    return $facturasApi
        ->concat($cfdisSat)
        ->filter(fn ($factura) => !empty($factura['uuid']))
        ->unique(fn ($factura) => strtoupper($factura['uuid']))
        ->map(function (array $factura) use ($pagosPorUuid) {
            $pagos = $pagosPorUuid->get(strtoupper($factura['uuid']), collect())->values();
            $requiereComplemento = strtoupper((string) ($factura['metodo_pago'] ?? '')) === 'PPD';
            $complementos = collect($factura['complementos_pago'] ?? [])->values();
            $esCancelada = (bool) ($factura['es_cancelada'] ?? false);
            $pagadoAdministrativo = $esCancelada ? 0.0 : (float) $pagos->sum('monto');
            $pagadoFiscal = $esCancelada ? 0.0 : (float) $complementos->sum('monto');
            $pagado = $esCancelada ? 0.0 : ($requiereComplemento ? $pagadoFiscal : $pagadoAdministrativo);
            $total = (float) $factura['total'];
            $saldo = $esCancelada ? 0.0 : ($factura['saldo_pue'] ?? max(0, round($total - $pagado, 2)));

            $factura['pagos'] = $pagos;
            $factura['complementos_pago'] = $complementos;
            $factura['pagado_administrativo'] = $pagadoAdministrativo;
            $factura['pagado_fiscal'] = $pagadoFiscal;
            $factura['pagado'] = $pagado;
            $factura['saldo'] = $saldo;
            $factura['estado_pago'] = match (true) {
                $esCancelada => 'cancelada',
                $saldo <= 0 && isset($factura['saldo_pue']) && $total > 0 && $pagado <= 0 => 'cubierta',
                $saldo <= 0 => 'pagada',
                $pagado > 0 => 'parcial',
                default => 'pendiente',
            };
            $factura['requiere_complemento_pago'] = $requiereComplemento;

            return $factura;
        })
        ->sortByDesc(fn ($factura) => $factura['fecha_emision'] ?? '')
        ->values();
}

private function facturaSatEstadoLabel(?string $estado): string
{
    return match ($estado) {
        'timbrada' => 'Timbrada',
        'cancelada' => 'Cancelada',
        'cancelacion_solicitada' => 'Cancelación solicitada',
        'error' => 'Error',
        'borrador' => 'Borrador',
        default => $estado ? ucfirst(str_replace('_', ' ', $estado)) : 'Relacionada',
    };
}

private function facturaSatEstadoBadgeClass(?string $estado): string
{
    return match ($estado) {
        'timbrada' => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
        'cancelada' => 'bg-red-100 text-red-800 border border-red-200',
        'cancelacion_solicitada' => 'bg-amber-100 text-amber-800 border border-amber-200',
        'error' => 'bg-rose-100 text-rose-800 border border-rose-200',
        default => 'bg-slate-100 text-slate-700 border border-slate-200',
    };
}
private function facturasDisponiblesParaObra(string $rfcCliente, ?int $clienteId): Collection
{
    $esSuperAdmin = auth()->user()?->hasRole('super-admin') || auth()->user()?->hasRole('Super Admin') || auth()->user()?->hasRole('superadmin');

    $facturasApi = SatFactura::whereNull('obra_id')
        ->where('tipo_comprobante', 'I')
        ->whereNotNull('uuid')
        ->when(! $esSuperAdmin, function ($query) use ($rfcCliente, $clienteId) {
            $query->where(function ($subquery) use ($rfcCliente, $clienteId) {
                if ($rfcCliente !== '') {
                    $subquery->where('receptor_rfc', $rfcCliente);
                }

                if ($clienteId) {
                    $subquery->orWhere('cliente_id', $clienteId);
                }
            });
        })
        ->orderByDesc('fecha_emision')
        ->limit(300)
        ->get()
        ->map(fn (SatFactura $factura) => [
            'id' => $factura->uuid,
            'uuid' => $factura->uuid,
            'fecha_emision' => optional($factura->fecha_emision)->format('Y-m-d'),
            'total' => (float) $factura->total,
            'origen' => 'FacturAPI',
            'receptor_nombre' => $factura->receptor_nombre,
            'receptor_rfc' => $factura->receptor_rfc,
        ]);

    $cfdisSat = SatCfdi::whereNull('obra_id')
        ->where('tipo_comprobante', 'I')
        ->whereNotNull('uuid')
        ->when(! $esSuperAdmin, function ($query) use ($rfcCliente) {
            $query->where(function ($subquery) use ($rfcCliente) {
                if ($rfcCliente !== '') {
                    $subquery
                        ->where('receptor_rfc', $rfcCliente)
                        ->orWhere('rfc_receptor', $rfcCliente);
                }
            });
        })
        ->orderByDesc('fecha_emision')
        ->limit(300)
        ->get()
        ->map(fn (SatCfdi $cfdi) => [
            'id' => $cfdi->uuid,
            'uuid' => $cfdi->uuid,
            'fecha_emision' => optional($cfdi->fecha_emision)->format('Y-m-d'),
            'total' => (float) $cfdi->total,
            'origen' => 'SAT',
            'receptor_nombre' => $cfdi->receptor_nombre,
            'receptor_rfc' => $cfdi->receptor_rfc ?: $cfdi->rfc_receptor,
        ]);

    return $facturasApi
        ->concat($cfdisSat)
        ->filter(fn ($factura) => !empty($factura['uuid']))
        ->unique(fn ($factura) => strtoupper($factura['uuid']))
        ->sortByDesc(fn ($factura) => $factura['fecha_emision'] ?? '')
        ->values();
}

public function storeFacturaPago(Request $request, Obra $obra, \App\Services\Facturacion\CobroLocalFacturaService $cobros)
{
    $data = $request->validate([
        'factura_uuid' => ['required', 'string', 'max:80'],
        'factura_source' => ['nullable', 'string', 'max:30'],
    ] + $cobros::reglas());

    $uuid = trim($data['factura_uuid']);
    $factura = SatFactura::where('tipo_comprobante', 'I')->where('obra_id', $obra->id)->where('uuid', $uuid)->first()
        ?? SatCfdi::where('tipo_comprobante', 'I')->where('obra_id', $obra->id)->where('uuid', $uuid)->first();
    if (!$factura) {
        return back()->with('error', 'La factura no está ligada a esta obra.');
    }

    $pago = $cobros->registrar($factura, $data, (int) auth()->id());

    return redirect()
        ->route('obras.edit', ['obra' => $obra->id, 'tab' => 'facturacion'])
        ->with('success', $pago->requiere_complemento_pago
            ? 'Pago registrado. Esta factura requiere complemento de pago timbrado.'
            : 'Pago registrado correctamente.');
}


public function anticiposFacturaBorrador(Request $request, Obra $obra, \App\Services\Facturacion\FacturasRelacionablesService $facturas)
{
    $this->abortarSiObraFueraDeArea($obra);
    abort_unless(auth()->user()?->canAny(['obra_factura_borradores.create.access', 'obra_factura_borradores.edit.access']), 403);

    $data = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
    $cliente = $obra->cliente;

    return response()->json([
        'data' => $cliente ? $facturas->buscar(['tipo_comprobante' => 'I'] + $data, $cliente, anticipo: true) : [],
    ]);
}

public function storeFacturaBorrador(Request $request, Obra $obra)
{
    $this->abortarSiObraFueraDeArea($obra);
    abort_unless(auth()->user()?->can('obra_factura_borradores.create.access'), 403);

    $formasPago = array_keys(config('sat_catalogs.formas_pago', []));
    $metodosPago = array_keys(config('sat_catalogs.metodos_pago', []));
    $usosCfdi = array_keys(config('sat_catalogs.usos_cfdi', []));

    $data = $request->validate([
        'fecha' => ['required', 'date'],
        'forma_pago' => ['nullable', 'string', 'in:' . implode(',', $formasPago)],
        'metodo_pago' => ['required', 'string', 'in:' . implode(',', $metodosPago)],
        'uso_cfdi' => ['required', 'string', 'in:' . implode(',', $usosCfdi)],
        'sat_concepto_id' => ['required', 'exists:sat_conceptos,id'],
        'concepto_descripcion' => ['required', 'string', 'max:1000'],
        'cantidad' => ['required', 'numeric', 'min:0.000001'],
        'subtotal' => ['required', 'numeric', 'min:0'],
        'tipo_iva' => ['required', 'in:0.16,0.08,0,exento,sin_iva'],
        'iva_tasa' => ['nullable', 'numeric', 'min:0', 'max:1'],
        'retencion_tipo' => ['nullable', 'string', 'in:sin_retencion,iva,isr,iva_isr,otra'],
        'retenciones' => ['nullable', 'numeric', 'min:0'],
        'descuentos' => ['nullable', 'numeric', 'min:0'],
        'amortizacion' => ['nullable', 'numeric', 'min:0'],
        'amortizacion_leyenda' => ['nullable', 'string', 'max:120'],
        'anticipo_uuid' => ['nullable', 'uuid'],
        'usar_complemento_construccion' => ['nullable'],
        'complemento_construccion' => ['nullable', 'array'],
        'complemento_construccion.num_per_lico_aut' => ['required_if:usar_complemento_construccion,1', 'nullable', 'string', 'max:50'],
        'complemento_construccion.calle' => ['nullable', 'string', 'max:255'],
        'complemento_construccion.no_exterior' => ['nullable', 'string', 'max:50'],
        'complemento_construccion.no_interior' => ['nullable', 'string', 'max:50'],
        'complemento_construccion.colonia' => ['nullable', 'string', 'max:100'],
        'complemento_construccion.localidad' => ['required_if:usar_complemento_construccion,1', 'nullable', 'string', 'max:100'],
        'complemento_construccion.referencia' => ['nullable', 'string', 'max:255'],
        'complemento_construccion.municipio' => ['required_if:usar_complemento_construccion,1', 'nullable', 'string', 'max:100'],
        'complemento_construccion.estado' => ['required_if:usar_complemento_construccion,1', 'nullable', Rule::in(array_keys(ObraFacturaBorrador::estadosSatMexico()))],
        'complemento_construccion.codigo_postal' => ['required_if:usar_complemento_construccion,1', 'nullable', 'string', 'max:5'],
    ]);

    $cliente = $obra->cliente;

    if (! $cliente) {
        return back()->withInput()->with('error', 'La obra no tiene cliente asignado.');
    }

    $subtotal = round((float) $data['subtotal'], 2);
    $tipoIva = (string) ($data['tipo_iva'] ?? ObraFacturaBorrador::tipoIvaFromTasa($data['iva_tasa'] ?? 0.16));
    $ivaTasa = ObraFacturaBorrador::ivaTasaForTipo($tipoIva);
    $retencionTipo = $data['retencion_tipo'] ?? 'sin_retencion';
    $retenciones = round((float) ($data['retenciones'] ?? 0), 2);
    $descuentos = round((float) ($data['descuentos'] ?? 0), 2);
    $amortizacion = round((float) ($data['amortizacion'] ?? 0), 2);
    $base = round($subtotal - $descuentos - $amortizacion, 2);
    if ($base < 0) {
        throw ValidationException::withMessages(['amortizacion' => 'El descuento y la amortización no pueden superar el subtotal.']);
    }
    $iva = round($base * $ivaTasa, 2);
    $total = round(max(0, $base + $iva - $retenciones), 2);
    $usarComplementoConstruccion = $request->boolean('usar_complemento_construccion');
    $complementoConstruccion = $usarComplementoConstruccion
        ? $this->normalizarComplementoConstruccion($data['complemento_construccion'] ?? [])
        : null;

    $borrador = ObraFacturaBorrador::create([
        'obra_id' => $obra->id,
        'cliente_id' => $cliente->id,
        'fecha' => $data['fecha'],
        'forma_pago' => $data['forma_pago'] ?? null,
        'metodo_pago' => $data['metodo_pago'],
        'uso_cfdi' => $data['uso_cfdi'],
        'regimen_fiscal' => $cliente->regimen_fiscal,
        'sat_concepto_id' => $data['sat_concepto_id'],
        'concepto_descripcion' => $data['concepto_descripcion'],
        'cantidad' => $data['cantidad'],
        'subtotal' => $subtotal,
        'tipo_iva' => $tipoIva,
        'iva_tasa' => $ivaTasa,
        'iva' => $iva,
        'retencion_tipo' => $retencionTipo,
        'retenciones' => $retenciones,
        'descuentos' => $descuentos,
        'amortizacion' => $amortizacion,
        'amortizacion_leyenda' => $amortizacion > 0 ? ($data['amortizacion_leyenda'] ?? ObraFacturaBorrador::LEYENDA_AMORTIZACION) : null,
        'anticipo_uuid' => $amortizacion > 0 ? ($data['anticipo_uuid'] ?? null) : null,
        'usar_complemento_construccion' => $usarComplementoConstruccion,
        'complemento_construccion' => $complementoConstruccion,
        'total' => $total,
        'estatus' => ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION,
        'creado_por' => auth()->id(),
    ]);

    $borrador->load(['obra', 'cliente', 'creador']);
    $avisos = app(NotificationRecipients::class);
    $revisores = $avisos->usersWithPermission('obra_factura_borradores.authorize.access');
    $avisos->send('factura_borrador_creado', $revisores,
        new FacturaBorradorCreado($borrador));

    return redirect()
        ->route('obras.edit', ['obra' => $obra->id, 'tab' => 'facturacion'])
        ->with('success', 'Borrador de factura creado correctamente.');
}

public function showFacturaBorrador(Obra $obra, ObraFacturaBorrador $borrador)
{
    abort_unless(auth()->user()?->can('obra_factura_borradores.view.access'), 403);
    $this->validarBorradorPerteneceAObra($obra, $borrador);

    $borrador->load([
        'obra.cliente',
        'cliente',
        'conceptoSat',
        'creador',
        'autorizador',
        'rechazador',
        'satFactura',
        'satCfdi',
    ]);

    return view('obras.factura-borradores.show', [
        'obra' => $obra,
        'borrador' => $borrador,
        'regimenesFiscales' => config('sat_catalogs.regimenes_fiscales', []),
        'usosCfdi' => config('sat_catalogs.usos_cfdi', []),
        'metodosPagoCfdi' => config('sat_catalogs.metodos_pago', []),
        'formasPagoCfdi' => config('sat_catalogs.formas_pago', []),
    ]);
}

public function updateFacturaBorrador(Request $request, Obra $obra, ObraFacturaBorrador $borrador)
{
    abort_unless(auth()->user()?->can('obra_factura_borradores.edit.access'), 403);
    $this->validarBorradorPerteneceAObra($obra, $borrador);
    $this->abortarSiBorradorNoEditable($borrador);

    $formasPago = array_keys(config('sat_catalogs.formas_pago', []));
    $metodosPago = array_keys(config('sat_catalogs.metodos_pago', []));
    $usosCfdi = array_keys(config('sat_catalogs.usos_cfdi', []));

    $data = $request->validate([
        'fecha' => ['required', 'date'],
        'forma_pago' => ['nullable', 'string', 'in:' . implode(',', $formasPago)],
        'metodo_pago' => ['required', 'string', 'in:' . implode(',', $metodosPago)],
        'uso_cfdi' => ['required', 'string', 'in:' . implode(',', $usosCfdi)],
        'sat_concepto_id' => ['required', 'exists:sat_conceptos,id'],
        'concepto_descripcion' => ['required', 'string', 'max:1000'],
        'cantidad' => ['required', 'numeric', 'min:0.000001'],
        'subtotal' => ['required', 'numeric', 'min:0'],
        'tipo_iva' => ['required', 'in:0.16,0.08,0,exento,sin_iva'],
        'iva_tasa' => ['nullable', 'numeric', 'min:0', 'max:1'],
        'retencion_tipo' => ['nullable', 'string', 'in:sin_retencion,iva,isr,iva_isr,otra'],
        'retenciones' => ['nullable', 'numeric', 'min:0'],
        'descuentos' => ['nullable', 'numeric', 'min:0'],
        'amortizacion' => ['nullable', 'numeric', 'min:0'],
        'amortizacion_leyenda' => ['nullable', 'string', 'max:120'],
        'anticipo_uuid' => ['nullable', 'uuid'],
        'usar_complemento_construccion' => ['nullable'],
        'complemento_construccion' => ['nullable', 'array'],
        'complemento_construccion.num_per_lico_aut' => ['required_if:usar_complemento_construccion,1', 'nullable', 'string', 'max:50'],
        'complemento_construccion.calle' => ['nullable', 'string', 'max:255'],
        'complemento_construccion.no_exterior' => ['nullable', 'string', 'max:50'],
        'complemento_construccion.no_interior' => ['nullable', 'string', 'max:50'],
        'complemento_construccion.colonia' => ['nullable', 'string', 'max:100'],
        'complemento_construccion.localidad' => ['required_if:usar_complemento_construccion,1', 'nullable', 'string', 'max:100'],
        'complemento_construccion.referencia' => ['nullable', 'string', 'max:255'],
        'complemento_construccion.municipio' => ['required_if:usar_complemento_construccion,1', 'nullable', 'string', 'max:100'],
        'complemento_construccion.estado' => ['required_if:usar_complemento_construccion,1', 'nullable', Rule::in(array_keys(ObraFacturaBorrador::estadosSatMexico()))],
        'complemento_construccion.codigo_postal' => ['required_if:usar_complemento_construccion,1', 'nullable', 'string', 'max:5'],
    ]);

    $subtotal = round((float) $data['subtotal'], 2);
    $tipoIva = (string) ($data['tipo_iva'] ?? ObraFacturaBorrador::tipoIvaFromTasa($data['iva_tasa'] ?? 0.16));
    $ivaTasa = ObraFacturaBorrador::ivaTasaForTipo($tipoIva);
    $retencionTipo = $data['retencion_tipo'] ?? 'sin_retencion';
    $retenciones = round((float) ($data['retenciones'] ?? 0), 2);
    $descuentos = round((float) ($data['descuentos'] ?? 0), 2);
    $amortizacion = round((float) ($data['amortizacion'] ?? 0), 2);
    $base = round($subtotal - $descuentos - $amortizacion, 2);
    if ($base < 0) {
        throw ValidationException::withMessages(['amortizacion' => 'El descuento y la amortización no pueden superar el subtotal.']);
    }
    $iva = round($base * $ivaTasa, 2);
    $total = round(max(0, $base + $iva - $retenciones), 2);
    $usarComplementoConstruccion = $request->boolean('usar_complemento_construccion');
    $complementoConstruccion = $usarComplementoConstruccion
        ? $this->normalizarComplementoConstruccion($data['complemento_construccion'] ?? [])
        : null;

    $borrador->update([
        'fecha' => $data['fecha'],
        'forma_pago' => $data['forma_pago'] ?? null,
        'metodo_pago' => $data['metodo_pago'],
        'uso_cfdi' => $data['uso_cfdi'],
        'sat_concepto_id' => $data['sat_concepto_id'],
        'concepto_descripcion' => trim($data['concepto_descripcion']),
        'cantidad' => $data['cantidad'],
        'subtotal' => $subtotal,
        'tipo_iva' => $tipoIva,
        'iva_tasa' => $ivaTasa,
        'iva' => $iva,
        'retencion_tipo' => $retencionTipo,
        'retenciones' => $retenciones,
        'descuentos' => $descuentos,
        'amortizacion' => $amortizacion,
        'amortizacion_leyenda' => $amortizacion > 0 ? ($data['amortizacion_leyenda'] ?? ObraFacturaBorrador::LEYENDA_AMORTIZACION) : null,
        'anticipo_uuid' => $amortizacion > 0 ? ($data['anticipo_uuid'] ?? null) : null,
        'usar_complemento_construccion' => $usarComplementoConstruccion,
        'complemento_construccion' => $complementoConstruccion,
        'total' => $total,
        'estatus' => ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION,
        'autorizado_por' => null,
        'autorizado_at' => null,
        'rechazado_por' => null,
        'rechazado_at' => null,
        'observaciones_revision' => null,
    ]);

    return back()->with('success', 'Borrador actualizado y enviado nuevamente a revision.');
}

public function destroyFacturaBorrador(Obra $obra, ObraFacturaBorrador $borrador)
{
    abort_unless(auth()->user()?->can('obra_factura_borradores.edit.access'), 403);
    $this->validarBorradorPerteneceAObra($obra, $borrador);
    $this->abortarSiBorradorNoEditable($borrador);

    $borrador->delete();

    return redirect()
        ->route('obras.edit', ['obra' => $obra->id, 'tab' => 'facturacion'])
        ->with('success', 'Borrador eliminado correctamente.');
}
public function printFacturaBorrador(Obra $obra, ObraFacturaBorrador $borrador)
{
    abort_unless(auth()->user()?->can('obra_factura_borradores.print.access'), 403);

    if ((int) $borrador->obra_id !== (int) $obra->id) {
        abort(404);
    }

    $borrador->load(['obra.cliente', 'conceptoSat', 'creador', 'autorizador']);

    return view('obras.factura-borradores.print', [
        'obra' => $obra,
        'borrador' => $borrador,
        'regimenesFiscales' => config('sat_catalogs.regimenes_fiscales', []),
        'usosCfdi' => config('sat_catalogs.usos_cfdi', []),
        'metodosPagoCfdi' => config('sat_catalogs.metodos_pago', []),
        'formasPagoCfdi' => config('sat_catalogs.formas_pago', []),
    ]);
}

public function autorizarFacturaBorrador(Obra $obra, ObraFacturaBorrador $borrador)
{
    abort_unless(auth()->user()?->can('obra_factura_borradores.authorize.access'), 403);
    $this->validarBorradorPerteneceAObra($obra, $borrador);
    $this->abortarSiBorradorNoPendiente($borrador);

    $borrador->update([
        'estatus' => ObraFacturaBorrador::ESTATUS_AUTORIZADO,
        'autorizado_por' => auth()->id(),
        'autorizado_at' => now(),
        'rechazado_por' => null,
        'rechazado_at' => null,
        'observaciones_revision' => null,
    ]);

    $borrador->load(['obra', 'cliente', 'creador', 'autorizador']);
    $avisos = app(NotificationRecipients::class);
    $avisos->send('factura_borrador_autorizado', [$borrador->creador], new FacturaBorradorAutorizado($borrador));
    $facturadores = $avisos->usersWithPermission('obra_factura_borradores.invoice.access');

    $avisos->send('factura_borrador_listo', $facturadores, new FacturaBorradorListoParaFacturar($borrador),
        (int) $borrador->creado_por);

    return redirect()
        ->route('obras.factura-borradores.show', [$obra, $borrador])
        ->with('success', 'Borrador autorizado correctamente.');
}


public function revocarAutorizacionFacturaBorrador(Obra $obra, ObraFacturaBorrador $borrador)
{
    abort_unless(auth()->user()?->can('obra_factura_borradores.revoke_authorization.access'), 403);
    $this->validarBorradorPerteneceAObra($obra, $borrador);

    if ($borrador->estatus !== ObraFacturaBorrador::ESTATUS_AUTORIZADO || $borrador->sat_factura_id) {
        return back()->with('error', 'Solo se puede revocar la autorizacion de borradores autorizados y sin factura ligada.');
    }

    $borrador->update([
        'estatus' => ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION,
        'autorizado_por' => null,
        'autorizado_at' => null,
        'observaciones_revision' => null,
    ]);

    return redirect()
        ->route('obras.factura-borradores.show', [$obra, $borrador])
        ->with('success', 'Autorizacion revocada. El borrador queda editable nuevamente.');
}

public function rechazarFacturaBorrador(Request $request, Obra $obra, ObraFacturaBorrador $borrador)
{
    abort_unless(auth()->user()?->can('obra_factura_borradores.reject.access'), 403);
    $this->validarBorradorPerteneceAObra($obra, $borrador);
    $this->abortarSiBorradorNoPendiente($borrador);

    $data = $request->validate([
        'observaciones_revision' => ['nullable', 'string', 'max:1000'],
    ]);

    $borrador->update([
        'estatus' => ObraFacturaBorrador::ESTATUS_RECHAZADO,
        'rechazado_por' => auth()->id(),
        'rechazado_at' => now(),
        'observaciones_revision' => $data['observaciones_revision'] ?? null,
        'autorizado_por' => null,
        'autorizado_at' => null,
    ]);

    $borrador->load(['obra', 'cliente', 'creador', 'rechazador']);
    app(NotificationRecipients::class)->send('factura_borrador_rechazado', [$borrador->creador],
        new FacturaBorradorRechazado($borrador));

    return redirect()
        ->route('obras.factura-borradores.show', [$obra, $borrador])
        ->with('success', 'Borrador rechazado correctamente.');
}

private function normalizarComplementoConstruccion(array $complemento): array
{
    $fields = [
        'num_per_lico_aut',
        'calle',
        'codigo_postal',
        'no_exterior',
        'no_interior',
        'colonia',
        'localidad',
        'municipio',
        'estado',
        'referencia',
    ];

    $normalized = [];

    foreach ($fields as $field) {
        $value = trim((string) ($complemento[$field] ?? ''));
        $normalized[$field] = $field === 'estado'
            ? ObraFacturaBorrador::normalizarEstadoConstruccion($value)
            : $value;
    }

    return $normalized;
}
private function validarBorradorPerteneceAObra(Obra $obra, ObraFacturaBorrador $borrador): void
{
    if ((int) $borrador->obra_id !== (int) $obra->id) {
        abort(404);
    }
}

private function abortarSiBorradorNoEditable(ObraFacturaBorrador $borrador): void
{
    if (!in_array($borrador->estatus, [
        ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION,
        ObraFacturaBorrador::ESTATUS_RECHAZADO,
    ], true)) {
        abort(422, 'Solo se pueden editar o eliminar borradores pendientes o rechazados.');
    }
}

private function abortarSiBorradorNoPendiente(ObraFacturaBorrador $borrador): void
{
    if ($borrador->estatus !== ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION) {
        abort(422, 'Solo se pueden autorizar o rechazar borradores pendientes de revision.');
    }
}


public function desvincularFacturaRelacionada(Obra $obra, string $source, int $factura)
{
    if (!in_array($source, ['sat_facturas', 'sat_cfdis'], true)) {
        abort(404);
    }

    $modelClass = $source === 'sat_facturas'
        ? SatFactura::class
        : SatCfdi::class;

    $registro = $modelClass::query()
        ->where('id', $factura)
        ->where('obra_id', $obra->id)
        ->firstOrFail();

    $uuid = strtoupper((string) $registro->uuid);

    $tienePagos = ObraFacturaPago::query()
        ->where('obra_id', $obra->id)
        ->whereRaw('UPPER(factura_uuid) = ?', [$uuid])
        ->exists();

    if ($tienePagos) {
        return redirect()
            ->route('obras.edit', ['obra' => $obra->id, 'tab' => 'facturacion'])
            ->with('error', 'No se puede desvincular la factura porque tiene pagos registrados en esta obra.');
    }

    $registro->update(['obra_id' => null]);

    return redirect()
        ->route('obras.edit', ['obra' => $obra->id, 'tab' => 'facturacion'])
        ->with('success', 'Factura desvinculada de la obra.');
}

private function validarContextoCapturaCombustible(Request $request, Obra $obra, VehiculoEmpleado $asignacion): VehiculoEmpleado
{
    $user = $request->user();
    abort_unless($user, 403);

    $contexto = app(AppMobileContextService::class);
    $usuarioApp = $user->usuarioApp;

    // Los administradores conservan acceso global; el residente debe tener la obra asignada.
    if (! $contexto->puedeVerTodasLasObrasResidente($user)) {
        abort_unless(
            $usuarioApp
            && $contexto->obrasDisponiblesResidente($user, $usuarioApp)
                ->contains(fn (Obra $obraDisponible) => (int) $obraDisponible->id === (int) $obra->id),
            403,
            'No tienes acceso a esta obra.'
        );
    }

    $asignacionActiva = VehiculoEmpleado::query()
        ->whereKey($asignacion->id)
        ->where('vehiculo_id', $asignacion->vehiculo_id)
        ->whereDate('fecha_asignacion', '<=', now()->toDateString())
        ->where(function ($query) {
            $query->whereNull('fecha_fin')
                ->orWhereDate('fecha_fin', '>=', now()->toDateString());
        })
        ->whereHas('empleado', function ($query) {
            $query->whereNotNull('id_Empleado');
        })
        ->first();

    abort_unless($asignacionActiva, 422, 'El vehículo no tiene una asignación activa.');

    $empleadoActivoEnObra = ObraEmpleado::query()
        ->where('obra_id', $obra->id)
        ->where('empleado_id', $asignacionActiva->empleado_id)
        ->where('activo', true)
        ->where(function ($query) {
            $query->whereNull('fecha_alta')
                ->orWhereDate('fecha_alta', '<=', now()->toDateString());
        })
        ->where(function ($query) {
            $query->whereNull('fecha_baja')
                ->orWhereDate('fecha_baja', '>=', now()->toDateString());
        })
        ->exists();

    abort_unless($empleadoActivoEnObra, 422, 'El vehículo no está asignado a esta obra.');

    return $asignacionActiva->loadMissing(['vehiculo', 'empleado']);
}
public function storeVehiculoCombustible(Request $request, Obra $obra, VehiculoEmpleado $asignacion, InterventionImageOptimizer $imageOptimizer)
{
    $validado = $this->validarDatosCapturaCombustible($request, $obra, $asignacion);
    $data = $validado['data'];
    $asignacion = $validado['asignacion'];

    DB::transaction(function () use ($request, $data, $obra, $asignacion, $imageOptimizer) {
        $fotoPath = $imageOptimizer->optimizeAndStore($data['foto'], 'vehiculos/km-logs', 'public', ['max_width' => 1920, 'max_height' => 1920, 'quality' => 80]);
        $ticketPath = $request->hasFile('foto_ticket_gasolina')
            ? $imageOptimizer->optimizeAndStore($data['foto_ticket_gasolina'], 'vehiculos/gasolina-tickets', 'public', ['max_width' => 1920, 'max_height' => 1920, 'quality' => 80])
            : null;

        VehiculoEmpleadoKmLog::create([
            'vehiculo_empleado_id' => $asignacion->id,
            'obra_id' => $obra->id,
            'fecha' => $data['fecha'],
            'km' => (int) $data['km'],
            'foto' => $fotoPath,
            'foto_ticket_gasolina' => $ticketPath,
            'monto_gasolina' => $data['monto_gasolina'] ?? null,
            'notas' => $data['notas'] ?? null,
            'capturado_por_user_id' => $request->user()->id,
            'origen' => VehiculoEmpleadoKmLog::ORIGEN_WEB_RESIDENTE,
        ]);

        $asignacion->update([
            'km_final' => (int) $data['km'],
        ]);
    });

    return redirect()
        ->route('obras.edit', ['obra' => $obra->id, 'tab' => 'vehiculos'])
        ->with('success', 'Kilometraje y gasolina registrados correctamente.');
}
public function updateVehiculoCombustible(Request $request, Obra $obra, VehiculoEmpleadoKmLog $log, InterventionImageOptimizer $imageOptimizer)
{
    abort_unless((int) $log->obra_id === (int) $obra->id, 404);

    $data = $request->validate([
        'km' => ['required', 'integer', 'min:0'],
        'fecha' => ['required', 'date'],
        'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        'foto_ticket_gasolina' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        'monto_gasolina' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        'notas' => ['nullable', 'string', 'max:500'],
    ]);

    $ultimoKm = VehiculoEmpleadoKmLog::query()
        ->whereKeyNot($log->id)
        ->whereHas('asignacion', fn ($query) => $query->where('vehiculo_id', $log->asignacion?->vehiculo_id))
        ->max('km');

    $asignacion = $log->asignacion;
    $minPermitido = max(
        (int) ($asignacion?->km_inicial ?? 0),
        (int) ($ultimoKm ?? 0)
    );

    if ((int) $data['km'] <= $minPermitido) {
        throw ValidationException::withMessages([
            'km' => "El kilometraje debe ser mayor a {$minPermitido}.",
        ]);
    }

    DB::transaction(function () use ($request, $data, $log, $imageOptimizer) {
        $updates = [
            'fecha' => $data['fecha'],
            'km' => (int) $data['km'],
            'monto_gasolina' => $data['monto_gasolina'] ?? null,
            'notas' => $data['notas'] ?? null,
        ];

        if ($request->hasFile('foto')) {
            $updates['foto'] = $imageOptimizer->optimizeAndStore(
                $data['foto'],
                'vehiculos/km-logs',
                'public',
                ['max_width' => 1920, 'max_height' => 1920, 'quality' => 80]
            );
        }

        if ($request->hasFile('foto_ticket_gasolina')) {
            $updates['foto_ticket_gasolina'] = $imageOptimizer->optimizeAndStore(
                $data['foto_ticket_gasolina'],
                'vehiculos/gasolina-tickets',
                'public',
                ['max_width' => 1920, 'max_height' => 1920, 'quality' => 80]
            );
        }

        $log->update($updates);

        if ($log->asignacion) {
            $ultimoKmAsignacion = VehiculoEmpleadoKmLog::query()
                ->where('vehiculo_empleado_id', $log->vehiculo_empleado_id)
                ->max('km');
            $log->asignacion->update([
                'km_final' => max((int) ($log->asignacion->km_inicial ?? 0), (int) ($ultimoKmAsignacion ?? 0)),
            ]);
        }
    });

    return redirect()
        ->route('obras.edit', ['obra' => $obra->id, 'tab' => 'vehiculos'])
        ->with('success', 'Registro de kilometraje actualizado correctamente.');
}

public function destroyVehiculoCombustible(Obra $obra, VehiculoEmpleadoKmLog $log)
{
    abort_unless((int) $log->obra_id === (int) $obra->id, 404);

    $asignacion = $log->asignacion;

    DB::transaction(function () use ($log, $asignacion) {
        $log->delete();

        if ($asignacion) {
            $ultimoKmAsignacion = VehiculoEmpleadoKmLog::query()
                ->where('vehiculo_empleado_id', $asignacion->id)
                ->max('km');
            $asignacion->update([
                'km_final' => max((int) ($asignacion->km_inicial ?? 0), (int) ($ultimoKmAsignacion ?? 0)),
            ]);
        }
    });

    return redirect()
        ->route('obras.edit', ['obra' => $obra->id, 'tab' => 'vehiculos'])
        ->with('success', 'Registro de kilometraje eliminado correctamente.');
}
private function validarDatosCapturaCombustible(Request $request, Obra $obra, VehiculoEmpleado $asignacion): array
{
    $asignacion = $this->validarContextoCapturaCombustible($request, $obra, $asignacion);

    $data = $request->validate([
        'km' => ['required', 'integer', 'min:0'],
        'fecha' => ['required', 'date'],
        'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        'foto_ticket_gasolina' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        'monto_gasolina' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        'notas' => ['nullable', 'string', 'max:500'],
    ]);

    $ultimoKm = VehiculoEmpleadoKmLog::query()
        ->whereHas('asignacion', fn ($query) => $query->where('vehiculo_id', $asignacion->vehiculo_id))
        ->max('km');

    $minPermitido = max(
        (int) ($asignacion->km_inicial ?? 0),
        (int) ($ultimoKm ?? 0)
    );

    if ((int) $data['km'] <= $minPermitido) {
        throw ValidationException::withMessages([
            'km' => "El kilometraje debe ser mayor a {$minPermitido}.",
        ]);
    }

    return [
        'data' => $data,
        'asignacion' => $asignacion,
    ];
}
public function relacionarCfdis(Request $request, Obra $obra)
{
    $validated = $request->validate([
        'cfdis' => ['required', 'array', 'min:1'],
        'cfdis.*' => ['string'], // Ahora recibimos UUIDs
    ]);

    $uuids = $validated['cfdis'];

    \App\Models\SatCfdi::whereIn('uuid', $uuids)
        ->update([
            'obra_id' => $obra->id,
        ]);

    \App\Models\SatFactura::whereIn('uuid', $uuids)
        ->update([
            'obra_id' => $obra->id,
        ]);

    return response()->json([
        'ok' => true,
        'message' => 'Facturas relacionadas correctamente.',
        'total' => count($uuids),
    ]);
}
}





