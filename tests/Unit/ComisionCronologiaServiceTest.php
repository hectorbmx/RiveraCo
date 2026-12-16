<?php

namespace Tests\Unit;

use App\Models\ComisionEtapa;
use App\Services\Comisiones\ComisionCronologiaService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ComisionCronologiaServiceTest extends TestCase
{
    private function etapa(int $id, int $orden, array $datos = []): ComisionEtapa
    {
        $etapa = new ComisionEtapa(array_merge(['orden' => $orden, 'estado' => 'completada'], $datos));
        $etapa->id = $id;
        return $etapa;
    }

    public function test_permite_cruce_de_dia_y_omite_etapas_no_aplicables(): void
    {
        $previa = $this->etapa(1, 1, ['fecha_fin' => '2026-12-16', 'hora_fin' => '23:30']);
        $omitida = $this->etapa(2, 2, ['estado' => 'no_aplica']);
        $actual = $this->etapa(3, 3);
        (new ComisionCronologiaService)->validar($actual, ['fecha_inicio' => '2026-12-17', 'hora_inicio' => '00:00', 'fecha_fin' => '2026-12-17', 'hora_fin' => '01:00'], collect([$previa, $omitida, $actual]), true);
        $this->assertTrue(true);
    }

    public function test_rechaza_inicio_anterior_a_fin_previo(): void
    {
        $previa = $this->etapa(1, 1, ['fecha_fin' => '2026-12-16', 'hora_fin' => '10:00']);
        $actual = $this->etapa(2, 2);
        $this->expectException(ValidationException::class);
        (new ComisionCronologiaService)->validar($actual, ['fecha_inicio' => '2026-12-16', 'hora_inicio' => '09:00', 'fecha_fin' => '2026-12-16', 'hora_fin' => '11:00'], collect([$previa, $actual]), true);
    }

    public function test_rechaza_correccion_que_invade_etapa_siguiente(): void
    {
        $actual = $this->etapa(1, 1);
        $siguiente = $this->etapa(2, 2, ['fecha_inicio' => '2026-12-16', 'hora_inicio' => '10:00']);
        $this->expectException(ValidationException::class);
        (new ComisionCronologiaService)->validar($actual, ['fecha_inicio' => '2026-12-16', 'hora_inicio' => '08:00', 'fecha_fin' => '2026-12-16', 'hora_fin' => '10:30'], collect([$actual, $siguiente]), true);
    }

    public function test_exige_fechas_en_nuevo_esquema_y_no_en_historico(): void
    {
        $actual = $this->etapa(1, 1);
        $datos = ['hora_inicio' => '08:00', 'hora_fin' => '10:00'];
        (new ComisionCronologiaService)->validar($actual, $datos, collect([$actual]), false);
        $this->expectException(ValidationException::class);
        (new ComisionCronologiaService)->validar($actual, $datos, collect([$actual]), true);
    }
}
