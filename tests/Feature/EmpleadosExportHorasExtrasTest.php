<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\EmpleadoHoraExtraTarifa;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EmpleadosExportHorasExtrasTest extends TestCase
{
    public function test_exporta_la_modalidad_de_horas_extra_vigente(): void
    {
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Ejecutar PHP con -d extension=pdo_sqlite.');
        }
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('codigo');
        });
        Schema::create('empleados', function (Blueprint $table) {
            $table->integer('id_Empleado')->primary();
            $table->string('Nombre');
            $table->string('Apellidos');
            $table->string('Puesto')->nullable();
            $table->integer('Area')->nullable();
            $table->integer('Estatus');
            $table->decimal('Sueldo_real', 12, 2);
            $table->timestamps();
        });
        (require database_path('migrations/2026_10_26_000002_create_empleado_hora_extra_tarifas_table.php'))->up();

        try {
            $this->travelTo(now()->setDate(2026, 12, 7)->startOfDay());
            $usuario = User::forceCreate(['name' => 'Prueba', 'email' => 'prueba@example.test', 'email_verified_at' => now()]);
            $this->actingAs($usuario);
            $id = (int) Empleado::max('id_Empleado') + 1;
            $crear = function (string $nombre) use (&$id): Empleado {
                return Empleado::create([
                    'id_Empleado' => $id++, 'Nombre' => $nombre, 'Apellidos' => 'PruebaTarifaExport',
                    'Estatus' => 1, 'Sueldo_real' => 2800,
                ]);
            };
            $fijo = $crear('Cuota');
            $automatico = $crear('Automatico');
            $crear('SinRegistro');
            $vencido = $crear('Vencido');

            $registrar = function (Empleado $empleado, string $modalidad, string $desde, ?string $hasta = null) use ($usuario): void {
                $empleado->horaExtraTarifas()->create([
                    'modalidad' => $modalidad, 'vigente_desde' => $desde, 'vigente_hasta' => $hasta,
                    'costo_hora_extra' => $modalidad === EmpleadoHoraExtraTarifa::MODALIDAD_CUOTA_FIJA ? 100 : null,
                    'motivo' => 'Prueba de exportación', 'registrado_por' => $usuario->id,
                ]);
            };
            $registrar($fijo, EmpleadoHoraExtraTarifa::MODALIDAD_CUOTA_FIJA, '2026-12-01', '2026-12-07');
            $registrar($fijo, EmpleadoHoraExtraTarifa::MODALIDAD_AUTOMATICA, '2026-12-08');
            $registrar($automatico, EmpleadoHoraExtraTarifa::MODALIDAD_AUTOMATICA, '2026-12-07');
            $registrar($vencido, EmpleadoHoraExtraTarifa::MODALIDAD_CUOTA_FIJA, '2026-12-01', '2026-12-06');

            $csv = $this->get(route('usuarios.export', ['q' => 'PruebaTarifaExport']))->assertOk()->streamedContent();
            $filas = preg_split('/\R/', trim(substr($csv, 3)));
            $columnas = str_getcsv(array_shift($filas));
            $this->assertSame(['Empleado', 'Area', 'Puesto', 'Sueldo', 'Estatus', 'Horas extras'], $columnas);
            $modalidades = [];
            foreach ($filas as $linea) {
                $fila = array_combine($columnas, str_getcsv($linea));
                $modalidades[$fila['Empleado']] = $fila['Horas extras'];
            }
            $this->assertSame([
                'PruebaTarifaExport Automatico' => 'Por sueldo',
                'PruebaTarifaExport Cuota' => 'Fijo',
                'PruebaTarifaExport SinRegistro' => 'Sin configurar',
                'PruebaTarifaExport Vencido' => 'Sin configurar',
            ], $modalidades);
        } finally {
            $this->travelBack();
        }
    }
}
