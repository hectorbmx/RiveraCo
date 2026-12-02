<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Obra;
use App\Models\ObraFacturaBorrador;
use App\Models\SatConcepto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ObraFacturaAmortizacionTest extends TestCase
{
    public function test_borrador_calcula_iva_sobre_base_reducida_y_conserva_la_leyenda(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));

        DB::beginTransaction();
        try {
            Notification::fake();
            $usuario = User::factory()->create();
            $usuario->assignRole(Role::findOrCreate('super-admin', 'web'));
            foreach (['obra_factura_borradores.create.access', 'obra_factura_borradores.edit.access', 'obra_factura_borradores.authorize.access'] as $permiso) {
                $usuario->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
            }
            $this->actingAs($usuario);

            $cliente = Cliente::create(['nombre_comercial' => 'Cliente amortización']);
            $obra = Obra::create([
                'cliente_id' => $cliente->id, 'nombre' => 'Obra prueba amortización',
                'clave_obra' => 'AMORT-' . $cliente->id, 'tipo_obra' => 'PILAS',
                'estatus_nuevo' => Obra::ESTATUS_EJECUCION,
            ]);
            $concepto = SatConcepto::create([
                'codigo' => 'AMORT-' . $cliente->id, 'clave_producto_servicio' => '72141700',
                'clave_unidad' => 'ACT', 'descripcion' => 'Estimación', 'unidad' => 'Actividad', 'precio_unitario' => 100000,
            ]);
            $datos = [
                'fecha' => '2026-12-02', 'forma_pago' => '03', 'metodo_pago' => 'PUE', 'uso_cfdi' => 'G03',
                'sat_concepto_id' => $concepto->id, 'concepto_descripcion' => 'Estimación de obra',
                'cantidad' => 1, 'subtotal' => 100000, 'tipo_iva' => '0.16', 'amortizacion' => 20000,
                'anticipo_uuid' => '11111111-1111-4111-8111-111111111111',
            ];
            $crear = route('obras.factura-borradores.store', $obra);
            $this->postJson($crear, $datos + ['descuentos' => 81000])
                ->assertUnprocessable()->assertJsonValidationErrors('amortizacion');
            $this->post($crear, $datos)->assertRedirect()->assertSessionHasNoErrors();

            $borrador = ObraFacturaBorrador::where('obra_id', $obra->id)->sole();
            $this->assertSame('12800.00', $borrador->iva);
            $this->assertSame('92800.00', $borrador->total);
            $this->assertSame(ObraFacturaBorrador::LEYENDA_AMORTIZACION, $borrador->amortizacion_leyenda);
            $this->assertSame($datos['anticipo_uuid'], $borrador->anticipo_uuid);

            $this->put(route('obras.factura-borradores.update', [$obra, $borrador]), $datos + [
                'descuentos' => 1000, 'amortizacion_leyenda' => 'Amortización de la estimación 1',
            ])->assertRedirect()->assertSessionHasNoErrors();
            $borrador->refresh();
            $this->assertSame('12640.00', $borrador->iva);
            $this->assertSame('91640.00', $borrador->total);
            $this->assertSame('Amortización de la estimación 1', $borrador->amortizacion_leyenda);
        } finally {
            DB::rollBack();
        }
    }
}
