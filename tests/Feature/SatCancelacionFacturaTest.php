<?php

namespace Tests\Feature;

use App\Models\SatFactura;
use App\Services\Facturacion\CancelacionFacturaService;
use App\Services\Facturacion\FacturapiCancelacionClient;
use App\Http\Controllers\Sat\SatFacturacionController;
use DomainException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SatCancelacionFacturaTest extends TestCase
{
    private const URL = 'https://www.facturapi.io/v2/invoices/cfdi-prueba';

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Requiere pdo_sqlite.');
        }
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);
        DB::purge('sqlite');
        Http::preventStrayRequests();

        Schema::create('sat_facturas', function (Blueprint $table) {
            $table->id();
            $table->string('estado');
            $table->string('facturapi_invoice_id');
            $table->timestamp('fecha_cancelacion')->nullable();
            $table->json('facturapi_response')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public static function estadosReintentables(): array
    {
        return [['rejected'], ['expired']];
    }

    #[DataProvider('estadosReintentables')]
    public function test_retries_the_same_invoice_when_the_previous_request_is_final(string $estado): void
    {
        $factura = $this->factura('cancelacion_solicitada');
        $servicio = app(CancelacionFacturaService::class);
        Http::fake([
            self::URL => Http::response(['status' => 'valid', 'cancellation_status' => $estado]),
            self::URL.'?*' => Http::response(['status' => 'valid', 'cancellation_status' => 'pending']),
        ]);

        $servicio->actualizarPendiente($factura);
        $this->assertSame('timbrada', $factura->fresh()->estado);
        $this->assertSame($estado, $factura->fresh()->facturapi_response['cancellation_status']);

        $servicio->solicitar($factura, '01', 'uuid-sustituto');
        $factura->refresh();

        $this->assertSame('cancelacion_solicitada', $factura->estado);
        $this->assertSame('pending', $factura->facturapi_response['cancellation_status']);
        $this->assertNull($factura->fecha_cancelacion);
        $this->assertSame(['dato' => 'conservado'], $factura->facturapi_response['_local']);
        Http::assertSent(fn (Request $request) => $request->method() === 'DELETE'
            && $request->url() === self::URL.'?motive=01&substitution=uuid-sustituto');
        Http::assertSentCount(3);
    }

    public static function estadosBloqueados(): array
    {
        return [
            ['valid', 'pending', 'cancelacion_solicitada'],
            ['valid', 'verifying', 'cancelacion_solicitada'],
            ['canceled', 'accepted', 'cancelada'],
        ];
    }

    #[DataProvider('estadosBloqueados')]
    public function test_does_not_resend_when_facturapi_reports_a_pending_or_completed_cancellation(
        string $status,
        string $solicitud,
        string $estado,
    ): void {
        $factura = $this->factura('timbrada');
        Http::fake([self::URL => Http::response(['status' => $status, 'cancellation_status' => $solicitud])]);

        try {
            app(CancelacionFacturaService::class)->solicitar($factura, '02', null);
            $this->fail('Facturapi bloquea otra solicitud.');
        } catch (DomainException $error) {
            $this->assertStringContainsString($status === 'canceled' ? 'ya está cancelada' : 'aún no permite', $error->getMessage());
        }

        $this->assertSame($estado, $factura->fresh()->estado);
        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request) => $request->method() === 'DELETE');
    }

    public function test_incomplete_remote_status_keeps_the_local_request_pending(): void
    {
        $factura = $this->factura('cancelacion_solicitada');
        Http::fake([self::URL.'/status' => Http::response(['status' => 'valid'])]);

        try {
            app(CancelacionFacturaService::class)->sincronizar($factura);
            $this->fail('Una respuesta incompleta no debe cerrar la solicitud.');
        } catch (DomainException $error) {
            $this->assertStringContainsString('estatus incompleto', $error->getMessage());
        }

        $this->assertSame('cancelacion_solicitada', $factura->fresh()->estado);
        $this->assertSame('pending', $factura->fresh()->facturapi_response['cancellation_status']);
    }

    public function test_concurrent_submissions_do_not_send_another_request(): void
    {
        $factura = $this->factura('timbrada');
        Http::fake();
        $lock = Cache::lock('sat-cancelacion-factura:'.$factura->id, 45);
        $this->assertTrue($lock->get());

        try {
            app(CancelacionFacturaService::class)->solicitar($factura, '02', null);
            $this->fail('Ya existe una operación en curso.');
        } catch (DomainException $error) {
            $this->assertStringContainsString('en proceso', $error->getMessage());
        } finally {
            $lock->release();
        }
        Http::assertNothingSent();
    }

    private function factura(string $estado): SatFactura
    {
        return SatFactura::create([
            'estado' => $estado,
            'facturapi_invoice_id' => 'cfdi-prueba',
            'facturapi_response' => ['cancellation_status' => 'pending', '_local' => ['dato' => 'conservado']],
        ]);
    }

    public static function formatosAcuse(): array
    {
        return [
            ['cancelacion_solicitada', 'pending', 'pdf', '%PDF-1.7', 'acuse-solicitud-cancelacion-'],
            ['cancelacion_solicitada', 'verifying', 'xml', '<Acuse/>', 'acuse-solicitud-cancelacion-'],
            ['cancelada', 'accepted', 'pdf', '%PDF-1.7', 'acuse-cancelacion-'],
        ];
    }

    #[DataProvider('formatosAcuse')]
    public function test_descarga_acuse_segun_estado_sin_modificar_factura(string $estado, string $solicitud, string $formato, string $contenido, string $prefijo): void
    {
        $factura = $this->factura($estado);
        $factura->update(['facturapi_response' => ['cancellation_status' => $solicitud]]);
        $url = self::URL.'/cancellation_receipt/'.$formato;
        Http::fake([$url => Http::response($contenido)]);
        $respuesta = app(SatFacturacionController::class)->acuseCancelacion($factura, $formato, app(FacturapiCancelacionClient::class));
        $this->assertSame(200, $respuesta->getStatusCode());
        $this->assertSame($contenido, $respuesta->getContent());
        $this->assertStringContainsString($prefijo.$factura->id.'.'.$formato, $respuesta->headers->get('Content-Disposition'));
        $this->assertSame($estado, $factura->fresh()->estado);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === $url);
    }

    public function test_informa_acuse_no_disponible_y_no_modifica_factura(): void
    {
        $factura = $this->factura('cancelacion_solicitada');
        Http::fake([self::URL.'/cancellation_receipt/pdf' => Http::response(['code' => 'invoice_cancellation_receipt_unavailable'], 409)]);
        $respuesta = app(SatFacturacionController::class)->acuseCancelacion($factura, 'pdf', app(FacturapiCancelacionClient::class));
        $this->assertStringContainsString('aún no tiene disponible el acuse de la solicitud', $respuesta->getSession()->get('error'));
        $this->assertSame('cancelacion_solicitada', $factura->fresh()->estado);
    }

    public function test_no_descarga_acuse_anterior_de_solicitud_no_confirmada(): void
    {
        $factura = $this->factura('cancelacion_solicitada');
        $factura->update(['facturapi_response' => ['cancellation_status' => 'rejected']]);
        Http::fake();
        $respuesta = app(SatFacturacionController::class)->acuseCancelacion($factura, 'pdf', app(FacturapiCancelacionClient::class));
        $this->assertSame(302, $respuesta->getStatusCode());
        Http::assertNothingSent();
    }
}
