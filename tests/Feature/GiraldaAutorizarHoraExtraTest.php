<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Empleado;
use App\Models\GiraldaHoraExtra;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GiraldaAutorizarHoraExtraTest extends TestCase
{
    public function test_detalle_muestra_autorizar_una_hora_pendiente_a_quien_tiene_el_permiso(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));
        DB::beginTransaction();

        try {
            Role::findOrCreate('gerente-almacen', 'web');
            $usuario = User::factory()->create();
            $usuario->givePermissionTo(Permission::findOrCreate('giralda.access', 'web'));
            $this->actingAs($usuario);
            $area = Area::firstOrCreate(['codigo' => 'GL'], ['nombre' => 'Giralda']);
            $empleado = Empleado::create([
                'id_Empleado' => (int) Empleado::max('id_Empleado') + 1,
                'Nombre' => 'Prueba', 'Apellidos' => 'Giralda', 'Area' => $area->id, 'Estatus' => 1,
            ]);
            $registro = GiraldaHoraExtra::create([
                'empleado_id' => $empleado->id_Empleado, 'fecha' => '2026-11-17',
                'hora_inicio' => '17:00', 'hora_fin' => '19:00', 'total_horas' => 2,
                'motivo' => 'Prueba', 'responsable_solicita' => 'Solicitante', 'estado' => 'pendiente',
            ]);
            $detalle = route('giralda.empleados.horas-extras', ['empleado' => $empleado, 'semana' => '2026-11-16']);
            $autorizar = route('giralda.horas-extras.autorizar', $registro);
            $formulario = 'action="'.$autorizar.'"';

            $this->get($detalle)->assertOk()->assertDontSee($formulario, false);
            $usuario->givePermissionTo(Permission::findOrCreate('giralda.horas_extras.authorize.access', 'web'));
            $this->get($detalle)->assertOk()->assertSee($formulario, false);

            $this->from($detalle)->post($autorizar)->assertRedirect($detalle);
            $this->assertSame('autorizado', $registro->fresh()->estado);
            $this->assertSame($usuario->id, (int) $registro->fresh()->autorizado_por);
            $this->get($detalle)->assertOk()->assertDontSee($formulario, false);
        } finally {
            DB::rollBack();
        }
    }
}
