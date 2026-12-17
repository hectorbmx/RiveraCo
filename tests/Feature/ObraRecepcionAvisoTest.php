<?php

namespace Tests\Feature;

use App\Models\CompraRecepcionDirecta;
use App\Models\ObraRecepcionAviso;
use App\Models\OrdenCompra;
use App\Services\Compras\CompraRecepcionDirectaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsCompraRecepcionDirectaDatabase;
use Tests\TestCase;

class ObraRecepcionAvisoTest extends TestCase
{
    use BuildsCompraRecepcionDirectaDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildDirectReceiptDatabase();
        (require database_path('migrations/2026_12_17_130000_create_obra_recepcion_avisos_table.php'))->up();
    }

    public function test_aviso_no_aplica_movimientos_hasta_la_confirmacion_y_bloquea_duplicados(): void
    {
        $user = $this->buyer();
        $user->shouldReceive('hasAnyRole')->andReturn(true);
        $this->actingAs($user);
        $input = $this->receiptInput(4);
        $archivos = [\Illuminate\Http\UploadedFile::fake()->createWithContent('remision.pdf', "%PDF-1.4\n%%EOF\n")]; unset($input['evidencias']);
        $request = \Illuminate\Http\Request::create('/', 'POST', $input, [], ['evidencias' => $archivos]);
        $request->setUserResolver(fn () => $user);
        app(\App\Http\Controllers\ObraRecepcionAvisoController::class)->store($request, \App\Models\Obra::findOrFail(41), OrdenCompra::findOrFail(1));
        $aviso = ObraRecepcionAviso::firstOrFail();
        $this->assertSame('pendiente', $aviso->estado);
        $this->assertEquals(0, DB::table('orden_compra_detalles')->value('cantidad_recibida'));
        $this->assertSame(0, CompraRecepcionDirecta::count());
        try {
            app(CompraRecepcionDirectaService::class)->confirmar(OrdenCompra::findOrFail(1), $this->receiptInput(4), $user);
            $this->fail('La entrega pendiente debe bloquear otra aplicación.');
        } catch (ValidationException $e) { $this->assertNotEmpty($e->errors()); }
        app(\App\Http\Controllers\ObraRecepcionAvisoController::class)->confirmar($request, OrdenCompra::findOrFail(1), $aviso);
        $this->assertSame('aplicado', $aviso->fresh()->estado);
        $this->assertEquals(4, DB::table('orden_compra_detalles')->value('cantidad_recibida'));
        $this->assertSame(1, CompraRecepcionDirecta::count());
        $this->assertCount(1, CompraRecepcionDirecta::firstOrFail()->archivos);
    }

    public function test_compras_puede_devolver_el_aviso_sin_recibir_material(): void
    {
        $user = $this->buyer();
        $this->actingAs($user);
        $aviso = ObraRecepcionAviso::create([
            'orden_compra_id' => 1, 'obra_id' => 41, 'fecha_recepcion' => now()->toDateString(),
            'receptor_nombre' => 'Residente', 'partidas' => [['orden_compra_detalle_id' => 1, 'cantidad_recibida' => 4]],
            'archivos' => [], 'registrado_por' => 1,
        ]);
        $request = \Illuminate\Http\Request::create('/', 'POST', ['motivo' => 'Revisar la remisión']);
        $request->setUserResolver(fn () => $user);
        app(\App\Http\Controllers\ObraRecepcionAvisoController::class)->devolver($request, OrdenCompra::findOrFail(1), $aviso);
        $this->assertSame('devuelto', $aviso->fresh()->estado);
        $this->assertSame('Revisar la remisión', $aviso->fresh()->motivo_devolucion);
        $this->assertEquals(0, DB::table('orden_compra_detalles')->value('cantidad_recibida'));
        $this->assertSame(0, CompraRecepcionDirecta::count());
    }
}
