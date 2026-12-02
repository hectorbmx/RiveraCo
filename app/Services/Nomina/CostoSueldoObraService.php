<?php

namespace App\Services\Nomina;

use App\Models\NominaCorrida;
use App\Models\ObraEmpleado;
use App\Models\ObraPlaneacionGasto;

class CostoSueldoObraService
{
    public function registrarCierre(NominaCorrida $corrida): void
    {
        $inicio = $corrida->fecha_inicio?->toDateString();
        $fin = $corrida->fecha_fin?->toDateString();

        $corrida->recibos()->chunkById(200, function ($recibos) use ($inicio, $fin) {
            $asignaciones = $inicio && $fin ? ObraEmpleado::query()
                ->with('obra')
                ->whereIn('empleado_id', $recibos->pluck('empleado_id')->unique())
                ->where(fn ($query) => $query->whereNull('fecha_alta')->orWhere('fecha_alta', '<=', $fin))
                ->where(fn ($query) => $query->whereNull('fecha_baja')->orWhere('fecha_baja', '>=', $inicio))
                ->get()->groupBy('empleado_id') : collect();

            $conceptosValidos = [];
            foreach ($recibos as $recibo) {
                $periodo = $asignaciones->get($recibo->empleado_id, collect());
                if ((float) $recibo->total_percepciones <= 0 || ($periodo->isEmpty() && ! $recibo->obra_id)) {
                    continue;
                }

                $asignacion = $periodo->first();
                $motivo = match (true) {
                    $periodo->count() > 1 => 'Hay varias asignaciones en el periodo.',
                    ! $inicio || ! $fin || ! $asignacion?->obra || ! $asignacion->fecha_alta
                        || $asignacion->fecha_alta->toDateString() > $inicio
                        || ($asignacion->fecha_baja && $asignacion->fecha_baja->toDateString() < $fin)
                        || (! $asignacion->activo && ! $asignacion->fecha_baja)
                        => 'Falta una asignación que cubra todo el periodo.',
                    $recibo->obra_id && (int) $recibo->obra_id !== (int) $asignacion->obra_id
                        => 'La obra del recibo difiere de la asignación.',
                    ! $asignacion->concepto_sueldo_id => 'Falta confirmar el concepto de sueldo.',
                    default => null,
                };

                if ($motivo === null) {
                    $clave = $asignacion->obra_id . ':' . $asignacion->concepto_sueldo_id;
                    $conceptosValidos[$clave] ??= ObraPlaneacionGasto::paraObra($asignacion->obra)
                        ->conceptosSueldo()->whereKey($asignacion->concepto_sueldo_id)->exists();
                    if (! $conceptosValidos[$clave]) {
                        $motivo = 'El concepto de sueldo ya no está disponible en la obra.';
                    }
                }

                $recibo->forceFill([
                    'costo_obra_id' => $motivo === null ? $asignacion->obra_id : null,
                    'costo_obra_concepto_id' => $motivo === null ? $asignacion->concepto_sueldo_id : null,
                    'costo_obra_sueldo' => $motivo === null ? $recibo->total_percepciones : null,
                    'costo_obra_revision' => $motivo,
                ])->save();
            }
        });
    }
}
