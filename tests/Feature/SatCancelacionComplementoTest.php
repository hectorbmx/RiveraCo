<?php

namespace Tests\Feature;

use App\Http\Controllers\Sat\SatFacturaPagoController;
use App\Models\SatFacturaPago;
use App\Services\Facturacion\CancelacionComplementoPagoService;
use App\Services\Facturacion\FacturapiCancelacionClient;
use DomainException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SatCancelacionComplementoTest extends TestCase
{
    private const URL = 'https://www.facturapi.io/v2/invoices/rep-prueba';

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
        Schema::create('sat_factura_pagos', function (Blueprint $table) {
            $table->id();
            $table->string('estado');
            $table->string('facturapi_invoice_id');
            $table->timestamp('fecha_cancelacion')->nullable();
            $table->unsignedBigInteger('cancelado_por')->nullable();
            $table->string('motivo_cancelacion')->nullable();
            $table->string('sustitucion_uuid')->nullable();
            $table->json('facturapi_response')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
        Schema::create('obra_factura_pagos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sat_factura_pago_id')->nullable();
            $table->timestamps();
        });
        Schema::create('users', fn (Blueprint $table) => $table->id());
        DB::table('users')->insert(['id' => 3]);
        (require database_path('migrations/2026_12_11_180000_create_sat_pago_cancelacion_intentos_table.php'))->up();
    }

    public static function casosReintentables(): array
    {
        return [['rejected'], ['expired']];
    }

    #[DataProvider('casosReintentables')]
    public function test_sat_refresh_recovers_a_legacy_canceled_payment_and_allows_an_explicit_retry(string $solicitud): void
    {
        $pago = $this->pago('cancelado');
        $servicio = app(CancelacionComplementoPagoService::class);
        $vigente = ['status' => 'valid', 'cancellation_status' => $solicitud];
        Http::fake([
            self::URL.'/status' => Http::response($vigente),
            self::URL.'?motive=02' => Http::response(['status' => 'valid', 'cancellation_status' => 'pending']),
            self::URL => Http::response($vigente),
        ]);

        $servicio->sincronizar($pago);
        $this->assertSame('timbrado', $pago->fresh()->estado);
        $this->assertNull($pago->fresh()->fecha_cancelacion);
        $this->assertSame($solicitud, $pago->fresh()->facturapi_response['cancellation_status']);
        $this->assertSame(12, $pago->fresh()->facturapi_response['folio_number']);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'PUT');
        Http::assertNotSent(fn (Request $request) => $request->method() === 'DELETE');

        $servicio->solicitar($pago, '02', null, 3);
        $this->assertSame('cancelacion_pendiente', $pago->fresh()->estado);
        $this->assertDatabaseHas('obra_factura_pagos', ['id' => 1, 'sat_factura_pago_id' => $pago->id]);
        Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && $request->url() === self::URL.'?motive=02');
        [$previo, $nuevo] = $pago->intentosCancelacion()->orderBy('id')->get()->all();
        $this->assertSame($solicitud, $previo->estado);
        $this->assertNull($previo->fecha_envio);
        $this->assertNotNull($previo->estado_detectado_en);
        $this->assertSame('pending', $nuevo->estado);
        $this->assertSame('02', $nuevo->motivo);
        $this->assertEquals(3, $nuevo->solicitado_por);
        $this->assertNotNull($nuevo->fecha_envio);
    }

    public function test_repeated_sync_keeps_the_detected_rejection_date_and_does_not_duplicate_attempts(): void
    {
        $pago = $this->pago('timbrado');
        Http::fake([
            self::URL => Http::sequence()
                ->push(['status' => 'valid', 'cancellation_status' => 'none'])
                ->push(['status' => 'valid', 'cancellation_status' => 'rejected']),
            self::URL.'?motive=02' => Http::sequence()
                ->push(['status' => 'valid', 'cancellation_status' => 'pending'])
                ->push(['status' => 'valid', 'cancellation_status' => 'pending']),
            self::URL.'/status' => Http::response(['status' => 'valid', 'cancellation_status' => 'rejected']),
        ]);
        $servicio = app(CancelacionComplementoPagoService::class);
        $servicio->solicitar($pago, '02', null, 3);

        $this->travel(5)->minutes();
        $servicio->sincronizar($pago);
        $intento = $pago->intentosCancelacion()->sole();
        $this->assertSame('rejected', $intento->estado);
        $this->assertTrue($intento->estado_detectado_en->isAfter($intento->fecha_envio));

        $this->travel(5)->minutes();
        $servicio->sincronizar($pago);
        $this->assertEquals($intento->estado_detectado_en, $pago->intentosCancelacion()->sole()->estado_detectado_en);

        $servicio->solicitar($pago, '02', null, 3);
        $this->assertSame(['rejected', 'pending'], $pago->intentosCancelacion()->orderBy('id')->pluck('estado')->all());
        $this->assertEquals($intento->estado_detectado_en, $intento->fresh()->estado_detectado_en);
        $this->travelBack();
    }

    public function test_uncertain_retry_keeps_the_previous_rejection_on_its_original_attempt(): void
    {
        $pago = $this->pago('timbrado');
        $rechazado = ['status' => 'valid', 'cancellation_status' => 'rejected'];
        Http::fake([
            self::URL => Http::response($rechazado),
            self::URL.'?motive=02' => Http::response([], 504),
            self::URL.'/status' => Http::response($rechazado),
        ]);
        $servicio = app(CancelacionComplementoPagoService::class);
        try {
            $servicio->solicitar($pago, '02', null, 3);
            $this->fail('Se esperaba un envío sin confirmar.');
        } catch (DomainException $error) {
            $this->assertStringContainsString('No se pudo confirmar', $error->getMessage());
        }

        $servicio->sincronizar($pago);

        $this->assertSame(['rejected', 'sin_confirmar'], $pago->intentosCancelacion()->orderBy('id')->pluck('estado')->all());
    }

    public function test_sync_marks_an_open_attempt_when_the_sat_has_no_request(): void
    {
        $pago = $this->pago('timbrado');
        $sinSolicitud = ['status' => 'valid', 'cancellation_status' => 'none'];
        Http::fake([
            self::URL => Http::response($sinSolicitud),
            self::URL.'?motive=02' => Http::response(['status' => 'valid', 'cancellation_status' => 'pending']),
            self::URL.'/status' => Http::response($sinSolicitud),
        ]);
        $servicio = app(CancelacionComplementoPagoService::class);
        $servicio->sincronizar($pago);
        $this->assertSame(0, $pago->intentosCancelacion()->count());

        $servicio->solicitar($pago, '02', null, 3);
        $servicio->sincronizar($pago);

        $this->assertSame('timbrado', $pago->fresh()->estado);
        $this->assertSame('none', $pago->intentosCancelacion()->sole()->estado);
    }

    public function test_only_confirmed_fiscal_cancellation_releases_internal_payments(): void
    {
        $pago = $this->pago('timbrado');
        Http::fake([
            self::URL => Http::response(['status' => 'valid', 'cancellation_status' => 'accepted']),
            self::URL.'/status' => Http::response(['status' => 'canceled', 'cancellation_status' => 'accepted']),
        ]);
        $servicio = app(CancelacionComplementoPagoService::class);
        try {
            $servicio->solicitar($pago, '02', null, 3);
            $this->fail('La cancelación sigue en proceso en Facturapi.');
        } catch (DomainException $error) {
            $this->assertStringContainsString('no permite otra solicitud', $error->getMessage());
        }

        $this->assertSame('cancelacion_pendiente', $pago->fresh()->estado);
        $this->assertDatabaseHas('obra_factura_pagos', ['id' => 1, 'sat_factura_pago_id' => $pago->id]);
        $servicio->sincronizar($pago);
        $this->assertSame('cancelado', $pago->fresh()->estado);
        $this->assertNotNull($pago->fresh()->fecha_cancelacion);
        $this->assertDatabaseHas('obra_factura_pagos', ['id' => 1, 'sat_factura_pago_id' => null]);
        Http::assertNotSent(fn (Request $request) => $request->method() === 'DELETE');
    }

    public function test_verified_canceled_payment_remains_canceled_without_another_request(): void
    {
        $pago = $this->pago('cancelado');
        $fecha = $pago->fecha_cancelacion;
        Http::fake([self::URL.'/status' => Http::response(['status' => 'canceled', 'cancellation_status' => 'accepted'])]);

        app(CancelacionComplementoPagoService::class)->sincronizar($pago);

        $this->assertSame('cancelado', $pago->fresh()->estado);
        $this->assertEquals($fecha, $pago->fresh()->fecha_cancelacion);
        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request) => $request->method() === 'DELETE');
    }

    public static function formatosAcuse(): array
    {
        return [
            ['cancelacion_pendiente', 'pending', 'xml', '<Acuse/>', 'acuse-solicitud-cancelacion-pago-'],
            ['cancelacion_pendiente', 'verifying', 'pdf', '%PDF-1.7', 'acuse-solicitud-cancelacion-pago-'],
            ['cancelado', 'accepted', 'pdf', '%PDF-1.7', 'acuse-cancelacion-pago-'],
        ];
    }

    #[DataProvider('formatosAcuse')]
    public function test_downloads_the_receipt_for_the_current_state(
        string $estado,
        string $solicitud,
        string $formato,
        string $archivo,
        string $prefijo,
    ): void {
        $pago = $this->pago($estado);
        $pago->update(['facturapi_response' => ['cancellation_status' => $solicitud]]);
        $url = self::URL.'/cancellation_receipt/'.$formato;
        Http::fake([$url => Http::response($archivo)]);

        $response = app(SatFacturaPagoController::class)->acuseCancelacion($pago, $formato, app(FacturapiCancelacionClient::class));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($archivo, $response->getContent());
        $this->assertStringContainsString($prefijo.$pago->id.'.'.$formato, $response->headers->get('Content-Disposition'));
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === $url);
        $this->assertSame($estado, $pago->fresh()->estado);
    }

    public function test_reports_when_the_request_receipt_is_unavailable_without_touching_the_payment(): void
    {
        $pago = $this->pago('cancelacion_pendiente');
        $pago->update(['facturapi_response' => ['cancellation_status' => 'pending']]);
        Http::fake([
            self::URL.'/cancellation_receipt/pdf' => Http::response(['code' => 'invoice_cancellation_receipt_unavailable'], 409),
        ]);

        $response = app(SatFacturaPagoController::class)->acuseCancelacion($pago, 'pdf', app(FacturapiCancelacionClient::class));

        $this->assertStringContainsString('aún no tiene disponible el acuse de la solicitud', $response->getSession()->get('error'));
        $this->assertSame('cancelacion_pendiente', $pago->fresh()->estado);
        $this->assertDatabaseHas('obra_factura_pagos', ['id' => 1, 'sat_factura_pago_id' => $pago->id]);
    }

    public function test_does_not_download_an_old_receipt_for_an_unconfirmed_retry(): void
    {
        $pago = $this->pago('cancelacion_pendiente');
        $pago->update(['facturapi_response' => ['cancellation_status' => 'rejected']]);
        Http::fake();

        $response = app(SatFacturaPagoController::class)->acuseCancelacion($pago, 'pdf', app(FacturapiCancelacionClient::class));

        $this->assertSame(302, $response->getStatusCode());
        Http::assertNothingSent();
    }

    private function pago(string $estado): SatFacturaPago
    {
        $pago = SatFacturaPago::create([
            'estado' => $estado,
            'facturapi_invoice_id' => 'rep-prueba',
            'fecha_cancelacion' => $estado === 'cancelado' ? now()->subDay() : null,
            'facturapi_response' => ['folio_number' => 12],
        ]);
        DB::table('obra_factura_pagos')->insert(['id' => 1, 'sat_factura_pago_id' => $pago->id]);

        return $pago;
    }
}
