<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\ObraPlaneacionGasto;
use App\Models\Presupuesto;
use App\Models\User;
use App\Support\FoliosPresupuesto;
use App\Support\ImagenesTipoPresupuesto;
use App\Support\PresentacionPresupuesto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PresupuestoCabeceraTest extends TestCase
{
    public function test_el_prospecto_se_registra_con_su_presupuesto_y_se_reutiliza_por_nombre(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));

        DB::beginTransaction();
        try {
            $this->actingAs(User::factory()->create());
            $nombre = 'Prospecto ' . str()->uuid();
            $ruta = route('presupuesto.store');
            $this->postJson($ruta, ['tipo' => 'MUROS', 'prospecto_nombre' => $nombre])
                ->assertUnprocessable()->assertJsonValidationErrors('nombre_obra');
            $this->assertDatabaseMissing('clientes', ['nombre_comercial' => $nombre]);

            $datos = ['tipo' => 'MUROS', 'prospecto_nombre' => str_replace(' ', '   ', $nombre), 'nombre_obra' => 'Obra con prospecto'];
            $respuesta = $this->postJson($ruta, $datos)->assertCreated();
            $cliente = Cliente::where('nombre_comercial', $nombre)->sole();
            $presupuesto = Presupuesto::where('cliente_id', $cliente->id)->sole();
            $respuesta->assertJsonPath('redirect', route('presupuesto.show', $presupuesto) . '#datos-generales');
            $this->assertSame($nombre, $presupuesto->nombre_cliente);
            $this->assertNull($cliente->rfc);
            $this->assertNull($cliente->razon_social);
            $this->assertTrue((bool) $cliente->activo);
            $this->getJson(route('presupuesto.clientes.buscar', ['q' => $nombre]))
                ->assertOk()->assertJsonPath('0.id', $cliente->id);

            $this->postJson($ruta, array_replace($datos, [
                'tipo' => 'POZOS', 'prospecto_nombre' => strtoupper($nombre), 'nombre_obra' => 'Otra obra con el mismo prospecto',
            ]))->assertCreated();
            $this->assertSame(1, Cliente::where('nombre_comercial', $nombre)->count());
            $this->assertSame(2, Presupuesto::where('cliente_id', $cliente->id)->count());
            $this->postJson($ruta, $datos + ['cliente_id' => $cliente->id])
                ->assertUnprocessable()->assertJsonValidationErrors('prospecto_nombre');

            Event::listen('eloquent.creating: ' . Presupuesto::class, function (Presupuesto $nuevo): void {
                if ($nuevo->nombre_obra === 'Obra que falla al guardar') {
                    throw ValidationException::withMessages(['nombre_obra' => 'Error simulado después de crear el cliente.']);
                }
            });
            $otroNombre = 'Prospecto revertido ' . str()->uuid();
            $this->postJson($ruta, array_replace($datos, [
                'prospecto_nombre' => $otroNombre, 'nombre_obra' => 'Obra que falla al guardar',
            ]))->assertUnprocessable()->assertJsonValidationErrors('nombre_obra');
            $this->assertDatabaseMissing('clientes', ['nombre_comercial' => $otroNombre]);
        } finally {
            DB::rollBack();
        }
    }

    public function test_el_flujo_web_lista_guarda_versiones_y_exporta_el_pdf_del_borrador_o_de_la_version(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));

        DB::beginTransaction();
        try {
            $this->actingAs(User::factory()->create());
            $cliente = Cliente::create(['nombre_comercial' => 'Cliente del flujo web de presupuesto']);
            $presupuesto = Presupuesto::create([
                'codigo_proyecto' => 'FLUJO-WEB-' . str()->uuid(),
                'cliente_id' => $cliente->id,
                'nombre_cliente' => $cliente->nombre_comercial,
                'nombre_obra' => 'Obra del flujo web',
                'tipo' => 'PILAS',
                'origen' => Presupuesto::ORIGEN_SIRICO,
                'estatus' => 'borrador',
            ]);

            $pdf = route('presupuesto.pdf', $presupuesto);
            $pdfBorrador = route('presupuesto.pdf', [$presupuesto, 'borrador' => 1]);
            $destinoBorrador = route('presupuesto.show', [$presupuesto, 'tab' => 'apupi', 'borrador' => 1]);
            $guardar = route('presupuesto.versiones.store', $presupuesto);
            $historial = route('presupuesto.versiones.index', $presupuesto);
            $propuesta = route('presupuesto.apupi.propuesta.update', [$presupuesto, 'venta-218']);
            $listado = route('presupuesto.index', ['buscar' => $presupuesto->codigo_proyecto, 'tipo' => 'PILAS']);

            $this->get($pdf)->assertRedirect($destinoBorrador . '#propuesta-apupi')->assertSessionHas('errorPdfPresupuesto');
            $this->patch($propuesta, ['cantidad' => 1, 'precio_unitario' => 500])->assertRedirect();
            $this->get($listado)->assertOk()->assertSee($presupuesto->codigo_proyecto)->assertSee('$580.00');
            $borrador = $this->get($pdfBorrador)->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $borrador->getContent());

            $this->post($guardar, ['revision' => 0])->assertRedirect($destinoBorrador);
            $primera = $presupuesto->versiones()->where('revision', 0)->sole();
            $versionPdf = route('presupuesto.versiones.pdf', [$presupuesto, $primera]);
            $primeraPdf = $this->get($versionPdf)->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $primeraPdf->getContent());
            $this->get($pdf)->assertOk()->assertHeader('Content-Disposition', $primeraPdf->headers->get('Content-Disposition'));

            $this->post($guardar, ['revision' => 0])->assertRedirect($destinoBorrador);
            $this->assertSame(1, $presupuesto->versiones()->count());
            $this->assertSame(1, $primera->eventos()->count());

            $this->patch($propuesta, ['cantidad' => 1, 'precio_unitario' => 750])->assertRedirect();
            $this->get($listado)->assertOk()->assertSee('$580.00')->assertDontSee('$870.00');
            $this->post($guardar, ['revision' => 1])->assertRedirect($destinoBorrador);
            $segunda = $presupuesto->versiones()->where('revision', 1)->sole();
            $this->assertSame($primera->id, $segunda->version_origen_id);
            $this->get($listado)->assertOk()->assertSee('$870.00');

            $this->get($historial)->assertOk()
                ->assertSeeInOrder([$segunda->folio(), $primera->folio()])
                ->assertSee($versionPdf);
            $this->get(route('presupuesto.versiones.show', [$presupuesto, $primera]))->assertOk()
                ->assertSee('$580.00')->assertDontSee('$870.00');
            $this->get(route('presupuesto.versiones.show', [$presupuesto, $segunda]))->assertOk()
                ->assertSee('$870.00');
            $this->get($versionPdf)->assertOk()->assertHeader('Content-Disposition', $primeraPdf->headers->get('Content-Disposition'));
            $this->get($pdf)->assertOk()->assertHeader('Content-Disposition', $borrador->headers->get('Content-Disposition'));
        } finally {
            DB::rollBack();
        }
    }

    public function test_duplicar_usa_la_ultima_version_guardada_o_la_aprobada_y_crea_un_borrador_independiente(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));

        DB::beginTransaction();
        try {
            $this->actingAs(User::factory()->create());
            $cliente = Cliente::create(['nombre_comercial' => 'Cliente original de duplicación']);
            $nuevoCliente = Cliente::create(['nombre_comercial' => 'Cliente nuevo de duplicación', 'email' => 'nuevo@example.test']);
            $origen = Presupuesto::create([
                'codigo_proyecto' => 'DUP-' . str()->uuid(),
                'tipo' => 'PILAS',
                'nombre_cliente' => $cliente->nombre_comercial,
                'cliente_id' => $cliente->id,
                'nombre_obra' => 'Nombre original aprobado',
                'estado' => '14',
                'ciudad' => 'Zapopan',
                'origen' => Presupuesto::ORIGEN_SIRICO,
                'estatus' => 'borrador',
            ]);
            $origen->forceFill(['presentacion_comercial' => [
                'atencion' => 'Contacto del original', 'correo' => 'original@example.test', 'condiciones_pago' => 'Pago semanal',
            ]])->save();
            $pila = $origen->pilasVol()->create([
                'tipo' => 'P1', 'diametro' => 0.8, 'piezas' => 2, 'longitud_l0' => 7,
                'pilas_por_jornal' => 8, 'avance_metros_por_jornal' => 56,
            ]);
            $gasto = ObraPlaneacionGasto::create([
                'presupuesto_id' => $origen->id, 'numero_semana' => 0, 'concepto' => 'Flete de prueba', 'monto_programado' => 200,
            ]);
            $listado = route('presupuesto.index', ['tipo' => 'PILAS', 'duplicar' => $origen->id]);
            $duplicar = route('presupuesto.duplicar', $origen);
            $datos = ['cliente_id' => $nuevoCliente->id, 'nombre_obra' => 'Obra nueva', 'estado' => '01', 'ciudad' => 'Calvillo'];

            $this->get(route('presupuesto.index', ['buscar' => $origen->codigo_proyecto]))
                ->assertOk()->assertSee('Guarda una versión para poder duplicar.');
            $this->post($duplicar, $datos + ['version' => 1])->assertSessionHasErrorsIn('duplicarPresupuesto', ['version']);

            $guardar = route('presupuesto.versiones.store', $origen);
            $this->post($guardar, ['revision' => 0])->assertRedirect();
            $primera = $origen->versiones()->where('revision', 0)->sole();
            $pila->update(['piezas' => 3]);
            $gasto->update(['monto_programado' => 300]);
            $origen->update(['nombre_obra' => 'Nombre de la última versión']);
            $this->post($guardar, ['revision' => 1])->assertRedirect();
            $ultima = $origen->versiones()->where('revision', 1)->sole();
            $pila->update(['piezas' => 4]);
            $gasto->update(['monto_programado' => 400]);
            $origen->update(['nombre_obra' => 'Cambio sin guardar en una versión']);

            $this->get($listado)->assertOk()->assertSee('Última versión guardada')
                ->assertSee('value="Nombre de la última versión"', false)->assertSee('value="Zapopan"', false);
            $this->from($listado)->post($duplicar, $datos + ['version' => $primera->id])
                ->assertRedirect($listado)->assertSessionHasErrorsIn('duplicarPresupuesto', ['version']);
            $respuesta = $this->from($listado)->post($duplicar, $datos + ['version' => $ultima->id, 'tipo' => 'MUROS']);
            $copia = Presupuesto::where('cliente_id', $nuevoCliente->id)->sole();
            $respuesta->assertRedirect(route('presupuesto.show', [$copia, 'tab' => 'pilas']));
            $this->assertSame('PILAS', $copia->tipo);
            $this->assertNotSame($origen->codigo_proyecto, $copia->codigo_proyecto);
            $this->assertSame('borrador', $copia->estatus);
            $this->assertSame($nuevoCliente->nombre_comercial, $copia->nombre_cliente);
            $this->assertSame('01', $copia->estado);
            $this->assertSame('Calvillo', $copia->ciudad);
            $this->assertNull($copia->consecutivo_cliente);
            $this->assertSame(0, $copia->versiones()->count());
            $this->assertSame(3, $copia->pilasVol()->sole()->piezas);
            $this->assertSame(['condiciones_pago' => 'Pago semanal'], $copia->presentacion_comercial);
            $this->assertDatabaseHas('obra_planeacion_gastos', [
                'presupuesto_id' => $copia->id, 'obra_id' => null, 'numero_semana' => 0, 'monto_programado' => 300,
            ]);

            $origen->forceFill(['version_aprobada_id' => $primera->id, 'estatus' => 'aprobado'])->save();
            $this->get($listado)->assertOk()->assertSee('Versión aprobada')->assertSee('value="Nombre original aprobado"', false);
            $this->from($listado)->post($duplicar, ['cliente_id' => $cliente->id, 'nombre_obra' => 'Copia de la aprobada', 'version' => $primera->id])
                ->assertRedirect();
            $aprobada = Presupuesto::where('nombre_obra', 'Copia de la aprobada')->sole();
            $this->assertSame(2, $aprobada->pilasVol()->sole()->piezas);
            $this->assertSame('original@example.test', $aprobada->presentacion_comercial['correo']);
            $this->assertNull($aprobada->version_aprobada_id);
            $this->assertSame(4, $pila->fresh()->piezas);
        } finally {
            DB::rollBack();
        }
    }

    public function test_notas_de_ejecucion_precargan_las_semanas_realistas_y_conservan_el_texto_editado(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));
        $this->withoutExceptionHandling([ValidationException::class]);
        $this->actingAs(User::factory()->make());

        DB::beginTransaction();
        try {
            $presupuesto = Presupuesto::create([
                'codigo_proyecto' => 'PRUEBA-NOTAS-' . str()->uuid(),
                'nombre_cliente' => 'Cliente de prueba',
                'origen' => Presupuesto::ORIGEN_SIRICO,
            ]);
            $presupuesto->duracion_apupi = ['realista' => ['semanas' => 3], 'optimista' => ['semanas' => 2]];
            $presupuesto->save();
            $detalle = route('presupuesto.show', $presupuesto);

            $this->get($detalle)->assertOk()->assertViewHas('presentacion', function (array $presentacion) {
                $nota = $presentacion['nota_ejecucion'];
                $this->assertSame('#ff0000', $nota[0]['attributes']['color']);
                $this->assertStringContainsString('50% de anticipo', $nota[0]['insert']);
                $this->assertStringContainsString('3 semanas', $nota[2]['insert']);
                $this->assertStringContainsString('"notas importantes"', $nota[4]['insert']);
                $this->assertStringContainsString('<span style="color:#ff0000">', PresentacionPresupuesto::htmlNotaEjecucion($nota));

                return true;
            });

            $ruta = route('presupuesto.presentacion.nota-ejecucion.update', $presupuesto);
            $nota = [['insert' => "Plazo acordado con el cliente.\n", 'attributes' => ['color' => '#333399']]];
            $this->patchJson($ruta, ['nota_ejecucion' => json_encode($nota)])->assertOk()->assertJson(['ok' => true]);
            $this->get($detalle)->assertOk()->assertViewHas('presentacion', fn (array $presentacion) => $presentacion['nota_ejecucion'] == $nota);

            $nota[0]['attributes']['color'] = '#333399;background:red';
            $this->patchJson($ruta, ['nota_ejecucion' => json_encode($nota)])
                ->assertUnprocessable()->assertJsonValidationErrors('nota_ejecucion.0.attributes.color');

            $this->patchJson($ruta, ['nota_ejecucion' => '[]'])->assertOk();
            $this->get($detalle)->assertOk()
                ->assertViewHas('presentacion', fn (array $presentacion) => $presentacion['nota_ejecucion'] === []
                    && $presentacion['anticipo_y_plazo_en_notas']);
        } finally {
            DB::rollBack();
        }
    }

    public function test_apupi_suma_jornales_exactos_y_redondea_los_escenarios_como_excel(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));
        $this->withoutExceptionHandling();
        $this->actingAs(User::factory()->make());

        DB::beginTransaction();
        try {
            $presupuesto = Presupuesto::create([
                'codigo_proyecto' => 'PRUEBA-APUPI-' . str()->uuid(),
                'nombre_cliente' => 'Cliente de prueba APUPI',
                'origen' => Presupuesto::ORIGEN_SIRICO,
            ]);
            $base = ['longitud_l0' => 7, 'pilas_por_jornal' => 8, 'avance_metros_por_jornal' => 56];
            $presupuesto->pilasVol()->createMany([
                $base + ['tipo' => 'P1', 'diametro' => 0.8, 'piezas' => 16],
                $base + ['tipo' => 'P2', 'diametro' => 0.6, 'piezas' => 4],
                $base + ['tipo' => 'P3', 'diametro' => 0.6, 'piezas' => 2],
            ]);

            $this->get(route('presupuesto.show', [$presupuesto, 'tab' => 'apupi']))
                ->assertOk()
                ->assertViewHas('duracionApupi', fn (array $duracion) => array_column($duracion, 'jornales') === [3.0, 2.0, 4.0]);
            $this->patchJson(route('presupuesto.apupi.update', [$presupuesto, 'apupi-38']), ['cantidad' => 1, 'precio_unitario' => 1200])
                ->assertOk()
                ->assertJsonPath('filas.apupi-38.realista', 3600)
                ->assertJsonPath('filas.apupi-38.optimista', 2400)
                ->assertJsonPath('filas.apupi-38.pesimista', 4800);
        } finally {
            DB::rollBack();
        }
    }

    public function test_el_alta_asigna_folios_mensuales_y_recupera_la_captura_en_el_modal(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));
        $this->withoutExceptionHandling([ValidationException::class]);
        $disco = Storage::fake('public');

        DB::beginTransaction();
        try {
            $this->travelTo(now('America/Mexico_City')->setDate(2031, 11, 25)->setTime(12, 0));
            $this->actingAs(User::factory()->make());
            $cliente = Cliente::create(['nombre_comercial' => 'Cliente de prueba para presupuesto']);
            Presupuesto::create(['codigo_proyecto' => 'MU-3111-09- R2', 'nombre_cliente' => $cliente->nombre_comercial, 'tipo' => 'MUROS']);
            $listado = route('presupuesto.index', ['buscar' => $cliente->nombre_comercial]);
            $datos = [
                'cliente_id' => $cliente->id,
                'nombre_obra' => 'Obra de prueba para presupuesto',
                'equipo_propuesto' => 'retro',
                'estado' => '14',
                'ciudad' => 'Zapopan',
            ];

            foreach ([$datos, $datos + ['tipo' => 'OTRO']] as $capturaInvalida) {
                $this->from($listado)->post(route('presupuesto.store'), $capturaInvalida)
                    ->assertRedirect($listado)
                    ->assertSessionHasErrorsIn('datosPresupuesto', ['tipo']);
            }

            $this->from($listado)->post(route('presupuesto.store'), array_replace($datos, ['tipo' => 'MUROS', 'nombre_obra' => '']))
                ->assertRedirect($listado)
                ->assertSessionHasErrorsIn('datosPresupuesto', ['nombre_obra']);
            $this->from($listado)->post(route('presupuesto.store'), array_replace($datos, ['tipo' => 'MUROS', 'estado' => '99']))
                ->assertRedirect($listado)
                ->assertSessionHasErrorsIn('datosPresupuesto', ['estado']);
            $this->get($listado)->assertOk()
                ->assertSee('x-init="$el.showModal()"', false)
                ->assertSee('value="MUROS" required x-model="tipoElegido" checked', false)
                ->assertSee('value="' . $cliente->id . '" :value="seleccionado', false)
                ->assertSee('value="Zapopan"', false)
                ->assertSee('MU3111-10')
                ->assertSee('images/SVG/Muros.svg');
            $this->assertDatabaseMissing('presupuesto_folios', ['tipo' => 'MUROS', 'periodo' => '2031-11']);

            $alta = $this->from($listado)->post(route('presupuesto.store'), $datos + ['tipo' => 'MUROS']);
            $presupuesto = Presupuesto::where('codigo_proyecto', 'MU3111-10')->sole();
            $this->assertSame('MUROS', $presupuesto->tipo);
            $this->assertSame('14', $presupuesto->estado);
            $this->assertSame('Zapopan', $presupuesto->ciudad);
            $this->assertNotNull($presupuesto->folio_serie_id);
            $alta->assertRedirect(route('presupuesto.show', $presupuesto) . '#datos-generales');

            $this->get(route('presupuesto.show', $presupuesto))->assertOk()->assertSee('MUROS');
            $this->get($listado)->assertOk()->assertSee('MU3111-10')->assertSee('MU3111-11')
                ->assertSeeInOrder(['MU3111-10', 'Jalisco', '>Zapopan</td>'], false);

            $this->patch(route('presupuesto.update', $presupuesto), $datos + ['tipo' => 'POZOS', 'codigo_proyecto' => 'OTRO'])
                ->assertSessionHasErrorsIn('datosPresupuesto', ['tipo', 'codigo_proyecto']);
            $this->patch(route('presupuesto.update', $presupuesto), array_replace($datos, ['estado' => '01', 'ciudad' => 'Calvillo']))
                ->assertRedirect();
            $presupuesto->refresh();
            $this->assertSame('MU3111-10', $presupuesto->codigo_proyecto);
            $this->assertSame('01', $presupuesto->estado);
            $this->assertSame('Calvillo', $presupuesto->ciudad);

            $configuracion = route('empresa_config.edit', ['tab' => 'folios', 'folio_seccion' => 'presupuestos', 'folio_periodo' => '2031-11']);
            $imagenes = app(ImagenesTipoPresupuesto::class);
            $this->view('empresa_config.partials.folios-presupuesto', [
                'periodoFoliosPresupuesto' => '2031-11',
                'seriesPresupuesto' => app(FoliosPresupuesto::class)->resumen('2031-11'),
                'imagenesTipoPresupuesto' => $imagenes->rutas(),
            ])->assertSee('Subir imagen para ANCLAS')->assertSee('multipart/form-data')->assertSee('bg-[#0B265A] text-white', false);

            $ajuste = ['tipo' => 'MUROS', 'periodo' => '2031-11'];
            $this->from($configuracion)->patch(route('empresa_config.folios-presupuesto.update'), $ajuste + ['ultimo_consecutivo' => 9])
                ->assertRedirect($configuracion)
                ->assertSessionHasErrorsIn('folioPresupuesto', ['ultimo_consecutivo']);
            $this->patch(route('empresa_config.folios-presupuesto.update'), $ajuste + ['ultimo_consecutivo' => 15])
                ->assertRedirect($configuracion);
            $this->post(route('presupuesto.store'), $datos + ['tipo' => 'MUROS'])->assertRedirect();
            $this->assertDatabaseHas('presupuestos', ['codigo_proyecto' => 'MU3111-16']);

            $carga = $ajuste + ['_method' => 'PATCH'];
            $this->from($configuracion)->post(route('empresa_config.folios-presupuesto.update'),
                $carga + ['ultimo_consecutivo' => 20, 'imagen' => UploadedFile::fake()->create('imagen.svg', 5, 'image/svg+xml')])
                ->assertSessionHasErrorsIn('folioPresupuesto', ['imagen']);
            $this->assertDatabaseHas('presupuesto_folios', $ajuste + ['ultimo_consecutivo' => 16]);
            $this->from($configuracion)->post(route('empresa_config.folios-presupuesto.update'),
                $carga + ['ultimo_consecutivo' => 15, 'imagen' => UploadedFile::fake()->image('muros.png', 640, 320)])
                ->assertSessionHasErrorsIn('folioPresupuesto', ['ultimo_consecutivo']);
            $this->assertSame([], $disco->allFiles());
            $this->post(route('empresa_config.folios-presupuesto.update'),
                $carga + ['ultimo_consecutivo' => 16, 'imagen' => UploadedFile::fake()->image('muros.png', 640, 320)])
                ->assertRedirect($configuracion);
            $imagenGuardada = DB::table('presupuesto_tipo_imagenes')->where('tipo', 'MUROS')->value('archivo');
            $this->assertStringEndsWith('.webp', $imagenGuardada);
            $disco->assertExists($imagenGuardada);
            $tamano = getimagesizefromstring($disco->get($imagenGuardada));
            $this->assertSame([192, 96, IMAGETYPE_WEBP], array_slice($tamano, 0, 3));
            $this->get(route('presupuesto.show', $presupuesto))->assertOk()->assertSee('storage/' . $imagenGuardada);

            $altaPilas = $this->post(route('presupuesto.store'), $datos + ['tipo' => 'PILAS']);
            $pilas = Presupuesto::where('codigo_proyecto', 'PI3111-01')->sole();
            $altaPilas->assertRedirect(route('presupuesto.show', [$pilas, 'tab' => 'pilas']));
            $this->get(route('presupuesto.index', ['buscar' => $cliente->nombre_comercial, 'tipo' => 'PILAS']))
                ->assertOk()->assertSee($pilas->codigo_proyecto)->assertDontSee($presupuesto->codigo_proyecto);
            $this->get(route('presupuesto.index', ['buscar' => $cliente->nombre_comercial, 'tipo' => 'POZOS']))
                ->assertOk()->assertSee('No se encontraron presupuestos con los filtros seleccionados.');

            $this->travelTo(now('America/Mexico_City')->addMonth());
            $this->assertSame('MU3112-01', app(FoliosPresupuesto::class)->resumen('2031-12')['MUROS']['siguiente']);
            $this->post(route('presupuesto.store'), $datos + ['tipo' => 'MUROS'])->assertRedirect();
            $this->assertDatabaseHas('presupuestos', ['codigo_proyecto' => 'MU3112-01']);
            $this->get(route('presupuesto.show', $presupuesto))->assertOk()->assertSee('storage/' . $imagenGuardada);

            $this->patch(route('empresa_config.folios-presupuesto.update'),
                $ajuste + ['ultimo_consecutivo' => 16, 'quitar_imagen' => '1'])
                ->assertRedirect($configuracion);
            $this->get(route('presupuesto.show', $presupuesto))->assertOk()
                ->assertDontSee('storage/' . $imagenGuardada)->assertDontSee('images/SVG/Muros.svg');
        } finally {
            $this->travelBack();
            DB::rollBack();
        }
    }
}
