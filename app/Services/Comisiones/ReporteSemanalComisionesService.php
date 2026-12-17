<?php

namespace App\Services\Comisiones;

use App\Models\Comision;
use App\Models\ComisionTarifarioDetalle;
use App\Models\Obra;
use App\Models\ObraAsistencia;
use Carbon\CarbonImmutable;

class ReporteSemanalComisionesService
{
    private const ETAPAS = ['perforacion' => 'metros_sujetos_comision', 'bentonita' => 'vol_bentonita', 'ademe' => 'ml_ademe_bauer', 'acero' => 'kg_acero', 'colado' => 'vol_concreto'];
    private const LABELS = ['metros_sujetos_comision' => 'ML', 'ml_ademe_bauer' => 'ML ademe', 'vol_bentonita' => 'M³ bentonita', 'vol_concreto' => 'M³ concreto', 'kg_acero' => 'Kg acero', 'campana_pzas' => 'Campana', 'tiempo_extra' => 'Tiempo extra'];

    public function generar(Obra $obra, CarbonImmutable $inicio): array
    {
        $inicio = $inicio->startOfWeek(CarbonImmutable::MONDAY);
        $fin = $inicio->addDays(6);
        $comisiones = Comision::where('obra_id', $obra->id)->where('estado', 'cerrada')
            ->whereDate('fecha', '>=', $inicio->toDateString())->whereDate('fecha', '<=', $fin->toDateString())
            ->with(['detalles.asignacionMaquina.maquina', 'personales.actividades', 'personales.asignacionEmpleado.empleado', 'personales.asignacionEmpleado.rol', 'personales.asignacionMaquina.maquina', 'etapas.personal.empleado', 'etapas.personal.asignacionEmpleado.empleado', 'etapas.personal.asignacionEmpleado.rol', 'etapas.personal.rol'])->orderBy('fecha')->orderBy('id')->get();
        $tarifas = ComisionTarifarioDetalle::query()->whereIn('tarifario_id', $comisiones->pluck('tarifario_id')->filter()->unique())->where('activo', 1)->get(['tarifario_id', 'rol_id', 'variable_origen', 'tarifa']);
        $mapa = [];
        foreach ($tarifas->groupBy(fn ($tarifa) => $tarifa->tarifario_id.'|'.$tarifa->rol_id.'|'.$tarifa->variable_origen) as $grupo) {
            $primera = $grupo->first();
            $valores = $grupo->pluck('tarifa')->map(fn ($valor) => (float) $valor)->unique()->values();
            $mapa[$primera->tarifario_id][$primera->rol_id][$primera->variable_origen] = $valores->count() === 1 ? $valores->first() : null;
        }
        $filas = [];
        foreach ($comisiones as $comision) {
            $maquina = $comision->detalles->first(fn ($d) => $d->asignacionMaquina?->maquina)?->asignacionMaquina?->maquina;
            $personalEtapas = $comision->etapas->flatMap(fn ($etapa) => $etapa->personal);
            $agregar = function ($persona, string $variable, float $cantidad, $equipo) use (&$filas, $comision, $mapa, $inicio) {
                $asignacion = $persona->asignacionEmpleado;
                $empleado = $persona->empleado ?? $asignacion?->empleado;
                $rol = $asignacion?->rol ?? $persona->getRelationValue('rol');
                $rolId = $rol?->id ?? $persona->rol_id;
                $tarifa = $mapa[$comision->tarifario_id][$rolId][$variable] ?? null;
                $equipoId = $equipo?->id ?? 'sin-equipo';
                $empleadoId = $empleado?->getKey() ?? $persona->obra_empleado_id ?? ('registro-'.$persona->id);
                $key = implode('|', [$equipoId, $empleadoId, $variable, $comision->tarifario_id ?? 'sin-tarifario', $tarifa ?? 'sin-tarifa']);
                if (! isset($filas[$key])) {
                    $filas[$key] = ['equipo_id' => $equipoId, 'empleado_id' => $empleadoId, 'equipo' => $equipo?->nombre ?? $equipo?->codigo ?? 'Sin equipo registrado', 'empleado' => $empleado?->nombre_completo ?? 'Empleado no disponible', 'rol' => $rol?->nombre ?? 'Sin puesto', 'concepto' => self::LABELS[$variable] ?? $variable, 'dias' => array_fill(0, 7, 0.0), 'tarifa' => $tarifa];
                }
                $dia = (int) $inicio->diffInDays(CarbonImmutable::parse($comision->fecha->toDateString()));
                $filas[$key]['dias'][$dia] += $cantidad;
            };
            if ($personalEtapas->isNotEmpty()) {
                foreach ($comision->etapas as $etapa) {
                    $variable = self::ETAPAS[$etapa->etapa] ?? null;
                    if (! $variable || $etapa->estado !== 'completada') continue;
                    foreach ($etapa->personal as $persona) if ($persona->comisiona) $agregar($persona, $variable, (float) $comision->detalles->sum($variable), $maquina);
                }
            } else {
                foreach ($comision->personales as $persona) {
                    $equipo = $persona->asignacionMaquina?->maquina ?? $maquina;
                    foreach ($persona->actividades as $actividad) {
                        $variable = $actividad->key;
                        if ($variable !== 'tiempo_extra' && isset(self::LABELS[$variable])) $agregar($persona, $variable, (float) $comision->detalles->sum($variable), $equipo);
                    }
                }
            }
        }
        $agrupadas = collect($filas)->groupBy(fn ($fila) => $fila['equipo_id'].'|'.$fila['empleado_id']);
        foreach ($agrupadas as $grupo) {
            $base = $grupo->first();
            foreach (array_diff(array_keys(self::LABELS), ['tiempo_extra']) as $variable) {
                $nombre = self::LABELS[$variable];
                if ($grupo->contains('concepto', $nombre)) continue;
                $filas[] = array_merge($base, ['concepto' => $nombre, 'dias' => array_fill(0, 7, 0.0), 'tarifa' => null, 'sin_movimiento' => true]);
            }
        }
        $filas = array_values($filas);
        usort($filas, fn ($a, $b) => [$a['equipo'], $a['equipo_id'], $a['empleado'], $a['empleado_id'], $a['concepto']] <=> [$b['equipo'], $b['equipo_id'], $b['empleado'], $b['empleado_id'], $b['concepto']]);
        return ['inicio' => $inicio, 'fin' => $fin, 'pagoInicio' => $inicio->addWeek(), 'pagoFin' => $fin->addWeek(), 'filas' => $filas, 'extras' => $this->horasExtra($obra, $inicio, $fin, $comisiones, $mapa), 'totalComisiones' => $comisiones->count()];
    }

    private function horasExtra(Obra $obra, CarbonImmutable $inicio, CarbonImmutable $fin, $comisiones, array $tarifas): array
    {
        $tarifasEmpleado = [];
        foreach ($comisiones as $comision) {
            $personas = $comision->etapas->flatMap(fn ($etapa) => $etapa->personal);
            if ($personas->isEmpty()) $personas = $comision->personales;
            foreach ($personas as $persona) {
                $asignacion = $persona->asignacionEmpleado;
                $empleado = $persona->empleado ?? $asignacion?->empleado;
                $rol = $asignacion?->rol ?? $persona->getRelationValue('rol');
                $valor = $tarifas[$comision->tarifario_id][$rol?->id ?? $persona->rol_id]['tiempo_extra'] ?? null;
                if ($empleado && $valor !== null) $tarifasEmpleado[$empleado->getKey()][] = (float) $valor;
            }
        }
        $registros = ObraAsistencia::query()->where('obra_id', $obra->id)->whereNull('deleted_at')
            ->whereBetween('checked_date', [$inicio->toDateString(), $fin->toDateString()])
            ->with('empleado')->orderBy('checked_at')->get()->groupBy('empleado_id');
        $resultado = [];
        foreach ($registros as $empleadoId => $eventos) {
            $empleado = $eventos->first()->empleado;
            $posibles = array_values(array_unique($tarifasEmpleado[$empleadoId] ?? [], SORT_REGULAR));
            $tarifa = count($posibles) === 1 ? $posibles[0] : null;
            $dias = array_fill(0, 7, null);
            $incompleta = false;
            foreach ($eventos->groupBy(fn ($evento) => $evento->checked_date->toDateString()) as $fecha => $eventosDia) {
                $entrada = $eventosDia->firstWhere('tipo', 'entrada');
                $salida = $eventosDia->firstWhere('tipo', 'salida');
                $indice = (int) $inicio->diffInDays(CarbonImmutable::parse($fecha));
                if (! $entrada?->checked_at || ! $salida?->checked_at || $salida->checked_at->lt($entrada->checked_at)) {
                    $incompleta = true;
                    continue;
                }
                $comio = $entrada->meta['comio'] ?? $salida->meta['comio'] ?? true;
                $dias[$indice] = max(0, $entrada->checked_at->diffInMinutes($salida->checked_at, false) - 480) / 60 + ($comio ? 0 : 1);
            }
            $resultado[] = ['empleado_id' => $empleadoId, 'empleado' => $empleado?->nombre_completo ?? 'Empleado no disponible', 'dias' => $dias, 'tarifa' => $tarifa, 'incompleta' => $incompleta];
        }
        usort($resultado, fn ($a, $b) => $a['empleado'] <=> $b['empleado']);
        return $resultado;
    }
}
