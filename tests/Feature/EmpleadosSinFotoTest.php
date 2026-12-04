<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\EmpresaConfig;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EmpleadosSinFotoTest extends TestCase
{
    public function test_el_filtro_sin_foto_se_combina_con_estatus_y_se_aplica_al_exportar(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));
        DB::beginTransaction();

        try {
            EmpresaConfig::firstOrCreate([], ['razon_social' => 'Empresa de prueba']);
            $this->actingAs(User::factory()->create());
            $id = (int) Empleado::max('id_Empleado') + 1;
            $empleados = [
                ['FotoPruebaSinDato', 1, null],
                ['FotoPruebaCampoVacio', 1, '   '],
                ['FotoPruebaConImagen', 1, 'empleados/retrato.jpg'],
                ['FotoPruebaBaja', 2, null],
            ];
            foreach ($empleados as [$nombre, $estatus, $foto]) {
                Empleado::create([
                    'id_Empleado' => $id++, 'Nombre' => $nombre, 'Apellidos' => 'Filtro',
                    'Estatus' => $estatus, 'foto' => $foto,
                ]);
            }

            $filtros = ['q' => 'FotoPrueba', 'estatus' => 'activo', 'sin_foto' => 1, 'per_page' => 25];
            $this->get(route('empleados.index', $filtros))->assertOk()
                ->assertSee('Sin foto activo')
                ->assertSee('FotoPruebaSinDato')
                ->assertSee('FotoPruebaCampoVacio')
                ->assertDontSee('FotoPruebaConImagen')
                ->assertDontSee('FotoPruebaBaja');

            $exportado = $this->get(route('usuarios.export', $filtros))->assertOk()->streamedContent();
            $this->assertStringContainsString('FotoPruebaSinDato', $exportado);
            $this->assertStringNotContainsString('FotoPruebaConImagen', $exportado);
        } finally {
            DB::rollBack();
        }
    }
}
