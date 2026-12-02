<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Cliente;
use App\Models\Obra;
use App\Models\OrdenCompra;
use App\Models\ReposicionCajaChicaCategoria;
use App\Models\ReposicionCajaChicaGasto;
use App\Models\User;
use App\Services\Obras\ReporteObrasService;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ObraGastoCajaChicaTest extends TestCase
{
    public function test_gastado_incluye_solo_el_importe_autorizado_de_caja_chica_de_la_obra(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));

        DB::beginTransaction();
        try {
            $usuario = User::factory()->create();
            $usuario->assignRole(Role::findOrCreate('super-admin', 'web'));
            $usuario->givePermissionTo(Permission::findOrCreate('caja_chica.authorize.access', 'web'));
            $this->actingAs($usuario);

            $area = Area::firstOrCreate(['codigo' => 'PI'], ['nombre' => 'PILAS']);
            $cliente = Cliente::create(['nombre_comercial' => 'Cliente caja chica']);
            $obra = Obra::create([
                'cliente_id' => $cliente->id,
                'area_id' => $area->id,
                'nombre' => 'Obra prueba caja chica',
                'clave_obra' => 'PRUEBA-CAJA-' . $cliente->id,
                'tipo_obra' => 'PILAS',
                'estatus_nuevo' => Obra::ESTATUS_EJECUCION,
            ]);
            OrdenCompra::create([
                'obra_id' => $obra->id, 'area_id' => $area->id, 'folio' => 'PRUEBA-CAJA-' . $obra->id,
                'estado' => 'AUTORIZADA', 'total' => 300, 'moneda' => 'MXN',
                'fecha' => now()->toDateString(),
            ]);

            $categoria = ReposicionCajaChicaCategoria::firstOrCreate(
                ['codigo' => 'sin_factura_reembolso'],
                ['nombre' => 'Reembolso'],
            );
            $datos = [
                'categoria_id' => $categoria->id, 'obra_id' => $obra->id, 'destino' => 'obra',
                'origen_captura' => 'obra_residente', 'fecha_gasto' => now()->toDateString(),
                'proveedor_nombre' => 'Proveedor caja chica', 'concepto' => 'Traslado',
                'importe_registrado' => 100, 'estado_autorizacion' => 'pendiente',
            ];
            $completo = ReposicionCajaChicaGasto::create($datos);
            $parcial = ReposicionCajaChicaGasto::create($datos);
            ReposicionCajaChicaGasto::create($datos);
            ReposicionCajaChicaGasto::create(['estado_autorizacion' => 'rechazado'] + $datos);
            ReposicionCajaChicaGasto::create([
                'destino' => 'almacen', 'obra_id' => null, 'origen_captura' => 'almacen',
                'estado_autorizacion' => 'autorizado', 'importe_autorizado' => 100,
            ] + $datos);

            $reporte = app(ReporteObrasService::class);
            $this->assertSame(300.0, $reporte->indicadores($obra)['gastado']);

            $this->post(route('reposicion-caja-chica.autorizar', $completo))->assertRedirect();
            $this->assertSame(400.0, $reporte->indicadores($obra)['gastado']);

            $this->post(route('reposicion-caja-chica.autorizar-parcial', $parcial), ['importe_autorizado' => 45.25])
                ->assertRedirect();
            $this->assertSame(445.25, $reporte->indicadores($obra)['gastado']);
        } finally {
            DB::rollBack();
        }
    }
}
