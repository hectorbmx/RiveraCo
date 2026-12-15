<?php

namespace App\Http\Controllers;

use App\Jobs\EnviarAvisoRequisicionMaterial;
use App\Models\Almacen;
use App\Models\Area;
use App\Models\DocumentoFirmante;
use App\Models\Empleado;
use App\Models\EmpresaRequisicionTipo;
use App\Models\InventarioStock;
use App\Models\Maquina;
use App\Models\Obra;
use App\Models\ObraRequisicion;
use App\Models\ObraPlaneacionGasto;
use App\Models\ObraRequisicionDetalle;
use App\Models\ObraRequisicionFolio;
use App\Models\User;
use App\Models\Vehiculo;
use App\Notifications\ObraRequisicionCreada;
use App\Services\ObraCivil\ObraCivilMaterialGroupResolver;
use App\Support\Inventario\UnidadMedidaCatalogo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

class ObraRequisicionController extends Controller
{
    public function index(Request $request, Obra $obra)
    {
        $requisiciones = $this->requisicionesDeObra($obra);
        $stats = $this->statsRequisiciones($requisiciones);

        return view('obras.requisiciones.index', compact('obra', 'requisiciones', 'stats'));
    }

    public function create(Request $request, Obra $obra)
    {
        $puedeElegirOrigen = !$obra->esObraCivil() && $obra->admiteExplosionInsumos();
        $desdeInsumos = $obra->esObraCivil()
            || ($puedeElegirOrigen && in_array($request->query('desde_insumos', $request->old('desde_insumos')), [1, '1'], true));
        $tiposRequisicion = EmpresaRequisicionTipo::query()
            ->when($desdeInsumos, fn ($query) => $query->where('origen_catalogo', 'giralda')
                ->where('item_type', 'producto')->where('requiere_catalogo', true))
            ->activos()
            ->ordenados()
            ->get();
        $partidasAnteriores = collect();
        if ($desdeInsumos) {
            $tipoAnterior = $tiposRequisicion->find((int) $request->old('tipo_requisicion_id'));
            $lineasAnteriores = collect($request->old('partidas', []))->filter(fn ($linea) => is_array($linea));
            if ($tipoAnterior && $lineasAnteriores->isNotEmpty()) {
                $insumos = $this->catalogoInsumosCiviles($obra, ['ids' => $lineasAnteriores->pluck('item_id')->map(fn ($id) => (int) $id)])->keyBy('id');
                $partidasAnteriores = $lineasAnteriores->filter(fn (array $linea) => $insumos->has((int) ($linea['item_id'] ?? 0)))
                    ->map(fn (array $linea) => [
                        ...$insumos->get((int) $linea['item_id']),
                        'quantity' => $linea['cantidad_solicitada'] ?? 1,
                        'material_comercial_id' => $linea['material_comercial_id'] ?? null,
                    ])->values();
            }
        }
        [$maquinas, $vehiculos] = $this->catalogosEquipos();

        return view('obras.requisiciones.create', [
            'obra' => $obra, 'tiposRequisicion' => $tiposRequisicion, 'maquinas' => $maquinas, 'vehiculos' => $vehiculos,
            'partidasPresupuestales' => $this->partidasPresupuestales($obra)->get(),
            'desdeInsumos' => $desdeInsumos,
            'puedeElegirOrigen' => $puedeElegirOrigen,
            'partidasAnteriores' => $partidasAnteriores,
        ]);
    }

    public function catalogo(Request $request, Obra $obra)
    {
        $data = $request->validate([
            'tipo_id' => ['nullable', 'integer', 'exists:empresa_requisicion_tipos,id'],
            'q' => ['nullable', 'string', 'max:120'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'desde_insumos' => ['nullable', 'boolean'],
        ]);

        if (empty($data['tipo_id'])) {
            return response()->json([
                'tipo' => null,
                'items' => [],
            ]);
        }

        $tipo = EmpresaRequisicionTipo::query()
            ->with('almacen:id,nombre,codigo')
            ->whereKey($data['tipo_id'])
            ->where('activo', true)
            ->firstOrFail();

        $catalogoOptions = [
            'q' => trim((string) ($data['q'] ?? '')),
            'limit' => (int) ($data['limit'] ?? 100),
            'page' => (int) ($data['page'] ?? 1),
        ];

        $desdeInsumos = $this->usarExplosionInsumos($obra, (bool) ($data['desde_insumos'] ?? false));
        if ($desdeInsumos) {
            abort_unless($this->esCatalogoMaterialesGiralda($tipo) && $tipo->requiere_catalogo, 404);
        }
        $items = $desdeInsumos
            ? $this->catalogoInsumosCiviles($obra, $catalogoOptions)
            : $this->itemsCatalogo($tipo, $obra, $catalogoOptions);

        return response()->json([
            'tipo' => [
                'id' => $tipo->id,
                'codigo' => $tipo->codigo,
                'numero_catalogo' => $tipo->numero_catalogo,
                'nombre' => $desdeInsumos ? 'Materiales de la obra' : $tipo->nombre,
                'descripcion' => $tipo->descripcion,
                'origen_catalogo' => $desdeInsumos ? 'Explosión de insumos' : $tipo->origen_catalogo,
                'item_type' => $desdeInsumos ? ObraRequisicionDetalle::TIPO_INSUMO_CIVIL : $tipo->item_type,
                'requiere_catalogo' => (bool) $tipo->requiere_catalogo,
                'permite_manual' => (bool) $tipo->permite_manual,
                'almacen' => !$desdeInsumos && $tipo->almacen ? [
                    'id' => $tipo->almacen->id,
                    'codigo' => $tipo->almacen->codigo,
                    'nombre' => $tipo->almacen->nombre,
                ] : null,
            ],
            'items' => $items->values(),
        ]);
    }

    public function store(Request $request, Obra $obra)
    {
        $data = $request->validate([
            'tipo_requisicion_id' => ['required', 'integer', 'exists:empresa_requisicion_tipos,id'],
            'fecha_requerida' => ['nullable', 'date'],
            'planeacion_gasto_id' => ['nullable', 'integer', function ($attribute, $value, $fail) use ($obra) {
                if (!$this->partidasPresupuestales($obra)->whereKey($value)->exists()) {
                    $fail('Selecciona una partida presupuestal de esta obra.');
                }
            }],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'desde_insumos' => ['nullable', 'boolean'],
            'selected_items' => ['nullable', 'array'],
            'selected_items.*' => ['integer'],
            'selected_quantities' => ['nullable', 'array'],
            'selected_quantities.*' => ['nullable', 'numeric', 'min:0.001', 'max:999999.999'],
            'selected_equipo_tipo' => ['nullable', 'array'],
            'selected_equipo_tipo.*' => ['nullable', 'in:vehiculo,maquina'],
            'selected_vehiculo_id' => ['nullable', 'array'],
            'selected_vehiculo_id.*' => ['nullable', 'integer', 'exists:vehiculos,id'],
            'selected_maquina_id' => ['nullable', 'array'],
            'selected_maquina_id.*' => ['nullable', 'integer', 'exists:maquinas,id'],
            'partidas' => ['nullable', 'array'],
            'partidas.*.item_id' => ['required', 'integer'],
            'partidas.*.material_comercial_id' => ['nullable', 'integer', 'min:1'],
            'partidas.*.cantidad_solicitada' => ['required', 'numeric', 'min:0.001', 'max:999999.999'],
            'partidas.*.equipo_tipo' => ['nullable', 'in:vehiculo,maquina'],
            'partidas.*.vehiculo_id' => ['nullable', 'integer', 'exists:vehiculos,id'],
            'partidas.*.maquina_id' => ['nullable', 'integer', 'exists:maquinas,id'],
        ], [
            'tipo_requisicion_id.required' => 'Selecciona el tipo de requisicion.',
            'selected_items.array' => 'La seleccion de partidas no es valida.',
        ]);

        if (in_array((int) $obra->estatus_nuevo, [Obra::ESTATUS_TERMINADA, Obra::ESTATUS_CANCELADA], true)) {
            return back()
                ->withErrors(['obra_id' => 'No se pueden crear requisiciones para obras terminadas o canceladas.'])
                ->withInput();
        }

        $tipoSeleccionado = EmpresaRequisicionTipo::query()
            ->whereKey($data['tipo_requisicion_id'])
            ->where('activo', true)
            ->firstOrFail();

        $lineasEntrada = $this->lineasEntrada($data);
        $desdeInsumos = $this->usarExplosionInsumos($obra, (bool) ($data['desde_insumos'] ?? false));
        if ($desdeInsumos && (!$this->esCatalogoMaterialesGiralda($tipoSeleccionado) || !$tipoSeleccionado->requiere_catalogo)) {
            throw ValidationException::withMessages(['tipo_requisicion_id' => 'Selecciona el catálogo de materiales para requisitar insumos de esta obra.']);
        }

        $opciones = ['ids' => $lineasEntrada->pluck('item_id')];
        $catalogoItems = ($desdeInsumos ? $this->catalogoInsumosCiviles($obra, $opciones)
            : $this->itemsCatalogo($tipoSeleccionado, $obra, $opciones))->keyBy('id');
        $detallesSeleccionados = collect();

        if ($tipoSeleccionado->admiteCapturaManual()) {
            if ($lineasEntrada->isNotEmpty()) {
                throw ValidationException::withMessages(['partidas' => 'Captura los materiales sin seleccionar un catálogo.']);
            }
            $manual = $request->validate([
                'manuales' => ['required', 'array', 'min:1', 'max:100'],
                'manuales.*' => ['array:descripcion,unidad,cantidad'],
                'manuales.*.descripcion' => ['required', 'string', 'max:255'],
                'manuales.*.unidad' => ['required', 'string', 'max:30'],
                'manuales.*.cantidad' => ['required', 'numeric', 'decimal:0,3', 'between:0.001,999999.999'],
            ], [
                'manuales.required' => 'Agrega al menos un material fuera de catálogo.',
                'manuales.*.descripcion.required' => 'Describe cada material solicitado.',
                'manuales.*.unidad.required' => 'Indica la unidad de cada material.',
                'manuales.*.cantidad.required' => 'Indica la cantidad de cada material.',
            ]);
            $detallesSeleccionados = collect($manual['manuales'])->map(fn ($linea) => [
                'item_type' => 'manual', 'id' => null, 'label' => $linea['descripcion'],
                'descripcion_snapshot' => $linea['descripcion'], 'unidad' => $linea['unidad'],
                'cantidad_solicitada' => $linea['cantidad'],
            ]);
        } elseif ($request->has('manuales') || $tipoSeleccionado->item_type === 'manual') {
            throw ValidationException::withMessages(['manuales' => 'Este tipo de requisición no permite captura manual.']);
        }

        if ($tipoSeleccionado->requiere_catalogo) {
            $detallesSeleccionados = $lineasEntrada
                ->filter(fn (array $linea) => $catalogoItems->has($linea['item_id']))
                ->map(function (array $linea) use ($catalogoItems, $desdeInsumos) {
                    $item = $catalogoItems->get($linea['item_id']);
                    $item['cantidad_solicitada'] = $linea['cantidad_solicitada'];
                    $item['equipo'] = $this->resolverEquipo($linea, $item['item_type'] ?? null);

                    return $desdeInsumos ? $this->conPresentacionComercial($item, $linea) : $item;
                })
                ->values();

            if ($lineasEntrada->count() !== $detallesSeleccionados->count()) {
                return back()
                    ->withErrors(['selected_items' => 'La seleccion contiene partidas que ya no estan disponibles en el catalogo.'])
                    ->withInput();
            }

            if ($detallesSeleccionados->isEmpty()) {
                return back()
                    ->withErrors(['selected_items' => 'Selecciona al menos una partida para la requisicion.'])
                    ->withInput();
            }
            if ($detallesSeleccionados->filter(fn ($item) => isset($item['presentacion_comercial']))
                ->duplicates(fn ($item) => $item['id'] . ':' . $item['presentacion_comercial']['id'])->isNotEmpty()) {
                throw ValidationException::withMessages(['partidas' => 'Captura una sola cantidad por presentación de varilla.']);
            }
        }

        $requisicion = DB::transaction(function () use ($data, $obra, $detallesSeleccionados, $desdeInsumos) {
            $tipo = EmpresaRequisicionTipo::query()
                ->whereKey($data['tipo_requisicion_id'])
                ->where('activo', true)
                ->lockForUpdate()
                ->firstOrFail();

            $capturaManual = ($detallesSeleccionados->first()['item_type'] ?? null) === 'manual';
            if ($tipo->admiteCapturaManual() !== $capturaManual) {
                throw ValidationException::withMessages(['tipo_requisicion_id' => 'El tipo de requisición cambió. Vuelve a seleccionarlo.']);
            }

            if ($desdeInsumos) {
                Obra::query()->whereKey($obra->id)->lockForUpdate()->firstOrFail();
                $vigentes = $this->materialesCiviles($obra)->whereIn('id', $detallesSeleccionados->pluck('id'))->pluck('id');
                if ($detallesSeleccionados->pluck('id')->diff($vigentes)->isNotEmpty()) {
                    throw ValidationException::withMessages(['partidas' => 'Selecciona los materiales activos de esta obra.']);
                }
            }

            $anio = (int) now('America/Mexico_City')->format('Y');
            $anioCorto = now('America/Mexico_City')->format('y');

            $folioControl = ObraRequisicionFolio::query()
                ->where('obra_id', $obra->id)
                ->where('empresa_requisicion_tipo_id', $tipo->id)
                ->where('anio', $anio)
                ->lockForUpdate()
                ->first();

            if (! $folioControl) {
                $folioControl = ObraRequisicionFolio::create([
                    'obra_id' => $obra->id,
                    'empresa_requisicion_tipo_id' => $tipo->id,
                    'anio' => $anio,
                    'prefijo' => 'REQ',
                    'numero_catalogo' => $tipo->numero_catalogo,
                    'ultimo_consecutivo' => 0,
                ]);

                $folioControl = ObraRequisicionFolio::query()
                    ->whereKey($folioControl->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $consecutivo = ((int) $folioControl->ultimo_consecutivo) + 1;
            $folio = sprintf('%s-%s-%s-%04d', $folioControl->prefijo, $anioCorto, $tipo->numero_catalogo, $consecutivo);

            $folioControl->update([
                'numero_catalogo' => $tipo->numero_catalogo,
                'ultimo_consecutivo' => $consecutivo,
            ]);

            $requisicion = ObraRequisicion::create([
                'obra_id' => $obra->id,
                ...($desdeInsumos ? ['origen' => ObraRequisicion::ORIGEN_INSUMOS_CIVILES] : []),
                'empresa_requisicion_tipo_id' => $tipo->id,
                'obra_requisicion_folio_id' => $folioControl->id,
                'folio' => $folio,
                'anio' => $anio,
                'numero_catalogo' => $tipo->numero_catalogo,
                'consecutivo' => $consecutivo,
                'estado' => ObraRequisicion::ESTADO_PENDIENTE_REVISION,
                'fecha_solicitud' => now('America/Mexico_City')->toDateString(),
                'fecha_requerida' => $data['fecha_requerida'] ?? null,
                'planeacion_gasto_id' => $data['planeacion_gasto_id'] ?? null,
                'solicitado_por' => auth()->id(),
                'solicitado_at' => now(),
                'observaciones' => $data['observaciones'] ?? null,
            ]);

            foreach ($detallesSeleccionados as $item) {
                $this->crearDetalleDesdeCatalogo($requisicion, $item, (float) ($item['cantidad_solicitada'] ?? 1));
            }

            $permiso = Permission::query()->where('name', 'requisiciones.autorizar.access')
                ->where('guard_name', 'web')->first();
            $autorizadores = $permiso
                ? User::permission($permiso)
                    ->whereKeyNot($requisicion->solicitado_por)
                    ->whereDoesntHave('deniedPermissions', fn ($query) => $query->whereKey($permiso->id))
                    ->get()
                : collect();
            app(\App\Services\NotificationRecipients::class)->send('obra_requisicion_creada', $autorizadores,
                new ObraRequisicionCreada($obra, $requisicion), (int) $requisicion->solicitado_por);

            if ($requisicion->detalles()->whereIn('item_type', ObraRequisicionDetalle::TIPOS_COMPRABLES)->exists()) {
                // La cola de base de datos confirma el aviso junto con la requisición.
                EnviarAvisoRequisicionMaterial::dispatch($requisicion->id);
            }

            return $requisicion;
        });

        $partidas = $requisicion->detalles()->count();
        $mensajePartidas = $partidas === 1 ? '1 partida' : "{$partidas} partidas";

        if ($desdeInsumos) {
            return redirect()->route('obras.requisiciones.show', [$obra, $requisicion])
                ->with('success', "Requisición {$requisicion->folio} creada con {$mensajePartidas}.");
        }

        return redirect()
            ->route('obras.edit', ['obra' => $obra->id, 'tab' => 'requisiciones'])
            ->with('success', "Requisicion {$requisicion->folio} creada correctamente con {$mensajePartidas}.");
    }

    public function show(Obra $obra, ObraRequisicion $requisicion)
    {
        $requisicion = $this->requisicionDeObra($obra, $requisicion)->load('solicitudCompra');
        $editable = false;
        $modo = 'show';
        $catalogoItems = collect();
        [$maquinas, $vehiculos] = $this->catalogosEquipos();

        return view('obras.requisiciones.show_edit', compact('obra', 'requisicion', 'modo', 'editable', 'catalogoItems', 'maquinas', 'vehiculos') + [
            'partidasPresupuestales' => $partidasPresupuestales ?? collect(),
        ]);
    }

    public function edit(Obra $obra, ObraRequisicion $requisicion)
    {
        $requisicion = $this->requisicionDeObra($obra, $requisicion);
        $modo = 'edit';
        $editable = $requisicion->estado === ObraRequisicion::ESTADO_PENDIENTE_REVISION;
        $catalogoItems = $this->catalogoDisponibleParaEditar($requisicion, $obra, $editable);
        $partidasPresupuestales = $editable ? $this->partidasPresupuestales($obra)->get() : collect();
        [$maquinas, $vehiculos] = $this->catalogosEquipos();

        return view('obras.requisiciones.show_edit', compact('obra', 'requisicion', 'modo', 'editable', 'catalogoItems', 'maquinas', 'vehiculos') + [
            'partidasPresupuestales' => $partidasPresupuestales ?? collect(),
        ]);
    }

    public function imprimir(Obra $obra, ObraRequisicion $requisicion)
    {
        $requisicion = $this->requisicionDeObra($obra, $requisicion);
        $requisicion->load('autorizadoPor');

        $firmasImpresas = DocumentoFirmante::query()
            ->with('user:id,name')
            ->where('documento', 'obra_requisicion')
            ->whereIn('campo', [
                DocumentoFirmante::CAMPO_ELABORO,
                DocumentoFirmante::CAMPO_AUTORIZO,
                DocumentoFirmante::CAMPO_VOBO,
                'recibe',
            ])
            ->where('activo', true)
            ->get()
            ->keyBy('campo');

        if (! view()->exists('obras.requisiciones.imprimir')) {
            return response('Vista de impresion de requisicion pendiente de construir.', 501);
        }

        return view('obras.requisiciones.imprimir', compact('obra', 'requisicion', 'firmasImpresas'));
    }
    public function autorizar(Request $request, Obra $obra, ObraRequisicion $requisicion)
    {
        $data = $request->validate([
            'cantidades' => ['required_without:piezas', 'array', 'min:1'],
            'cantidades.*' => ['required', 'numeric', 'min:0', 'decimal:0,3'],
            'piezas' => ['required_without:cantidades', 'array', 'min:1'],
            'piezas.*' => ['required', 'integer', 'min:0', 'max:999999'],
        ]);
        app(\App\Services\Requisiciones\AutorizarRequisicionService::class)
            ->autorizar($obra->id, $requisicion->id, $request->user(), $data['cantidades'] ?? [], $data['piezas'] ?? []);

        return redirect()->route('obras.requisiciones.show', [$obra, $requisicion])
            ->with('success', 'Autorización registrada. Las cantidades restantes siguen pendientes de autorización.');
    }
    public function update(Request $request, Obra $obra, ObraRequisicion $requisicion)
    {
        return DB::transaction(function () use ($request, $obra, $requisicion) {
        $requisicion = ObraRequisicion::query()->whereKey($requisicion->id)->where('obra_id', $obra->id)->lockForUpdate()->firstOrFail();
        $requisicion = $this->requisicionDeObra($obra, $requisicion);

        if ($requisicion->estado !== ObraRequisicion::ESTADO_PENDIENTE_REVISION) {
            return redirect()
                ->route('obras.requisiciones.show', [$obra, $requisicion])
                ->with('error', 'Solo se pueden editar requisiciones pendientes de revision.');
        }

        $data = $request->validate([
            'fecha_requerida' => ['nullable', 'date'],
            'planeacion_gasto_id' => ['nullable', 'integer', function ($attribute, $value, $fail) use ($obra) {
                if (!$this->partidasPresupuestales($obra)->whereKey($value)->exists()) {
                    $fail('Selecciona una partida presupuestal de esta obra.');
                }
            }],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'detalles' => ['nullable', 'array'],
            'detalles.*.cantidad_solicitada' => ['required', 'numeric', 'min:0.001', 'max:999999.999'],
            'detalles.*.observaciones' => ['nullable', 'string', 'max:1000'],
            'detalles.*.equipo_tipo' => ['nullable', 'in:vehiculo,maquina'],
            'detalles.*.vehiculo_id' => ['nullable', 'integer', 'exists:vehiculos,id'],
            'detalles.*.maquina_id' => ['nullable', 'integer', 'exists:maquinas,id'],
        ], [
            'detalles.*.cantidad_solicitada.required' => 'La cantidad solicitada es obligatoria.',
            'detalles.*.cantidad_solicitada.min' => 'La cantidad solicitada debe ser mayor a cero.',
        ]);

        DB::transaction(function () use ($data, $requisicion) {
            $requisicion->update([
                'fecha_requerida' => $data['fecha_requerida'] ?? null,
                'planeacion_gasto_id' => array_key_exists('planeacion_gasto_id', $data) ? $data['planeacion_gasto_id'] : $requisicion->planeacion_gasto_id,
                'observaciones' => $data['observaciones'] ?? null,
            ]);

            $detallesInput = collect($data['detalles'] ?? []);

            foreach ($requisicion->detalles as $detalle) {
                $input = $detallesInput->get((string) $detalle->id, $detallesInput->get($detalle->id));

                if (! $input) {
                    continue;
                }

                $cantidad = $input['cantidad_solicitada'];
                if ($detalle->pesoPorPieza() > 0) {
                    if ((float) $cantidad !== (float) (int) $cantidad) {
                        throw ValidationException::withMessages(['detalles' => 'Captura piezas enteras para la varilla.']);
                    }
                    $cantidad = round($cantidad * $detalle->pesoPorPieza(), 3);
                    if ($cantidad > 999999.999 || $cantidad < 0.001) {
                        throw ValidationException::withMessages(['detalles' => 'El peso calculado está fuera del rango de la partida.']);
                    }
                }
                $detalle->update([
                    'cantidad_solicitada' => $cantidad,
                    'observaciones' => $input['observaciones'] ?? null,
                    ...$this->resolverEquipo($input, $detalle->item_type),
                ]);
            }
        });

        return redirect()
            ->route('obras.requisiciones.show', [$obra, $requisicion])
            ->with('success', "Requisicion {$requisicion->folio} actualizada correctamente.");
        }, 3);
    }
    public function storeDetalle(Request $request, Obra $obra, ObraRequisicion $requisicion)
    {
        return DB::transaction(function () use ($request, $obra, $requisicion) {
        $requisicion = ObraRequisicion::query()->whereKey($requisicion->id)->where('obra_id', $obra->id)->lockForUpdate()->firstOrFail();
        $requisicion = $this->requisicionDeObra($obra, $requisicion);

        if ($requisicion->estado !== ObraRequisicion::ESTADO_PENDIENTE_REVISION) {
            return redirect()
                ->route('obras.requisiciones.show', [$obra, $requisicion])
                ->with('error', 'Solo se pueden agregar partidas a requisiciones pendientes de revision.');
        }

        if (! $requisicion->tipo || ! $requisicion->tipo->requiere_catalogo) {
            return redirect()
                ->route('obras.requisiciones.edit', [$obra, $requisicion])
                ->with('error', 'Este tipo de requisicion no tiene catalogo disponible para agregar partidas.');
        }

        $data = $request->validate([
            'selected_items' => ['required_without:partidas', 'array', 'min:1'],
            'selected_items.*' => ['integer'],
            'selected_quantities' => ['nullable', 'array'],
            'selected_quantities.*' => ['nullable', 'numeric', 'min:0.001', 'max:999999.999'],
            'selected_equipo_tipo' => ['nullable', 'array'],
            'selected_equipo_tipo.*' => ['nullable', 'in:vehiculo,maquina'],
            'selected_vehiculo_id' => ['nullable', 'array'],
            'selected_vehiculo_id.*' => ['nullable', 'integer', 'exists:vehiculos,id'],
            'selected_maquina_id' => ['nullable', 'array'],
            'selected_maquina_id.*' => ['nullable', 'integer', 'exists:maquinas,id'],
            'partidas' => ['required_without:selected_items', 'array', 'min:1'],
            'partidas.*.item_id' => ['required', 'integer'],
            'partidas.*.cantidad_solicitada' => ['required', 'numeric', 'min:0.001', 'max:999999.999'],
            'partidas.*.equipo_tipo' => ['nullable', 'in:vehiculo,maquina'],
            'partidas.*.vehiculo_id' => ['nullable', 'integer', 'exists:vehiculos,id'],
            'partidas.*.maquina_id' => ['nullable', 'integer', 'exists:maquinas,id'],
        ], [
            'selected_items.required' => 'Selecciona al menos una partida para agregar.',
            'selected_items.min' => 'Selecciona al menos una partida para agregar.',
        ]);

        $lineasEntrada = $this->lineasEntrada($data);
        $desdeInsumos = $requisicion->esDeInsumosCiviles();
        $opciones = ['ids' => $lineasEntrada->pluck('item_id')];
        $catalogoItems = ($desdeInsumos ? $this->catalogoInsumosCiviles($obra, $opciones)
            : $this->itemsCatalogo($requisicion->tipo, $obra, $opciones))->keyBy('id');
        $itemsExistentes = $desdeInsumos
            ? $requisicion->detalles->pluck('obra_civil_insumo_id')
            : $requisicion->detalles->where('item_type', $requisicion->tipo->item_type)->pluck('item_id');
        $itemsExistentes = $itemsExistentes->map(fn ($itemId) => (int) $itemId);

        $permitirDuplicados = !$desdeInsumos && $requisicion->tipo->item_type === 'producto';
        $detallesSeleccionados = $lineasEntrada
            ->reject(fn (array $linea) => ! $permitirDuplicados && $itemsExistentes->contains($linea['item_id']))
            ->filter(fn (array $linea) => $catalogoItems->has($linea['item_id']))
            ->map(function (array $linea) use ($catalogoItems, $desdeInsumos) {
                $item = $catalogoItems->get($linea['item_id']);
                $item['cantidad_solicitada'] = $linea['cantidad_solicitada'];
                $item['equipo'] = $this->resolverEquipo($linea, $item['item_type'] ?? null);
                return $desdeInsumos ? $this->conPresentacionComercial($item, $linea) : $item;
            })
            ->values();

        if ($lineasEntrada->contains(fn (array $linea) => ! $catalogoItems->has($linea['item_id']))) {
            return back()
                ->withErrors(['selected_items' => 'La seleccion contiene partidas que ya no estan disponibles en el catalogo.'])
                ->withInput();
        }

        if ($detallesSeleccionados->isEmpty()) {
            return back()
                ->withErrors(['selected_items' => 'Las partidas seleccionadas ya estan en la requisicion.'])
                ->withInput();
        }

        DB::transaction(function () use ($requisicion, $detallesSeleccionados) {
            foreach ($detallesSeleccionados as $item) {
                $this->crearDetalleDesdeCatalogo($requisicion, $item, (float) ($item['cantidad_solicitada'] ?? 1));
            }
        });

        $cantidad = $detallesSeleccionados->count();
        $mensaje = $cantidad === 1 ? '1 partida agregada correctamente.' : "{$cantidad} partidas agregadas correctamente.";

        return redirect()
            ->route('obras.requisiciones.edit', [$obra, $requisicion])
            ->with('success', $mensaje);
        }, 3);
    }
    public function destroyDetalle(Obra $obra, ObraRequisicion $requisicion, ObraRequisicionDetalle $detalle)
    {
        return DB::transaction(function () use ($obra, $requisicion, $detalle) {
        $requisicion = ObraRequisicion::query()->whereKey($requisicion->id)->where('obra_id', $obra->id)->lockForUpdate()->firstOrFail();
        $requisicion = $this->requisicionDeObra($obra, $requisicion);
        abort_unless((int) $detalle->obra_requisicion_id === (int) $requisicion->id, 404);

        if ($requisicion->estado !== ObraRequisicion::ESTADO_PENDIENTE_REVISION) {
            return redirect()
                ->route('obras.requisiciones.show', [$obra, $requisicion])
                ->with('error', 'Solo se pueden eliminar partidas de requisiciones pendientes de revision.');
        }

        $totalDetalles = $requisicion->detalles()->count();

        if ($totalDetalles <= 1) {
            $folio = $requisicion->folio;
            $requisicion->delete();

            return redirect()
                ->route('obras.edit', ['obra' => $obra->id, 'tab' => 'requisiciones'])
                ->with('success', "Se elimino la ultima partida y tambien la requisicion {$folio}.");
        }

        $detalle->delete();

        return redirect()
            ->route('obras.requisiciones.edit', [$obra, $requisicion])
            ->with('success', 'Partida eliminada correctamente.');
        }, 3);
    }
    private function crearDetalleDesdeCatalogo(ObraRequisicion $requisicion, array $item, ?float $cantidad = null): void
    {
        $cantidadSolicitada = max(0.001, (float) ($cantidad ?? $item['cantidad_solicitada'] ?? 1));

        $requisicion->detalles()->create([
            'item_type' => $item['item_type'],
            'item_id' => $item['id'],
            ...array_intersect_key($item, ['obra_civil_insumo_id' => true, 'presentacion_comercial' => true]),
            'descripcion' => $item['label'],
            'descripcion_snapshot' => $item['descripcion_snapshot'],
            'unidad' => $item['unidad'] ?? $this->unidadCatalogo($item['item_type'] ?? null),
            'cantidad_solicitada' => $cantidadSolicitada,
            'cantidad_surtida' => 0,
            'estado' => 'pendiente',
            ...($item['equipo'] ?? [
                'equipo_tipo' => null,
                'vehiculo_id' => null,
                'maquina_id' => null,
                'equipo_nombre_snapshot' => null,
                'equipo_identificador_snapshot' => null,
            ]),
        ]);
    }

    private function lineasEntrada(array $data)
    {
        if (! empty($data['partidas'])) {
            return collect($data['partidas'])
                ->map(fn (array $linea) => [
                    'item_id' => (int) $linea['item_id'],
                    'material_comercial_id' => $linea['material_comercial_id'] ?? null,
                    'cantidad_solicitada' => (float) $linea['cantidad_solicitada'],
                    'equipo_tipo' => $linea['equipo_tipo'] ?? null,
                    'vehiculo_id' => $linea['vehiculo_id'] ?? null,
                    'maquina_id' => $linea['maquina_id'] ?? null,
                ])
                ->values();
        }

        return collect($data['selected_items'] ?? [])
            ->map(fn ($itemId) => (int) $itemId)
            ->filter()
            ->unique()
            ->map(fn (int $itemId) => [
                'item_id' => $itemId,
                'cantidad_solicitada' => max(0.001, (float) (($data['selected_quantities'][$itemId] ?? 1) ?: 1)),
                'equipo_tipo' => $data['selected_equipo_tipo'][$itemId] ?? null,
                'vehiculo_id' => $data['selected_vehiculo_id'][$itemId] ?? null,
                'maquina_id' => $data['selected_maquina_id'][$itemId] ?? null,
            ])
            ->values();
    }

    private function usarExplosionInsumos(Obra $obra, bool $solicitada): bool
    {
        if ($solicitada && !$obra->admiteExplosionInsumos()) {
            throw ValidationException::withMessages(['desde_insumos' => 'Esta obra no tiene una explosión de insumos disponible.']);
        }

        return $obra->esObraCivil() || $solicitada;
    }

    private function materialesCiviles(Obra $obra): HasMany
    {
        return $obra->obraCivilInsumos()->where('is_active', true)->where('tipo', 'material');
    }

    private function catalogoInsumosCiviles(Obra $obra, array $opciones = []): Collection
    {
        $termino = $opciones['q'] ?? '';
        $resolver = app(ObraCivilMaterialGroupResolver::class);
        return $this->materialesCiviles($obra)
            ->whereNotNull('unidad')->where('unidad', '<>', '')
            ->when(isset($opciones['ids']), fn ($q) => $q->whereIn('id', $opciones['ids']))
            ->when($termino !== '', fn ($q) => $q->where(fn ($buscar) => $buscar
                ->where('codigo', 'like', "%{$termino}%")->orWhere('concepto', 'like', "%{$termino}%")
                ->orWhere('unidad', 'like', "%{$termino}%")))
            ->when(isset($opciones['limit']), fn ($q) => $q->forPage($opciones['page'] ?? 1, $opciones['limit']))
            ->orderBy('codigo')->orderBy('id')->get()
            ->map(fn ($insumo) => [
                'id' => $insumo->id,
                'item_type' => ObraRequisicionDetalle::TIPO_INSUMO_CIVIL,
                'obra_civil_insumo_id' => $insumo->id,
                'label' => $insumo->concepto,
                'unidad' => $insumo->unidad,
                'subtitle' => "{$insumo->codigo} / {$insumo->unidad}",
                'descripcion_snapshot' => "{$insumo->codigo} · {$insumo->concepto}",
                'presentaciones' => in_array(UnidadMedidaCatalogo::equivalente($insumo->unidad), ['KG', 'TON'], true)
                    ? $resolver->commercialMaterialsFor($insumo)
                        ->where('unidad_compra', 'PZA')
                        ->map(fn ($material) => [
                            'id' => $material->id,
                            'sku' => $material->sku,
                            'descripcion' => $material->descripcion,
                            'peso_por_pieza' => (float) ($material->peso_por_pieza ?: $material->factor_conversion),
                        ])->filter(fn ($material) => $material['peso_por_pieza'] > 0)->values()
                    : collect(),
            ]);
    }

    private function conPresentacionComercial(array $item, array $linea): array
    {
        $id = $linea['material_comercial_id'] ?? null;
        if ($item['presentaciones']->isEmpty() && !$id) {
            return $item;
        }

        $presentacion = $item['presentaciones']->firstWhere('id', (int) $id);
        $piezas = (float) $linea['cantidad_solicitada'];
        if (!$presentacion || $piezas <= 0 || $piezas !== (float) (int) $piezas) {
            throw ValidationException::withMessages(['partidas' => "Selecciona una presentación válida y piezas enteras para {$item['label']}."]);
        }
        $kg = round($piezas * $presentacion['peso_por_pieza'], 3);
        if ($kg > 999999.999 || $kg < 0.001) {
            throw ValidationException::withMessages(['partidas' => 'El peso calculado está fuera del rango de la partida.']);
        }

        return array_replace($item, [
            'label' => $presentacion['descripcion'],
            'descripcion_snapshot' => $item['descripcion_snapshot'] . ' · ' . $presentacion['descripcion'],
            'unidad' => 'KG',
            'cantidad_solicitada' => $kg,
            'presentacion_comercial' => $presentacion + ['unidad_presupuesto' => $item['unidad']],
        ]);
    }

    private function resolverEquipo(array $input, ?string $itemType): array
    {
        $tipo = trim((string) ($input['equipo_tipo'] ?? ''));
        $vehiculoId = $input['vehiculo_id'] ?? null;
        $maquinaId = $input['maquina_id'] ?? null;

        if ($tipo === '' && ($vehiculoId || $maquinaId)) {
            throw ValidationException::withMessages([
                'equipo' => 'Selecciona el tipo de equipo antes de indicar un vehiculo o una maquina.',
            ]);
        }

        if ($tipo === '') {
            return [
                'equipo_tipo' => null,
                'vehiculo_id' => null,
                'maquina_id' => null,
                'equipo_nombre_snapshot' => null,
                'equipo_identificador_snapshot' => null,
            ];
        }

        if ($itemType !== 'producto') {
            throw ValidationException::withMessages([
                'equipo' => 'El equipo destino solo puede asignarse a partidas de material o insumos.',
            ]);
        }

        if ($tipo === 'vehiculo') {
            if (! $vehiculoId || $maquinaId) {
                throw ValidationException::withMessages([
                    'equipo' => 'Una partida solo puede tener un vehiculo o una maquina, nunca ambos.',
                ]);
            }

            $vehiculo = Vehiculo::query()->find($vehiculoId);
            if (! $vehiculo) {
                throw ValidationException::withMessages(['equipo' => 'El vehiculo seleccionado no existe.']);
            }

            return [
                'equipo_tipo' => 'vehiculo',
                'vehiculo_id' => $vehiculo->id,
                'maquina_id' => null,
                'equipo_nombre_snapshot' => trim(($vehiculo->marca ?? '') . ' ' . ($vehiculo->modelo ?? '')),
                'equipo_identificador_snapshot' => $vehiculo->placas ?: ($vehiculo->tipo ?: null),
            ];
        }

        if (! $maquinaId || $vehiculoId) {
            throw ValidationException::withMessages([
                'equipo' => 'Una partida solo puede tener un vehiculo o una maquina, nunca ambos.',
            ]);
        }

        $maquina = Maquina::query()->find($maquinaId);
        if (! $maquina) {
            throw ValidationException::withMessages(['equipo' => 'La maquina seleccionada no existe.']);
        }

        return [
            'equipo_tipo' => 'maquina',
            'vehiculo_id' => null,
            'maquina_id' => $maquina->id,
            'equipo_nombre_snapshot' => $maquina->nombre ?: ($maquina->codigo ?: null),
            'equipo_identificador_snapshot' => $maquina->codigo ?: ($maquina->tipo ?: null),
        ];
    }

    private function catalogosEquipos(): array
    {
        $maquinas = Maquina::query()
            ->with('asignacionActiva.obra:id,nombre,clave_obra')
            ->where('estado', '!=', Maquina::ESTADO_BAJA_DEFINITIVA)
            ->orderBy('codigo')
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'tipo', 'estado', 'ubicacion']);

        $vehiculos = Vehiculo::query()
            ->with('asignacionActual.empleado')
            ->orderBy('marca')
            ->orderBy('modelo')
            ->orderBy('placas')
            ->get(['id', 'marca', 'modelo', 'placas', 'tipo', 'estatus']);

        return [$maquinas, $vehiculos];
    }

    private function catalogoDisponibleParaEditar(ObraRequisicion $requisicion, Obra $obra, bool $editable)
    {
        if (! $editable || ! $requisicion->tipo || ! $requisicion->tipo->requiere_catalogo) {
            return collect();
        }

        if ($requisicion->esDeInsumosCiviles()) {
            return $this->catalogoInsumosCiviles($obra)
                ->reject(fn ($item) => $item['presentaciones']->isNotEmpty()
                    || $requisicion->detalles->contains('obra_civil_insumo_id', $item['id']))
                ->values();
        }

        $itemsExistentes = $requisicion->detalles
            ->where('item_type', $requisicion->tipo->item_type)
            ->pluck('item_id')
            ->map(fn ($itemId) => (int) $itemId);

        return $this->itemsCatalogo($requisicion->tipo, $obra)
            ->reject(fn ($item) => $itemsExistentes->contains((int) $item['id']))
            ->values();
    }
    private function itemsCatalogo(EmpresaRequisicionTipo $tipo, Obra $obra, array $options = [])
    {
        if ($this->esCatalogoEmpleadosGiralda($tipo)) {
            return $this->catalogoEmpleadosGiralda($obra);
        }

        if ($this->esCatalogoMaquinaria($tipo)) {
            return $this->catalogoMaquinaria($obra);
        }

        if ($this->esCatalogoMaterialesGiralda($tipo)) {
            return $this->catalogoMaterialesGiralda($tipo, $options);
        }

        return collect();
    }

    private function esCatalogoEmpleadosGiralda(EmpresaRequisicionTipo $tipo): bool
    {
        return $tipo->origen_catalogo === 'giralda' && $tipo->item_type === 'empleado';
    }

    private function esCatalogoMaquinaria(EmpresaRequisicionTipo $tipo): bool
    {
        return $tipo->origen_catalogo === 'maquinaria' && $tipo->item_type === 'maquina';
    }

    private function esCatalogoMaterialesGiralda(EmpresaRequisicionTipo $tipo): bool
    {
        return $tipo->origen_catalogo === 'giralda' && $tipo->item_type === 'producto';
    }

    private function unidadCatalogo(?string $itemType): ?string
    {
        return match ($itemType) {
            'empleado' => 'persona',
            'maquina' => 'equipo',
            default => null,
        };
    }

    private function catalogoEmpleadosGiralda(Obra $obra)
    {
        $areaGiralda = $this->areaGiralda();

        if (! $areaGiralda) {
            return collect();
        }

        return Empleado::query()
            ->with(['areaRef', 'asignacionActiva.obra'])
            ->where('Area', $areaGiralda->id)
            ->where('Estatus', 1)
            ->orderBy('Apellidos')
            ->orderBy('Nombre')
            ->get([
                'id_Empleado',
                'Nombre',
                'Apellidos',
                'Puesto',
                'puesto_base',
                'Area',
                'Estatus',
            ])
            ->map(function (Empleado $empleado) use ($obra) {
                $asignacion = $empleado->asignacionActiva;
                $obraAsignada = $asignacion?->obra;
                $asignadoEstaObra = $obraAsignada && (int) $obraAsignada->id === (int) $obra->id;
                $asignadoOtraObra = $obraAsignada && ! $asignadoEstaObra;

                $badge = 'Disponible';
                $badgeKey = 'disponible';

                if ($asignadoEstaObra) {
                    $badge = 'Asignado a esta obra';
                    $badgeKey = 'asignado_esta_obra';
                } elseif ($asignadoOtraObra) {
                    $badge = 'Asignado a otra obra';
                    $badgeKey = 'asignado_otra_obra';
                }

                $nombre = trim(($empleado->Apellidos ?? '') . ' ' . ($empleado->Nombre ?? ''));
                $puesto = $empleado->Puesto ?: $empleado->puesto_base;

                return [
                    'id' => $empleado->id_Empleado,
                    'item_type' => 'empleado',
                    'label' => $nombre,
                    'subtitle' => $puesto,
                    'descripcion_snapshot' => trim($nombre . ' - ' . ($puesto ?: 'Sin puesto')),
                    'badge' => $badge,
                    'badge_key' => $badgeKey,
                    'asignacion' => $obraAsignada ? [
                        'obra_id' => $obraAsignada->id,
                        'obra_nombre' => $obraAsignada->nombre,
                        'obra_clave' => $obraAsignada->clave_obra,
                    ] : null,
                ];
            });
    }

    private function catalogoMaquinaria(Obra $obra)
    {
        return Maquina::query()
            ->with(['asignacionActiva.obra:id,nombre,clave_obra'])
            ->orderBy('codigo')
            ->orderBy('nombre')
            ->get([
                'id',
                'codigo',
                'nombre',
                'tipo',
                'marca',
                'modelo',
                'estado',
                'ubicacion',
            ])
            ->map(function (Maquina $maquina) use ($obra) {
                $asignacion = $maquina->asignacionActiva;
                $obraAsignada = $asignacion?->obra;
                $asignadaEstaObra = $obraAsignada && (int) $obraAsignada->id === (int) $obra->id;
                $asignadaOtraObra = $obraAsignada && ! $asignadaEstaObra;

                $estadoLabel = match ((string) $maquina->estado) {
                    Maquina::ESTADO_OPERATIVA => 'Operativa',
                    Maquina::ESTADO_FUERA_SERVICIO => 'Fuera de servicio',
                    Maquina::ESTADO_EN_REPARACION => 'En reparacion',
                    Maquina::ESTADO_BAJA_DEFINITIVA => 'Baja definitiva',
                    default => $maquina->estado ? ucfirst(str_replace('_', ' ', (string) $maquina->estado)) : 'Sin estado',
                };

                $badge = 'Disponible';
                $badgeKey = 'disponible';

                if ($asignadaEstaObra) {
                    $badge = 'Asignada a esta obra';
                    $badgeKey = 'asignado_esta_obra';
                } elseif ($asignadaOtraObra) {
                    $badge = 'Asignada a otra obra';
                    $badgeKey = 'asignado_otra_obra';
                }

                $nombre = trim(($maquina->codigo ? $maquina->codigo . ' - ' : '') . ($maquina->nombre ?? '')) ?: 'Maquina';
                $tipo = $maquina->tipo ?: 'Sin tipo';
                $marcaModelo = trim(($maquina->marca ?? '') . ' ' . ($maquina->modelo ?? ''));
                $snapshotPartes = array_filter([
                    $nombre,
                    $tipo,
                    $marcaModelo ?: null,
                    $estadoLabel,
                    $obraAsignada ? 'Obra: ' . $obraAsignada->nombre : null,
                ]);

                return [
                    'id' => $maquina->id,
                    'item_type' => 'maquina',
                    'label' => $nombre,
                    'subtitle' => trim($tipo . ($marcaModelo ? ' - ' . $marcaModelo : '')),
                    'descripcion_snapshot' => implode(' | ', $snapshotPartes),
                    'badge' => $badge,
                    'badge_key' => $badgeKey,
                    'estado' => $maquina->estado,
                    'estado_label' => $estadoLabel,
                    'ubicacion' => $maquina->ubicacion,
                    'asignacion' => $obraAsignada ? [
                        'obra_id' => $obraAsignada->id,
                        'obra_nombre' => $obraAsignada->nombre,
                        'obra_clave' => $obraAsignada->clave_obra,
                    ] : null,
                ];
            });
    }
    private function catalogoMaterialesGiralda(EmpresaRequisicionTipo $tipo, array $options = [])
    {
        $almacen = $tipo->almacen ?: $this->almacenGiralda();

        if (! $almacen) {
            return collect();
        }

        $q = trim((string) ($options['q'] ?? ''));
        $limit = isset($options['limit']) ? max(1, min(100, (int) $options['limit'])) : null;
        $page = max(1, (int) ($options['page'] ?? 1));

        if (($options['remote'] ?? false) && $q === '') {
            return collect();
        }

        $query = InventarioStock::query()
            ->with(['producto:id,nombre,descripcion,sku,unidad,tipo_inventario,stock_minimo,punto_reorden,activo', 'almacen:id,nombre,codigo'])
            ->where('almacen_id', $almacen->id)
            ->when(isset($options['ids']), fn ($query) => $query->whereIn('producto_id', $options['ids']))
            ->whereHas('producto', function ($producto) use ($q) {
                $producto->where('activo', true);

                if ($q !== '') {
                    $producto->where(function ($query) use ($q) {
                        $query->where('nombre', 'like', "%{$q}%")
                            ->orWhere('sku', 'like', "%{$q}%")
                            ->orWhere('unidad', 'like', "%{$q}%")
                            ->orWhere('legacy_prod_id', 'like', "%{$q}%");
                    });
                }
            })
            ->orderBy(
                DB::raw('(select nombre from productos where productos.id = inventario_stock.producto_id)')
            );

        if ($limit !== null) {
            $query->forPage($page, $limit);
        }

        return $query
            ->get()
            ->map(function (InventarioStock $stock) use ($almacen) {
                $producto = $stock->producto;

                if (! $producto) {
                    return null;
                }

                $stockActual = (float) ($stock->stock_actual ?? 0);
                $stockReservado = (float) ($stock->stock_reservado ?? 0);
                $stockDisponible = max(0, $stockActual - $stockReservado);
                $stockMinimo = $producto->stock_minimo !== null ? (float) $producto->stock_minimo : null;

                $badge = 'Disponible: ' . number_format($stockDisponible, 3);
                $badgeKey = 'stock_disponible';

                if ($stockDisponible <= 0) {
                    $badge = 'Sin existencia';
                    $badgeKey = 'stock_cero';
                } elseif ($stockMinimo !== null && $stockDisponible <= $stockMinimo) {
                    $badge = 'Bajo minimo: ' . number_format($stockDisponible, 3);
                    $badgeKey = 'stock_bajo';
                }

                $sku = $producto->sku ?: $producto->codigo;
                $unidad = $producto->unidad ?: 'unidad';
                $subtitle = trim(($sku ?: 'Sin SKU') . ' / ' . $unidad);
                $snapshotPartes = array_filter([
                    $producto->nombre,
                    $sku ? 'SKU: ' . $sku : null,
                    'Unidad: ' . $unidad,
                    'Almacen: ' . $almacen->nombre,
                    'Existencia: ' . number_format($stockDisponible, 3),
                ]);

                return [
                    'id' => $producto->id,
                    'item_type' => 'producto',
                    'label' => $producto->nombre,
                    'subtitle' => $subtitle,
                    'descripcion_snapshot' => implode(' | ', $snapshotPartes),
                    'badge' => $badge,
                    'badge_key' => $badgeKey,
                    'sku' => $sku,
                    'unidad' => $unidad,
                    'stock_actual' => $stockActual,
                    'stock_reservado' => $stockReservado,
                    'stock_disponible' => $stockDisponible,
                    'stock_minimo' => $stockMinimo,
                    'almacen' => [
                        'id' => $almacen->id,
                        'codigo' => $almacen->codigo,
                        'nombre' => $almacen->nombre,
                    ],
                    'asignacion' => null,
                ];
            })
            ->filter()
            ->values();
    }

    private function almacenGiralda(): ?Almacen
    {
        return Almacen::query()
            ->where('activo', true)
            ->where(function ($query) {
                $query->where('codigo', 'like', '%GIRALDA%')
                    ->orWhere('nombre', 'like', '%Giralda%');
            })
            ->orderBy('id')
            ->first();
    }
    private function areaGiralda(): ?Area
    {
        return Area::query()
            ->where('codigo', 'GL')
            ->orWhere('nombre', 'like', '%Giralda%')
            ->first();
    }

    private function requisicionesDeObra(Obra $obra)
    {
        return ObraRequisicion::query()
            ->with(['tipo', 'solicitadoPor', 'detalles'])
            ->withCount('detalles')
            ->where('obra_id', $obra->id)
            ->latest('id')
            ->get();
    }

    private function partidasPresupuestales(Obra $obra)
    {
        return ObraPlaneacionGasto::query()->paraObra($obra)->porSemana(0)->orderBy('partida')->orderBy('concepto');
    }

    private function requisicionDeObra(Obra $obra, ObraRequisicion $requisicion): ObraRequisicion
    {
        abort_unless((int) $requisicion->obra_id === (int) $obra->id, 404);

        return $requisicion->load(['tipo', 'solicitadoPor', 'detalles']);
    }
    private function statsRequisiciones($requisiciones): array
    {
        return [
            'total' => $requisiciones->count(),
            'pendientes' => $requisiciones->where('estado', ObraRequisicion::ESTADO_PENDIENTE_REVISION)->count(),
            'autorizadas' => $requisiciones->where('estado', ObraRequisicion::ESTADO_AUTORIZADA)->count(),
            'en_surtido' => $requisiciones->whereIn('estado', [
                ObraRequisicion::ESTADO_EN_SURTIDO,
                ObraRequisicion::ESTADO_SURTIDA_PARCIAL,
            ])->count(),
        ];
    }
}
















