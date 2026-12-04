<?php

namespace App\Services\Obras;

use App\Models\Empleado;
use App\Models\NominaRecibo;
use App\Models\ObraEmpleado;
use App\Models\OrdenCompra;
use App\Models\ReposicionCajaChicaGasto;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class CostosObraService
{
    public function porObra(Collection $ids): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        $hoy = CarbonImmutable::today();
        $asignaciones = ObraEmpleado::query()->whereIn('obra_id', $ids)
            ->where('fecha_alta', '<=', $hoy->toDateString())
            ->where(fn ($query) => $query->where('activo', true)->orWhereNotNull('fecha_baja'))
            ->with('empleado.tipoSueldo')->get()->groupBy(['obra_id', 'empleado_id']);
        $recibos = NominaRecibo::query()->whereIn('costo_obra_id', $ids)->whereNotNull('costo_obra_sueldo')
            ->whereHas('corrida', fn ($query) => $query->whereIn('status', ['cerrada', 'pagada']))
            ->with('corrida:id,fecha_inicio,fecha_fin')->get()->groupBy('costo_obra_id');

        $compras = [];
        $ordenes = OrdenCompra::query()->whereIn('obra_id', $ids)
            ->whereNotIn('estado', ['CANCELADA', 'CANCELADO', 'cancelada', 'cancelado'])
            ->select(['obra_id', 'total', 'moneda', 'tipo_cambio'])->cursor();
        foreach ($ordenes as $orden) {
            $compras[$orden->obra_id] = ($compras[$orden->obra_id] ?? 0) + $orden->importePlaneacionMxn();
        }
        $caja = ReposicionCajaChicaGasto::query()->whereIn('obra_id', $ids)->where('destino', 'obra')
            ->whereIn('estado_autorizacion', ['autorizado', 'autorizado_parcial'])
            ->selectRaw('obra_id, SUM(importe_autorizado) as importe')->groupBy('obra_id')->pluck('importe', 'obra_id');

        return $ids->mapWithKeys(function ($id) use ($asignaciones, $recibos, $compras, $caja, $hoy) {
            $recibosObra = $recibos->get($id, collect());
            $recibosPorEmpleado = $recibosObra->groupBy('empleado_id');
            $estimado = 0.0;
            foreach ($asignaciones->get($id, collect()) as $empleadoId => $periodos) {
                $diario = self::datosSueldo($periodos->first()->empleado)['diario'];
                if ($diario !== null) {
                    $estimado += $diario * $this->diasSinRecibo($periodos, $recibosPorEmpleado->get($empleadoId, collect()), $hoy);
                }
            }

            $confirmado = (float) $recibosObra->sum('costo_obra_sueldo');
            $otros = round(($compras[$id] ?? 0) + ($caja[$id] ?? 0), 2);
            $nomina = round($estimado + $confirmado, 2);

            return [$id => [
                'nomina_estimada' => round($estimado, 2),
                'nomina_confirmada' => $confirmado,
                'nomina' => $nomina,
                'otros_gastos' => $otros,
                'gastado' => round($otros + $nomina, 2),
            ]];
        });
    }

    public static function datosSueldo(?Empleado $empleado): array
    {
        $diasPeriodo = (int) ($empleado?->tipoSueldo?->dias_periodo ?? 0);
        $sueldoReal = (float) ($empleado?->Sueldo_real ?? 0);
        $base = $sueldoReal > 0
            ? $sueldoReal
            : (float) ($empleado?->Sueldo ?? 0) + (float) ($empleado?->Complemento ?? 0);

        return [
            'base' => $base,
            'dias_periodo' => $diasPeriodo,
            'diario' => $diasPeriodo > 0 && $base > 0 ? round($base / $diasPeriodo, 2) : null,
        ];
    }

    private function diasSinRecibo(Collection $asignaciones, Collection $recibos, CarbonImmutable $hoy): int
    {
        $periodosAsignados = $this->unirPeriodos($asignaciones->map(fn ($asignacion) => [
            $asignacion->fecha_alta,
            min($hoy, $asignacion->fecha_baja ?? $hoy),
        ]));
        $periodosConfirmados = $this->unirPeriodos($recibos->map(fn ($recibo) => [
            $recibo->corrida->fecha_inicio ?? $recibo->fecha_inicio,
            $recibo->corrida->fecha_fin ?? $recibo->fecha_fin,
        ]));

        $pendientes = 0;
        foreach ($periodosAsignados as [$inicio, $fin]) {
            $pendientes += (int) $inicio->diffInDays($fin) + 1;
            foreach ($periodosConfirmados as [$inicioRecibo, $finRecibo]) {
                $desde = max($inicio, $inicioRecibo);
                $hasta = min($fin, $finRecibo);
                if ($desde <= $hasta) {
                    $pendientes -= (int) $desde->diffInDays($hasta) + 1;
                }
            }
        }

        return $pendientes;
    }

    private function unirPeriodos(Collection $periodos): array
    {
        $unidos = [];
        $validos = $periodos->filter(fn ($periodo) => $periodo[0] && $periodo[1] && $periodo[0] <= $periodo[1])
            ->sortBy(fn ($periodo) => $periodo[0]);
        foreach ($validos as [$inicio, $fin]) {
            $ultimo = array_key_last($unidos);
            if ($ultimo !== null && $inicio <= $unidos[$ultimo][1]) {
                $unidos[$ultimo][1] = max($unidos[$ultimo][1], $fin);
            } else {
                $unidos[] = [$inicio, $fin];
            }
        }

        return $unidos;
    }
}
