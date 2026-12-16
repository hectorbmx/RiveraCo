<?php

namespace App\Services\Comisiones;

use App\Models\ComisionEtapa;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ComisionCronologiaService
{
    /** El llamador debe bloquear la comisión mientras consulta y guarda sus etapas. */
    public function validar(ComisionEtapa $etapa, array $datos, Collection $etapas, bool $exigirFechas): void
    {
        $valor = fn (string $campo) => array_key_exists($campo, $datos) ? $datos[$campo] : $etapa->{$campo};
        $estado = $datos['estado'] ?? ($valor('hora_fin') ? ComisionEtapa::ESTADO_COMPLETADA : ComisionEtapa::ESTADO_EN_PROCESO);
        if ($exigirFechas && in_array($estado, [ComisionEtapa::ESTADO_EN_PROCESO, ComisionEtapa::ESTADO_COMPLETADA], true) && ! $valor('hora_inicio')) {
            throw ValidationException::withMessages(['hora_inicio' => 'Indica la hora de inicio de la etapa.']);
        }
        if ($exigirFechas && $estado === ComisionEtapa::ESTADO_COMPLETADA && ! $valor('hora_fin')) {
            throw ValidationException::withMessages(['hora_fin' => 'Indica la hora de fin de la etapa.']);
        }
        $this->instante($valor('fecha_inicio'), $valor('hora_inicio'), 'fecha_inicio', $exigirFechas);
        $this->instante($valor('fecha_fin'), $valor('hora_fin'), 'fecha_fin', $exigirFechas);

        if ($this->estaAntes($valor('fecha_fin'), $valor('hora_fin'), $valor('fecha_inicio'), $valor('hora_inicio'))) {
            throw ValidationException::withMessages(['fecha_fin' => 'El fin no puede ser anterior al inicio de la etapa. Si termina otro día, captura ambas fechas.']);
        }

        $aplicables = $etapas->filter(fn (ComisionEtapa $otra) => $otra->id !== $etapa->id && $otra->estado !== ComisionEtapa::ESTADO_NO_APLICA);
        $anterior = $aplicables->where('orden', '<', $etapa->orden)->sortByDesc('orden')->first();
        $siguiente = $aplicables->where('orden', '>', $etapa->orden)->sortBy('orden')->first();
        if ($anterior && $this->estaAntes($valor('fecha_inicio'), $valor('hora_inicio'), $anterior->fecha_fin, $anterior->hora_fin)) {
            throw ValidationException::withMessages(['fecha_inicio' => 'El inicio no puede ser anterior al fin de la etapa previa. Si fue otro día, registra ambas fechas.']);
        }
        if ($siguiente && $this->estaAntes($siguiente->fecha_inicio, $siguiente->hora_inicio, $valor('fecha_fin'), $valor('hora_fin'))) {
            throw ValidationException::withMessages(['fecha_fin' => 'El fin no puede ser posterior al inicio de la etapa siguiente. Si fue otro día, registra ambas fechas.']);
        }
    }

    private function estaAntes($fechaA, $horaA, $fechaB, $horaB): bool
    {
        if (! $horaA || ! $horaB) {
            return false;
        }
        if ($fechaA && $fechaB) {
            return substr((string) $fechaA, 0, 10) . ' ' . substr((string) $horaA, 0, 5)
                < substr((string) $fechaB, 0, 10) . ' ' . substr((string) $horaB, 0, 5);
        }
        // Si faltan fechas históricas, validar horas sin guardar fechas supuestas.
        return substr((string) $horaA, 0, 5) < substr((string) $horaB, 0, 5);
    }

    private function instante($fecha, $hora, string $campo, bool $exigirFecha): ?string
    {
        if ($hora && ! $fecha && $exigirFecha) {
            throw ValidationException::withMessages([$campo => 'Indica la fecha correspondiente a la hora capturada.']);
        }
        if (! $fecha || ! $hora) {
            return null;
        }
        return substr((string) $fecha, 0, 10) . ' ' . substr((string) $hora, 0, 5);
    }
}
