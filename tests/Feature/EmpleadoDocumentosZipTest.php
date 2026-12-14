<?php

namespace Tests\Feature;

use App\Http\Controllers\EmpleadoDocumentoController;
use App\Http\Controllers\Api\V1\Gerencial\PersonalGerencialController;
use App\Models\Empleado;
use App\Models\User;
use App\Services\Empleados\EmpleadoExpedienteZipService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class EmpleadoDocumentosZipTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite') || ! class_exists(\ZipArchive::class)) $this->markTestSkipped('Requiere SQLite y ZIP.');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite'); Storage::fake('public');
        Schema::create('empleado_documentos', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('empleado_id'); $table->string('tipo_documento');
            $table->string('nombre_documento')->nullable(); $table->string('archivo_path')->nullable();
            $table->boolean('vigente')->default(true); $table->timestamps(); $table->softDeletes();
        });
        DB::table('empleado_documentos')->insert([
            ['id' => 1, 'empleado_id' => 12, 'tipo_documento' => 'INE', 'nombre_documento' => 'Identificación', 'archivo_path' => 'empleados/12/documentos/a.pdf'],
            ['id' => 2, 'empleado_id' => 12, 'tipo_documento' => 'INE', 'nombre_documento' => 'Identificación', 'archivo_path' => 'empleados/12/documentos/b.png'],
            ['id' => 3, 'empleado_id' => 99, 'tipo_documento' => 'OTRO', 'nombre_documento' => null, 'archivo_path' => 'empleados/99/documentos/c.pdf'],
        ]);
        Storage::disk('public')->put('empleados/12/documentos/a.pdf', 'documento A');
        Storage::disk('public')->put('empleados/12/documentos/b.png', 'documento B');
    }

    public function test_download_contains_only_selected_employee_files_and_deletes_temporary_zip(): void
    {
        $empleado = new Empleado(); $empleado->id_Empleado = 12;
        $response = app(EmpleadoDocumentoController::class)->descargarSeleccion(Request::create('/', 'POST', ['documentos' => [1, 2]]), $empleado);
        $path = $response->getFile()->getPathname();
        $zip = new \ZipArchive(); $this->assertTrue($zip->open($path));
        $this->assertSame(2, $zip->numFiles);
        $this->assertSame('documento A', $zip->getFromName('identificacion_1.pdf'));
        $this->assertSame('documento B', $zip->getFromName('identificacion_2.png'));
        $zip->close();
        ob_start(); $response->sendContent(); ob_end_clean();
        $this->assertFileDoesNotExist($path);
        $this->assertContains('permission:empleados.access', Route::getRoutes()->getByName('empleados.documentos.descargar-seleccion')->gatherMiddleware());
    }

    public function test_another_employees_document_is_rejected(): void
    {
        $empleado = new Empleado(); $empleado->id_Empleado = 12;
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        app(EmpleadoDocumentoController::class)->descargarSeleccion(Request::create('/', 'POST', ['documentos' => [1, 3]]), $empleado);
    }

    public function test_mobile_employee_download_returns_a_private_file(): void
    {
        Storage::disk('public')->put('empleados/12/documentos/a.pdf', "%PDF-1.4\n");
        $empleado = new Empleado();
        $empleado->id_Empleado = 12;
        $response = app(PersonalGerencialController::class)->documento(
            $this->solicitudMovil(true), $empleado, 1, app(EmpleadoExpedienteZipService::class)
        );

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertStringContainsString('identificacion_1.pdf', $response->headers->get('Content-Disposition'));
        $this->assertSame("%PDF-1.4\n", file_get_contents($response->getFile()->getPathname()));
    }

    public function test_mobile_employee_download_requires_employee_permission(): void
    {
        $empleado = new Empleado();
        $empleado->id_Empleado = 12;
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(0);

        try {
            app(PersonalGerencialController::class)->documento(
                $this->solicitudMovil(false), $empleado, 1, app(EmpleadoExpedienteZipService::class)
            );
        } catch (HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
            throw $error;
        }
    }

    public function test_mobile_employee_download_rejects_a_document_from_another_employee(): void
    {
        $empleado = new Empleado();
        $empleado->id_Empleado = 12;
        $this->expectException(ModelNotFoundException::class);

        app(PersonalGerencialController::class)->documento(
            $this->solicitudMovil(true), $empleado, 3, app(EmpleadoExpedienteZipService::class)
        );
    }

    private function solicitudMovil(bool $autorizado): Request
    {
        $usuario = Mockery::mock(User::class);
        $usuario->shouldReceive('can')->with('empleados.access')->once()->andReturn($autorizado);
        $solicitud = Request::create('/');
        $solicitud->setUserResolver(fn () => $usuario);

        return $solicitud;
    }

    public function test_missing_file_rejects_the_whole_download(): void
    {
        Storage::disk('public')->delete('empleados/12/documentos/b.png');
        $empleado = new Empleado(); $empleado->id_Empleado = 12;
        $response = app(EmpleadoDocumentoController::class)->descargarSeleccion(Request::create('/', 'POST', ['documentos' => [1, 2]]), $empleado);
        $this->assertTrue($response->getSession()->get('errors')->has('documentos'));
    }

    public function test_bulk_download_applies_filters_and_includes_one_zip_per_employee_with_available_files(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('codigo');
        });
        DB::table('areas')->insert([
            ['id' => 6, 'nombre' => 'Giralda', 'codigo' => 'GL'],
            ['id' => 8, 'nombre' => 'Pilas', 'codigo' => 'PL'],
        ]);
        Schema::create('empleados', function (Blueprint $table) {
            $table->unsignedBigInteger('id_Empleado')->primary();
            $table->string('Nombre');
            $table->string('Apellidos');
            $table->string('Puesto');
            $table->unsignedBigInteger('Area');
            $table->integer('Estatus');
            $table->string('foto')->nullable();
        });
        DB::table('empleados')->insert([
            ['id_Empleado' => 12, 'Nombre' => 'Ana', 'Apellidos' => 'López', 'Puesto' => 'Operadora', 'Area' => 6, 'Estatus' => 1, 'foto' => null],
            ['id_Empleado' => 13, 'Nombre' => 'Eva', 'Apellidos' => 'López', 'Puesto' => 'Auxiliar', 'Area' => 6, 'Estatus' => 1, 'foto' => null],
            ['id_Empleado' => 14, 'Nombre' => 'Rosa', 'Apellidos' => 'López', 'Puesto' => 'Auxiliar', 'Area' => 6, 'Estatus' => 2, 'foto' => null],
            ['id_Empleado' => 15, 'Nombre' => 'Luz', 'Apellidos' => 'Díaz', 'Puesto' => 'Auxiliar', 'Area' => 6, 'Estatus' => 1, 'foto' => null],
            ['id_Empleado' => 16, 'Nombre' => 'Mara', 'Apellidos' => 'López', 'Puesto' => 'Auxiliar', 'Area' => 6, 'Estatus' => 1, 'foto' => 'mara.jpg'],
            ['id_Empleado' => 99, 'Nombre' => 'Sol', 'Apellidos' => 'López', 'Puesto' => 'Operadora', 'Area' => 8, 'Estatus' => 1, 'foto' => null],
        ]);

        DB::table('empleado_documentos')->where('id', 2)->update(['vigente' => false]);
        DB::table('empleado_documentos')->insert([
            'id' => 4, 'empleado_id' => 12, 'tipo_documento' => 'CONTRATO',
            'nombre_documento' => 'Contrato pendiente', 'archivo_path' => 'empleados/12/documentos/faltante.pdf',
        ]);

        $request = Request::create('/', 'POST', ['area' => 6, 'estatus' => 'activo', 'q' => 'López', 'sin_foto' => 1, 'page' => 9]);
        $response = app(EmpleadoDocumentoController::class)->descargarMasivo($request, app(EmpleadoExpedienteZipService::class));
        $path = $response->getFile()->getPathname();
        $outer = new \ZipArchive();
        $this->assertTrue($outer->open($path));
        $this->assertSame(2, $outer->numFiles);
        $this->assertNotFalse($outer->locateName('12_ana_lopez.zip'));
        $this->assertFalse($outer->locateName('99_sol_lopez.zip'));

        $resumen = $outer->getFromName('resumen.csv');
        $this->assertStringContainsString('Incluido parcialmente', $resumen);
        $this->assertStringContainsString('4 - Contrato pendiente', $resumen);
        $this->assertStringContainsString('Eva López', $resumen);
        $this->assertStringContainsString('Sin documentos vigentes', $resumen);
        foreach (['Luz Díaz', 'Mara López', 'Sol López', 'Rosa López'] as $excluido) {
            $this->assertStringNotContainsString($excluido, $resumen);
        }

        $childPath = tempnam(sys_get_temp_dir(), 'prueba_expediente_');
        try {
            file_put_contents($childPath, $outer->getFromName('12_ana_lopez.zip'));
            $inner = new \ZipArchive();
            $this->assertTrue($inner->open($childPath));
            $this->assertSame(1, $inner->numFiles);
            $this->assertSame('documento A', $inner->getFromName('identificacion_1.pdf'));
            $inner->close();
        } finally {
            unlink($childPath);
            $outer->close();
        }

        ob_start();
        $response->sendContent();
        ob_end_clean();
        $this->assertFileDoesNotExist($path);
        $middleware = Route::getRoutes()->getByName('empleados.documentos.exportar')->gatherMiddleware();
        $this->assertContains('can:empleados.access', $middleware);
        $this->assertContains('can:empleados.documentos.exportar.access', $middleware);
    }
}
