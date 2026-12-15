<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CatalogoPila;
use App\Models\Cliente;
use App\Models\Obra;
use App\Models\ObraFacturaBorrador;
use App\Models\ObraPlaneacionGasto;
use App\Models\ObraTipoConfiguracion;
use App\Models\OrdenCompra;
use App\Models\Presupuesto;
use App\Models\SatConcepto;
use App\Models\SatEmpresa;
use App\Models\SatFactura;
use App\Models\User;
use App\Services\Facturacion\FacturapiService;
use Facturapi\Facturapi;
use Facturapi\Resources\Customers;
use Facturapi\Resources\Invoices;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CicloPilasTest extends TestCase
{
    public function test_co01_de_presupuesto_a_factura_con_proveedor_simulado(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));
        DB::beginTransaction();
        try {
            Http::preventStrayRequests();
            Notification::fake();
            Mail::fake();
            Queue::fake();
            config(['filesystems.default' => 'co01', 'services.facturapi.secret_key' => null]);
            Storage::fake('co01');
            $this->actingAs($this->operador(['presupuestos.approve.access', 'obra_factura_borradores.create.access',
                'obra_factura_borradores.print.access', 'ordenes_compra.create.access']));
            $obra = $this->cotizar();
            $this->crearOrden($obra);
            $this->registrarJornada($obra);
            $this->facturar($obra);
        } finally {
            DB::rollBack();
        }
    }

    private function operador(array $permisos): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));
        foreach ($permisos as $permiso) {
            $user->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
        }
        return $user;
    }

    private function cotizar(): Obra
    {
        ObraTipoConfiguracion::updateOrCreate(['tipo_obra' => 'PILAS'], [
            'label' => 'Pilas', 'prefijo' => 'PI', 'activo' => true,
        ]);
        CatalogoPila::updateOrCreate(['codigo' => 'PI100'], [
            'descripcion' => 'Pila de 100 cm', 'diametro_cm' => 100, 'activa' => true,
        ]);
        $cliente = Cliente::forceCreate([
            'nombre_comercial' => 'CO01 demo', 'rfc' => 'XAXX010101000', 'activo' => true,
            'codigo_postal' => '44100', 'regimen_fiscal' => '616',
        ]);
        $this->post(route('presupuesto.store'), [
            'tipo' => 'PILAS', 'cliente_id' => $cliente->id, 'nombre_obra' => 'CO01 Pilas',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $p = Presupuesto::where('cliente_id', $cliente->id)->sole();
        $this->post(route('presupuesto.pilas-vol.store', $p), [
            'tipo' => 'P1', 'diametro' => 1, 'piezas' => 1, 'longitud_l0' => 10,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->patch(route('presupuesto.apupi.propuesta.update', [$p, 'venta-218']), [
            'cantidad' => 1, 'precio_unitario' => 10000,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('presupuesto.versiones.store', $p), ['revision' => 0])
            ->assertRedirect()->assertSessionHasNoErrors();
        $version = $p->versiones()->sole();
        $pdf = $this->get(route('presupuesto.versiones.pdf', [$p, $version]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->post(route('presupuesto.versiones.aprobar', [$p, $version]), ['tipo_obra' => 'PILAS'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $obra = $p->fresh()->obraGenerada;
        $this->assertSame($cliente->id, $obra->cliente_id);
        $this->assertEquals(11600, $obra->monto_contratado);
        $this->assertEquals(1, $obra->pilas()->sole()->cantidad_programada);
        $obra->update(['estatus_nuevo' => Obra::ESTATUS_EJECUCION]);
        return $obra;
    }

    private function crearOrden(Obra $obra): void
    {
        $area = Area::firstOrCreate(['codigo' => 'PI'], ['nombre' => 'PILAS']);
        $gasto = ObraPlaneacionGasto::create([
            'obra_id' => $obra->id, 'partida' => 'Traslados', 'concepto' => 'Flete CO01',
            'numero_semana' => 0, 'monto_programado' => 1500,
        ]);
        $this->post(route('ordenes_compra.store'), [
            'obra_id' => $obra->id, 'area_id' => $area->id, 'planeacion_gasto_id' => $gasto->id,
            'fecha' => today()->toDateString(), 'moneda' => 'MXN', 'gastos_sin_factura' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $orden = OrdenCompra::where('obra_id', $obra->id)->sole();
        $this->assertEquals($gasto->id, $orden->planeacion_gasto_id);
    }

    private function registrarJornada(Obra $obra): void
    {
        $fecha = now('America/Mexico_City')->toDateString();
        $empleado = (int) DB::table('empleados')->max('id_Empleado') + 1;
        DB::table('empleados')->insert(['id_Empleado' => $empleado, 'Nombre' => 'CO01', 'Apellidos' => 'Demo', 'Estatus' => 1]);
        DB::table('obra_empleado')->insert([
            'obra_id' => $obra->id, 'empleado_id' => $empleado, 'activo' => true, 'fecha_alta' => $fecha,
        ]);
        $this->post(route('obras.asistencias.manual.guardar', $obra), [
            'empleado_id' => $empleado, 'fecha' => $fecha, 'entrada_hora' => '08:00',
            'salida_hora' => '16:00', 'motivo' => 'CO01',
        ])->assertRedirect()->assertSessionHasNoErrors();
        foreach (['entrada' => '08:00:00', 'salida' => '16:00:00'] as $tipo => $hora) {
            $this->assertDatabaseHas('obras_asistencias', [
                'obra_id' => $obra->id, 'empleado_id' => $empleado, 'tipo' => $tipo, 'checked_at' => "$fecha $hora",
            ]);
        }
        $maquina = DB::table('maquinas')->insertGetId(['codigo' => 'CO01-'.$obra->id, 'horometro_base' => 100]);
        $asignacion = DB::table('obra_maquina')->insertGetId([
            'obra_id' => $obra->id, 'maquina_id' => $maquina, 'estado' => 'activa',
            'fecha_inicio' => $fecha, 'horometro_inicio' => 100,
        ]);
        $this->post(route('obras.horas_maquina.store', [$obra, $asignacion]), [
            'fecha' => $fecha, 'horometro_fin' => 108,
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertDatabaseHas('obra_maquina_registros', ['obra_id' => $obra->id, 'maquina_id' => $maquina, 'horas' => 8]);
        $this->post(route('obras.comisiones.store', $obra), [
            'fecha' => $fecha, 'obra_maquina_id' => $asignacion,
            'detalles' => [['pila_id' => $obra->pilas()->sole()->id, 'cantidad' => 1,
                'profundidad' => 10, 'metros_sujetos_comision' => 10]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('obras.edit', $obra))->assertOk()->assertSee('1 / 1 pilas (100%)');
    }

    private function facturar(Obra $obra): void
    {
        $concepto = SatConcepto::create([
            'codigo' => 'CO01-'.$obra->id, 'clave_producto_servicio' => '72141700',
            'clave_unidad' => 'ACT', 'descripcion' => 'Pila CO01', 'unidad' => 'Actividad', 'precio_unitario' => 10000,
        ]);
        $datos = ['forma_pago' => '03', 'metodo_pago' => 'PUE', 'uso_cfdi' => 'G03', 'tipo_iva' => '0.16'];
        $this->post(route('obras.factura-borradores.store', $obra), $datos + [
            'fecha' => today()->toDateString(), 'sat_concepto_id' => $concepto->id,
            'concepto_descripcion' => $concepto->descripcion, 'cantidad' => 1, 'subtotal' => 10000,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $b = ObraFacturaBorrador::where('obra_id', $obra->id)->sole();
        $this->assertEquals($obra->monto_contratado, $b->total);
        $this->get(route('obras.factura-borradores.print', [$obra, $b]))->assertOk()->assertSee('Pila CO01');
        $this->actingAs($this->operador(['obra_factura_borradores.authorize.access']));
        $this->post(route('obras.factura-borradores.autorizar', [$obra, $b]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(ObraFacturaBorrador::ESTATUS_AUTORIZADO, $b->refresh()->estatus);
        $this->actingAs($this->operador(['sat.facturacion.access', 'sat.cfdi_autoriza.access']));
        $empresa = SatEmpresa::create(['nombre' => 'CO01', 'rfc' => 'XEXX010101000', 'activo' => true]);
        $uuid = (string) Str::uuid();
        $this->simularProveedor($uuid);
        $payload = $datos + [
            'sat_empresa_id' => $empresa->id, 'cliente_id' => $obra->cliente_id,
            'obra_id' => $obra->id, 'obra_factura_borrador_id' => $b->id,
            'conceptos' => [$concepto->only(['descripcion', 'clave_producto_servicio', 'clave_unidad', 'unidad', 'precio_unitario'])
                + ['cantidad' => 1, 'iva_tasa' => 0.16, 'sat_concepto_id' => $concepto->id]],
        ];
        $url = route('sat.facturacion.store');
        $this->post($url, $payload)->assertRedirect()->assertSessionHasNoErrors()->assertSessionMissing('error');
        $factura = SatFactura::where('obra_id', $obra->id)->sole();
        $this->assertSame($uuid, $factura->uuid);
        $this->assertEquals(10000, $factura->subtotal);
        $this->assertEquals(1600, $factura->iva);
        $this->assertEquals($b->total, $factura->total);
        $this->assertSame('timbrada', $factura->estado);
        $this->assertSame($factura->id, $b->refresh()->sat_factura_id);
        $this->assertSame(ObraFacturaBorrador::ESTATUS_FACTURADO, $b->estatus);
        Storage::disk('co01')->assertExists([$factura->xml_path, $factura->pdf_path]);
        $this->post($url, $payload)->assertSessionHas('error');
        $this->assertSame(1, SatFactura::where('obra_id', $obra->id)->count());
    }

    private function simularProveedor(string $uuid): void
    {
        $client = $this->createMock(Facturapi::class);
        $client->Customers = $this->createMock(Customers::class);
        $client->Customers->expects($this->once())->method('create')->willReturn((object) ['id' => 'demo']);
        $client->Invoices = $this->createMock(Invoices::class);
        $client->Invoices->expects($this->once())->method('create')->with($this->callback(function ($payload) {
            $this->assertCount(1, $payload['items']);
            $item = $payload['items'][0];
            $this->assertEquals(1, $item['quantity']);
            $this->assertEquals(10000, $item['product']['price']);
            $this->assertEquals(0.16, $item['product']['taxes'][0]['rate']);
            return true;
        }))->willReturn((object) ['id' => 'co01', 'uuid' => $uuid]);
        $client->Invoices->expects($this->once())->method('downloadXml')->with('co01')->willReturn('<demo/>');
        $client->Invoices->expects($this->once())->method('downloadPdf')->with('co01')->willReturn('CO01 demo');
        $service = $this->createMock(FacturapiService::class);
        $service->method('client')->willReturn($client);
        $this->app->instance(FacturapiService::class, $service);
    }
}
