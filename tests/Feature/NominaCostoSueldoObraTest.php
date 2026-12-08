<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CatalogoRol;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\NominaCorrida;
use App\Models\NominaTipoSueldo;
use App\Models\Obra;
use App\Models\ObraEmpleado;
use App\Models\ObraPlaneacionGasto;
use App\Models\User;
use App\Services\Obras\ReporteObrasService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NominaCostoSueldoObraTest extends TestCase
{
    public function test_cierre_carga_el_sueldo_base_y_reserva_las_asignaciones_ambiguas(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));

        DB::beginTransaction();
        try {
            $this->travelTo(Carbon::parse('2026-11-23 12:00:00'));
            $usuario = User::factory()->create();
            $usuario->assignRole(Role::findOrCreate('super-admin', 'web'));
            foreach (['nomina.corridas.close.access', 'nomina.corridas.reopen.access', 'nomina.corridas.pay.access', 'obras.empleados.rol.edit.access'] as $permiso) {
                $usuario->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
            }
            $this->actingAs($usuario);

            $cliente = Cliente::create(['nombre_comercial' => 'Cliente prueba nómina']);
            $crearObra = fn () => Obra::create([
                'cliente_id' => $cliente->id, 'nombre' => 'Obra costo de personal',
                'clave_obra' => 'SUELDO-' . str()->random(10), 'tipo_obra' => 'PILAS',
                'estatus_nuevo' => Obra::ESTATUS_EJECUCION,
            ]);
            $obra = $crearObra();
            $otra = $crearObra();
            $crearConcepto = fn (Obra $obra, string $concepto) => ObraPlaneacionGasto::create([
                'obra_id' => $obra->id, 'partida' => 'Sueldos personal', 'concepto' => $concepto,
                'numero_semana' => 0, 'monto_programado' => 5000,
            ]);
            $concepto = $crearConcepto($obra, 'Sueldo Residentes');
            $alternativo = $crearConcepto($obra, 'Segurista');
            $ajeno = $crearConcepto($otra, 'Sueldo Residentes');
            $rol = CatalogoRol::firstOrCreate(['rol_key' => 'RESIDENTE'], ['nombre' => 'RESIDENTE']);
            $areaPilas = Area::firstOrCreate(['codigo' => 'PILAS'], ['nombre' => 'Pilas']);
            $areaAdministracion = Area::firstOrCreate(['codigo' => 'ADM'], ['nombre' => 'Administración']);
            $ultimo = (int) Empleado::max('id_Empleado');
            foreach ([1, 2, 3] as $indice) {
                Empleado::create([
                    'id_Empleado' => $ultimo + $indice, 'Nombre' => 'Empleado', 'Apellidos' => 'Prueba',
                    'Puesto' => 'RESIDENTE', 'Estatus' => 1, 'Area' => $areaPilas->id,
                ]);
            }
            $tipoSueldo = NominaTipoSueldo::create([
                'codigo' => 'PRUEBA-COSTO', 'nombre' => 'Semanal de prueba', 'dias_periodo' => 7,
            ]);
            Empleado::findOrFail($ultimo + 1)->update(['Sueldo_real' => 1400, 'Sueldo_tipo' => $tipoSueldo->id]);

            $datos = ['empleado_id' => $ultimo + 1, 'rol_id' => $rol->id, 'fecha_alta' => '2026-11-14'];
            $rutaAsignacion = route('obras.empleados.store', $obra);
            $operador = Empleado::create([
                'id_Empleado' => $ultimo + 4, 'Nombre' => 'Operador', 'Apellidos' => 'Prueba de área',
                'Puesto' => 'OPERADOR RETRO', 'puesto_base' => 'OPERADOR RETRO', 'Estatus' => 1,
                'Area' => $areaAdministracion->id,
            ]);
            $datosOperador = array_replace($datos, ['empleado_id' => $operador->id_Empleado]);
            $rutaEmpleados = route('obras.edit', ['obra' => $obra, 'tab' => 'empleados']);
            $this->get($rutaEmpleados)->assertOk()->assertDontSee('Prueba de área');
            $this->postJson($rutaAsignacion, $datosOperador)
                ->assertUnprocessable()->assertJsonValidationErrors('empleado_id');
            $operador->update(['Area' => $areaPilas->id]);
            $this->get($rutaEmpleados)->assertOk()->assertSee('Prueba de área');
            $this->postJson($rutaAsignacion, $datos + ['concepto_sueldo_id' => $ajeno->id])
                ->assertUnprocessable()->assertJsonValidationErrors('concepto_sueldo_id');
            $this->post($rutaAsignacion, $datos + ['concepto_sueldo_id' => $concepto->id])->assertRedirect();
            $asignacion = ObraEmpleado::where('obra_id', $obra->id)->sole();
            $this->assertEquals($concepto->id, $asignacion->concepto_sueldo_id);

            foreach ([[$ultimo + 2, $obra, null], [$ultimo + 3, $obra, $concepto], [$ultimo + 3, $otra, $ajeno]] as [$empleadoId, $proyecto, $partida]) {
                ObraEmpleado::create([
                    'empleado_id' => $empleadoId, 'obra_id' => $proyecto->id, 'rol_id' => $rol->id,
                    'activo' => true, 'fecha_alta' => '2026-11-01', 'concepto_sueldo_id' => $partida?->id,
                ]);
            }

            $corrida = NominaCorrida::create([
                'tipo_pago' => 'semanal', 'periodo_label' => 'Prueba de obra',
                'fecha_inicio' => '2026-11-16', 'fecha_fin' => '2026-11-22', 'status' => 'abierta',
            ]);
            $recibos = collect([1, 2, 3])->map(fn ($indice) => $corrida->recibos()->create([
                'empleado_id' => $ultimo + $indice, 'obra_id' => $obra->id, 'periodo_label' => $corrida->periodo_label,
                'fecha_inicio' => $corrida->fecha_inicio, 'fecha_fin' => $corrida->fecha_fin,
                'total_percepciones' => 1500, 'horas_extra' => 200, 'comisiones_monto' => 300,
                'infonavit_legacy' => $indice * 100,
                'sueldo_neto' => 1900, 'status' => 'pendiente',
            ]));
            $rutaCorrida = route('nomina.corridas.show', $corrida);
            URL::forceRootUrl('http://localhost/v2/public');
            try {
                $this->get($rutaCorrida)->assertOk()
                    ->assertSee('Total Infonavit retenido')
                    ->assertSee('<span id="kpi-infonavit">600.00</span>', false)
                    ->assertSee('data-autosave-url="http://localhost/v2/public/nomina/corridas/'.$corrida->id.'/recibos/'.$recibos[1]->id.'/autosave"', false);
            } finally {
                URL::forceRootUrl(null);
            }
            $this->postJson(route('nomina.corridas.recibos.autosave', [$corrida, $recibos[1]]), [
                'infonavit' => 250,
                'horas_extra' => 400,
                'faltas' => 50,
                'descuentos' => 25,
            ])
                ->assertOk()->assertJsonPath('kpis.total_infonavit', 650)
                ->assertJsonPath('kpis.total_deducciones', 75)
                ->assertJsonPath('kpis.total_neto', 6125);
            $this->assertSame(400.0, (float) $recibos[1]->fresh()->horas_extra);
            $this->assertSame('250.00', $recibos[1]->fresh()->infonavit_legacy);
            $this->assertSame('2125.00', $recibos[1]->fresh()->sueldo_neto);
            $this->get(route('nomina.corridas.imprimir', $corrida))->assertOk()
                ->assertSeeInOrder(['Total neto', '$6,125.00']);
            $reporte = app(ReporteObrasService::class);
            $cerrar = route('nomina.corridas.cerrar', $corrida);
            $this->assertSame(2000.0, $reporte->indicadores($obra)['gastado']);
            $this->get(route('obras.index', ['search' => $obra->clave_obra]))
                ->assertOk()->assertSeeInOrder(['Nómina acumulada', '$2,000.00', 'Estimada']);
            $this->post($cerrar)->assertRedirect()->assertSessionHas('success');
            $this->assertSame('2000.00', $recibos[0]->fresh()->sueldo_neto);
            $indicadores = $reporte->indicadores($obra);
            $this->assertSame(2100.0, $indicadores['gastado']);
            $this->assertSame(600.0, $indicadores['nomina_estimada']);
            $this->assertSame(1500.0, $indicadores['nomina_confirmada']);
            $this->get(route('dashboard'))->assertOk()
                ->assertSeeInOrder(['Nómina acumulada', '$2,100.00', 'Estimada', '$600.00', 'Confirmada', '$1,500.00', 'Costo acumulado · MXN', '$2,100.00']);
            $this->assertSame('1500.00', $recibos[0]->fresh()->costo_obra_sueldo);
            $this->assertNotNull($recibos[1]->fresh()->costo_obra_revision);
            $this->assertNotNull($recibos[2]->fresh()->costo_obra_revision);
            $this->get(route('obras.edit', ['obra' => $obra, 'tab' => 'planeacion']))
                ->assertOk()->assertSee('Sueldos de nómina')->assertSee('$3,500.00');

            $editarAsignacion = route('obras.empleados.rol.update', [$obra, $asignacion]);
            $this->patch($editarAsignacion, ['rol_id' => $rol->id, 'concepto_sueldo_id' => $alternativo->id])->assertRedirect();
            $this->assertEquals($concepto->id, $recibos[0]->fresh()->costo_obra_concepto_id);

            $this->post(route('nomina.corridas.reabrir', $corrida))->assertRedirect()->assertSessionHas('success');
            $this->assertSame(2000.0, $reporte->indicadores($obra)['gastado']);
            $this->post($cerrar)->assertRedirect()->assertSessionHas('success');
            $this->post($cerrar)->assertRedirect()->assertSessionHas('error');
            $this->post(route('nomina.corridas.pagar', $corrida))->assertRedirect()->assertSessionHas('success');
            $this->get(route('nomina.corridas.show', $corrida))->assertOk()
                ->assertSee('Total Infonavit pagado')
                ->assertSee('<span id="kpi-infonavit">650.00</span>', false);
            $this->assertSame(2100.0, $reporte->indicadores($obra)['gastado']);
            $this->assertEquals($alternativo->id, $recibos[0]->fresh()->costo_obra_concepto_id);
        } finally {
            $this->travelBack();
            DB::rollBack();
        }
    }
}
