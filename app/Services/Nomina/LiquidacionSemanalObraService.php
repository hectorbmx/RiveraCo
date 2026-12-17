<?php

namespace App\Services\Nomina;

use App\Models\Comision;
use App\Models\Obra;
use App\Models\ObraAsistencia;
use App\Services\Comisiones\ReporteSemanalComisionesService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class LiquidacionSemanalObraService
{
    public function calcular(CarbonImmutable $inicio, array $empleados): array
    {
        $inicio = $inicio->startOfWeek(CarbonImmutable::MONDAY);
        $fin = $inicio->addDays(6);
        $obraIds = Comision::query()->where('estado', 'cerrada')->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])->pluck('obra_id')
            ->merge(ObraAsistencia::query()->whereNull('deleted_at')->whereIn('empleado_id', $empleados)->whereBetween('checked_date', [$inicio->toDateString(), $fin->toDateString()])->pluck('obra_id'))->unique();
        $repetidos = ObraAsistencia::query()->whereNull('deleted_at')->whereIn('empleado_id', $empleados)
            ->whereBetween('checked_date', [$inicio->toDateString(), $fin->toDateString()])
            ->select('empleado_id', 'checked_date')->groupBy('empleado_id', 'checked_date')
            ->havingRaw('COUNT(DISTINCT obra_id) > 1')->exists();
        if ($repetidos) {
            throw ValidationException::withMessages(['nomina' => 'Hay asistencia del mismo empleado en varias obras el mismo día; revisa las horas extra antes de generar nómina.']);
        }
        $liquidaciones = [];
        foreach (Obra::query()->whereIn('id', $obraIds)->get() as $obra) {
            $reporte = app(ReporteSemanalComisionesService::class)->generar($obra, $inicio);
            $conAsistencia = collect($reporte['extras'])->pluck('empleado_id')->all();
            foreach ($reporte['filas'] as $fila) {
                $id = $fila['empleado_id'];
                if (! in_array($id, $empleados) || ($fila['sin_movimiento'] ?? false)) continue;
                if (! in_array($id, $conAsistencia)) {
                    throw ValidationException::withMessages(['nomina' => "No hay asistencia semanal de {$fila['empleado']} en {$obra->nombre}; revisa sus horas extra."]);
                }
                if ($fila['tarifa'] === null) {
                    throw ValidationException::withMessages(['nomina' => "Falta resolver la tarifa de {$fila['empleado']} en {$obra->nombre} ({$fila['concepto']})."]);
                }
                $liquidaciones[$id] ??= ['comisiones' => 0, 'horas_extra' => 0, 'detalle' => []];
                $importe = round(array_sum($fila['dias']) * $fila['tarifa'], 2);
                $liquidaciones[$id]['comisiones'] += $importe;
                $liquidaciones[$id]['detalle'][] = ['obra_id' => $obra->id, 'tipo' => 'comision', 'fila' => $fila, 'importe' => $importe];
            }
            foreach ($reporte['extras'] as $extra) {
                $id = $extra['empleado_id'];
                if (! in_array($id, $empleados)) continue;
                $horas = array_sum($extra['dias']);
                if ($extra['incompleta'] || ($horas > 0 && $extra['tarifa'] === null)) {
                    throw ValidationException::withMessages(['nomina' => "Revisa la asistencia o tarifa de tiempo extra de {$extra['empleado']} en {$obra->nombre}."]);
                }
                $liquidaciones[$id] ??= ['comisiones' => 0, 'horas_extra' => 0, 'detalle' => []];
                $importe = round($horas * ($extra['tarifa'] ?? 0), 2);
                $liquidaciones[$id]['horas_extra'] += $importe;
                $liquidaciones[$id]['detalle'][] = ['obra_id' => $obra->id, 'tipo' => 'horas_extra', 'fila' => $extra, 'importe' => $importe];
            }
        }
        return $liquidaciones;
    }
}
