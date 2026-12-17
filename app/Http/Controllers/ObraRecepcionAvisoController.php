<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompraRecepcionDirectaRequest;
use App\Models\CompraRecepcionDirecta;
use App\Models\Obra;
use App\Models\ObraRecepcionAviso;
use App\Models\OrdenCompra;
use App\Services\Compras\CompraRecepcionDirectaPartidasService;
use App\Services\Compras\CompraRecepcionDirectaService;
use App\Services\Compras\CompraRecepcionDirectaValidacionService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ObraRecepcionAvisoController extends Controller
{
    private function verificarObra(Request $request, Obra $obra, OrdenCompra $orden): void
    {
        $user = $request->user();
        abort_unless($user?->can('obras.edit') && (int) $orden->obra_id === (int) $obra->id && $orden->modalidad_entrega === 'obra_directa', 403);
        if ($user->hasAnyRole(['super-admin', 'admin-rivera'])) return;
        $empleado = $user->empleado;
        abort_unless($empleado && ((int) $obra->responsable_id === (int) $empleado->id_Empleado || $obra->empleadosAsignados()->where('empleado_id', $empleado->id_Empleado)->where('activo', true)->whereNull('fecha_baja')->exists()), 403);
    }

    public function create(Request $request, Obra $obra, OrdenCompra $orden)
    {
        $this->verificarObra($request, $obra, $orden);
        abort_unless(strtoupper((string) $orden->estado) === 'AUTORIZADA', 422);
        $orden->load(['proveedor', 'obra', 'almacenDestino', 'detalles.producto']);
        return view('compras.recepciones-directas.create', [
            'ordenCompra' => $orden, 'partidas' => app(CompraRecepcionDirectaPartidasService::class)->pendientes($orden),
            'confirmacionHabilitada' => ! ObraRecepcionAviso::where('orden_compra_id', $orden->id)->where('estado', 'pendiente')->exists(),
            'accionConfirmar' => route('obras.recepcion-avisos.store', [$obra, $orden]), 'esAvisoObra' => true,
        ]);
    }

    public function store(Request $request, Obra $obra, OrdenCompra $orden)
    {
        $this->verificarObra($request, $obra, $orden);
        $data = $request->validate(StoreCompraRecepcionDirectaRequest::reglas(true));
        $guardados = [];
        try {
            DB::transaction(function () use ($request, $obra, $orden, $data, &$guardados) {
                $orden = OrdenCompra::whereKey($orden->id)->lockForUpdate()->firstOrFail();
                if (ObraRecepcionAviso::where('orden_compra_id', $orden->id)->where('estado', 'pendiente')->exists()) {
                    throw ValidationException::withMessages(['recepcion' => 'Ya existe una entrega pendiente de revisión para esta orden.']);
                }
                $orden->setRelation('detalles', $orden->detalles()->with(['producto', 'requisicionDetalle'])->lockForUpdate()->get());
                app(CompraRecepcionDirectaValidacionService::class)->validar($orden, $data['partidas']);
                foreach ($data['evidencias'] as $archivo) {
                    $path = Storage::disk('local')->putFile('compras/avisos-obra/'.Str::uuid(), $archivo);
                    if (! $path) throw new \RuntimeException('No se pudo guardar la evidencia.');
                    $guardados[] = ['path' => $path, 'nombre' => $archivo->getClientOriginalName(), 'mime' => $archivo->getMimeType(), 'hash' => hash_file('sha256', $archivo->getRealPath())];
                }
                ObraRecepcionAviso::create([
                    'obra_id' => $obra->id, 'orden_compra_id' => $orden->id, 'fecha_recepcion' => $data['fecha_recepcion'],
                    'receptor_nombre' => $data['receptor_nombre'], 'remision' => $data['remision'] ?? null,
                    'observaciones' => $data['observaciones'] ?? null, 'partidas' => $data['partidas'],
                    'archivos' => $guardados, 'registrado_por' => $request->user()->id,
                ]);
            });
        } catch (\Throwable $e) {
            foreach ($guardados as $archivo) Storage::disk('local')->delete($archivo['path']);
            throw $e;
        }
        return redirect()->route('obras.edit', ['obra' => $obra->id, 'tab' => 'ordenes-compra'])->with('success', 'Entrega enviada a Compras para revisión.');
    }

    public function evidencia(Request $request, OrdenCompra $orden, ObraRecepcionAviso $aviso, int $indice)
    {
        abort_unless((int) $aviso->orden_compra_id === (int) $orden->id, 404);
        if (! $request->user()?->can(CompraRecepcionDirecta::PERMISO_CONFIRMAR)) $this->verificarObra($request, Obra::findOrFail($aviso->obra_id), $orden);
        $archivo = $aviso->archivos[$indice] ?? null;
        abort_unless($archivo && Storage::disk('local')->exists($archivo['path']), 404);
        return Storage::disk('local')->download($archivo['path'], $archivo['nombre'], ['X-Content-Type-Options' => 'nosniff']);
    }

    public function confirmar(Request $request, OrdenCompra $orden, ObraRecepcionAviso $aviso)
    {
        abort_unless($request->user()?->can(CompraRecepcionDirecta::PERMISO_CONFIRMAR) && (int) $aviso->orden_compra_id === (int) $orden->id, 403);
        DB::transaction(function () use ($request, $orden, $aviso) {
            OrdenCompra::whereKey($orden->id)->lockForUpdate()->firstOrFail();
            $aviso = ObraRecepcionAviso::whereKey($aviso->id)->lockForUpdate()->firstOrFail();
            if ($aviso->estado !== 'pendiente') throw ValidationException::withMessages(['recepcion' => 'El aviso ya fue revisado.']);
            $archivos = collect($aviso->archivos)->map(function ($archivo) {
                $path = Storage::disk('local')->path($archivo['path']);
                if (! is_file($path) || ! hash_equals($archivo['hash'], hash_file('sha256', $path))) throw ValidationException::withMessages(['evidencias' => 'Una evidencia no está disponible o fue modificada.']);
                return new UploadedFile($path, $archivo['nombre'], $archivo['mime'], null, true);
            })->all();
            $recepcion = app(CompraRecepcionDirectaService::class)->confirmar($orden, [
                'operacion_uuid' => (string) Str::uuid(), 'fecha_recepcion' => $aviso->fecha_recepcion->toDateString(),
                'receptor_nombre' => $aviso->receptor_nombre, 'remision' => $aviso->remision,
                'observaciones' => $aviso->observaciones, 'partidas' => $aviso->partidas, 'evidencias' => $archivos,
            ], $request->user(), $aviso->id);
            $aviso->update(['estado' => 'aplicado', 'recepcion_id' => $recepcion->id, 'revisado_por' => $request->user()->id, 'revisado_at' => now()]);
        });
        return redirect()->route('ordenes_compra.edit', $orden)->with('success', 'Entrega confirmada y aplicada.');
    }

    public function devolver(Request $request, OrdenCompra $orden, ObraRecepcionAviso $aviso)
    {
        abort_unless($request->user()?->can(CompraRecepcionDirecta::PERMISO_CONFIRMAR) && (int) $aviso->orden_compra_id === (int) $orden->id, 403);
        $data = $request->validate(['motivo' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $orden, $aviso, $data) {
            OrdenCompra::whereKey($orden->id)->lockForUpdate()->firstOrFail();
            $aviso = ObraRecepcionAviso::whereKey($aviso->id)->lockForUpdate()->firstOrFail();
            if ($aviso->estado !== 'pendiente') throw ValidationException::withMessages(['recepcion' => 'El aviso ya fue revisado.']);
            $aviso->update(['estado' => 'devuelto', 'motivo_devolucion' => $data['motivo'], 'revisado_por' => $request->user()->id, 'revisado_at' => now()]);
        });
        return redirect()->route('ordenes_compra.edit', $orden)->with('success', 'Entrega devuelta para corrección.');
    }
}
