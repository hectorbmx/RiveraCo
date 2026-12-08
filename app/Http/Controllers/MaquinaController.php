<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Maquina;
use App\Models\ReposicionCajaChicaGasto;
use App\Models\InventarioDocumentoDetalle;
use App\Models\Almacen;
use App\Models\ObraMaquinaRegistro;
use App\Services\Maquinas\MaquinaService;
use App\Models\EmpresaConfig;
use App\Models\Obra;
use App\Models\ObraMaquina;
use App\Services\Maquinas\GiraldaBoteService;
use App\Services\Maquinas\PreventivoMaquinaService;
use App\Services\Maquinas\MaquinaHorometroService;
use App\Services\Maquinas\MaquinaHorasService;
use App\Services\Maquinas\MaquinaUbicacionService;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Schema;
use App\Services\Maquinas\MaquinaHorometroConsolidacionService;


class MaquinaController extends Controller
{
    //
public function index(Request $request, PreventivoMaquinaService $preventivoService, MaquinaHorometroService $horometroService)
{
    $search = trim((string) $request->query('search', ''));
    $sort = (string) $request->query('sort', '');
    $direction = strtolower((string) $request->query('direction', 'asc')) === 'desc' ? 'desc' : 'asc';
    $sortableColumns = [
        'nombre' => 'nombre',
        'estado' => 'estado',
        'ubicacion' => 'ubicacion',
    ];
    // KPIs
    $total = Maquina::count();

    $porUbicacion = Maquina::query()
        ->selectRaw('ubicacion, COUNT(*) as total')
        ->groupBy('ubicacion')
        ->pluck('total', 'ubicacion'); // ['en_patio' => 10, ...]

    $asignadas = Maquina::query()
        ->whereHas('asignacionAbierta', function ($q) {
            $q->where('estado', 'activa')->whereNull('fecha_fin');
        })
        ->count();

    // Lista
    $maquinasQuery = Maquina::query()
        ->with(['asignacionActiva.obra:id,nombre', 'asignacionesAbiertas.obra' => fn ($q) => $q->withTrashed()->select('id', 'nombre', 'estatus_nuevo', 'deleted_at'), 'seguros'])
        ->when($search !== '', function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('codigo', 'like', "%{$search}%")
                  ->orWhere('nombre', 'like', "%{$search}%")
                  ->orWhere('tipo', 'like', "%{$search}%")
                  ->orWhere('marca', 'like', "%{$search}%")
                  ->orWhere('modelo', 'like', "%{$search}%")
                  ->orWhere('numero_serie', 'like', "%{$search}%")
                  ->orWhere('placas', 'like', "%{$search}%")
                  ->orWhere('estado', 'like', "%{$search}%")
                  ->orWhere('ubicacion', 'like', "%{$search}%")
                  ->orWhereHas('asignacionAbierta.obra', function ($obraQuery) use ($search) {
                      $obraQuery->where('nombre', 'like', "%{$search}%");
                  });
            });
        });

    if (array_key_exists($sort, $sortableColumns)) {
        $maquinasQuery->orderBy($sortableColumns[$sort], $direction)
            ->orderBy('codigo')
            ->orderBy('nombre');
    } else {
        $maquinasQuery->orderBy('codigo')
            ->orderBy('nombre');
    }

    $herramientaDisponible = Schema::hasTable('giralda_bote_asignaciones');
    if ($herramientaDisponible) {
        $maquinasQuery->with('asignacionActiva.botesAbiertos.bote.herramienta')
            ->withCount(['asignacionesAbiertas as asignaciones_vigentes_count' => fn ($query) => $query->activas()]);
    }
    $maquinas = $maquinasQuery->get();
    $maquinas->each(fn ($maquina) => $maquina->setRelation('asignacionAbierta', $maquina->asignacionesAbiertas->first()));

    $botes = app(GiraldaBoteService::class);
    $maquinasCompatibles = $maquinas->filter(fn (Maquina $maquina) => $botes->admiteBotes($maquina))->keyBy('id');
    $opcionesHerramienta = $herramientaDisponible && $request->user()?->can('maquinas.asignar_obra.access')
        && $maquinasCompatibles->contains(fn (Maquina $maquina) => (int) $maquina->asignaciones_vigentes_count === 1)
        ? $botes->opciones()
        : collect();

    $config = EmpresaConfig::first();
    $preventivos = $preventivoService->calcularParaColeccion($maquinas, $config);
    $horometrosActuales = $maquinas
        ->mapWithKeys(fn (Maquina $maquina) => [$maquina->id => $horometroService->horometroActual($maquina)])
        ->all();
    $fechasUltimasLecturas = $maquinas
        ->mapWithKeys(function (Maquina $maquina) use ($horometroService) {
            $fecha = $horometroService->fechaUltimaLectura($maquina);

            return [$maquina->id => $fecha?->toDateString()];
        })
        ->all();

    $obrasDisponibles = Obra::query()
        ->whereNotIn('estatus_nuevo', [
            Obra::ESTATUS_TERMINADA,
            Obra::ESTATUS_CANCELADA,
        ])
        ->orderBy('nombre')
        ->get(['id', 'nombre', 'clave_obra']);

    $obrasParaAjusteHorometro = Obra::query()
        ->where('estatus_nuevo', '!=', Obra::ESTATUS_CANCELADA)
        ->orderBy('nombre')
        ->get(['id', 'nombre', 'clave_obra']);

    return view('maquinas.index', compact(
        'maquinas',
        'total',
        'porUbicacion',
        'asignadas',
        'preventivos',
        'horometrosActuales',
        'fechasUltimasLecturas',
        'search',
        'sort',
        'direction',
        'obrasDisponibles',
        'obrasParaAjusteHorometro',
        'herramientaDisponible',
        'maquinasCompatibles',
        'opcionesHerramienta'
    ));
}
public function show(
    Request $request,
    Maquina $maquina,
    MaquinaHorometroConsolidacionService $consolidacionService,
    PreventivoMaquinaService $preventivoService
)
{
    $tab = $request->query('tab', 'general');
    $preventivo = $preventivoService->calcularParaColeccion(
        collect([$maquina]),
        EmpresaConfig::first()
    )[$maquina->id] ?? null;
    $combustiblesMaquina = collect();
    $resumenCombustibleMensual = collect();
    $lecturasHorometro = collect();
    $resumenHorometro = [
        'lecturas' => 0,
        'validas' => 0,
        'duplicadas' => 0,
        'menores' => 0,
        'avance_valido' => 0,
        'fuentes' => [],
    ];

    // Siempre cargamos la asignación activa + obra (para mostrar contexto)
    $maquina->load(['asignacionActiva.obra', 'asignacionesAbiertas.obra' => fn ($q) => $q->withTrashed()->select('id', 'nombre', 'estatus_nuevo', 'deleted_at')]);

    if ($tab === 'fotos') {
        $maquina->load([
            'fotos' => fn ($q) => $q->with('usuario:id,name')->latest()->orderByDesc('id'),
        ]);
    }

    if ($tab === 'documentacion') {
        abort_unless($request->user()->can('documentos_maquinas_view.access'), 403);
        $maquina->load([
            'documentos' => fn ($q) => $q->with('usuario:id,name')->latest()->orderByDesc('id'),
        ]);
    }

    if ($tab === 'servicios') {
        $maquina->load([
            'mantenimientos' => fn($q) => $q->with('mecanico')->latest()->limit(50),
        ]);
    }

    if ($tab === 'obras') {
        $maquina->load([
            'asignaciones' => fn($q) => $q->with('obra')->orderByDesc('fecha_inicio'),
        ]);
    }

    if ($tab === 'seguros') {
        $maquina->load([
            'seguros' => fn($q) => $q->orderByDesc('vigencia_hasta'),
        ]);
    }

        if (in_array($tab, ['combustible', 'horometro'], true)) {
        $combustiblesMaquina = InventarioDocumentoDetalle::query()
            ->with(['documento.obra', 'producto'])
            ->where('maquina_id', $maquina->id)
            ->whereHas('producto', fn ($q) => $q->where('sku', 'OC-AUTO-000019'))
            ->whereHas('documento', fn($q) => $q
                ->where('tipo', 'salida')
                ->where('estado', 'aplicado')
                ->where('almacen_id', Almacen::query()
                    ->where(function ($almacenQuery) {
                        $almacenQuery->where('nombre', 'like', '%Giralda%')
                            ->orWhere('codigo', 'like', '%GIRALDA%')
                            ->orWhere('codigo', 'like', 'GL%');
                    })
                    ->orderByDesc('activo')
                    ->orderBy('id')
                    ->value('id') ?? 0))
            ->orderByDesc('documento_id')
            ->orderByDesc('id')
            ->get();

        $lecturasHorometro = $consolidacionService->consolidar($maquina);
        $resumenHorometro = $consolidacionService->resumen($maquina);

        $anioCombustible = now()->year;
        $nombresMeses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        $resumenCombustibleMensual = collect(range(1, 12))->map(function (int $mes) use ($combustiblesMaquina, $lecturasHorometro, $anioCombustible, $nombresMeses) {
            $salidasMes = $combustiblesMaquina->filter(function ($detalle) use ($anioCombustible, $mes) {
                $fecha = $detalle->documento?->fecha;

                return $fecha?->year === $anioCombustible && $fecha?->month === $mes;
            });

            $lecturasMes = $lecturasHorometro->filter(fn (array $lectura) =>
                $lectura['estado'] === 'valida'
                && $lectura['fecha']?->year === $anioCombustible
                && $lectura['fecha']?->month === $mes
            );

            return [
                'mes' => $nombresMeses[$mes - 1],
                'litros' => round((float) $salidasMes->sum('cantidad'), 3),
                'importe' => round((float) $salidasMes->sum(fn ($detalle) => (float) $detalle->cantidad * (float) $detalle->costo_unitario), 2),
                'horas' => round((float) $lecturasMes->sum('avance_valido'), 2),
            ];
        })->values();
    }
if ($tab === 'kardex') {
        $maquina->load([
            'movimientos' => fn($q) => $q
                ->with(['obra:id,nombre', 'user:id,name'])
                ->orderByDesc('fecha_evento'),
        ]);
    }

    return view('maquinas.show', compact(
        'maquina',
        'tab',
        'preventivo',
        'combustiblesMaquina',
        'resumenCombustibleMensual',
        'lecturasHorometro',
        'resumenHorometro'
    ));
}

public function updateGeneral(Request $request, Maquina $maquina)
{
    $data = $request->validate([
        'codigo'         => ['nullable', 'string', 'max:50'],
        'nombre'         => ['required', 'string', 'max:120'],
        'tipo'           => ['nullable', 'string', 'max:120'],
        'marca'          => ['nullable', 'string', 'max:80'],
        'modelo'         => ['nullable', 'string', 'max:80'],
        'numero_serie'   => ['nullable', 'string', 'max:120'],
        'placas'         => ['nullable', 'string', 'max:30'],
        'color'          => ['nullable', 'string', 'max:50'],
        'horometro_base' => ['nullable', 'numeric', 'min:0'],
        'notas'          => ['nullable', 'string', 'max:2000'],
    ]);

    $maquina->update($data);

    return redirect()
        ->route('maquinas.show', ['maquina' => $maquina->id, 'tab' => 'general'])
        ->with('success', 'Datos generales de la máquina actualizados.');
}
public function cambiarEstado(Request $request, Maquina $maquina, MaquinaService $svc)
{
    \Log::info('MAQUINA cambiarEstado HIT', [
  'maquina_id' => $maquina->id,
  'estado_actual' => $maquina->estado,
  'payload' => $request->all(),
]);
    $data = $request->validate([
        'estado' => ['required', 'string'],
        'motivo' => ['nullable', 'string', 'max:190'],
        'notas'  => ['nullable', 'string', 'max:2000'],
    ]);

    $asig = $maquina->asignacionActiva;
    $obraId = $asig?->obra_id;
    $obraMaquinaId = $asig?->id;

    try {
        $svc->cambiarEstado(
            maquina: $maquina,
            nuevoEstado: $data['estado'],
            obraId: $obraId,
            obraMaquinaId: $obraMaquinaId,
            motivo: $data['motivo'] ?? null,
            notas: $data['notas'] ?? null
        );

        return back()->with('success', 'Estado actualizado correctamente.');
    } catch (\Throwable $e) {
        // return back()->withErrors(['general' => $e->getMessage()]);
        
    }
}
public function opcionesUbicacion(Request $request, string $maquina, MaquinaUbicacionService $ubicaciones)
{
    return response()->json(['ok' => true, 'data' => $ubicaciones->consultar((int) $maquina, $request->user())]);
}

public function cambiarUbicacion(Request $request, string $maquina, MaquinaUbicacionService $ubicaciones)
{
    try {
        $operacion = $ubicaciones->guardar((int) $maquina, $request->except(['_token', '_method']), $request->user(), 'web_maquinas');
    } catch (ConflictHttpException $error) {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'code' => 'contexto_maquina_cambio', 'message' => $error->getMessage()], 409);
        }

        return back()->withErrors(['general' => $error->getMessage()])->withInput();
    } catch (ValidationException $error) {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $error->getMessage(), 'errors' => $error->errors()], 422);
        }
        throw $error;
    }
    if ($request->expectsJson()) {
        $data = $ubicaciones->consultar((int) $maquina, $request->user());
        $data['operacion'] = $operacion;

        return response()->json(['ok' => true, 'message' => 'Ubicación actualizada correctamente.', 'data' => $data]);
    }

    return back()->with('success', 'Ubicación actualizada correctamente.');
}

public function toggleServicio(Request $request, Maquina $maquina, MaquinaService $svc)
{
    // Solo operativa <-> fuera_servicio
    if (!in_array($maquina->estado, ['operativa', 'fuera_servicio'], true)) {
        return back()->withErrors(['general' => 'Este estado no se puede cambiar desde aquí.']);
    }

    $data = $request->validate([
        'motivo' => ['nullable', 'string', 'max:190'],
        'notas'  => ['nullable', 'string', 'max:2000'],
    ]);

    $nuevo = $maquina->estado === 'operativa' ? 'fuera_servicio' : 'operativa';

    // Contexto para el log (si está asignada a obra)
    $asig = $maquina->asignacionActiva; // relación existente
    $obraId = $asig?->obra_id;
    $obraMaquinaId = $asig?->id;

    try {
        $svc->cambiarEstado(
            maquina: $maquina,
            nuevoEstado: $nuevo,
            obraId: $obraId,
            obraMaquinaId: $obraMaquinaId,
            motivo: $data['motivo'] ?? null,
            notas: $data['notas'] ?? null
        );

        return back()->with('success', 'Estado actualizado correctamente.');
    } catch (\Throwable $e) {
        return back()->withErrors(['general' => $e->getMessage()]);
    }
}
public function guardarHoras(Request $request, Maquina $maquina, MaquinaHorasService $horasService)
{
    abort_unless($request->user()?->can('maquinas.horas.create.access'), 403);

    $asignacion = $maquina->asignacionActiva()->with('obra')->first();

    $data = $request->validate([
        'horometro_fin' => ['required', 'numeric', 'min:0'],
        'inicio'        => ['nullable', 'date'],
        'fin'           => ['nullable', 'date', 'after_or_equal:inicio'],
        'obra_id'       => ['nullable', 'exists:obras,id'],
        'fecha_registro' => [$asignacion ? 'nullable' : 'required', 'date'],
        'notas'         => ['nullable', 'string', 'max:500'],
    ]);

    try {
        $operacion = $horasService->guardarWeb($maquina, $data, $request->user());
        if ($operacion['tipo'] === 'registro_horas') {
            return back()->with('success', 'Horas registradas correctamente.');
        }
    } catch (\Throwable $e) {
        return back()
            ->withErrors(['horometro_fin' => $e->getMessage()])
            ->withInput();
    }

    return back()->with('success', 'Horometro ajustado correctamente.');
}

public function bajaDeObra(Request $request, Maquina $maquina, MaquinaService $maquinaService)
{
    abort_unless($request->user()?->can('baja_maquinas.access'), 403);

    $data = $request->validate([
        'fecha_fin' => ['nullable', 'date'],
    ]);

    $asignacion = app(\App\Services\Maquinas\MaquinaAsignacionService::class)->asignacionParaRetiro($maquina);

    if (! $asignacion) {
        return back()->withErrors([
            'general' => 'La máquina no tiene una asignación activa a una obra.',
        ]);
    }

    $obraNombre = $asignacion->obra?->nombre ?? 'la obra actual';

    try {
        $maquinaService->finalizarAsignacion($asignacion, [
            'fecha_fin' => $data['fecha_fin'] ?? now()->toDateString(),
        ]);

        return back()->with(
            'success',
            "La máquina fue dada de baja de {$obraNombre} y quedó en patio."
        );
    } catch (\Throwable $e) {
        return back()->withErrors([
            'general' => $e->getMessage(),
        ]);
    }
}
public function asignarObra(Request $request, Maquina $maquina, MaquinaService $maquinaService)
{
    $data = $request->validate([
        'obra_id'          => ['required', 'exists:obras,id'],
        'fecha_inicio'     => ['required', 'date'],
        'horometro_inicio' => ['required', 'numeric', 'min:0'],
        'notas'            => ['nullable', 'string', 'max:1000'],
        'bote_ids'         => ['sometimes', 'array', 'max:30'],
        'bote_ids.*'       => ['integer', 'distinct'],
    ]);
    abort_if(! empty($data['bote_ids']) && ! $request->user()->can('giralda.access'), 403);

    $obra = Obra::findOrFail($data['obra_id']);

    try {
        $maquinaService->asignarAObra($maquina, $obra, $data);

        return back()->with('success', "Máquina asignada correctamente a la obra '{$obra->nombre}'.");
    } catch (\Throwable $e) {
        return back()->withErrors(['general' => $e->getMessage()]);
    }
}

public function reservarHerramienta(Request $request, Maquina $maquina, int $asignacion, GiraldaBoteService $botes)
{
    abort_unless(Schema::hasTable('giralda_bote_asignaciones'), 503);

    $data = $request->validate([
        'bote_ids' => ['required', 'array', 'max:30'],
        'bote_ids.*' => ['required', 'integer', 'distinct'],
    ], ['bote_ids.required' => 'Selecciona al menos una herramienta.']);

    $vigentes = ObraMaquina::activas()->where('maquina_id', $maquina->id)->limit(2)->get();
    if ($vigentes->count() !== 1 || (int) $vigentes->first()->id !== $asignacion) {
        throw ValidationException::withMessages(['bote' => 'La máquina debe tener una sola asignación activa a la obra seleccionada.']);
    }

    $botes->reservar($vigentes->first(), $data['bote_ids'], $request->user()->id);

    return back()->with('success', 'Herramienta reservada. La salida física se confirma en Giralda.');
}

//para el desglose de pilas despues de seleccionar maquinas ** revisar codex
public function pilasActivasObra(Request $request, Obra $obra)
{
    abort_unless(
        $request->user()?->can('maquinas.asignar_obra.access'),
        403
    );

    $pilas = $obra->pilas()
        ->where('activo', true)
        ->withSum(
            'detallesComision as cantidad_ejecutada',
            'cantidad'
        )
        ->orderBy('numero_pila')
        ->get()
        ->map(function ($pila) {
            $programadas = (float) ($pila->cantidad_programada ?? 0);
            $ejecutadas  = (float) ($pila->cantidad_ejecutada ?? 0);
            $faltantes   = max($programadas - $ejecutadas, 0);

            return [
                'id' => $pila->id,
                'numero_pila' => $pila->numero_pila,
                'tipo' => $pila->tipo ?: '—',
                'cantidad_programada' => $programadas,
                'cantidad_ejecutada' => $ejecutadas,
                'cantidad_faltante' => $faltantes,

                'diametro_proyecto' => is_null($pila->diametro_proyecto)
                    ? null
                    : (float) $pila->diametro_proyecto,

                'profundidad_proyecto' => is_null($pila->profundidad_proyecto)
                    ? null
                    : (float) $pila->profundidad_proyecto,

                'ubicacion' => $pila->ubicacion ?: '—',
            ];
        })
        ->values();

    return response()->json([
        'obra' => [
            'id' => $obra->id,
            'clave' => $obra->clave_obra,
            'nombre' => $obra->nombre,
        ],
        'pilas' => $pilas,
        'resumen' => [
            'tipos_activos' => $pilas->count(),
            'programadas' => $pilas->sum('cantidad_programada'),
            'ejecutadas' => $pilas->sum('cantidad_ejecutada'),
            'faltantes' => $pilas->sum('cantidad_faltante'),
        ],
    ]);
}
}


