<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CivilCatalogImport;
use App\Models\CivilEstimation;
use App\Models\Cliente;
use App\Models\Obra;
use App\Models\ObraFactura;
use App\Models\ObraFacturaPago;
use App\Models\OrdenCompra;
use App\Models\SatCfdi;
use App\Models\SatDownloadRequest;
use App\Models\SatEmpresa;
use App\Models\SatFactura;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardObrasActivasTest extends TestCase
{
    public function test_inicio_resume_obras_en_ejecucion_y_respeta_su_visibilidad(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));

        DB::beginTransaction();

        try {
            $administrador = User::factory()->create();
            $administrador->assignRole(Role::findOrCreate('super-admin', 'web'));
            $area = Area::firstOrCreate(['codigo' => 'PI'], ['nombre' => 'PILAS']);
            $cliente = Cliente::create(['nombre_comercial' => 'Cliente prueba Dashboard']);
            $datos = [
                'cliente_id' => $cliente->id,
                'area_id' => $area->id,
                'tipo_obra' => 'OBRA_CIVIL',
                'monto_contratado' => 1000,
                'monto_modificado' => 2000,
                'fecha_inicio_real' => '2099-01-01',
            ];
            $activa = Obra::create($datos + [
                'nombre' => 'Obra activa prueba Dashboard',
                'clave_obra' => 'DASH-A-'.$cliente->id,
                'estatus_nuevo' => Obra::ESTATUS_EJECUCION,
            ]);
            $terminada = Obra::create($datos + [
                'nombre' => 'Obra terminada prueba Dashboard',
                'clave_obra' => 'DASH-T-'.$cliente->id,
                'estatus_nuevo' => Obra::ESTATUS_TERMINADA,
            ]);
            $obrasPorTipo = ['civil' => $activa];
            foreach (['pilas', 'pozos'] as $tipo) {
                $obrasPorTipo[$tipo] = Obra::create([
                    'nombre' => 'Prueba Dashboard '.$tipo,
                    'clave_obra' => 'DASH-'.strtoupper($tipo).'-'.$cliente->id,
                    'estatus_nuevo' => Obra::ESTATUS_EJECUCION,
                    'tipo_obra' => strtoupper($tipo),
                ] + $datos);
            }

            $catalogo = CivilCatalogImport::create([
                'obra_id' => $activa->id, 'filename' => 'prueba.xlsx', 'status' => 'imported', 'total_amount' => 1000,
            ]);
            CivilEstimation::create([
                'obra_id' => $activa->id, 'civil_catalog_import_id' => $catalogo->id,
                'folio' => 'EST-PRUEBA', 'status' => 'confirmed', 'subtotal' => 400,
            ]);
            ObraFacturaPago::create([
                'obra_id' => $activa->id, 'factura_uuid' => (string) Str::uuid(),
                'monto' => 500, 'fecha_pago' => '2026-01-01',
            ]);
            ObraFactura::create([
                'obra_id' => $activa->id, 'fecha_factura' => '2026-01-01', 'monto' => 1200, 'estado' => 'pendiente',
            ]);
            $orden = [
                'obra_id' => $activa->id, 'area_id' => $area->id, 'total' => 100,
                'moneda' => 'USD', 'tipo_cambio' => 17.5, 'fecha' => '2026-01-01',
            ];
            OrdenCompra::create($orden + ['folio' => 'DASH-OC-'.$activa->id, 'estado' => 'AUTORIZADA']);
            OrdenCompra::create($orden + ['folio' => 'DASH-CAN-'.$activa->id, 'estado' => 'CANCELADA']);

            $this->assertSame('/dashboard', RouteServiceProvider::HOME);
            $this->actingAs($administrador)->get('/dashboard')
                ->assertOk()
                ->assertSeeInOrder([$activa->clave_obra, $activa->nombre, '$2,000.00 MXN'])
                ->assertSee($obrasPorTipo['pilas']->clave_obra)
                ->assertSee($obrasPorTipo['pozos']->clave_obra)
                ->assertDontSee($terminada->clave_obra)
                ->assertDontSee('Reporte diario de maquinaria')
                ->assertSeeInOrder(['Avance de obra', '40%', 'Avance facturado', '60%', 'Avance cobrado', '25%'])
                ->assertSee('$1,750.00');

            $empresa = SatEmpresa::create(['nombre' => 'Emisor Dashboard', 'rfc' => 'XAXX010101000']);
            $descarga = SatDownloadRequest::create([
                'rfc_solicitante' => $empresa->rfc, 'tipo_descarga' => 'issued',
                'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2026-01-02',
            ]);
            $factura = ['sat_empresa_id' => $empresa->id, 'obra_id' => $activa->id, 'tipo_comprobante' => 'I'];
            $uuid = (string) Str::uuid();
            $cancelada = (string) Str::uuid();
            SatFactura::create($factura + ['uuid' => $uuid, 'estado' => 'timbrada', 'total' => 1600]);
            SatFactura::create($factura + ['uuid' => $cancelada, 'estado' => 'cancelada', 'total' => 800]);
            foreach ([$uuid, $cancelada] as $duplicado) {
                SatCfdi::create([
                    'sat_download_request_id' => $descarga->id, 'obra_id' => $activa->id,
                    'uuid' => $duplicado, 'tipo_comprobante' => 'I', 'total' => 800,
                ]);
            }

            $this->get('/dashboard')->assertOk()
                ->assertSeeInOrder(['Avance facturado', '80%', 'Avance cobrado', '25%']);

            foreach ($obrasPorTipo as $tipo => $obra) {
                $respuesta = $this->get(route('dashboard', ['tipo_obra' => $tipo]))
                    ->assertOk()
                    ->assertViewHas('tipo', $tipo)
                    ->assertSee('data-tipo="'.strtoupper($obra->tipo_obra).'"', false)
                    ->assertSee($obra->clave_obra)
                    ->assertDontSee($terminada->clave_obra);
                foreach (array_diff_key($obrasPorTipo, [$tipo => true]) as $otraObra) {
                    $respuesta->assertDontSee($otraObra->clave_obra);
                }
            }

            $this->actingAs(User::factory()->create())->get('/dashboard')
                ->assertOk()
                ->assertDontSee($activa->clave_obra);
        } finally {
            DB::rollBack();
        }
    }
}
