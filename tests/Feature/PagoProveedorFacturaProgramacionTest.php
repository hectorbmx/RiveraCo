<?php

namespace Tests\Feature;

use App\Models\OrdenCompra;
use App\Models\PagoProveedor;
use App\Models\SatCfdi;
use App\Models\User;
use App\Services\Compras\FacturaOrdenCompraService;
use App\Services\OrdenCompraNotificationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class PagoProveedorFacturaProgramacionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Requiere pdo_sqlite.');
        }

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('rfc', 20)->nullable();
            $table->integer('dias_credito')->default(0);
            $table->timestamps();
        });

        Schema::create('obras', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->timestamps();
        });

        Schema::create('centros_costo', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->nullable();
            $table->string('nombre');
            $table->timestamps();
        });

        Schema::create('cuentas_banco_empresa', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('banco');
            $table->string('numero_cuenta')->nullable();
            $table->string('clabe')->nullable();
            $table->string('moneda')->default('MXN');
            $table->boolean('activa')->default(true);
            $table->boolean('principal')->default(false);
            $table->timestamps();
        });

        Schema::create('ordenes_compra', function (Blueprint $table) {
            $table->id();
            $table->string('folio');
            $table->unsignedBigInteger('proveedor_id')->nullable();
            $table->unsignedBigInteger('obra_id')->nullable();
            $table->unsignedBigInteger('centro_costo_id')->nullable();
            $table->string('estado')->default('BORRADOR');
            $table->string('moneda', 10)->default('MXN');
            $table->decimal('total', 14, 2)->default(0);
            $table->date('fecha')->nullable();
            $table->boolean('es_caja_chica')->default(false);
            $table->boolean('gastos_sin_factura')->default(false);
            $table->timestamps();
        });

        Schema::create('sat_cfdis', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 50)->unique();
            $table->string('serie', 50)->nullable();
            $table->string('folio', 50)->nullable();
            $table->dateTime('fecha_emision')->nullable();
            $table->string('tipo_comprobante', 5)->nullable();
            $table->decimal('total', 18, 6)->nullable();
            $table->string('moneda', 10)->nullable();
            $table->string('rfc_emisor', 13)->nullable();
            $table->string('rfc_receptor', 13)->nullable();
            $table->unsignedBigInteger('obra_id')->nullable();
            $table->unsignedBigInteger('orden_compra_id')->nullable();
            $table->timestamps();
        });

        Schema::create('sat_cfdi_pagos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sat_cfdi_id');
            $table->decimal('monto', 14, 2);
            $table->string('estatus')->default('activo');
            $table->timestamps();
        });

        Schema::create('sat_cfdi_programaciones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sat_cfdi_id')->nullable();
            $table->string('estatus')->default('pendiente');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('pagos_proveedores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('orden_compra_id');
            $table->unsignedBigInteger('sat_cfdi_id')->nullable();
            $table->unsignedBigInteger('proveedor_id');
            $table->unsignedBigInteger('cuenta_banco_empresa_id')->nullable();
            $table->date('fecha_programada');
            $table->date('fecha_pago')->nullable();
            $table->decimal('monto', 14, 2);
            $table->string('moneda', 10)->default('MXN');
            $table->string('metodo_pago', 50)->nullable();
            $table->string('referencia')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('estatus', 30)->default('programado');
            $table->unsignedBigInteger('programado_by')->nullable();
            $table->unsignedBigInteger('autorizado_by')->nullable();
            $table->timestamp('autorizado_at')->nullable();
            $table->unsignedBigInteger('pagado_by')->nullable();
            $table->timestamp('pagado_at')->nullable();
            $table->timestamps();
        });

        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->name = 'Tester';
        $user->email = 'tester@example.com';
        $user->shouldReceive('can')->with('pagos_proveedores.schedule.access')->andReturn(true);
        $user->shouldReceive('can')->andReturn(false);
        $user->shouldReceive('getAllPermissions')->andReturn(new Collection());
        $user->setRelation('unreadNotifications', new Collection());
        $user->setRelation('empleado', null);
        $this->actingAs($user);
    }

    public function test_es_programable_valida_orden_moneda_fecha_y_saldo(): void
    {
        DB::table('proveedores')->insert([
            'id' => 10,
            'nombre' => 'Aceros Rivera',
            'rfc' => 'ARI010101AAA',
            'dias_credito' => 15,
        ]);

        DB::table('ordenes_compra')->insert([
            'id' => 64,
            'folio' => 'OC-0064',
            'proveedor_id' => 10,
            'estado' => 'AUTORIZADA',
            'moneda' => 'MXN',
            'total' => 1000.00,
            'fecha' => '2026-12-01',
        ]);

        DB::table('sat_cfdis')->insert([
            [
                'id' => 66170,
                'uuid' => '11111111-1111-4111-8111-111111111111',
                'serie' => 'F',
                'folio' => '101',
                'fecha_emision' => '2026-12-05 10:00:00',
                'tipo_comprobante' => 'I',
                'total' => 1000.00,
                'moneda' => 'MXN',
                'orden_compra_id' => 64,
            ],
            [
                'id' => 66171,
                'uuid' => '22222222-2222-4222-8222-222222222222',
                'serie' => 'F',
                'folio' => '102',
                'fecha_emision' => '2026-12-05 10:00:00',
                'tipo_comprobante' => 'I',
                'total' => 500.00,
                'moneda' => 'USD',
                'orden_compra_id' => 64,
            ],
            [
                'id' => 66172,
                'uuid' => '33333333-3333-4333-8333-333333333333',
                'serie' => 'F',
                'folio' => '103',
                'fecha_emision' => null,
                'tipo_comprobante' => 'I',
                'total' => 500.00,
                'moneda' => 'MXN',
                'orden_compra_id' => 64,
            ],
        ]);

        $service = app(FacturaOrdenCompraService::class);
        $oc = OrdenCompra::with('proveedor')->findOrFail(64);
        $facturas = $service->conSaldos(SatCfdi::query())->orderBy('id')->get()->keyBy('id');

        $this->assertTrue($service->esProgramable($oc, $facturas[66170]));
        $this->assertFalse($service->esProgramable($oc, $facturas[66171]));
        $this->assertFalse($service->esProgramable($oc, $facturas[66172]));

        DB::table('pagos_proveedores')->insert([
            'orden_compra_id' => 64,
            'sat_cfdi_id' => 66170,
            'proveedor_id' => 10,
            'fecha_programada' => '2026-12-20',
            'monto' => 1000.00,
            'moneda' => 'MXN',
            'estatus' => 'programado',
        ]);

        $agotada = $service->conSaldos(SatCfdi::query())->findOrFail(66170);
        $this->assertFalse($service->esProgramable($oc, $agotada));

        DB::table('sat_cfdis')->insert([
            'id' => 66173,
            'uuid' => '44444444-4444-4444-8444-444444444444',
            'serie' => 'F',
            'folio' => '104',
            'fecha_emision' => '2026-12-05 10:00:00',
            'tipo_comprobante' => 'I',
            'total' => 500.00,
            'moneda' => 'MXN',
            'orden_compra_id' => 64,
        ]);
        DB::table('sat_cfdi_programaciones')->insert([
            'sat_cfdi_id' => 66173,
            'estatus' => 'pendiente',
        ]);
        $conProgramacionSat = $service->conSaldos(SatCfdi::query())->findOrFail(66173);
        $this->assertFalse($service->esProgramable($oc, $conProgramacionSat));
    }

    public function test_create_renderiza_y_preselecciona_orden_y_factura(): void
    {
        DB::table('proveedores')->insert([
            'id' => 10,
            'nombre' => 'Aceros Rivera',
            'rfc' => 'ARI010101AAA',
            'dias_credito' => 15,
        ]);

        DB::table('ordenes_compra')->insert([
            'id' => 64,
            'folio' => 'OC-0064',
            'proveedor_id' => 10,
            'estado' => 'AUTORIZADA',
            'moneda' => 'MXN',
            'total' => 1160.00,
            'fecha' => '2026-12-01',
        ]);

        DB::table('sat_cfdis')->insert([
            'id' => 66170,
            'uuid' => '11111111-1111-4111-8111-111111111111',
            'serie' => 'A',
            'folio' => '77',
            'fecha_emision' => '2026-12-05 12:00:00',
            'tipo_comprobante' => 'I',
            'total' => 1160.00,
            'moneda' => 'MXN',
            'orden_compra_id' => 64,
        ]);

        $response = $this->get('/pagos-proveedores/create?orden_compra_id=64&sat_cfdi_id=66170');

        $response->assertOk();
        $response->assertSee('name="sat_cfdi_id"', false);
        $response->assertSee('value="64"', false);
        $response->assertSee('value="66170"', false);
        $response->assertSee('A 77', false);
        $response->assertSee('value="2026-12-20"', false);
        $response->assertSee('value="1160.00"', false);
        $this->assertMatchesRegularExpression('/<option[^>]*value="64"[^>]*selected/i', $response->getContent());
        $this->assertMatchesRegularExpression('/<option[^>]*value="66170"[^>]*selected/i', $response->getContent());

        $this->get('/pagos-proveedores/create')->assertOk();
    }

    public function test_store_programa_pago_ligado_a_factura_y_valida_saldo(): void
    {
        DB::table('proveedores')->insert([
            'id' => 10,
            'nombre' => 'Aceros Rivera',
            'rfc' => 'ARI010101AAA',
            'dias_credito' => 10,
        ]);

        DB::table('ordenes_compra')->insert([
            'id' => 64,
            'folio' => 'OC-0064',
            'proveedor_id' => 10,
            'estado' => 'AUTORIZADA',
            'moneda' => 'MXN',
            'total' => 1000.00,
            'fecha' => '2026-12-01',
        ]);

        DB::table('sat_cfdis')->insert([
            'id' => 66170,
            'uuid' => '11111111-1111-4111-8111-111111111111',
            'serie' => 'A',
            'folio' => '77',
            'fecha_emision' => '2026-12-05 12:00:00',
            'tipo_comprobante' => 'I',
            'total' => 1000.00,
            'moneda' => 'MXN',
            'orden_compra_id' => 64,
        ]);

        $notifications = Mockery::mock(OrdenCompraNotificationService::class);
        $notifications->shouldReceive('pagoProgramado')->once();
        $this->app->instance(OrdenCompraNotificationService::class, $notifications);

        $excedido = $this->post('/pagos-proveedores', [
            'orden_compra_id' => 64,
            'sat_cfdi_id' => 66170,
            'fecha_programada' => '2026-12-15',
            'monto' => '1000.01',
        ]);
        $excedido->assertSessionHasErrors('monto');

        $ok = $this->post('/pagos-proveedores', [
            'orden_compra_id' => 64,
            'sat_cfdi_id' => 66170,
            'fecha_programada' => '2026-12-15',
            'monto' => '600.00',
            'metodo_pago' => 'transferencia',
        ]);

        $ok->assertRedirect('/pagos-proveedores');
        $pago = PagoProveedor::firstOrFail();
        $this->assertSame(64, (int) $pago->orden_compra_id);
        $this->assertSame(66170, (int) $pago->sat_cfdi_id);
        $this->assertSame('600.00', (string) $pago->monto);
        $this->assertSame('programado', $pago->estatus);
    }
}
