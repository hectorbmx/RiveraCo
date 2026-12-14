<?php

namespace App\Http\Controllers;

use App\Jobs\EnviarAvisoDocumentoEmpleadoRechazado;
use App\Models\Area;
use App\Models\Empleado;
use App\Models\EmpleadoDocumento;
use App\Models\EmpresaDocumentoTipo;
use App\Models\User;
use App\Notifications\DocumentoEmpleadoRechazado;
use App\Services\Empleados\EmpleadoExpedienteZipService;
use App\Services\NotificationRecipients;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmpleadoDocumentoController extends Controller
{
    public const PERMISO_EXPORTAR_EXPEDIENTES = 'empleados.documentos.exportar.access';
    public const PERMISO_VALIDAR_DOCUMENTOS = 'validar.documentos.access';

    public function descargarMasivo(Request $request, EmpleadoExpedienteZipService $expedientes)
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string'],
            'estatus' => ['nullable', Rule::in(['activo', 'baja', 'todos'])],
            'area' => ['nullable', 'integer', 'exists:areas,id'],
            'sin_foto' => ['nullable', 'boolean'],
        ]);

        if (! class_exists(\ZipArchive::class)) {
            return back()->withErrors(['expedientes' => 'El servidor no tiene habilitada la extensión ZIP.']);
        }

        $area = isset($filtros['area']) ? Area::find($filtros['area']) : null;
        $empleados = Empleado::query()->filtrarListado(
            $filtros['q'] ?? null,
            $filtros['estatus'] ?? 'activo',
            $filtros['area'] ?? null,
            $request->boolean('sin_foto'),
        );

        if (! $empleados->exists()) {
            return back()->withErrors(['expedientes' => 'No hay empleados que coincidan con estos filtros.']);
        }

        try {
            $ruta = $expedientes->exportar($empleados);
        } catch (\Throwable $error) {
            report($error);

            return back()->withErrors(['expedientes' => 'No fue posible generar la descarga de expedientes.']);
        }

        $grupo = Str::slug($area?->nombre ?? 'empleados', '_') ?: 'empleados';

        return response()->download($ruta, 'expedientes_'.$grupo.'_'.now()->format('Ymd_His').'.zip', [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }

    public function descargarSeleccion(Request $request, Empleado $empleado)
    {
        $data = $request->validate([
            'documentos' => ['required', 'array', 'min:1'],
            'documentos.*' => ['required', 'integer', 'distinct'],
        ], ['documentos.required' => 'Selecciona al menos un documento para descargar.']);

        if (! class_exists(\ZipArchive::class)) {
            return back()->withErrors(['documentos' => 'El servidor no tiene habilitada la extensión ZIP.']);
        }

        $documentos = EmpleadoDocumento::query()->where('empleado_id', $empleado->id_Empleado)
            ->whereIn('id', $data['documentos'])->orderBy('id')->get();
        if ($documentos->count() !== count($data['documentos'])) {
            abort(404);
        }

        $expedientes = app(EmpleadoExpedienteZipService::class);
        $archivos = [];
        foreach ($documentos as $documento) {
            $archivo = $expedientes->archivo($documento);
            if ($archivo === null) {
                return back()->withErrors(['documentos' => 'No se encontró uno de los archivos seleccionados. Revisa el expediente antes de descargar.']);
            }
            $archivos[] = $archivo;
        }

        $temporal = tempnam(sys_get_temp_dir(), 'expediente_');
        if ($temporal === false) {
            return back()->withErrors(['documentos' => 'No fue posible preparar el archivo ZIP.']);
        }
        $zip = new \ZipArchive();
        try {
            if ($zip->open($temporal, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('No se pudo abrir el archivo ZIP.');
            }
            foreach ($archivos as [$ruta, $nombre]) {
                if (! $zip->addFile($ruta, $nombre)) {
                    throw new \RuntimeException('No se pudo agregar un archivo al ZIP.');
                }
            }
            if (! $zip->close()) {
                throw new \RuntimeException('No se pudo terminar el archivo ZIP.');
            }
        } catch (\Throwable $e) {
            @$zip->close();
            @unlink($temporal);
            report($e);
            return back()->withErrors(['documentos' => 'No fue posible generar el archivo ZIP.']);
        }

        return response()->download($temporal, 'documentos_empleado_'.$empleado->id_Empleado.'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    public function store(Request $request, Empleado $empleado)
    {
        $data = $request->validate([
            // 'tipo_documento'     => ['required', 'in:' . implode(',', EmpleadoDocumento::TIPOS)],
            'documento_tipo_id' => [
                'required',
                Rule::exists('empresa_documento_tipos', 'id')
                    ->where('activo', true)
                    ->whereIn('aplica_a', [
                        EmpresaDocumentoTipo::APLICA_EMPLEADO,
                        EmpresaDocumentoTipo::APLICA_AMBOS,
                    ]),
            ],
            'nombre_documento'   => ['nullable', 'string', 'max:255'],
            'fecha_documento'    => ['nullable', 'date'],
            'fecha_vencimiento'  => ['nullable', 'date', 'after_or_equal:fecha_documento'],
            'observaciones'      => ['nullable', 'string'],
            'archivo'            => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'], // 10 MB
        ], [
            'documento_tipo_id.required' => 'Selecciona el tipo de documento.',
            'documento_tipo_id.exists'   => 'El documento seleccionado no es válido.',
            'fecha_vencimiento.after_or_equal' => 'La fecha de vencimiento no puede ser menor a la fecha del documento.',
            'archivo.required'           => 'Debes seleccionar un archivo.',
            'archivo.file'               => 'El archivo seleccionado no es válido.',
            'archivo.mimes'              => 'El archivo debe ser PDF, JPG, JPEG, PNG o WEBP.',
            'archivo.max'                => 'El archivo no debe pesar más de 10 MB.',
        ]);
      $documentoTipo = EmpresaDocumentoTipo::query()
          ->activos()
          ->aplicaAEmpleado()
          ->findOrFail($data['documento_tipo_id']);

DB::transaction(function () use ($request, $empleado, $data, $documentoTipo) {

    $file = $request->file('archivo');

    $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
    $originalName = $file->getClientOriginalName();

    $safeTipo = Str::slug($documentoTipo->codigo, '_');
    $filename = $safeTipo . '_' . now()->format('Ymd_His') . '_' . Str::random(8) . '.' . $extension;

    $directory = 'empleados/' . $empleado->id_Empleado . '/documentos';
    $path = $file->storeAs($directory, $filename, 'public');

    EmpleadoDocumento::where('empleado_id', $empleado->id_Empleado)
        ->where('documento_tipo_id', $documentoTipo->id)
        ->where('vigente', true)
        ->update([
            'vigente' => false,
            'updated_by' => auth()->id(),
            'updated_at' => now(),
        ]);

    EmpleadoDocumento::create([
        'empleado_id'              => $empleado->id_Empleado,
        'documento_tipo_id'        => $documentoTipo->id,
        'tipo_documento'           => $documentoTipo->codigo,
        'nombre_documento'         => $data['nombre_documento'] ?? null,
        'archivo_path'             => $path,
        'archivo_nombre_original'  => $originalName,
        'mime_type'                => $file->getMimeType(),
        'extension'                => $extension,
        'tamano_bytes'             => $file->getSize(),
        'fecha_documento'          => $data['fecha_documento'] ?? null,
        'fecha_vencimiento'        => $data['fecha_vencimiento'] ?? null,
        'vigente'                  => true,
        'estatus_validacion'       => 'pendiente',
        'validado_por'             => null,
        'validado_en'              => null,
        'observaciones'            => $data['observaciones'] ?? null,
        'created_by'               => auth()->id(),
        'updated_by'               => auth()->id(),
    ]);
});
        return redirect()
            ->route('empleados.edit', ['empleado' => $empleado->id_Empleado, 'tab' => 'documentos'])
            ->with('success', 'Documento guardado correctamente.');
    }

    public function revisar(Request $request, Empleado $empleado, EmpleadoDocumento $documento, NotificationRecipients $notificaciones)
    {
        abort_unless((int) $documento->empleado_id === (int) $empleado->getKey(), 404);

        $datos = $request->validateWithBag('revisionDocumento', [
            'decision' => ['required', Rule::in(['validado', 'rechazado'])],
            'motivo_rechazo' => ['required_if:decision,rechazado', 'nullable', 'string', 'max:1000'],
        ], [], ['motivo_rechazo' => 'motivo del rechazo']);

        DB::transaction(function () use ($request, $empleado, $documento, $datos, $notificaciones) {
            $actual = EmpleadoDocumento::query()->lockForUpdate()->findOrFail($documento->getKey());
            if (! $actual->vigente || ! $actual->archivo_path || $actual->estatus_validacion !== 'pendiente') {
                throw ValidationException::withMessages([
                    'decision' => 'Solo puedes revisar documentos vigentes, con archivo y pendientes.',
                ])->errorBag('revisionDocumento');
            }

            $rechazado = $datos['decision'] === 'rechazado';
            $actual->update([
                'estatus_validacion' => $datos['decision'],
                'motivo_rechazo' => $rechazado ? $datos['motivo_rechazo'] : null,
                'validado_por' => $request->user()->getKey(),
                'validado_en' => now(),
                'updated_by' => $request->user()->getKey(),
            ]);

            if ($rechazado) {
                $aviso = new DocumentoEmpleadoRechazado($empleado, $actual);
                $destinatarios = User::whereIn('email', DocumentoEmpleadoRechazado::DESTINATARIOS)->get()
                    ->filter(fn (User $user) => $user->can('empleados.access'));
                $notificaciones->send(DocumentoEmpleadoRechazado::TIPO, $destinatarios, $aviso);

                // La cola de base de datos guarda el aviso en la misma transacción que la revisión.
                EnviarAvisoDocumentoEmpleadoRechazado::dispatch(
                    $aviso->nombreEmpleado,
                    $aviso->nombreDocumento,
                    $actual->motivo_rechazo,
                    $aviso->url,
                );
            }
        }, 3);

        return redirect()->to(route('empleados.edit', ['empleado' => $empleado, 'tab' => 'documentos']).'#documento-'.$documento->id)
            ->with('success', $datos['decision'] === 'validado'
                ? 'Documento validado correctamente.'
                : 'Documento rechazado. El correo de aviso quedó en cola.');
    }

    public function destroy(Empleado $empleado, EmpleadoDocumento $documento)
{
    if ((int) $documento->empleado_id !== (int) $empleado->id_Empleado) {
        abort(404);
    }

    DB::transaction(function () use ($documento) {
        if (!empty($documento->archivo_path) && Storage::disk('public')->exists($documento->archivo_path)) {
            Storage::disk('public')->delete($documento->archivo_path);
        }

        $documento->update([
            'updated_by' => auth()->id(),
        ]);

        $documento->delete();
    });

    return redirect()
        ->route('empleados.edit', ['empleado' => $empleado->id_Empleado, 'tab' => 'documentos'])
        ->with('success', 'Documento eliminado correctamente.');
}
}
