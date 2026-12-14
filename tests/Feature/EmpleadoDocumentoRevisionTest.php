<?php

namespace Tests\Feature;

use App\Http\Controllers\EmpleadoDocumentoController;
use App\Jobs\EnviarAvisoDocumentoEmpleadoRechazado;
use App\Models\EmpleadoDocumento;
use App\Models\User;
use App\Notifications\DocumentoEmpleadoRechazado;
use App\Services\Mail\MicrosoftGraphMailService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EmpleadoDocumentoRevisionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Requiere SQLite.');
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');

        foreach ([
            '2014_10_12_000000_create_users_table.php',
            '2025_11_24_190700_create_permission_tables.php',
            '2026_07_22_120000_create_user_permission_overrides_table.php',
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }

        Schema::create('empleados', function (Blueprint $table) {
            $table->unsignedBigInteger('id_Empleado')->primary();
            $table->string('Nombre');
            $table->string('Apellidos');
        });
        DB::table('empleados')->insert(['id_Empleado' => 12, 'Nombre' => 'Persona', 'Apellidos' => 'De prueba']);

        Schema::create('empleado_documentos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empleado_id');
            $table->string('tipo_documento');
            $table->string('nombre_documento')->nullable();
            $table->string('archivo_path');
            $table->boolean('vigente')->default(true);
            $table->string('estatus_validacion')->default('pendiente');
            $table->unsignedBigInteger('validado_por')->nullable();
            $table->timestamp('validado_en')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        (require database_path('migrations/2026_12_11_190000_add_motivo_rechazo_to_empleado_documentos_table.php'))->up();
        EmpleadoDocumento::create(['empleado_id' => 12, 'tipo_documento' => 'INE', 'archivo_path' => 'prueba.pdf']);

        Queue::fake();
        Notification::fake();
    }

    public function test_review_requires_permission_and_records_the_validator(): void
    {
        $usuario = User::factory()->create();
        $ruta = route('empleados.documentos.revisar', [12, 1]);
        $this->actingAs($usuario)->patch($ruta, ['decision' => 'validado'])->assertForbidden();

        $permiso = Permission::create(['name' => EmpleadoDocumentoController::PERMISO_VALIDAR_DOCUMENTOS, 'guard_name' => 'web']);
        $usuario->givePermissionTo($permiso);
        $this->patch($ruta, ['decision' => 'validado'])->assertRedirect();

        $documento = EmpleadoDocumento::findOrFail(1);
        $this->assertSame('validado', $documento->estatus_validacion);
        $this->assertEquals($usuario->id, $documento->validado_por);
        $this->assertNotNull($documento->validado_en);
        Queue::assertNothingPushed();
        Notification::assertNothingSent();
    }

    public function test_rejection_requires_a_reason_and_sends_the_notices_once(): void
    {
        $permiso = Permission::create(['name' => EmpleadoDocumentoController::PERMISO_VALIDAR_DOCUMENTOS, 'guard_name' => 'web']);
        $visor = Permission::create(['name' => 'empleados.access', 'guard_name' => 'web']);
        $usuario = User::factory()->create()->givePermissionTo($permiso);
        $administracion = User::factory()->create(['email' => 'administracion@riveraco.com.mx'])->givePermissionTo($visor);
        $ricosa = User::factory()->create(['email' => 'ricosa@riveraco.com.mx']);
        $ruta = route('empleados.documentos.revisar', [12, 1]);
        $this->actingAs($usuario)->patch($ruta, ['decision' => 'rechazado'])
            ->assertSessionHasErrorsIn('revisionDocumento', ['motivo_rechazo']);
        Queue::assertNothingPushed();

        $datos = ['decision' => 'rechazado', 'motivo_rechazo' => 'La imagen no es legible.'];
        $this->patch($ruta, $datos)->assertRedirect();
        $this->patch($ruta, $datos)->assertSessionHasErrorsIn('revisionDocumento', ['decision']);

        $this->assertDatabaseHas('empleado_documentos', [
            'id' => 1, 'estatus_validacion' => 'rechazado', 'motivo_rechazo' => $datos['motivo_rechazo'],
        ]);
        Notification::assertSentToTimes($administracion, DocumentoEmpleadoRechazado::class, 1);
        Notification::assertNotSentTo($ricosa, DocumentoEmpleadoRechazado::class);
        Queue::assertPushed(EnviarAvisoDocumentoEmpleadoRechazado::class, 1);
        Queue::assertPushed(EnviarAvisoDocumentoEmpleadoRechazado::class, fn ($aviso) =>
            $aviso->motivo === $datos['motivo_rechazo'] && str_ends_with($aviso->url, '#documento-1'));
    }

    public function test_email_uses_both_requested_addresses(): void
    {
        config(['services.alertas_mail.provider' => 'graph', 'services.alertas_mail.microsoft_graph.user' => 'correo@example.test']);
        $graph = Mockery::mock(MicrosoftGraphMailService::class);
        $graph->shouldReceive('sendHtml')->once()->with(
            'Documento de empleado rechazado',
            Mockery::on(fn (string $html) => str_contains($html, 'Persona De prueba')
                && str_contains($html, 'Fecha ilegible')
                && str_contains($html, '/expediente')),
            ['ricosa@riveraco.com.mx', 'administracion@riveraco.com.mx'],
            'correo@example.test',
        );

        (new EnviarAvisoDocumentoEmpleadoRechazado('Persona De prueba', 'INE', 'Fecha ilegible', 'https://example.test/expediente'))
            ->handle($graph);
    }
}
