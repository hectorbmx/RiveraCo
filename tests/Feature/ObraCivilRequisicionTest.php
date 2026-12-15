<?php

namespace Tests\Feature;

use App\Http\Controllers\ObraCivilController;
use App\Http\Controllers\ObraRequisicionController;
use App\Http\Controllers\OrdenCompraController;
use App\Http\Controllers\OrdenCompraDetalleController;
use App\Http\Requests\StoreOrdenCompraDetalleRequest;
use App\Http\Requests\UpdateOrdenCompraDetalleRequest;
use App\Jobs\EnviarAvisoRequisicionMaterial;
use App\Models\Obra;
use App\Models\ObraCivilInsumo;
use App\Models\ObraCivilInsumoImport;
use App\Models\ObraRequisicion;
use App\Models\ObraRequisicionDetalle;
use App\Models\OrdenCompra;
use App\Models\User;
use App\Services\OrdenCompraNotificationService;
use App\Services\ObraCivilInsumoBalanceService;
use App\Services\ObraCivil\ObraCivilMaterialRequestIndexService;
use App\Services\Compras\CompraDesdeRequisicionService;
use App\Services\Compras\CompraRecepcionDirectaService;
use App\Services\Compras\CompraRecepcionDirectaPartidasService;
use App\Services\Compras\CompraRecepcionDirectaReversionService;
use App\Services\Mantenimiento\MantenimientoCompraEstadoService;
use App\Services\Requisiciones\AutorizarRequisicionService;
use App\Services\Mail\MailFollowupClassifier;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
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
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('codigo');
        });
        DB::table('areas')->insert(['id' => 1, 'nombre' => 'Pilas', 'codigo' => 'PILAS']);
        Schema::create('empresa_requisicion_tipos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('almacen_id');
            $table->string('origen_catalogo');
            $table->string('item_type');
            $table->string('numero_catalogo');
            $table->boolean('requiere_catalogo');
            $table->boolean('permite_manual')->default(false);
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
            '2025_11_24_190700_create_permission_tables.php',
            '2026_03_04_195453_create_jobs_table.php',
            '2026_06_17_173101_create_notifications_table.php',
            '2026_07_22_120000_create_user_permission_overrides_table.php',
            '2026_08_18_000001_create_obra_civil_insumos_tables.php',
            '2026_08_26_000001_create_obra_civil_material_groups_table.php',
            '2026_08_26_000002_create_obra_civil_commercial_materials_table.php',
            '2026_11_09_150000_create_obra_requisicion_autorizaciones.php',
            '2026_12_03_000100_link_obra_requisicion_detalles_to_civil_insumos.php',
            '2026_12_03_000200_add_origen_to_obra_requisiciones.php',
            '2026_12_03_000300_add_presentacion_comercial_to_requisicion_detalles.php',
            '2026_12_08_000000_create_notification_routing_tables.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->date('fecha_autorizacion')->nullable();
            $table->string('usuario_autoriza')->nullable();
            $table->unsignedBigInteger('autorizado_por')->nullable();
            foreach (['subtotal', 'iva', 'otros_impuestos', 'total'] as $field) {
                $table->decimal($field, 12, 2)->default(0);
            }
        });
        Schema::table('orden_compra_detalles', function (Blueprint $table) {
            $table->unsignedBigInteger('civil_concept_id')->nullable();
            $table->json('civil_concept_snapshot')->nullable();
            $table->foreignId('obra_civil_insumo_id')->nullable()->constrained('obra_civil_insumos');
            $table->json('obra_civil_insumo_snapshot')->nullable();
            $table->string('legacy_prod_id')->nullable();
            $table->string('notas')->nullable();
            $table->unsignedBigInteger('tipo_retencion_id')->nullable();
            $table->unsignedBigInteger('sobreprecio_autorizado_por')->nullable();
            $table->timestamp('sobreprecio_autorizado_at')->nullable();
            foreach (['iva', 'iva_importe_manual', 'otros_impuestos', 'retenciones', 'retencion_porcentaje'] as $field) {
                $table->decimal($field, 12, 2)->nullable();
            }
        });
        (require database_path('migrations/2026_12_03_000600_mark_purchase_items_outside_civil_explosion.php'))->up();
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

    public function test_new_requisition_appears_in_the_bell_for_authorized_reviewers(): void
    {
        $permission = Permission::create(['name' => 'requisiciones.autorizar.access', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'Revisor de requisiciones', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        DB::table('users')->insert([
            ['id' => 3, 'name' => 'Autorizador directo'],
            ['id' => 4, 'name' => 'Autorizador con excepción'],
            ['id' => 5, 'name' => 'Sin permiso'],
        ]);
        $requester = $this->buyer();
        $requester->givePermissionTo($permission);
        $reviewerByRole = User::findOrFail(2)->assignRole($role);
        $reviewerByPermission = User::findOrFail(3)->givePermissionTo($permission);
        $denied = User::findOrFail(4)->assignRole($role);
        $denied->deniedPermissions()->attach($permission->id, ['effect' => 'deny']);

        $this->actingAs($requester);
        $obra = Obra::findOrFail(41);
        app(ObraRequisicionController::class)->store($this->request($this->insumo('PZA')), $obra);
        $requisicion = ObraRequisicion::query()->sole();

        $this->assertDatabaseCount('notifications', 2);
        foreach ([$reviewerByRole, $reviewerByPermission] as $reviewer) {
            $notification = $reviewer->unreadNotifications()->sole();
            $this->assertSame('obra_requisicion_creada', $notification->data['tipo']);
            $this->assertStringContainsString($requisicion->folio, $notification->data['mensaje']);
            $this->assertStringContainsString($obra->nombre, $notification->data['mensaje']);
            $this->assertSame(route('obras.requisiciones.show', [$obra, $requisicion]), $notification->data['url']);
        }
    }

    public function test_notification_rules_apply_role_selection_and_effective_user_overrides(): void
    {
        $event = 'obra_requisicion_creada';
        $permission = Permission::create(['name' => 'requisiciones.autorizar.access', 'guard_name' => 'web']);
        $admin = User::findOrFail(1)->assignRole(Role::create(['name' => 'admin', 'guard_name' => 'web']));
        $role = Role::create(['name' => 'Revisor de obra', 'guard_name' => 'web'])->givePermissionTo($permission);
        DB::table('users')->insert([
            ['id' => 3, 'name' => 'Autorizador invitado'],
            ['id' => 4, 'name' => 'Sin acceso'],
            ['id' => 5, 'name' => 'Otro autorizador'],
        ]);
        $muted = User::findOrFail(2)->assignRole($role);
        $included = User::findOrFail(3)->givePermissionTo($permission);
        $other = User::findOrFail(5)->givePermissionTo($permission);

        $rule = route('empresa_config.notifications.update', $event);
        $this->actingAs($other)->put($rule, ['mode' => 'roles', 'roles' => [$role->id]])->assertForbidden();
        $this->actingAs($admin)->put($rule, ['mode' => 'roles', 'roles' => [$role->id]])->assertRedirect();
        foreach ([2 => 'mute', 3 => 'receive', 4 => 'receive'] as $userId => $preference) {
            $this->put(route('usuarios.notifications.update', $userId), [
                'overrides' => [$event => $preference],
            ])->assertRedirect();
        }

        app(ObraRequisicionController::class)->store($this->request($this->insumo('PZA')), Obra::findOrFail(41));
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame('obra_requisicion_creada', $included->unreadNotifications()->sole()->data['tipo']);
        $this->assertFalse($muted->unreadNotifications()->exists());

        $this->put($rule, ['mode' => 'roles'])->assertRedirect();
        $recipients = app(\App\Services\NotificationRecipients::class);
        $this->assertSame([3], $recipients->resolve($event, [$other])->pluck('id')->all());
        $this->put($rule, ['mode' => 'default'])->assertRedirect();
        $this->assertEqualsCanonicalizing([3, 5], $recipients->resolve($event, [$other])->pluck('id')->all());
    }

    public function test_material_creation_queues_an_email_with_the_authenticated_review_link(): void
    {
        config([
            'services.alertas_mail.provider' => 'graph',
            'services.alertas_mail.microsoft_graph.user' => 'avisos@example.test',
            'services.facturacion_mail.microsoft_graph.tenant_id' => 'tenant-test',
            'services.facturacion_mail.microsoft_graph.client_id' => 'client-test',
            'services.facturacion_mail.microsoft_graph.client_secret' => 'secret-test',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['access_token' => 'test-token']),
            'https://graph.microsoft.com/v1.0/users/*/sendMail' => Http::response('', 202),
        ]);
        $this->actingAs($this->buyer());
        $obra = Obra::findOrFail(41);
        $insumo = $this->insumo('PZA');
        app(ObraRequisicionController::class)->store($this->request($insumo), $obra);
        $requisicion = ObraRequisicion::query()->sole();
        $this->assertDatabaseCount('jobs', 1);
        Http::assertNothingSent();

        URL::forceRootUrl('http://localhost/v2/public');
        try {
            Queue::connection('database')->pop(EnviarAvisoRequisicionMaterial::COLA)->fire();
        } finally {
            URL::forceRootUrl(null);
        }
        $link = '/v2/public/obras/'.$obra->id.'/requisiciones/'.$requisicion->id;
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'avisos%40example.test/sendMail')
            && $request['message']['toRecipients'] === [['emailAddress' => ['address' => 'pilas@riveraco.com.mx']]]
            && str_contains($request['message']['subject'], $requisicion->folio)
            && str_contains($request['message']['body']['content'], $obra->nombre)
            && str_contains($request['message']['body']['content'], $link.'"')
            && $request['message']['internetMessageHeaders'] === [['name' => 'X-Rivera-Notification', 'value' => 'requisicion-material']]);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame(MailFollowupClassifier::IGNORE, app(MailFollowupClassifier::class)
            ->classify('Nueva requisición de material', '', ['x-rivera-notification' => 'requisicion-material'])['clasificacion']);
    }

    public static function tiposDeObraConExplosion(): array
    {
        return ['Civil' => ['OBRA_CIVIL'], 'Pilas' => ['PILAS']];
    }

    #[DataProvider('tiposDeObraConExplosion')]
    public function test_civil_material_goes_through_requisition_purchase_and_receipt(string $tipoObra): void
    {
        DB::table('obras')->where('id', 41)->update(['tipo_obra' => $tipoObra]);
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
        $sugerencias = app(OrdenCompraController::class)
            ->buscarInsumosObra(Request::create('/', 'GET', ['q' => $insumo->codigo]), $orden)->getData(true);
        $this->assertSame([$insumo->id], array_column($sugerencias, 'obra_civil_insumo_id'));
        DB::transaction(fn () => $compras->cargar($orden, $compras->bloquear(41, $requisicion->id)));
        $detalle = $orden->detalles()->where('obra_requisicion_detalle_id', $partida->id)->sole();
        $this->assertSame($insumo->id, $detalle->obra_civil_insumo_id);
        $this->assertNull($detalle->producto_id);
        $this->assertSame('C-001', $detalle->obra_civil_insumo_snapshot['codigo']);
        $this->assertSame($requisicion->solicitudCompra->id, $orden->fresh()->solicitud_compra_requisicion_id);
        $this->assertTrue($compras->solicitudesPendientes()->isEmpty());

        $ordenes = app(OrdenCompraController::class);
        $notificaciones = $this->mock(OrdenCompraNotificationService::class);
        $notificaciones->shouldReceive('autorizada')->once();
        $this->mock(MantenimientoCompraEstadoService::class)->shouldReceive('sincronizar')->once();
        $ordenes->autorizar(Request::create('/', 'POST'), $orden->id, $notificaciones);
        $this->assertSame('BORRADOR', $orden->fresh()->estado);
        $this->assertStringContainsString('Captura el precio', session('error'));

        $capturaCompra = app(OrdenCompraDetalleController::class);
        $capturaCompra->store(StoreOrdenCompraDetalleRequest::create('/', 'POST', [
            'fuente_material' => 'explosion', 'obra_civil_insumo_id' => $insumo->id,
            'descripcion' => $insumo->concepto, 'unidad' => 'PZA', 'cantidad' => 3,
            'precio_unitario' => 50, 'notas' => 'Merma de obra',
        ]), $orden->id);
        $respuesta = $capturaCompra->store(StoreOrdenCompraDetalleRequest::create('/', 'POST', [
            'fuente_material' => 'catalogo', 'producto_id' => 1, 'fuera_explosion_civil' => true,
            'descripcion' => 'Producto del almacen', 'unidad' => 'PZA', 'cantidad' => 4,
            'precio_unitario' => 80, 'notas' => 'Material complementario',
        ], [], [], ['HTTP_ACCEPT' => 'application/json']), $orden->id);
        $adicionalCivil = $orden->detalles()->whereNull('obra_requisicion_detalle_id')->where('obra_civil_insumo_id', $insumo->id)->sole();
        $adicionalCatalogo = $orden->detalles()->where('notas', 'Material complementario')->sole();
        $this->assertNull($adicionalCivil->producto_id);
        $this->assertNull($adicionalCatalogo->obra_requisicion_detalle_id);
        $this->assertSame(1, $adicionalCatalogo->producto_id);
        $this->assertTrue($adicionalCatalogo->fuera_explosion_civil);
        $this->assertSame(201, $respuesta->getStatusCode());
        $this->assertSame($adicionalCatalogo->id, $respuesta->getData(true)['id']);
        $this->assertStringContainsString('Material complementario', $respuesta->getData(true)['fila']);
        $this->assertStringContainsString('js-precio-oc-input', $respuesta->getData(true)['fila']);
        $balances = app(ObraCivilInsumoBalanceService::class);
        $this->assertEquals(0.0, $balances->extrasUsadosPorObra($obra->id));
        $this->assertSame($adicionalCatalogo->descripcion, $balances->extrasPorObra($obra->id)->sole()->descripcion);
        $this->assertSame('2.000', $detalle->fresh()->cantidad);

        $detalle->update(['precio_unitario' => 50, 'importe' => 100]);
        $ordenes->autorizar(Request::create('/', 'POST'), $orden->id, $notificaciones);
        $this->assertSame('AUTORIZADA', $orden->fresh()->estado, (string) session('error'));
        $this->mock(ObraCivilMaterialRequestIndexService::class)->shouldReceive('pendingQuantitiesByInsumo')->once()->andReturn(collect());
        $pantalla = app(ObraCivilController::class)->insumos(Request::create('/', 'GET'), $obra)->getData();
        $this->assertEquals(320.0, $pantalla['insumoStats']['extras_usados']);
        $this->assertEquals(570.0, $pantalla['insumoStats']['usado_total']);
        $this->assertSame('Material complementario', $pantalla['insumosExtras']->first()->notas);
        $pendientes = app(CompraRecepcionDirectaPartidasService::class)->pendientes($orden->fresh());
        $this->assertTrue($pendientes->firstWhere('id', $detalle->id)['es_insumo_civil']);

        $recepciones = app(CompraRecepcionDirectaService::class);
        $recibo = $this->receiptInput(1);
        $recibo['partidas'][0]['orden_compra_detalle_id'] = $detalle->id;
        $recepcionCivil = $recepciones->confirmar($orden, $recibo, $buyer);
        $this->assertSame('1.000', $partida->fresh()->cantidad_surtida);
        $this->assertSame('surtida_parcial', $partida->fresh()->estado);
        $this->assertNull($recepcionCivil->detalles()->sole()->producto_id);
        $this->assertNull($recepcionCivil->salida_documento_id);
        $this->assertDatabaseCount('inventario_documentos', 0);
        $this->assertDatabaseCount('inventario_movimientos', 0);

        $reciboMixto = $this->receiptInput(1);
        $reciboMixto['partidas'][0]['orden_compra_detalle_id'] = $adicionalCatalogo->id;
        $reciboMixto['partidas'][] = $recibo['partidas'][0];
        $reciboMixto['partidas'][] = ['orden_compra_detalle_id' => $adicionalCivil->id, 'cantidad_recibida' => 3];
        $recepcionMixta = $recepciones->confirmar($orden, $reciboMixto, $buyer);
        $this->assertSame('2.000', $partida->fresh()->cantidad_surtida);
        $this->assertSame('2.000', $detalle->fresh()->cantidad_recibida);
        $this->assertSame('surtida', $partida->fresh()->estado);
        $this->assertSame(3, $recepcionMixta->detalles()->count());
        $this->assertSame('3.000', $adicionalCivil->fresh()->cantidad_recibida);
        $this->assertSame('1.000', $adicionalCatalogo->fresh()->cantidad_recibida);
        $this->assertDatabaseCount('inventario_movimientos', 2);

        $reversion = app(CompraRecepcionDirectaReversionService::class);
        $reversion->revertir($recepcionCivil, $buyer, 'Correccion de recepcion civil');
        $this->assertSame('1.000', $partida->fresh()->cantidad_surtida);
        $this->assertDatabaseCount('inventario_movimientos', 2);
        $reversion->revertir($recepcionMixta, $buyer, 'Correccion de recepcion mixta');
        $this->assertSame('0.000', $partida->fresh()->cantidad_surtida);
        $this->assertSame('0.000', $detalle->fresh()->cantidad_recibida);
        $this->assertSame('0.000', $adicionalCivil->fresh()->cantidad_recibida);
        $this->assertSame('0.000', $adicionalCatalogo->fresh()->cantidad_recibida);
        $this->assertDatabaseCount('inventario_movimientos', 4);
    }

    public function test_una_obra_de_pilas_puede_elegir_el_catalogo_de_almacen(): void
    {
        DB::table('obras')->where('id', 41)->update(['tipo_obra' => 'PILAS']);
        $obra = Obra::findOrFail(41);
        $this->actingAs($this->buyer());
        $controller = app(ObraRequisicionController::class);
        $catalogo = fn (int $desdeInsumos) => $controller->catalogo(
            Request::create('/', 'GET', ['tipo_id' => 1, 'desde_insumos' => $desdeInsumos]), $obra
        )->getData(true);

        try {
            $catalogo(1);
            $this->fail('Una obra de Pilas sin una carga activa no debe usar la explosión.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('desde_insumos', $exception->errors());
        }

        $insumo = $this->insumo('PZA');
        $this->assertSame([$insumo->id], array_column($catalogo(1)['items'], 'obra_civil_insumo_id'));
        $almacen = $catalogo(0);
        $this->assertSame('producto', $almacen['tipo']['item_type']);
        $this->assertNotEmpty($almacen['items']);
        $controller->store(Request::create('/', 'POST', [
            'tipo_requisicion_id' => 1,
            'partidas' => [['item_id' => $almacen['items'][0]['id'], 'cantidad_solicitada' => 1]],
        ]), $obra);

        $requisicion = ObraRequisicion::query()->sole();
        $this->assertFalse($requisicion->esDeInsumosCiviles());
        $this->assertSame('producto', $requisicion->detalles()->sole()->item_type);
        $this->assertNull($requisicion->detalles()->sole()->obra_civil_insumo_id);
    }

    public function test_autorizar_exige_permiso_y_un_revisor_distinto_del_solicitante(): void
    {
        Queue::fake();
        $obra = Obra::findOrFail(41);
        $solicitante = User::findOrFail(1);
        $revisor = User::findOrFail(2);
        $this->actingAs($solicitante);
        app(ObraRequisicionController::class)->store($this->request($this->insumo('PZA')), $obra);
        $req = ObraRequisicion::sole();
        $detalle = $req->detalles()->sole();
        $url = route('obras.requisiciones.autorizar', [$obra, $req]);
        $datos = ['cantidades' => [$detalle->id => 2]];
        $this->actingAs($revisor)->postJson($url, $datos)->assertForbidden();
        $permiso = Permission::create(['name' => 'requisiciones.autorizar.access', 'guard_name' => 'web']);
        $rol = Role::create(['name' => 'Revisor de prueba', 'guard_name' => 'web']);
        $rol->givePermissionTo($permiso);
        $this->actingAs($solicitante->assignRole($rol))->postJson($url, $datos)
            ->assertUnprocessable()->assertJsonValidationErrors('autorizacion');
        $this->assertEquals(0, (float) $detalle->fresh()->cantidad_autorizada);
        $this->actingAs($revisor->assignRole($rol))->postJson($url, $datos)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(2, $detalle->fresh()->cantidad_autorizada);
    }

    public function test_pilas_permite_pedir_materiales_fuera_de_catalogo_sin_crear_productos(): void
    {
        Queue::fake();
        $this->actingAs($this->buyer());
        DB::table('empresa_requisicion_tipos')->insert([
            'id' => 2, 'almacen_id' => 1, 'origen_catalogo' => 'manual', 'item_type' => 'manual',
            'numero_catalogo' => '05', 'requiere_catalogo' => false, 'permite_manual' => true, 'activo' => true,
        ]);
        $obra = Obra::findOrFail(41);
        $controller = app(ObraRequisicionController::class);
        $solicitar = fn (array $datos) => $controller->store(Request::create('/', 'POST', $datos), $obra);
        $manual = ['tipo_requisicion_id' => 2, 'manuales' => [
            ['descripcion' => 'Adaptador especial', 'unidad' => 'PZA', 'cantidad' => 2],
            ['descripcion' => 'Manguera a medida', 'unidad' => 'M', 'cantidad' => '3.125'],
        ]];
        try {
            $solicitar($manual);
            $this->fail('Civil solo acepta insumos de su obra.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tipo_requisicion_id', $e->errors());
        }
        DB::table('obras')->where('id', 41)->update(['tipo_obra' => 'PILAS']);
        $obra->refresh();
        $this->assertFalse($obra->admiteExplosionInsumos());
        foreach ([['tipo_requisicion_id' => 2], ['tipo_requisicion_id' => 1] + $manual] as $invalida) {
            try {
                $solicitar($invalida);
                $this->fail('No debe crearse un folio vacío o con origen incorrecto.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('manuales', $e->errors());
            }
        }
        $this->assertDatabaseCount('obra_requisiciones', 0);
        $productos = DB::table('productos')->count();
        $solicitar($manual);
        $this->insumo('PZA');
        $this->assertTrue($obra->admiteExplosionInsumos());
        $solicitar($manual);
        $this->assertDatabaseCount('obra_requisiciones', 2);
        foreach (ObraRequisicion::all() as $requisicion) {
            $lineas = $requisicion->detalles()->orderBy('id')->get();
            $this->assertCount(2, $lineas);
            $this->assertSame('manual', $lineas[0]->item_type);
            $this->assertNull($lineas[0]->item_id);
            $this->assertNull($lineas[0]->obra_civil_insumo_id);
            $this->assertSame('Adaptador especial', $lineas[0]->descripcion);
            $this->assertSame('M', $lineas[1]->unidad);
            $this->assertEquals(3.125, $lineas[1]->cantidad_solicitada);
            $revisor = $this->buyer();
            $revisor->id = 2;
            app(AutorizarRequisicionService::class)->autorizar(41, $requisicion->id, $revisor, [
                $lineas[0]->id => 2, $lineas[1]->id => '3.125',
            ]);
            $this->assertEquals(2, $lineas[0]->fresh()->cantidad_autorizada);
            $this->assertNull($requisicion->fresh()->solicitudCompra);
        }
        $this->assertDatabaseCount('productos', $productos);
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
        $this->assertDatabaseCount('jobs', 0);

        DB::table('inventario_stock')->delete();
        $catalogo = $controller->catalogo(Request::create('/', 'GET', ['tipo_id' => 1, 'desde_insumos' => 1]), Obra::findOrFail(41));
        $this->assertSame([$insumo->id], array_column($catalogo->getData(true)['items'], 'id'));
        $controller->store($this->request($insumo), Obra::findOrFail(41));
        $this->assertSame('M3', ObraRequisicion::query()->sole()->detalles()->sole()->unidad);
    }

    public function test_rebar_is_requested_and_authorized_in_pieces_but_purchased_in_kilos(): void
    {
        $insumo = $this->insumo('TON');
        $insumo->update(['codigo' => '0415', 'concepto' => 'Acero de refuerzo Fy 4200', 'cantidad_presupuestada' => 1]);
        $grupo = DB::table('obra_civil_material_groups')->insertGetId([
            'code' => 'acero_refuerzo_fy4200', 'name' => 'Acero de refuerzo Fy 4200', 'family' => 'acero',
            'source_codes' => json_encode(['0415']), 'budget_units' => json_encode(['TON']),
        ]);
        $primera = $this->varilla($grupo, 'VAR-3', 'Varilla #3 de 12 m', 6.72);
        $segunda = $this->varilla($grupo, 'VAR-4', 'Varilla #4 de 12 m', 11.88);
        $obra = Obra::findOrFail(41);
        $buyer = $this->buyer();
        $buyer->shouldReceive('canAny')->andReturn(true);
        $this->actingAs($buyer);
        $controller = app(ObraRequisicionController::class);
        $catalogo = $controller->catalogo(Request::create('/', 'GET', ['tipo_id' => 1, 'desde_insumos' => 1]), $obra)->getData(true);
        $this->assertSame([$primera, $segunda], array_column($catalogo['items'][0]['presentaciones'], 'id'));

        $controller->store(Request::create('/', 'POST', [
            'tipo_requisicion_id' => 1, 'desde_insumos' => 1,
            'partidas' => [
                ['item_id' => $insumo->id, 'material_comercial_id' => $primera, 'cantidad_solicitada' => 10],
                ['item_id' => $insumo->id, 'material_comercial_id' => $segunda, 'cantidad_solicitada' => 5],
            ],
        ]), $obra);
        $requisicion = ObraRequisicion::query()->sole();
        $partidas = $requisicion->detalles()->orderBy('id')->get();
        $this->assertSame(['67.200', '59.400'], $partidas->pluck('cantidad_solicitada')->all());
        $this->assertSame(['KG', 'KG'], $partidas->pluck('unidad')->all());

        $revisor = $this->buyer();
        $revisor->id = 2;
        app(AutorizarRequisicionService::class)->autorizar(41, $requisicion->id, $revisor, [], [$partidas[0]->id => 8, $partidas[1]->id => 5]);
        $compras = app(CompraDesdeRequisicionService::class);
        $orden = OrdenCompra::findOrFail(1);
        $orden->update(['estado' => 'BORRADOR']);
        DB::transaction(fn () => $compras->cargar($orden, $compras->bloquear(41, $requisicion->id)));
        $lineas = $orden->detalles()->whereNotNull('obra_requisicion_detalle_id')->orderBy('id')->get();
        $this->assertSame(['53.760', '59.400'], $lineas->pluck('cantidad')->all());
        $this->assertSame(['KG', 'KG'], $lineas->pluck('unidad')->all());
        $this->assertSame(8.0, $lineas[0]->presentacionCotizacion()['piezas']);
        $this->assertSame('KG', $lineas[0]->presentacionCotizacion()['unidad']);

        $cotizacion = UpdateOrdenCompraDetalleRequest::create('/', 'PUT', [
            'unidad_cotizacion' => 'TON', 'cantidad_cotizada' => '0.054', 'precio_unitario' => '15500', 'articulo_proveedor' => '179194',
        ]);
        app(OrdenCompraDetalleController::class)->update($cotizacion, $orden->id, $lineas[0]->id);
        $detalle = $lineas[0]->fresh();
        $this->assertSame('15.5000', $detalle->precio_unitario);
        $this->assertSame('53.760', $detalle->cantidad);
        $this->assertEqualsWithDelta(0.24, $detalle->obra_civil_insumo_snapshot['cotizacion_proveedor']['diferencia_kg'], 0.0001);
        $this->assertSame('179194', $detalle->obra_civil_insumo_snapshot['cotizacion_proveedor']['articulo']);
        $this->assertSame('KG', $detalle->presentacionCotizacion()['unidad']);

        $precioOc = UpdateOrdenCompraDetalleRequest::create('/', 'PUT', [
            'descripcion' => $detalle->descripcion, 'cantidad' => $detalle->cantidad,
            'unidad' => 'KG', 'precio_unitario' => '16.25',
        ], [], [], ['HTTP_ACCEPT' => 'application/json']);
        app(OrdenCompraDetalleController::class)->update($precioOc, $orden->id, $detalle->id);
        $this->assertSame('16.2500', $detalle->fresh()->precio_unitario);
        $this->assertSame('53.760', $detalle->fresh()->cantidad);
        $this->assertEqualsWithDelta(873.60, (float) $detalle->fresh()->importe, 0.0001);

        $controllerCompra = app(OrdenCompraDetalleController::class);
        try {
            $controllerCompra->ajustarCantidad(Request::create('/', 'PATCH', ['cantidad_ajuste' => '86.290']), $orden->id, $detalle->id);
            $this->fail('Debe pedir un motivo del ajuste.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('motivo_ajuste_cantidad', $error->errors());
        }
        $this->assertSame('53.760', $detalle->fresh()->cantidad);

        $ajusteMenor = Request::create('/', 'PATCH', ['cantidad_ajuste' => '45.000', 'motivo_ajuste_cantidad' => 'Menor peso cotizado']);
        $controllerCompra->ajustarCantidad($ajusteMenor, $orden->id, $detalle->id);
        $this->assertSame('45.000', $detalle->fresh()->cantidad);
        $this->assertEqualsWithDelta(8.76, $compras->solicitudesPendientes()->sole()['materiales']->sole()['cantidad'], 0.00001);

        $ajuste = Request::create('/', 'PATCH', ['cantidad_ajuste' => '86.290', 'motivo_ajuste_cantidad' => 'Peso de la cotización']);
        $controllerCompra->ajustarCantidad($ajuste, $orden->id, $detalle->id);
        $ajustada = $detalle->fresh();
        $this->assertSame('86.290', $ajustada->cantidad);
        $this->assertSame('53.760', $ajustada->cantidad_antes_ajuste);
        $this->assertSame('Peso de la cotización', $ajustada->motivo_ajuste_cantidad);
        $this->assertSame('1402.21', $ajustada->importe);
        $this->assertSame(8.0, $ajustada->presentacionCotizacion()['piezas']);
        $this->assertTrue($compras->solicitudesPendientes()->isEmpty());

        $orden->update(['estado' => 'AUTORIZADA']);
        $this->assertEqualsWithDelta(0.14569, app(ObraCivilInsumoBalanceService::class)->summary($insumo)['used_quantity'], 0.00001);
        $recepciones = app(CompraRecepcionDirectaService::class);
        $recibo = $this->receiptInput(53.76);
        $recibo['partidas'][0]['orden_compra_detalle_id'] = $detalle->id;
        $primeraEntrega = $recepciones->confirmar($orden, $recibo, $buyer);
        $sobrante = $this->receiptInput(32.53);
        $sobrante['partidas'][0]['orden_compra_detalle_id'] = $detalle->id;
        $segundaEntrega = $recepciones->confirmar($orden, $sobrante, $buyer);
        $this->assertSame('86.290', $detalle->fresh()->cantidad_recibida);
        $this->assertSame('53.760', $partidas[0]->fresh()->cantidad_surtida);
        $this->assertSame('53.760', $partidas[0]->fresh()->cantidad_autorizada);

        $reversion = app(CompraRecepcionDirectaReversionService::class);
        $reversion->revertir($primeraEntrega, $buyer, 'Correccion del primer recibo');
        $this->assertSame('32.530', $partidas[0]->fresh()->cantidad_surtida);
        $reversion->revertir($segundaEntrega, $buyer, 'Correccion del segundo recibo');
        $this->assertSame('0.000', $partidas[0]->fresh()->cantidad_surtida);
    }

    public function test_editing_price_updates_line_and_order_totals_with_automatic_or_manual_tax(): void
    {
        $orden = OrdenCompra::findOrFail(1);
        $orden->update(['estado' => 'BORRADOR', 'iva' => 16]);
        $detalle = $orden->detalles()->sole();
        $detalle->update(['cantidad' => 7846, 'unidad' => 'KG', 'precio_unitario' => 15500, 'iva' => 16, 'importe' => 121613000]);
        foreach ([[5333, 15.5, 82661.50], [2, 2026.76, 4053.52], [20, 112, 2240]] as [$cantidad, $precio, $subtotal]) {
            $orden->detalles()->create([
                'producto_id' => 1, 'descripcion' => 'Material', 'unidad' => 'PZA',
                'cantidad' => $cantidad, 'precio_unitario' => $precio, 'iva' => 16, 'importe' => $subtotal,
            ]);
        }

        $datos = [
            'producto_id' => 1, 'descripcion' => 'Varilla', 'cantidad' => 7846, 'unidad' => 'KG',
            'iva' => 16, 'precio_unitario' => '15.50', 'iva_importe_manual' => '',
        ];
        $controller = app(OrdenCompraDetalleController::class);
        $editar = fn (array $campos) => $controller->update(UpdateOrdenCompraDetalleRequest::create(
            '/', 'PUT', $campos + $datos, [], [], ['HTTP_ACCEPT' => 'application/json']
        ), $orden->id, $detalle->id)->getData(true);

        $resultado = $editar([]);
        $this->assertNull($detalle->fresh()->iva_importe_manual);
        $this->assertEquals(121613.00, $resultado['detalle']['subtotal']);
        $this->assertEquals(19458.08, $resultado['detalle']['iva_efectivo']);
        $this->assertEquals(141071.08, $resultado['detalle']['total']);
        $this->assertEquals(244258.90, $resultado['total_orden']);
        $this->assertEquals(244258.90, $orden->fresh()->total);
        $this->assertEquals(16, $orden->fresh()->iva);

        $manual = $editar(['iva_importe_manual' => '0.00']);
        $this->assertSame('0.00', $detalle->fresh()->iva_importe_manual);
        $this->assertEquals(121613.00, $manual['detalle']['total']);
        $this->assertEquals(244258.90, $editar([])['total_orden']);
    }

    private function varilla(int $grupo, string $sku, string $descripcion, float $peso): int
    {
        return DB::table('obra_civil_commercial_materials')->insertGetId([
            'obra_civil_material_group_id' => $grupo, 'sku' => $sku, 'descripcion' => $descripcion,
            'unidad_compra' => 'PZA', 'conversion_type' => 'fixed_weight_per_piece', 'peso_por_pieza' => $peso,
        ]);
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
