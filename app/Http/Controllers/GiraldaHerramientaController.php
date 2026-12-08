<?php

namespace App\Http\Controllers;

use App\Models\GiraldaBote;
use App\Models\Herramienta;
use App\Models\InventarioDocumento;
use App\Models\Maquina;
use App\Models\ObraMaquina;
use App\Services\Maquinas\GiraldaBoteImportador;
use App\Services\Maquinas\GiraldaBoteService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;

class GiraldaHerramientaController extends Controller
{
    public function __construct(private GiraldaBoteService $botes) {}

    public function index(Request $request)
    {
        $almacen = $this->botes->almacen();
        $q = trim((string) $request->query('q', ''));
        $tipo = $request->string('tipo')->toString();
        $botes = GiraldaBote::with(['herramienta', 'asignacionActiva.asignacionMaquina.obra'])
            ->whereHas('herramienta', fn ($query) => $query->where('almacen_id', $almacen->id)
                ->when($q !== '', fn ($query) => $query->where(fn ($filtro) => $filtro->where('codigo', 'like', "%{$q}%")
                    ->orWhere('nombre', 'like', "%{$q}%"))))
            ->when(isset(GiraldaBote::TIPOS[$tipo]), fn ($query) => $query->where('tipo', $tipo))
            ->orderBy('id')->paginate(25)->withQueryString();

        return view('giralda.herramienta.index', ['botes' => $botes, 'q' => $q, 'preview' => session('giralda.botes.preview')]);
    }

    public function show(Request $request, GiraldaBote $bote)
    {
        $this->verificarAlmacen($bote);
        $bote->load(['maquinas', 'herramienta', 'asignacionActiva.asignacionMaquina.obra']);
        $maquinas = $this->maquinasCompatibles();
        $asignaciones = $bote->asignaciones()->with(['asignacionMaquina.obra', 'asignacionMaquina.maquina',
            'consumos.detalle.producto', 'consumos.detalle.documento'])->latest('id')->get();
        $destinos = ObraMaquina::activas()->with(['obra', 'maquina'])
            ->whereIn('maquina_id', $bote->maquinas->modelKeys())->get();
        $mantenimientos = $bote->mantenimientos()->with('usuario')->latest('id')->get();
        $folio = trim((string) $request->query('folio', ''));
        $documento = $folio === '' ? null : InventarioDocumento::with('detalles.producto')
            ->where('folio', $folio)->where('almacen_id', $bote->herramienta->almacen_id)
            ->where('estado', 'aplicado')->whereIn('tipo', ['salida', 'resguardo'])
            ->whereIn('obra_id', $asignaciones->whereNotNull('salida_at')->pluck('asignacionMaquina.obra_id'))
            ->first();

        return view('giralda.herramienta.show', compact('bote', 'maquinas', 'asignaciones', 'destinos', 'mantenimientos', 'folio', 'documento'));
    }

    public function create()
    {
        return view('giralda.herramienta.create', ['maquinas' => $this->maquinasCompatibles()]);
    }

    public function store(Request $request)
    {
        $almacen = $this->botes->almacen();
        $data = $this->validarFicha($request, $almacen->id);
        $bote = DB::transaction(function () use ($data, $almacen) {
            $herramienta = $almacen->herramientas()->create(Arr::only($data, ['codigo', 'nombre', 'descripcion']));
            $bote = $herramienta->boteGiralda()->create(Arr::except($data, ['maquinas', 'codigo', 'nombre', 'descripcion']));
            $bote->maquinas()->sync($data['maquinas'] ?? []);

            return $bote;
        });

        return $this->ficha($bote, 'Herramienta registrada.');
    }

    public function update(Request $request, GiraldaBote $bote)
    {
        $this->verificarAlmacen($bote);
        $data = $this->validarFicha($request, $bote->herramienta->almacen_id, $bote->herramienta);
        DB::transaction(function () use ($data, $bote) {
            $bote = GiraldaBote::lockForUpdate()->findOrFail($bote->id);
            $maquinaActual = $bote->asignacionActiva?->asignacionMaquina?->maquina_id;
            $maquinas = array_map('intval', $data['maquinas'] ?? []);
            if ($maquinaActual && ! in_array((int) $maquinaActual, $maquinas, true)) {
                throw ValidationException::withMessages(['maquinas' => 'Conserva la máquina de la asignación abierta hasta cerrar el movimiento.']);
            }
            $bote->herramienta->update(Arr::only($data, ['codigo', 'nombre', 'descripcion']));
            $bote->update(Arr::except($data, ['maquinas', 'codigo', 'nombre', 'descripcion']));
            $bote->maquinas()->sync($maquinas);
        }, 3);

        return $this->ficha($bote, 'Ficha actualizada.');
    }

    public function reservar(Request $request, GiraldaBote $bote)
    {
        $this->verificarAlmacen($bote);
        $data = $request->validate(['asignacion_id' => ['required', 'integer']]);
        $asignacion = ObraMaquina::activas()->findOrFail($data['asignacion_id']);
        $this->botes->reservar($asignacion, [$bote->id], $request->user()->id);

        return $this->ficha($bote, 'Bote reservado.', 'movimientos');
    }

    public function mover(Request $request, GiraldaBote $bote)
    {
        $this->verificarAlmacen($bote);
        $data = $request->validate([
            'accion' => ['required', Rule::in(['verificar', 'salida', 'regreso', 'cancelar', 'traslado'])],
            'responsable' => ['required_if:accion,salida,traslado', 'nullable', 'string', 'max:255'],
            'condicion' => ['required_if:accion,salida,regreso,traslado', 'nullable', 'string', 'max:255'],
            'destino_id' => ['required_if:accion,traslado', 'integer'],
            'taller' => ['sometimes', 'boolean'],
        ]);
        $this->botes->mover($bote, $data['accion'], $data, $request->user()->id);

        return $this->ficha($bote, 'Movimiento registrado.', 'movimientos');
    }

    public function mantener(Request $request, GiraldaBote $bote)
    {
        $this->verificarAlmacen($bote);
        $data = $request->validate([
            'tipo' => ['required', Rule::in(['inspeccion', 'reparacion'])],
            'trabajo' => ['required', 'string', 'max:3000'],
            'condicion_antes' => ['nullable', 'string', 'max:255'],
            'condicion_despues' => ['required', 'string', 'max:255'],
            'costo' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'liberar' => ['required', 'boolean'],
        ]);
        $this->botes->mantenimiento($bote, $data, $request->user()->id);

        return $this->ficha($bote, 'Mantenimiento registrado.', 'mantenimientos');
    }

    public function consumir(Request $request, GiraldaBote $bote)
    {
        $this->verificarAlmacen($bote);
        $data = $request->validate([
            'asignacion_id' => ['required', 'integer'],
            'detalle_id' => ['required', 'integer'],
            'piezas' => ['required', 'integer', 'min:1', 'max:1000000'],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notas' => ['nullable', 'string', 'max:255'],
        ]);
        $this->botes->consumir($bote, $data, $request->user()->id);

        return $this->ficha($bote, 'Consumo registrado. La salida de inventario ya está aplicada.', 'dientes');
    }

    public function previsualizar(Request $request, GiraldaBoteImportador $importador)
    {
        $request->validate(['archivo' => ['required', 'file', 'extensions:xls,xlsx', 'max:5120']]);
        try {
            $filas = $importador->leer($request->file('archivo')->getPathname());
        } catch (SpreadsheetException) {
            throw ValidationException::withMessages(['archivo' => 'No se pudo leer el archivo de Excel.']);
        }
        $request->session()->put('giralda.botes.preview', ['token' => Str::random(40), 'filas' => $filas]);

        return redirect()->route('giralda.herramienta.index');
    }

    public function importar(Request $request)
    {
        $preview = $request->session()->get('giralda.botes.preview');
        abort_unless($preview && $preview['token'] === $request->input('token'), 422);
        $almacen = $this->botes->almacen();
        $insertadas = DB::transaction(function () use ($preview, $almacen) {
            $almacen = $almacen->newQuery()->lockForUpdate()->findOrFail($almacen->id);
            $insertadas = 0;
            foreach ($preview['filas'] as $fila) {
                $herramienta = $almacen->herramientas()->firstOrCreate(['codigo' => $fila['codigo']], [
                    'nombre' => GiraldaBote::TIPOS[$fila['tipo']].' '.$fila['codigo'],
                ]);
                if ($herramienta->wasRecentlyCreated) {
                    $herramienta->boteGiralda()->create(Arr::except($fila, ['codigo', 'fila']));
                    $insertadas++;
                }
            }

            return $insertadas;
        }, 3);
        $request->session()->forget('giralda.botes.preview');
        $omitidas = count($preview['filas']) - $insertadas;

        return redirect()->route('giralda.herramienta.index')
            ->with('success', "{$insertadas} herramientas registradas por verificar. {$omitidas} códigos existentes omitidos.");
    }

    private function verificarAlmacen(GiraldaBote $bote): void
    {
        abort_unless((int) $bote->herramienta->almacen_id === (int) $this->botes->almacen()->id, 404);
    }

    private function maquinasCompatibles()
    {
        return Maquina::orderBy('codigo')->get()->filter(fn (Maquina $maquina) => $this->botes->admiteBotes($maquina));
    }

    private function validarFicha(Request $request, int $almacenId, ?Herramienta $herramienta = null): array
    {
        $request->merge(['codigo' => Str::upper(Str::squish((string) $request->input('codigo')))]);
        $codigo = Rule::unique('herramientas', 'codigo')->where('almacen_id', $almacenId);
        if ($herramienta) {
            $codigo->ignore($herramienta->id);
        }

        return $request->validate([
            'codigo' => ['required', 'string', 'max:50', $codigo],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:3000'],
            'tipo' => ['required', Rule::in(array_keys(GiraldaBote::TIPOS))],
            'apertura_m' => ['nullable', 'numeric', 'gt:0', 'max:99999.999'],
            'diametro_m' => ['nullable', 'numeric', 'gt:0', 'max:99999.999'],
            'altura_m' => ['nullable', 'numeric', 'gt:0', 'max:99999.999'],
            'numero_dientes' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'tipo_diente' => ['nullable', 'string', 'max:255'],
            'rima' => ['nullable', 'string', 'max:255'],
            'acople' => ['nullable', 'string', 'max:255'],
            'procedencia' => ['nullable', 'string', 'max:255'],
            'maquinas' => ['sometimes', 'array'],
            'maquinas.*' => ['integer', 'distinct', Rule::in($this->maquinasCompatibles()->modelKeys())],
        ]);
    }

    private function ficha(GiraldaBote $bote, string $mensaje, string $tab = 'ficha')
    {
        return redirect()->route('giralda.herramienta.show', ['bote' => $bote, 'tab' => $tab])->with('success', $mensaje);
    }
}
