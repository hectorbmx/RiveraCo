<?php

namespace Tests\Feature;

use App\Http\Controllers\ObraCivilController;
use App\Http\Controllers\ObraRequisicionController;
use App\Http\Controllers\OrdenCompraController;
use App\Http\Controllers\ProductoController;
use App\Models\Obra;
use App\Models\ObraCivilInsumo;
use App\Models\ObraCivilInsumoImport;
use App\Models\ObraRequisicion;
use App\Models\ObraRequisicionDetalle;
use App\Models\OrdenCompra;
use App\Services\OrdenCompraNotificationService;
use App\Services\Compras\CompraDesdeRequisicionService;
use App\Services\Compras\CompraRecepcionDirectaService;
use App\Services\Requisiciones\AutorizarRequisicionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsCompraRecepcionDirectaDatabase;
use Tests\TestCase;

class ObraCivilRequisicionTest extends TestCase
{
    use BuildsCompraRecepcionDirectaDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildDirectReceiptDatabase();

        Schema::table('obras', fn (Blueprint $table) => $table->string('tipo_obra')->nullable());
        Schema::table('productos', function (Blueprint $table) {
            $table->timestamps();
            foreach (['descripcion', 'tipo_inventario', 'legacy_prod_id', 'stock_minimo', 'punto_reorden'] as $field) {
                $table->string($field)->nullable();
            }
        });
        Schema::create('empresa_requisicion_tipos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('almacen_id');
            $table->string('origen_catalogo');
            $table->string('item_type');
            $table->string('numero_catalogo');
            $table->boolean('requiere_catalogo');
            $table->boolean('activo');
        });
        (require database_path('migrations/2026_10_09_000005_create_obra_requisicion_folios_table.php'))->up();
        Schema::table('obra_requisiciones', function (Blueprint $table) {
            foreach (['empresa_requisicion_tipo_id', 'obra_requisicion_folio_id', 'anio', 'numero_catalogo', 'consecutivo', 'fecha_solicitud', 'fecha_requerida', 'planeacion_gasto_id', 'solicitado_at', 'observaciones'] as $field) {
                $table->string($field)->nullable();
            }
        });
        Schema::table('obra_requisicion_detalles', function (Blueprint $table) {
            foreach (['descripcion', 'descripcion_snapshot', 'equipo_tipo', 'vehiculo_id', 'maquina_id', 'equipo_nombre_snapshot', 'equipo_identificador_snapshot'] as $field) {
                $table->string($field)->nullable();
            }
            $table->decimal('cantidad_solicitada', 12, 3);
        });
        foreach ([
            '2026_08_18_000001_create_obra_civil_insumos_tables.php',
            '2026_11_09_150000_create_obra_requisicion_autorizaciones.php',
            '2026_12_03_000100_link_obra_requisicion_detalles_to_civil_insumos.php',
            '2026_12_03_000200_add_origen_to_obra_requisiciones.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        Schema::table('ordenes_compra', function (Blueprint $table) {
            foreach (['subtotal', 'iva', 'otros_impuestos', 'total'] as $field) {
                $table->decimal($field, 12, 2)->default(0);
            }
        });
        Schema::table('orden_compra_detalles', function (Blueprint $table) {
            $table->foreignId('obra_civil_insumo_id')->nullable()->constrained('obra_civil_insumos');
            $table->json('obra_civil_insumo_snapshot')->nullable();
            $table->string('legacy_prod_id')->nullable();
            $table->string('notas')->nullable();
            foreach (['iva', 'iva_importe_manual', 'otros_impuestos', 'retenciones'] as $field) {
                $table->decimal($field, 12, 2)->nullable();
            }
        });
        Schema::create('producto_proveedor', function (Blueprint $table) {
            $table->unsignedBigInteger('producto_id');
            $table->unsignedBigInteger('proveedor_id');
            $table->string('moneda');
            $table->boolean('activo');
            $table->decimal('precio_lista', 12, 4);
        });

        DB::table('obras')->where('id', 41)->update(['tipo_obra' => 'OBRA_CIVIL']);
        DB::table('users')->insert(['id' => 2, 'name' => 'Revisor']);
        DB::table('empresa_requisicion_tipos')->insert([
            'id' => 1, 'almacen_id' => 1, 'origen_catalogo' => 'giralda', 'item_type' => 'producto',
            'numero_catalogo' => '01', 'requiere_catalogo' => true, 'activo' => true,
        ]);
    }

    public function test_civil_material_goes_through_requisition_purchase_and_receipt(): void
    {
        $insumo = $this->insumo('PZA');
        $obra = Obra::findOrFail(41);
        $buyer = $this->buyer();
        $buyer->shouldReceive('canAny')->andReturn(true);
        $this->actingAs($buyer);
        $response = app(ObraRequisicionController::class)->store($this->request($insumo), $obra);
        $requisicion = ObraRequisicion::query()->sole();
        $this->assertSame(route('obras.requisiciones.show', [$obra, $requisicion]), $response->getTargetUrl());
        $partida = $requisicion->detalles()->sole();
        $this->assertTrue($requisicion->esDeInsumosCiviles());
        $this->assertSame(ObraRequisicionDetalle::TIPO_INSUMO_CIVIL, $partida->item_type);
        $this->assertSame($insumo->id, $partida->obra_civil_insumo_id);
        $this->assertSame($insumo->id, $partida->item_id);
        $this->assertSame('Material civil', $partida->descripcion);

        $revisor = $this->buyer();
        $revisor->id = 2;
        app(AutorizarRequisicionService::class)->autorizar(41, $requisicion->id, $revisor, [$partida->id => 2]);
        $compras = app(CompraDesdeRequisicionService::class);
        $this->assertSame(2.0, $compras->solicitudesPendientes()->sole()['materiales']->sole()['cantidad']);

        $orden = OrdenCompra::findOrFail(1);
        $orden->estado = 'BORRADOR';
        $orden->save();
        DB::transaction(fn () => $compras->cargar($orden, $compras->bloquear(41, $requisicion->id)));
        $detalle = $orden->detalles()->where('obra_requisicion_detalle_id', $partida->id)->sole();
        $this->assertSame($insumo->id, $detalle->obra_civil_insumo_id);
        $this->assertNull($detalle->producto_id);
        $this->assertSame('C-001', $detalle->obra_civil_insumo_snapshot['codigo']);
        $this->assertSame($requisicion->solicitudCompra->id, $orden->fresh()->solicitud_compra_requisicion_id);
        $this->assertTrue($compras->solicitudesPendientes()->isEmpty());

        $ordenes = app(OrdenCompraController::class);
        $ordenes->autorizar(Request::create('/', 'POST'), $orden->id, app(OrdenCompraNotificationService::class));
        $this->assertSame('BORRADOR', $orden->fresh()->estado);
        $this->assertStringContainsString('Vincula un producto activo', session('error'));

        DB::table('productos')->insert(['id' => 2, 'nombre' => 'Producto incompatible', 'sku' => 'GL-2', 'unidad' => 'KG', 'activo' => true]);
        try {
            $ordenes->vincularProductoInsumo(Request::create('/', 'PATCH', ['producto_id' => 2]), $orden, $detalle->id);
            $this->fail('Debe rechazar un producto de unidad incompatible.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }
        $this->assertNull($detalle->fresh()->producto_id);

        $ordenes->vincularProductoInsumo(Request::create('/', 'PATCH', ['producto_id' => 1]), $orden, $detalle->id);
        $this->assertSame(1, $detalle->fresh()->producto_id);
        $registro = Request::create('/', 'POST', ['nombre' => 'Material civil de inventario', 'unidad' => 'PZA', 'sku' => 'GL-CIVIL'], [], [], ['HTTP_ACCEPT' => 'application/json']);
        $productoNuevo = app(ProductoController::class)->store($registro)->getData(true)['producto']['id'];
        $ordenes->vincularProductoInsumo(Request::create('/', 'PATCH', ['producto_id' => $productoNuevo]), $orden, $detalle->id);
        $this->assertSame($productoNuevo, $detalle->fresh()->producto_id);
        DB::table('orden_compra_detalles')->where('id', $detalle->id)->update(['precio_unitario' => 50, 'importe' => 100]);
        DB::table('ordenes_compra')->where('id', $orden->id)->update(['estado' => 'AUTORIZADA']);
        $recibo = $this->receiptInput(2);
        $recibo['partidas'][0]['orden_compra_detalle_id'] = $detalle->id;
        app(CompraRecepcionDirectaService::class)->confirmar($orden, $recibo, $this->buyer());
        $this->assertSame('2.000', $partida->fresh()->cantidad_surtida);
    }

    public function test_a_civil_requisition_accepts_materials_without_a_catalog_product_and_rejects_other_works(): void
    {
        $insumo = $this->insumo('M3');
        $this->actingAs($this->buyer());
        $indice = app(ObraCivilController::class)->index()->getData()['obras']->sole();
        $this->assertSame(0, $indice->civil_catalog_imports_count);
        $this->assertTrue($indice->tiene_insumos_activos);

        DB::table('obras')->insert(['id' => 42, 'nombre' => 'Otra obra', 'estatus_nuevo' => 2, 'tipo_obra' => 'OBRA_CIVIL']);
        $controller = app(ObraRequisicionController::class);
        $controller->store($this->request($insumo), Obra::findOrFail(42));
        $this->assertDatabaseCount('obra_requisiciones', 0);

        DB::table('inventario_stock')->delete();
        $catalogo = $controller->catalogo(Request::create('/', 'GET', ['tipo_id' => 1, 'desde_insumos' => 1]), Obra::findOrFail(41));
        $this->assertSame([$insumo->id], array_column($catalogo->getData(true)['items'], 'id'));
        $controller->store($this->request($insumo), Obra::findOrFail(41));
        $this->assertSame('M3', ObraRequisicion::query()->sole()->detalles()->sole()->unidad);
    }

    private function request(ObraCivilInsumo $insumo): Request
    {
        return Request::create('/obras/41/requisiciones', 'POST', [
            'tipo_requisicion_id' => 1,
            'desde_insumos' => 1,
            'partidas' => [['item_id' => $insumo->id, 'cantidad_solicitada' => 3]],
        ]);
    }

    private function insumo(string $unidad): ObraCivilInsumo
    {
        $import = ObraCivilInsumoImport::create(['obra_id' => 41, 'filename' => 'E7.xlsx']);

        return $import->insumos()->create([
            'obra_id' => 41, 'tipo' => 'material', 'codigo' => 'C-001', 'concepto' => 'Material civil', 'unidad' => $unidad,
        ]);
    }
}
