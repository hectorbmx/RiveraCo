<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CatalogoPila;
use App\Models\Cliente;
use App\Models\Obra;
use App\Models\ObraPlaneacionGasto;
use App\Models\ObraTipoConfiguracion;
use App\Models\OrdenCompra;
use App\Models\Presupuesto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ObraPerforacionesPresupuestoTest extends TestCase
{
    public function test_traslada_las_perforaciones_aprobadas_y_alimenta_el_avance_de_la_obra(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));

        DB::beginTransaction();
        try {
            $usuario = User::factory()->create();
            $usuario->assignRole(Role::findOrCreate('super-admin', 'web'));
            $usuario->givePermissionTo(Permission::findOrCreate('presupuestos.approve.access', 'web'));
            $this->actingAs($usuario);
            ObraTipoConfiguracion::updateOrCreate(['tipo_obra' => 'PILAS'], [
                'label' => 'Pilas', 'prefijo' => 'PI', 'activo' => true,
            ]);
            $tipos = [['P1', 100, 24, 16.4], ['P2', 120, 135, 16.9], ['P3', 150, 100, 17.2]];
            foreach ($tipos as [, $diametro]) {
                CatalogoPila::updateOrCreate(['codigo' => 'PI' . $diametro], [
                    'descripcion' => 'Pila de ' . $diametro . ' cm', 'diametro_cm' => $diametro, 'activa' => true,
                ]);
            }
            $cliente = Cliente::create(['nombre_comercial' => 'Cliente de perforaciones']);
            $this->post(route('presupuesto.store'), [
                'tipo' => 'PILAS', 'cliente_id' => $cliente->id, 'nombre_obra' => 'Obra desde VOL',
            ])->assertRedirect();
            $presupuesto = Presupuesto::where('cliente_id', $cliente->id)->sole();
            $presupuesto->forceFill(['consecutivo_cliente' => 1])->save();
            $version = $presupuesto->versiones()->create([
                'revision' => 0, 'creado_por' => $usuario->id, 'total_venta' => '1000.00',
                'datos' => [
                    'cliente' => ['id' => $cliente->id],
                    'presupuesto' => ['nombre_obra' => 'Obra desde VOL'],
                    'presentacion' => ['subtotal' => '1000.00'],
                    'vol' => [
                        'filas' => array_map(fn ($fila) => [
                            'pila' => ['tipo' => $fila[0], 'diametro' => $fila[1] / 100, 'piezas' => $fila[2]],
                            'vol' => ['longitud' => $fila[3]],
                        ], $tipos),
                        'totales' => ['metros_lineales' => 4395.10],
                    ],
                ],
            ]);

            $aprobar = route('presupuesto.versiones.aprobar', [$presupuesto, $version]);
            $this->post($aprobar, ['tipo_obra' => 'PILAS'])->assertRedirect();
            $obra = $presupuesto->fresh()->obraGenerada;
            $this->assertInstanceOf(Obra::class, $obra);
            $this->assertSame('1000.00', (string) $obra->monto_contratado);
            $this->assertSame(3, $obra->pilas()->count());
            $this->post($aprobar, ['tipo_obra' => 'PILAS'])->assertRedirect(route('obras.edit', $obra));
            $this->assertSame(3, $obra->pilas()->count());

            $obra->pilas()->delete();
            $tabPilas = route('obras.edit', ['obra' => $obra, 'tab' => 'pilas']);
            $this->get($tabPilas)->assertOk()->assertSee('Cargar perforaciones del presupuesto aprobado');
            $cargar = route('obras.pilas.presupuesto', $obra);
            $this->post($cargar)->assertRedirect($tabPilas);
            $this->postJson($cargar)->assertUnprocessable()->assertJsonValidationErrors('perforaciones');

            $asignadas = $obra->pilas()->orderBy('numero_pila')->get();
            $this->assertSame([1, 2, 3], $asignadas->pluck('numero_pila')->map(fn ($numero) => (int) $numero)->all());
            $this->assertSame(['PI100', 'PI120', 'PI150'], $asignadas->pluck('tipo')->all());
            $this->assertSame([24, 135, 100], $asignadas->pluck('cantidad_programada')->all());
            $this->assertSame(['16.40', '16.90', '17.20'], $asignadas->pluck('profundidad_proyecto')->all());
            $this->assertStringContainsString('Tipo VOL P1', $asignadas->first()->notas);
            $this->get($tabPilas)->assertOk()->assertSee('PI120')->assertDontSee('Cargar perforaciones del presupuesto aprobado');
            $this->get(route('obras.edit', $obra))->assertOk()
                ->assertSee('0.00 / 4,395.10 m (0%)')->assertSee('0 / 259 pilas (0%)');

            $concepto = ObraPlaneacionGasto::create([
                'obra_id' => $obra->id, 'partida' => 'Traslados', 'concepto' => 'Flete de maquinaria',
                'numero_semana' => 0, 'monto_programado' => 1500,
            ]);
            $conceptoSemanal = ObraPlaneacionGasto::create([
                'obra_id' => $obra->id, 'partida' => 'Traslados', 'concepto' => 'Proyección de la semana',
                'numero_semana' => 1, 'monto_programado' => 600,
            ]);
            $area = Area::firstOrCreate(['codigo' => 'PI'], ['nombre' => 'PILAS']);
            $usuario->givePermissionTo(Permission::findOrCreate('ordenes_compra.create.access', 'web'));
            $usuario->givePermissionTo(Permission::findOrCreate('ordenes_compra.authorize.access', 'web'));

            $crearCompra = route('ordenes_compra.create', ['obra_id' => $obra->id]);
            $this->get(route('obras.edit', ['obra' => $obra, 'tab' => 'ordenes-compra']))
                ->assertOk()->assertSee($crearCompra);
            $this->get($crearCompra)->assertOk()
                ->assertSee('value="' . $obra->id . '" data-tipo-obra="PILAS" selected', false);

            foreach ([$obra->nombre, $obra->clave_obra] as $termino) {
                $this->getJson(route('ordenes_compra.obras.buscar', ['q' => $termino]))
                    ->assertOk()->assertJsonFragment(['id' => $obra->id, 'nombre' => $obra->nombre, 'tipo_obra' => 'PILAS']);
            }
            $this->getJson(route('ordenes_compra.obras.buscar', ['q' => '%_']))->assertOk()->assertExactJson([]);

            Notification::fake();
            $datosOc = [
                'area_id' => $area->id, 'obra_id' => $obra->id,
                'moneda' => 'MXN', 'fecha' => now()->toDateString(), 'gastos_sin_factura' => true,
            ];
            $this->postJson(route('ordenes_compra.store'), $datosOc + ['planeacion_gasto_id' => $conceptoSemanal->id])
                ->assertUnprocessable()->assertJsonValidationErrors('planeacion_gasto_id');
            $this->post(route('ordenes_compra.store'), $datosOc + ['planeacion_gasto_id' => $concepto->id])->assertRedirect();
            OrdenCompra::where('obra_id', $obra->id)->where('planeacion_gasto_id', $concepto->id)
                ->sole()->update(['estado' => 'AUTORIZADA', 'total' => 300]);
            foreach ([['VERIFICADA', 10], ['BORRADOR', 900], ['CANCELADA', 900]] as [$estado, $total]) {
                $oc = new OrdenCompra([
                    'obra_id' => $obra->id, 'area_id' => $area->id, 'folio' => 'PRUEBA-'.$obra->id.'-'.$estado,
                    'estado' => $estado, 'total' => $total, 'moneda' => 'USD', 'tipo_cambio' => 20,
                    'fecha' => now()->toDateString(),
                ]);
                $oc->planeacion_gasto_id = $concepto->id;
                $oc->save();
            }
            $this->getJson(route('ordenes_compra.partidas_obra', $obra->id))->assertOk()
                ->assertJsonCount(1)->assertJsonPath('0.id', $concepto->id)
                ->assertJsonPath('0.partida', 'Traslados')->assertJsonPath('0.concepto', 'Flete de maquinaria')
                ->assertJsonPath('0.gastado', 500)->assertJsonPath('0.disponible', 1000);
            $this->get(route('obras.edit', ['obra' => $obra, 'tab' => 'planeacion']))->assertOk()
                ->assertSee('Compras autorizadas')->assertSee('$500.00')->assertSee('$1,000.00');
        } finally {
            DB::rollBack();
        }
    }
}
