<?php

namespace Tests\Feature;

use App\Models\SatFactura;
use App\Services\Facturacion\SatComplementoPagoService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class SatSaldoFacturaTest extends TestCase
{
    public function test_el_complemento_reintenta_con_el_saldo_neto_de_notas_y_pagos(): void
    {
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Requiere pdo_sqlite.');
        }

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('sat_facturas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sat_empresa_id');
            $table->unsignedBigInteger('cliente_id');
            foreach (['uuid', 'tipo_comprobante', 'estado', 'moneda', 'metodo_pago', 'facturapi_invoice_id', 'facturapi_customer_id', 'receptor_rfc'] as $campo) {
                $table->string($campo)->nullable();
            }
            $table->decimal('total', 18, 2);
        });
        foreach ([
            '2026_05_07_160820_create_sat_factura_pagos_table.php',
            '2026_10_30_120000_add_documentos_to_sat_factura_pagos.php',
            '2026_11_11_100000_create_sat_factura_relaciones_table.php',
        ] as $migracion) {
            (require database_path('migrations/'.$migracion))->up();
        }

        $uuid = '11111111-1111-4111-8111-111111111111';
        $facturaId = DB::table('sat_facturas')->insertGetId([
            'uuid' => $uuid, 'sat_empresa_id' => 1, 'cliente_id' => 1, 'tipo_comprobante' => 'I',
            'estado' => 'timbrada', 'moneda' => 'MXN', 'metodo_pago' => 'PPD', 'total' => 240196.10,
            'facturapi_invoice_id' => 'factura-prueba', 'facturapi_customer_id' => 'cliente-prueba', 'receptor_rfc' => 'XAXX010101000',
        ]);
        $guardarNota = function (float $total, string $estado) use ($uuid) {
            $nota = DB::table('sat_facturas')->insertGetId([
                'sat_empresa_id' => 1, 'cliente_id' => 1, 'tipo_comprobante' => 'E',
                'estado' => $estado, 'moneda' => 'MXN', 'total' => $total,
            ]);
            DB::table('sat_factura_relaciones')->insert([
                'sat_factura_id' => $nota, 'uuid_relacionado' => $uuid, 'tipo_relacion' => '01',
            ]);
        };
        $guardarNota(500, 'cancelada');

        Http::preventStrayRequests();
        Http::fake([
            'https://www.facturapi.io/v2/invoices/factura-prueba/payment-summary*' => Http::response([
                'uuid' => $uuid, 'amount' => 1656.52, 'installment' => 1, 'last_balance' => 12009.81,
            ]),
            'https://www.facturapi.io/v2/invoices' => Http::response(['status' => 'pending', 'id' => 'rep-prueba'], 202),
        ]);
        $datos = [
            'solicitud_id' => '22222222-2222-4222-8222-222222222222',
            'fecha_pago' => today()->subDay()->toDateString(), 'forma_pago' => '03', 'monto' => 1656.52,
            'facturas' => [['factura_id' => $facturaId, 'monto' => 1656.52]],
        ];
        $servicio = app(SatComplementoPagoService::class);

        try {
            $servicio->generar($datos, 1);
            $this->fail('El saldo distinto debe detener el timbrado.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('FacturAPI: 12,009.81', $error->getMessage());
        }
        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');

        $guardarNota(228186.29, 'timbrada');
        $this->assertSame(12009.81, SatFactura::conSaldoPendiente()->findOrFail($facturaId)->saldo_pendiente);
        $pago = $servicio->generar($datos, 1);
        $this->assertSame('pendiente_confirmacion', $pago->estado);
        $this->assertSame('12009.81', $pago->documentos()->sole()->saldo_anterior);
        $this->assertSame(10353.29, SatFactura::conSaldoPendiente()->findOrFail($facturaId)->saldo_pendiente);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && data_get($request->data(), 'complements.0.data.0.related_documents.0.last_balance') === 12009.81);
    }
}
