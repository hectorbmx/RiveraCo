<?php

namespace App\Services\Empleados;

use App\Models\Empleado;
use App\Models\EmpleadoDocumento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class EmpleadoExpedienteZipService
{
    public function archivo(EmpleadoDocumento $documento): ?array
    {
        $disco = Storage::disk('public');
        $base = realpath($disco->path('empleados/'.$documento->empleado_id.'/documentos'));
        $ruta = $documento->archivo_path ? realpath($disco->path($documento->archivo_path)) : false;

        if (! $base || ! $ruta || ! str_starts_with($ruta, $base.DIRECTORY_SEPARATOR) || ! is_file($ruta) || ! is_readable($ruta)) {
            return null;
        }

        $extension = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        $nombre = Str::slug($documento->nombre_mostrar ?: 'documento', '_') ?: 'documento';

        return [$ruta, $nombre.'_'.$documento->id.($extension !== '' ? '.'.$extension : '')];
    }

    public function exportar(Builder $empleados): string
    {
        $principal = $this->temporal();
        $temporales = [];

        try {
            $this->escribirZip($principal, function (ZipArchive $zip) use ($empleados, &$temporales) {
                $resumen = fopen('php://temp', 'w+');
                if ($resumen === false) {
                    throw new RuntimeException('No fue posible preparar el resumen.');
                }

                try {
                    fwrite($resumen, "\xEF\xBB\xBF");
                    fputcsv($resumen, ['ID', 'Empleado', 'Expediente', 'Documentos incluidos', 'Estado', 'Archivos no disponibles'], ',', '"', '');

                    foreach ($empleados->with(['documentos' => fn ($documentos) => $documentos->vigentes()])
                        ->lazyById(50, 'id_Empleado') as $empleado) {
                        $this->agregarExpediente($zip, $empleado, $resumen, $temporales);
                    }

                    rewind($resumen);
                    $contenido = stream_get_contents($resumen);
                    if ($contenido === false || ! $zip->addFromString('resumen.csv', $contenido)) {
                        throw new RuntimeException('No fue posible agregar el resumen al ZIP.');
                    }
                } finally {
                    fclose($resumen);
                }
            });

            return $principal;
        } catch (Throwable $error) {
            @unlink($principal);
            throw $error;
        } finally {
            foreach ($temporales as $temporal) {
                @unlink($temporal);
            }
        }
    }

    private function agregarExpediente(ZipArchive $principal, Empleado $empleado, $resumen, array &$temporales): void
    {
        $archivos = [];
        $faltantes = [];
        foreach ($empleado->documentos as $documento) {
            $archivo = $this->archivo($documento);
            if ($archivo === null) {
                $faltantes[] = $documento->id.' - '.$documento->nombre_mostrar;
            } else {
                $archivos[] = $archivo;
            }
        }

        $nombreZip = '';
        if ($archivos !== []) {
            $nombre = Str::slug(Str::limit($empleado->nombre_completo, 120, ''), '_') ?: 'empleado';
            $nombreZip = $empleado->id_Empleado.'_'.$nombre.'.zip';
            $temporal = $this->temporal();
            $temporales[] = $temporal;
            $this->escribirZip($temporal, function (ZipArchive $expediente) use ($archivos) {
                foreach ($archivos as [$ruta, $nombre]) {
                    if (! $expediente->addFile($ruta, $nombre)) {
                        throw new RuntimeException('No fue posible agregar un documento al expediente.');
                    }
                }
            });

            if (! $principal->addFile($temporal, $nombreZip) || ! $principal->setCompressionName($nombreZip, ZipArchive::CM_STORE)) {
                throw new RuntimeException('No fue posible agregar un expediente al ZIP.');
            }
        }

        $estado = match (true) {
            $archivos !== [] && $faltantes !== [] => 'Incluido parcialmente',
            $archivos !== [] => 'Incluido',
            $faltantes !== [] => 'Archivos no disponibles',
            default => 'Sin documentos vigentes',
        };
        $nombreEmpleado = $empleado->nombre_completo;
        if (preg_match('/^[=+\-@]/', $nombreEmpleado)) {
            $nombreEmpleado = "'".$nombreEmpleado;
        }

        fputcsv($resumen, [
            $empleado->id_Empleado, $nombreEmpleado, $nombreZip, count($archivos), $estado, implode(' | ', $faltantes),
        ], ',', '"', '');
    }

    private function temporal(): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'expediente_');
        if ($ruta === false) {
            throw new RuntimeException('No fue posible preparar el archivo temporal.');
        }

        return $ruta;
    }

    private function escribirZip(string $ruta, callable $agregar): void
    {
        $zip = new ZipArchive();
        if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No fue posible abrir el ZIP.');
        }

        try {
            $agregar($zip);
        } catch (Throwable $error) {
            $zip->unchangeAll();
            $zip->close();
            throw $error;
        }

        if (! $zip->close()) {
            throw new RuntimeException('No fue posible terminar el ZIP.');
        }
    }
}
