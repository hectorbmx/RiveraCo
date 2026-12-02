<?php

namespace Tests\Feature;

use App\Http\Controllers\Sat\SatFacturacionController;
use App\Models\Cliente;
use App\Models\SatFacturaBorrador;
use App\Models\User;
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
