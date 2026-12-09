<?php

namespace Tests\Feature;

use App\Http\Controllers\Sat\SatFacturacionController;
use App\Http\Controllers\Sat\SatFacturaPagoController;
use App\Http\Controllers\Sat\SatNotaCreditoController;
use App\Models\Cliente;
use App\Models\SatEmpresa;
use App\Models\SatFactura;
use App\Models\SatFacturaBorrador;
use App\Models\SatFacturaPago;
use App\Models\User;
use App\Services\Facturacion\FacturasRelacionablesService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class SatFacturacionRelacionTest extends TestCase
{
    private const UUIDS = '11111111-1111-4111-8111-111111111111, 22222222-2222-4222-8222-222222222222';

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Requiere pdo_sqlite.');
        }
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('sat_factura_borradores', function (Blueprint $table) {
            $table->id();
            foreach (['user_id', 'sat_empresa_id', 'cliente_id', 'obra_id', 'obra_factura_borrador_id', 'sat_factura_id'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
            $table->string('titulo');
            $table->text('payload');
            $table->string('estado');
            $table->timestamps();
        });
    }

    public function test_draft_saves_and_reopens_relationship_and_uuids(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->shouldReceive('can')->with('sat.borradores.access')->andReturn(true);
        Auth::setUser($user);
        $request = Request::create('/', 'POST', [
            'usar_relacion' => '1', 'relacion_tipo' => '07', 'relacion_uuids' => self::UUIDS,
            'amortizacion' => 20, 'amortizacion_leyenda' => 'Aplicación estimación 1',
        ]);
        $controller = app(SatFacturacionController::class);
        $controller->storeBorrador($request);

        $draft = SatFacturaBorrador::firstOrFail();
        $this->assertSame('07', $draft->payload['relacion_tipo']);
        $this->assertSame(self::UUIDS, $draft->payload['relacion_uuids']);
        $prefill = $this->invoke($controller, 'prefillFromCfdiBorrador', [$draft]);
        $html = view('sat.facturacion._tipo_relacion', ['prefill' => $prefill])->render();
        $this->assertMatchesRegularExpression('/value="07"\s+selected/', $html);
        $this->assertSame(self::UUIDS, $prefill['relacion_uuids']);
        $this->assertSame(20.0, $prefill['amortizacion']);
        $this->assertSame('Aplicación estimación 1', $prefill['amortizacion_leyenda']);

        request()->setLaravelSession(session()->driver());
        session()->flashInput(['relacion_tipo' => '02']);
        $html = view('sat.facturacion._tipo_relacion', ['prefill' => $prefill])->render();
        $this->assertMatchesRegularExpression('/value="02"\s+selected/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="07"\s+selected/', $html);
    }

    public function test_factura_muestra_solo_notas_de_credito_que_la_referencian(): void
    {
        Schema::create('sat_facturas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sat_empresa_id');
            $table->string('tipo_comprobante');
            $table->uuid('uuid')->nullable();
            $table->string('serie')->nullable();
            $table->string('folio')->nullable();
        });
        Schema::create('sat_factura_conceptos', fn (Blueprint $table) => $table->unsignedBigInteger('sat_factura_id'));
        Schema::create('sat_empresas', fn (Blueprint $table) => $table->id());
        (require database_path('migrations/2026_11_11_100000_create_sat_factura_relaciones_table.php'))->up();
        $uuid = explode(', ', self::UUIDS)[0];
        DB::table('sat_facturas')->insert([
            ['id' => 1, 'sat_empresa_id' => 1, 'tipo_comprobante' => 'I', 'uuid' => $uuid],
            ['id' => 2, 'sat_empresa_id' => 1, 'tipo_comprobante' => 'E', 'uuid' => null],
            ['id' => 3, 'sat_empresa_id' => 1, 'tipo_comprobante' => 'E', 'uuid' => null],
            ['id' => 4, 'sat_empresa_id' => 1, 'tipo_comprobante' => 'I', 'uuid' => null],
            ['id' => 5, 'sat_empresa_id' => 2, 'tipo_comprobante' => 'E', 'uuid' => null],
        ]);
        foreach ([2 => 1, 3 => null, 4 => 1, 5 => null] as $nota => $factura) {
            DB::table('sat_factura_relaciones')->insert([
                'sat_factura_id' => $nota, 'factura_relacionada_id' => $factura,
                'tipo_relacion' => '01', 'uuid_relacionado' => $uuid,
            ]);
        }
        DB::table('sat_factura_relaciones')->insert([
            'sat_factura_id' => 2, 'factura_relacionada_id' => 1, 'tipo_relacion' => '03', 'uuid_relacionado' => $uuid,
        ]);

        $this->assertSame([2, 3], SatFactura::findOrFail(1)->notasCreditoRelacionadas()->orderBy('id')->pluck('id')->all());

        DB::table('sat_facturas')->where('id', 1)->update(['serie' => 'A', 'folio' => '96']);
        foreach ([2, 3] as $notaId) {
            $detalle = app(SatNotaCreditoController::class)->show(SatFactura::findOrFail($notaId))->getData();
            $facturaRelacionada = $detalle['relaciones']->first()->factura;
            $this->assertSame(1, $facturaRelacionada->id);
            $this->assertSame('A', $facturaRelacionada->serie);
            $this->assertSame('96', $facturaRelacionada->folio);
        }
    }

    public function test_solo_se_elimina_un_complemento_en_error_sin_emision_ni_pago_vinculado(): void
    {
        Schema::create('sat_factura_pagos', function (Blueprint $table) {
            $table->id();
            $table->string('estado');
            $table->uuid('uuid')->nullable();
            $table->string('facturapi_invoice_id')->nullable();
        });
        Schema::create('sat_factura_pago_documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sat_factura_pago_id')->constrained('sat_factura_pagos')->cascadeOnDelete();
            $table->unsignedBigInteger('sat_factura_id');
        });
        Schema::create('obra_factura_pagos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sat_factura_pago_id');
        });
        $factura = (new SatFactura)->forceFill(['id' => 1]);
        $controlador = app(SatFacturaPagoController::class);
        foreach ([
            1 => ['error', null],
            2 => ['pendiente_confirmacion', null],
            3 => ['error', 'identificador-fiscal'],
            4 => ['error', null],
        ] as $id => [$estado, $facturapiId]) {
            DB::table('sat_factura_pagos')->insert(['id' => $id, 'estado' => $estado, 'facturapi_invoice_id' => $facturapiId]);
            DB::table('sat_factura_pago_documentos')->insert(['sat_factura_pago_id' => $id, 'sat_factura_id' => 1]);
        }
        DB::table('obra_factura_pagos')->insert(['sat_factura_pago_id' => 4]);
        DB::table('sat_factura_pago_documentos')->insert(['sat_factura_pago_id' => 1, 'sat_factura_id' => 2]);

        foreach ([2, 3, 4] as $id) {
            $controlador->eliminarError($factura, SatFacturaPago::findOrFail($id));
            $this->assertDatabaseHas('sat_factura_pagos', ['id' => $id]);
        }

        $respuesta = $controlador->eliminarError($factura, SatFacturaPago::findOrFail(1));
        $this->assertSame(route('sat.facturacion.show', $factura), $respuesta->getTargetUrl());
        $this->assertDatabaseMissing('sat_factura_pagos', ['id' => 1]);
        $this->assertDatabaseMissing('sat_factura_pago_documentos', ['sat_factura_pago_id' => 1]);
        $this->assertDatabaseCount('obra_factura_pagos', 1);
    }

    public function test_preview_and_shared_invoice_builder_use_facturapi_related_documents(): void
    {
        $controller = app(SatFacturacionController::class);
        $input = ['usar_relacion' => '1', 'relacion_tipo' => '07', 'relacion_uuids' => self::UUIDS];
        $request = Request::create('/', 'POST', $input);
        $data = $input + [
            'tipo_iva' => '0.16', 'metodo_pago' => 'PUE', 'uso_cfdi' => 'G03',
            'amortizacion' => 20, 'amortizacion_leyenda' => 'Amortización <estimación 1>',
            'conceptos' => [['descripcion' => 'Servicio', 'clave_producto_servicio' => '84111506', 'clave_unidad' => 'ACT', 'unidad' => 'Actividad', 'cantidad' => 1, 'precio_unitario' => 100]],
        ];
        $cliente = new Cliente([
            'razon_social' => 'Cliente', 'regimen_fiscal' => '601',
            'calle' => ' Avenida Ejemplo ', 'numero_exterior' => ' 20-A ', 'colonia' => 'Centro',
            'ciudad' => 'Ciudad de México', 'estado' => 'Ciudad de México', 'codigo_postal' => '06000',
        ]);
        $payload = $this->invoke($controller, 'buildFacturapiPreviewPayload', [$request, $data, $cliente, 'ABC010101AAA']);
        $this->assertSame([
            'street' => 'Avenida Ejemplo', 'exterior' => '20-A', 'neighborhood' => 'Centro',
            'city' => 'Ciudad de México', 'state' => 'Ciudad de México', 'zip' => '06000',
        ], $payload['customer']['address']);
        $expected = [['relationship' => '07', 'documents' => explode(', ', self::UUIDS)]];
        $this->assertSame($expected, $payload['related_documents']);
        $this->assertArrayNotHasKey('related', $payload);
        $this->assertEquals(20, $payload['items'][0]['discount']);
        $this->assertStringContainsString('Amortización &lt;estimación 1&gt;', $payload['pdf_custom_section']);
        $this->assertStringContainsString('$20.00', $payload['pdf_custom_section']);
        $item = $payload['items'][0];
        $base = $item['product']['price'] * $item['quantity'] - $item['discount'];
        $this->assertEquals(92.80, $base * (1 + $item['product']['taxes'][0]['rate']));

        $invoicePayload = ['customer' => 'cliente'];
        $method = new \ReflectionMethod($controller, 'agregarDocumentosRelacionados');
        $method->invokeArgs($controller, [&$invoicePayload, $request, $data]);
        $this->assertSame($expected, $invoicePayload['related_documents']);
        $invoicePayload['pdf_custom_section'] = '<p>Complemento</p>';
        $pdfMethod = new \ReflectionMethod($controller, 'agregarAmortizacionPdf');
        $pdfMethod->invokeArgs($controller, [&$invoicePayload, $data]);
        $this->assertSame('<p>Complemento</p>' . $payload['pdf_custom_section'], $invoicePayload['pdf_custom_section']);

        $unrelated = [];
        $method->invokeArgs($controller, [&$unrelated, Request::create('/', 'POST'), $data]);
        $this->assertArrayNotHasKey('related_documents', $unrelated);
    }

    public function test_discount_rounding_preserves_total_and_never_assigns_a_negative_line(): void
    {
        $conceptos = array_fill(0, 6, ['cantidad' => 1, 'precio_unitario' => 10]);
        $descuentos = $this->invoke(app(SatFacturacionController::class), 'descuentosPorConcepto', [$conceptos, 0.03]);
        $this->assertSame(0.03, round(array_sum($descuentos), 2));
        $this->assertGreaterThanOrEqual(0, min($descuentos));
    }

    public function test_advance_picker_limits_results_to_client_issuer_and_eligible_income_invoices(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('rfc');
        });
        Schema::create('sat_empresas', function (Blueprint $table) {
            $table->id();
            $table->string('rfc');
            $table->string('nombre');
        });
        foreach (['sat_facturas', 'sat_cfdis'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                foreach (['uuid', 'tipo_comprobante', 'estado', 'serie', 'folio', 'fecha_emision', 'receptor_rfc', 'receptor_nombre', 'rfc_receptor', 'rfc_emisor', 'emisor_rfc', 'emisor_nombre'] as $field) {
                    $table->string($field)->nullable();
                }
                $table->unsignedBigInteger('cliente_id')->nullable();
                $table->unsignedBigInteger('sat_empresa_id')->nullable();
            });
        }
        DB::table('clientes')->insert(['id' => 1, 'rfc' => 'ABC010101AAA']);
        DB::table('sat_empresas')->insert([
            ['id' => 1, 'rfc' => 'AAA010101AAA', 'nombre' => 'Emisor 1'],
            ['id' => 2, 'rfc' => 'BBB010101BBB', 'nombre' => 'Emisor 2'],
        ]);
        $facturapi = ['cliente_id' => 1, 'sat_empresa_id' => 1, 'tipo_comprobante' => 'I', 'estado' => 'timbrada', 'fecha_emision' => '2026-12-01'];
        foreach ([
            ['uuid' => 'VIGENTE', 'folio' => '12345'],
            ['uuid' => 'CANCELADA', 'estado' => 'cancelada'],
            ['uuid' => 'OTRO-CLIENTE', 'cliente_id' => 2],
            ['uuid' => 'EMISOR-2', 'sat_empresa_id' => 2],
            ['uuid' => 'EGRESO', 'tipo_comprobante' => 'E'],
        ] as $fila) {
            DB::table('sat_facturas')->insert($fila + $facturapi);
        }
        $sat = ['rfc_receptor' => 'ABC010101AAA', 'rfc_emisor' => 'AAA010101AAA', 'tipo_comprobante' => 'I', 'fecha_emision' => '2026-11-30'];
        foreach ([
            ['uuid' => 'VIGENTE'],
            ['uuid' => 'CANCELADA'],
            ['uuid' => 'IMPORTADA'],
            ['uuid' => 'EMISOR-AJENO', 'rfc_emisor' => 'CCC010101CCC'],
            ['uuid' => 'OTRO-RECEPTOR', 'rfc_receptor' => 'DDD010101DDD'],
        ] as $fila) {
            DB::table('sat_cfdis')->insert($fila + $sat);
        }

        $cliente = Cliente::findOrFail(1);
        $empresa = SatEmpresa::findOrFail(1);
        $service = app(FacturasRelacionablesService::class);
        $this->assertSame(['VIGENTE', 'IMPORTADA'], $service->buscar(['tipo_comprobante' => 'I'], $cliente, $empresa, true)->pluck('uuid')->all());
        $this->assertSame(['VIGENTE'], $service->buscar(['tipo_comprobante' => 'I', 'q' => '12345'], $cliente, $empresa, true)->pluck('uuid')->all());
        $this->assertEqualsCanonicalizing(['VIGENTE', 'IMPORTADA', 'EMISOR-2'], $service->buscar(['tipo_comprobante' => 'I'], $cliente, anticipo: true)->pluck('uuid')->all());
    }

    public function test_facturapi_address_uses_legacy_address_and_omits_empty_values(): void
    {
        $cliente = new Cliente(['calle' => '  ', 'direccion' => ' Calle Anterior 10 ', 'codigo_postal' => '06000']);

        $address = $this->invoke(app(SatFacturacionController::class), 'facturapiCustomerAddress', [$cliente]);

        $this->assertSame(['street' => 'Calle Anterior 10', 'zip' => '06000'], $address);
    }

    private function invoke(object $object, string $method, array $arguments): mixed
    {
        return (new \ReflectionMethod($object, $method))->invokeArgs($object, $arguments);
    }
}
