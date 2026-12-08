<?php

namespace Tests\Feature;

use App\Models\Almacen;
use App\Models\InventarioDocumento;
use App\Models\Maquina;
use App\Models\Obra;
use App\Models\ObraMaquina;
use App\Models\User;
use App\Services\Inventario\InventarioDocumentoService;
use App\Services\Maquinas\GiraldaBoteService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\BuildsCompraRecepcionDirectaDatabase;
use Tests\TestCase;

class GiraldaHerramientaTest extends TestCase
{
    use BuildsCompraRecepcionDirectaDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildDirectReceiptDatabase();
        Schema::create('proveedores', fn (Blueprint $table) => $table->id());
        Schema::create('maquinas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo');
            $table->string('nombre');
        });
        Schema::create('obra_maquina', function (Blueprint $table) {
            $table->id();
            $table->foreignId('obra_id');
            $table->foreignId('maquina_id');
            $table->string('estado');
            $table->date('fecha_fin')->nullable();
        });
        foreach (['2026_09_17_000001_create_herramientas_table.php', '2026_12_08_120000_create_giralda_botes_tables.php'] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        DB::table('maquinas')->insert([
            ['id' => 1, 'codigo' => 'B-2', 'nombre' => 'EZ BORE'],
            ['id' => 2, 'codigo' => 'S-1', 'nombre' => 'SPIRADRIL'],
            ['id' => 3, 'codigo' => 'BG-18', 'nombre' => 'BAUER'],
        ]);
        DB::table('obra_maquina')->insert([
            ['id' => 1, 'obra_id' => 41, 'maquina_id' => 1, 'estado' => 'activa'],
            ['id' => 2, 'obra_id' => 41, 'maquina_id' => 2, 'estado' => 'activa'],
        ]);
    }

    public function test_reservation_transfer_return_and_maintenance_preserve_the_history(): void
    {
        $service = app(GiraldaBoteService::class);
        $this->assertTrue($service->admiteBotes(Maquina::findOrFail(1)));
        $this->assertTrue($service->admiteBotes(Maquina::findOrFail(2)));
        $this->assertFalse($service->admiteBotes(Maquina::findOrFail(3)));

        $bote = Almacen::findOrFail(1)->herramientas()->create(['codigo' => '26 NUEVO', 'nombre' => 'Bote'])
            ->boteGiralda()->create(['tipo' => 'perforacion']);
        $bote->maquinas()->sync([1, 2]);
        $service->mover($bote, 'verificar', [], 1);
        $service->reservar(ObraMaquina::findOrFail(1), [$bote->id], 1);
        $this->assertSame('Reservado', $bote->fresh()->situacion);
        try {
            $service->reservar(ObraMaquina::findOrFail(2), [$bote->id], 1);
            $this->fail('Una reserva abierta impide otra reserva del mismo bote.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('giralda_bote_asignaciones', 1);
        }

        $service->mover($bote, 'salida', ['responsable' => 'Operador', 'condicion' => 'Operativo'], 1);
        $service->mover($bote, 'traslado', ['destino_id' => 2, 'responsable' => 'Residente', 'condicion' => 'Desgaste leve'], 1);
        $this->assertSame('trasladado', $bote->asignaciones()->oldest('id')->firstOrFail()->cierre);
        $this->assertSame(2, (int) $bote->fresh()->asignacionActiva->obra_maquina_id);
        $service->mover($bote, 'regreso', ['condicion' => 'Requiere inspección', 'taller' => true], 1);
        $this->assertSame('En taller', $bote->fresh()->situacion);
        $service->mantenimiento($bote, ['tipo' => 'reparacion', 'trabajo' => 'Cambio de porta dientes',
            'condicion_despues' => 'Operativo', 'liberar' => true], 1);
        $this->assertSame('Disponible', $bote->fresh()->situacion);
        $this->assertDatabaseCount('giralda_bote_mantenimientos', 1);
    }

    public function test_mechanic_can_reserve_only_against_the_selected_machines_active_assignment(): void
    {
        foreach (['2025_11_24_190700_create_permission_tables.php', '2026_07_22_120000_create_user_permission_overrides_table.php'] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        $usuario = User::findOrFail(1);
        $permiso = Permission::create(['name' => 'maquinas.asignar_obra.access', 'guard_name' => 'web']);
        $bote = Almacen::findOrFail(1)->herramientas()->create(['codigo' => '51', 'nombre' => 'Bote de prueba'])
            ->boteGiralda()->create(['tipo' => 'campana', 'verificado_at' => now()]);
        $bote->maquinas()->sync([1]);
        $seleccion = ['bote_ids' => [$bote->id]];
        $url = route('maquinas.herramienta.reservar', [1, 1]);

        $this->actingAs($usuario)->post($url, $seleccion)->assertForbidden();
        $usuario->givePermissionTo($permiso);
        $this->post(route('maquinas.herramienta.reservar', [1, 2]), $seleccion)->assertSessionHasErrors('bote');

        DB::table('obras')->where('id', 41)->update(['estatus_nuevo' => Obra::ESTATUS_TERMINADA]);
        $this->post($url, $seleccion)->assertSessionHasErrors('bote');
        $this->assertDatabaseCount('giralda_bote_asignaciones', 0);

        DB::table('obras')->where('id', 41)->update(['estatus_nuevo' => Obra::ESTATUS_EJECUCION]);
        $this->from('/maquinas')->post($url, $seleccion)->assertRedirect('/maquinas');
        $this->assertDatabaseHas('giralda_bote_asignaciones', [
            'bote_id' => $bote->id, 'obra_maquina_id' => 1, 'reservado_por' => $usuario->id, 'salida_at' => null,
        ]);
    }

    public function test_tooth_use_reuses_applied_inventory_and_preserves_the_return_balance(): void
    {
        $service = app(GiraldaBoteService::class);
        $bote = Almacen::findOrFail(1)->herramientas()->create(['codigo' => '47', 'nombre' => 'Bote'])
            ->boteGiralda()->create(['tipo' => 'perforacion', 'verificado_at' => now()]);
        $bote->maquinas()->sync([1]);
        $service->reservar(ObraMaquina::findOrFail(1), [$bote->id], 1);
        $service->mover($bote, 'salida', ['responsable' => 'Residente', 'condicion' => 'Operativo'], 1);

        $salida = InventarioDocumento::create(['almacen_id' => 1, 'obra_id' => 41, 'tipo' => 'salida',
            'estado' => 'aplicado', 'fecha' => now(), 'folio' => 'SAL-DIENTES']);
        $detalle = $salida->detalles()->create(['producto_id' => 1, 'cantidad' => 12, 'costo_unitario' => 0]);
        $devolucion = $salida->derivados()->create(['almacen_id' => 1, 'obra_id' => 41, 'tipo' => 'devolucion',
            'estado' => 'aplicado', 'fecha' => now(), 'folio' => 'DEV-DIENTES']);
        $devolucion->detalles()->create(['producto_id' => 1, 'cantidad' => 4, 'costo_unitario' => 0]);

        $datos = ['asignacion_id' => $bote->fresh()->asignacionActiva->id,
            'detalle_id' => $detalle->id, 'piezas' => 8, 'fecha' => now()->toDateString()];
        $service->consumir($bote, $datos, 1);
        $this->assertDatabaseHas('giralda_bote_consumos', ['documento_detalle_id' => $detalle->id, 'piezas' => 8]);
        $this->assertDatabaseHas('inventario_stock', ['almacen_id' => 1, 'producto_id' => 1, 'stock_actual' => 10]);
        $this->assertDatabaseCount('inventario_movimientos', 0);

        try {
            $service->consumir($bote, array_replace($datos, ['piezas' => 1]), 1);
            $this->fail('La salida ya no tiene dientes disponibles para capturar.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('giralda_bote_consumos', 1);
        }
        $this->expectExceptionMessage('La salida tiene dientes registrados como usados');
        app(InventarioDocumentoService::class)->cancelar($salida);
    }
}
