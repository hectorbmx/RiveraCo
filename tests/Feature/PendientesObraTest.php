<?php

namespace Tests\Feature;

use App\Services\Obras\PendientesObraService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PendientesObraTest extends TestCase
{
    public function test_cuenta_documentos_pendientes_por_obra_sin_duplicar_partidas(): void
    {
        if (!extension_loaded('pdo_sqlite')) $this->markTestSkipped('Requiere PDO SQLite.');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('obra_requisiciones', function (Blueprint $t) { $t->id(); $t->integer('obra_id'); $t->string('estado'); });
        Schema::create('obra_requisicion_detalles', function (Blueprint $t) {
            $t->id(); $t->integer('obra_requisicion_id'); $t->string('estado');
            $t->decimal('cantidad_solicitada'); $t->decimal('cantidad_autorizada')->nullable();
        });
        Schema::create('ordenes_compra', function (Blueprint $t) { $t->id(); $t->integer('obra_id'); $t->string('estado'); });
        Schema::create('obra_factura_borradores', function (Blueprint $t) { $t->id(); $t->integer('obra_id'); $t->string('estatus'); });
        DB::table('obra_requisiciones')->insert([
            ['id' => 1, 'obra_id' => 1, 'estado' => 'pendiente_revision'],
            ['id' => 2, 'obra_id' => 1, 'estado' => 'autorizada'],
            ['id' => 3, 'obra_id' => 1, 'estado' => 'cancelada'],
            ['id' => 4, 'obra_id' => 2, 'estado' => 'pendiente_revision'],
        ]);
        DB::table('obra_requisicion_detalles')->insert([
            ['obra_requisicion_id' => 1, 'estado' => 'pendiente', 'cantidad_solicitada' => 3, 'cantidad_autorizada' => 0],
            ['obra_requisicion_id' => 1, 'estado' => 'pendiente', 'cantidad_solicitada' => 4, 'cantidad_autorizada' => 2],
            ['obra_requisicion_id' => 2, 'estado' => 'autorizada', 'cantidad_solicitada' => 5, 'cantidad_autorizada' => 5],
            ['obra_requisicion_id' => 3, 'estado' => 'pendiente', 'cantidad_solicitada' => 5, 'cantidad_autorizada' => 0],
            ['obra_requisicion_id' => 4, 'estado' => 'rechazada', 'cantidad_solicitada' => 1, 'cantidad_autorizada' => 0],
        ]);
        DB::table('ordenes_compra')->insert([
            ['obra_id' => 1, 'estado' => 'BORRADOR'], ['obra_id' => 1, 'estado' => 'PROGRAMADA'],
            ['obra_id' => 1, 'estado' => 'AUTORIZADA'], ['obra_id' => 2, 'estado' => 'CANCELADA'],
        ]);
        DB::table('obra_factura_borradores')->insert([
            ['obra_id' => 1, 'estatus' => 'pendiente_revision'], ['obra_id' => 1, 'estatus' => 'autorizado'],
        ]);
        $result = app(PendientesObraService::class)->porObras([1, 2, 3]);
        $this->assertSame(['requisiciones' => 1, 'ordenes' => 2, 'borradores' => 1], $result[1]);
        $this->assertSame(['requisiciones' => 0, 'ordenes' => 0, 'borradores' => 0], $result[2]);
        $this->assertSame(['requisiciones' => 0, 'ordenes' => 0, 'borradores' => 0], $result[3]);
        $this->assertTrue(app(PendientesObraService::class)->porObras([])->isEmpty());
        $user = \Mockery::mock(\App\Models\User::class)->makePartial();
        $user->shouldReceive('can')->with('requisiciones.autorizar.access')->andReturn(true);
        $user->shouldReceive('canAny')->with(['ordenes_compra.authorize.access', 'ordenes_compra.autorizar'])->andReturn(false);
        $user->shouldReceive('can')->with('obra_factura_borradores.authorize.access')->andReturn(false);
        $this->assertSame(['requisiciones' => 1, 'ordenes' => 0, 'borradores' => 0],
            app(PendientesObraService::class)->paraUsuario(1, $user));
    }
}
