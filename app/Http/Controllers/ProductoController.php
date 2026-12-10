<?php

namespace App\Http\Controllers;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Almacen;
use App\Models\MantenimientoAbastecimiento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Support\Inventario\UnidadMedidaCatalogo;


class ProductoController extends Controller

{

     public function index(Request $request)
{
    // El catálogo de esta pantalla corresponde al almacén Giralda.
    // Huentitán conserva sus productos en el catálogo global, pero no debe
    // aparecer aquí ni inflar el total de existencias mostrado.
    $almacenGiralda = $this->almacenGiralda();

    $q = Producto::query()
        ->when($almacenGiralda, function ($query) use ($almacenGiralda) {
            $query->whereHas('inventarioStocks', function ($stockQuery) use ($almacenGiralda) {
                $stockQuery->where('almacen_id', $almacenGiralda->id);
            });
        }, function ($query) {
            // Si la configuración del almacén está incompleta, no mostrar
            // accidentalmente el catálogo global de Huentitán.
            $query->whereRaw('1 = 0');
        })
        ->withSum([
            'inventarioStocks as existencias' => function ($stockQuery) use ($almacenGiralda) {
                $stockQuery->where('almacen_id', $almacenGiralda?->id ?? 0);
            },
        ], 'stock_actual')
        ->orderBy('nombre');

    if ($request->filled('estado')) {
        if ($request->estado === 'activos') $q->where('activo', 1);
        if ($request->estado === 'inactivos') $q->where('activo', 0);
    }

    if ($request->filled('existencias')) {
        if ($request->existencias === 'con_existencia') $q->havingRaw('COALESCE(existencias, 0) > 0');
        if ($request->existencias === 'sin_existencia') $q->havingRaw('COALESCE(existencias, 0) = 0');
    }

    if ($request->filled('q')) {
        $term = trim($request->q);
        $q->where(function ($x) use ($term) {
            $x->where('nombre', 'like', "%{$term}%")
              ->orWhere('sku', 'like', "%{$term}%")
              ->orWhere('legacy_prod_id', 'like', "%{$term}%");
        });
    }

    $perPage = $request->integer('per_page', 20);
    $perPage = in_array($perPage, [20, 50, 100, 200], true) ? $perPage : 20;

    $productos = $q->paginate($perPage)->withQueryString();
    $ultimosMovimientos = DB::table('inventario_movimientos')
        ->where('almacen_id', $almacenGiralda?->id ?? 0)
        ->whereIn('producto_id', $productos->getCollection()->pluck('id'))
        ->select('producto_id')
        ->selectRaw("MAX(CASE WHEN tipo_movimiento = 'in' THEN fecha END) as ultima_entrada")
        ->selectRaw("MAX(CASE WHEN tipo_movimiento = 'out' THEN fecha END) as ultima_salida")
        ->groupBy('producto_id')->get()->keyBy('producto_id');

    $solicitudesAlmacenPendientes = MantenimientoAbastecimiento::query()
        ->where('tipo', MantenimientoAbastecimiento::TIPO_ALMACEN)
        ->whereIn('estado', ['pendiente', 'parcial'])
        ->whereHas('detalles', fn ($query) => $query
            ->whereColumn('cantidad_solicitada', '>', 'cantidad_atendida'))
        ->count();

    return view('productos.index', compact('productos', 'perPage', 'solicitudesAlmacenPendientes', 'ultimosMovimientos'));
}


    private function almacenGiralda(): ?Almacen
    {
        return Almacen::query()
            ->where(function ($query) {
                $query->where('nombre', 'like', '%Giralda%')
                    ->orWhere('codigo', 'like', '%GIRALDA%')
                    ->orWhere('codigo', 'like', 'GL%');
            })
            ->orderByDesc('activo')
            ->orderBy('id')
            ->first();
    }

    public function create()
    {
        $producto = new Producto();
        $producto->tipo = 'PRODUCTO';
        $producto->activo = 1;
        $unidades = UnidadMedidaCatalogo::opciones();
        return view('productos.create', compact('producto', 'unidades'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required','string','max:255'],
            'marca' => ['nullable','string','max:100'],
            'descripcion' => ['nullable','string','max:500'],
            'sku' => ['nullable','string','max:100','unique:productos,sku'],
            'unidad' => ['nullable', UnidadMedidaCatalogo::regla()],
            'tipo' => ['nullable','string','max:20'],
            'activo' => ['nullable','boolean'],
        ]);

        if ($request->boolean('alta_orden_compra')) {
            $existente = Producto::query()->where('nombre', trim($data['nombre']))->orderByDesc('activo')->first();
            if ($existente) {
                throw ValidationException::withMessages([
                    'nombre' => $existente->activo
                        ? 'Ya existe un producto activo con ese nombre. Selecciónalo en el catálogo.'
                        : 'Ya existe un producto inactivo con ese nombre. Revísalo en el catálogo antes de crear otro.',
                ]);
            }
        }

        $data['unidad'] = UnidadMedidaCatalogo::normalizar($data['unidad'] ?? null);
        $data['activo'] = (bool)($data['activo'] ?? 1);
        $data['tipo'] = $data['tipo'] ?? 'PRODUCTO';


        $almacenGiralda = $this->almacenGiralda();
        if (!$almacenGiralda) {
            throw ValidationException::withMessages([
                'nombre' => 'Configura el almacén Giralda antes de crear productos.',
            ]);
        }

        $producto = DB::transaction(function () use ($data, $almacenGiralda) {
            $producto = Producto::create($data);
            $producto->inventarioStocks()->create([
                'almacen_id' => $almacenGiralda->id,
                'stock_actual' => 0,
                'stock_reservado' => 0,
                'valor_total' => 0,
                'costo_promedio' => 0,
            ]);

            return $producto;
        });

        if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'producto' => [
                        'id' => $producto->id,
                        'nombre' => $producto->nombre,
                        'sku' => $producto->sku,
                        'unidad' => $producto->unidad,
                        'tipo' => $producto->tipo,
                    ]
                ]);
            }

        return redirect()
            // ->route('productos.edit', $producto->id)
            ->route('productos.edit', ['producto' => $producto->id, 'tab' => 'general'])

            ->with('success', 'Producto creado.');
    }

    // public function edit(Producto $producto, Request $request)
    //     {
    //         $tab = $request->get('tab', 'general');

    //         // Carga ligera por default
    //         if ($tab === 'proveedores') {
    //             $producto->load(['proveedores' => function ($q) {
    //                 $q->orderBy('nombre');
    //             }]);

    //             $proveedores = Proveedor::where('activo', 1)->orderBy('nombre')->get(['id','nombre','rfc']);
    //             return view('productos.edit', compact('producto', 'tab', 'proveedores', 'unidades'));

                
    //         }

    //         // costos: placeholder por ahora
    //         return view('productos.edit', compact('producto', 'tab'));
    //     }
    public function edit(Producto $producto, Request $request)
{
    $tab = $request->get('tab', 'general',);
    $unidades = UnidadMedidaCatalogo::opciones();
  $historialCostos = null;
    if ($tab === 'proveedores') {
        $producto->load(['proveedores' => function ($q) {
            $q->orderBy('nombre');
        }]);

        $proveedores = Proveedor::where('activo', 1)->orderBy('nombre')->get(['id','nombre','rfc']);
        return view('productos.edit', compact('producto', 'tab', 'proveedores', 'unidades'));
    }
    if ($tab === 'costos'){
        $historialCostos = DB::table('producto_proveedor_precios as h')
            ->join('proveedores as pr', 'pr.id', '=', 'h.proveedor_id')
            ->where('h.producto_id', $producto->id)
            ->orderByDesc('h.created_at')
            ->select([
                'h.id',
                'h.created_at',
                'h.precio',
                'h.moneda',
                'h.orden_compra_id',
                'pr.id as proveedor_id',
                'pr.nombre as proveedor_nombre',
                'pr.rfc as proveedor_rfc',
            ])
            ->paginate(25, ['*'], 'hist'); 
    }

    if ($tab === 'kardex') {
        $almacenId = $request->integer('almacen_id');
        $desde = $request->input('desde');
        $hasta = $request->input('hasta');

        $request->validate([
            'almacen_id' => ['nullable','integer'],
            'desde' => ['nullable','date'],
            'hasta' => ['nullable','date','after_or_equal:desde'],
        ]);

        $almacenes = DB::table('almacenes')->orderBy('nombre')->get(['id','nombre']);

        $q = DB::table('inventario_movimientos as m')
            ->leftJoin('almacenes as a', 'a.id', '=', 'm.almacen_id')
            ->leftJoin('inventario_documentos as d', 'd.id', '=', 'm.documento_id')
            ->select([
                'm.id',
                'm.fecha',
                'm.tipo_movimiento',
                'm.cantidad',
                'm.costo_unitario',
                'm.saldo_cantidad',
                'm.almacen_id',
                'm.documento_id',
                'a.nombre as almacen_nombre',
                'd.tipo as documento_tipo',
                'd.estado as documento_estado',
            ])
            ->where('m.producto_id', $producto->id)
            ->orderByDesc('m.id');

        if ($almacenId) {
            $q->where('m.almacen_id', $almacenId);
        }
        if ($desde) {
            $q->whereDate('m.fecha', '>=', $desde);
        }
        if ($hasta) {
            $q->whereDate('m.fecha', '<=', $hasta);
        }

        $movimientos = $q->paginate(30)->withQueryString();

        return view('productos.edit', compact(
            'producto','tab','movimientos','almacenes','almacenId','desde','hasta','unidades',
        ));
    }

    // costos: placeholder por ahora
    return view('productos.edit', compact('producto', 'tab','historialCostos', 'unidades'));
}

    public function proveedoresAttach(Request $request, Producto $producto)
    {
        $data = $request->validate([
            'proveedor_id' => ['required','exists:proveedores,id'],
            'precio_lista' => ['required','numeric','min:0'],
            'moneda' => ['required','string','max:10'],
            'tiempo_entrega_dias' => ['nullable','integer','min:0'],
            'activo' => ['nullable','boolean'],
            'notas' => ['nullable','string','max:255'],
        ]);

        $data['activo'] = (int)($data['activo'] ?? 1);

        DB::transaction(function () use ($producto, $data) {
            // si ya existe relación, actualiza pivot; si no, attach
            $producto->proveedores()->syncWithoutDetaching([
                $data['proveedor_id'] => [
                    'precio_lista' => $data['precio_lista'],
                    'moneda' => $data['moneda'],
                    'tiempo_entrega_dias' => $data['tiempo_entrega_dias'] ?? null,
                    'activo' => $data['activo'],
                    'notas' => $data['notas'] ?? null,
                    'updated_at' => now(),
                ]
            ]);
        });

        return back()->with('success', 'Proveedor asignado / actualizado para este producto.');
    }

    // public function proveedoresUpdate(Request $request, Producto $producto, Proveedor $proveedor)
    // {
    //     $data = $request->validate([
    //         'precio_lista' => ['required','numeric','min:0'],
    //         'moneda' => ['required','string','max:10'],
    //         'tiempo_entrega_dias' => ['nullable','integer','min:0'],
    //         'activo' => ['nullable','boolean'],
    //         'notas' => ['nullable','string','max:255'],
    //     ]);

    //     // $data['activo'] = (int)($data['activo'] ?? 0);
    //     $data['activo'] = $request->has('activo') ? 1 : 0;


    //     $producto->proveedores()->updateExistingPivot($proveedor->id, [
    //         'precio_lista' => $data['precio_lista'],
    //         'moneda' => $data['moneda'],
    //         'tiempo_entrega_dias' => $data['tiempo_entrega_dias'] ?? null,
    //         'activo' => $data['activo'],
    //         'notas' => $data['notas'] ?? null,
    //         'updated_at' => now(),
    //     ]);

    //     return back()->with('success', 'Relación producto–proveedor actualizada.');
    // }


public function proveedoresUpdate(Request $request, Producto $producto, Proveedor $proveedor)
{


    $data = $request->validate([
        'precio_lista' => ['required','numeric','min:0'],
        'moneda' => ['required','string','max:10'],
        'tiempo_entrega_dias' => ['nullable','integer','min:0'],
        'activo' => ['nullable','boolean'],
        'notas' => ['nullable','string','max:255'],
    ]);

    // OJO: no mates "activo" por default si el form no lo manda
    // Si es checkbox:
    $activo = $request->has('activo') ? 1 : 0;

    DB::transaction(function () use ($producto, $proveedor, $data, $activo) {

        // 1) leer pivote actual (si existe)
        $pivot = DB::table('producto_proveedor')
            ->where('producto_id', $producto->id)
            ->where('proveedor_id', $proveedor->id)
            ->first();

        $nuevoPrecio = (float) $data['precio_lista'];
        $nuevaMoneda = (string) $data['moneda'];

        // 2) detectar cambio de precio/moneda
        $cambioPrecio = !$pivot
            || (float)$pivot->precio_lista !== $nuevoPrecio
            || (string)$pivot->moneda !== $nuevaMoneda;

        // 3) si cambió, insertar histórico
        if ($cambioPrecio) {
            DB::table('producto_proveedor_precios')->insert([
                'producto_id' => $producto->id,
                'proveedor_id'=> $proveedor->id,
                'precio'      => $nuevoPrecio,
                'moneda'      => $nuevaMoneda,
                'orden_compra_id' => null,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        // 4) upsert pivote actual (NO se borra)
        DB::table('producto_proveedor')->updateOrInsert(
            ['producto_id' => $producto->id, 'proveedor_id' => $proveedor->id],
            [
                'precio_lista' => $nuevoPrecio,
                'moneda' => $nuevaMoneda,
                'tiempo_entrega_dias' => $data['tiempo_entrega_dias'] ?? null,
                'activo' => $activo,
                'notas' => $data['notas'] ?? null,
                'updated_at' => now(),
                'created_at' => $pivot ? $pivot->created_at : now(),
            ]
        );
    });
// \Log::info('updateExistingPivot result', ['updated' => $updated]);

    return back()->with('success', 'Relación producto–proveedor actualizada.');
}

    public function proveedoresDetach(Producto $producto, Proveedor $proveedor)
    {
        $producto->proveedores()->detach($proveedor->id);
        return back()->with('success', 'Proveedor removido de este producto.');
    }

    public function update(Request $request, Producto $producto)
    {
        $data = $request->validate([
            'nombre' => ['required','string','max:255'],
            'marca' => ['nullable','string','max:100'],
            'descripcion' => ['nullable','string','max:500'],
            'sku' => ['nullable','string','max:100','unique:productos,sku,' . $producto->id],
            'unidad' => ['nullable', UnidadMedidaCatalogo::regla()],
            'tipo' => ['nullable','string','max:20'],
            'activo' => ['nullable','boolean'],
        ]);

        $data['unidad'] = UnidadMedidaCatalogo::normalizar($data['unidad'] ?? null);
        $data['activo'] = (bool)($data['activo'] ?? 0);

        $producto->update($data);

        return back()->with('success', 'Producto actualizado.');
    }

    public function toggleActivo(Producto $producto)
    {
        $producto->activo = !$producto->activo;
        $producto->save();

        return back()->with('success', 'Estatus actualizado.');
    }
    //
    public function buscar(Request $request)
        {
            $term = trim((string) $request->get('q', ''));
            $proveedorId = (int) $request->get('proveedor_id');

            if (mb_strlen($term) < 2) {
                return response()->json([]);
            }

            $productos = Producto::query()
                ->where('activo', 1)
                ->where(function ($q) use ($term) {
                    $q->where('nombre', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('legacy_prod_id', 'like', "%{$term}%");
                })
                ->orderBy('nombre')
                ->limit(15)
                ->get(['id','legacy_prod_id','nombre','descripcion','unidad','sku']);

            $preciosPorProducto = collect();

            if ($proveedorId && $productos->isNotEmpty()) {
                $productoIds = $productos->pluck('id');

                if (DB::getSchemaBuilder()->hasTable('producto_proveedor_precios')) {
                    $ultimosIds = DB::table('producto_proveedor_precios')
                        ->where('proveedor_id', $proveedorId)
                        ->whereIn('producto_id', $productoIds)
                        ->selectRaw('MAX(id) as id')
                        ->groupBy('producto_id')
                        ->pluck('id');

                    if ($ultimosIds->isNotEmpty()) {
                        $preciosPorProducto = DB::table('producto_proveedor_precios')
                            ->whereIn('id', $ultimosIds)
                            ->get()
                            ->keyBy('producto_id');
                    }
                }

                $faltantes = $productoIds->diff($preciosPorProducto->keys());

                if ($faltantes->isNotEmpty()) {
                    $preciosPivot = DB::table('producto_proveedor')
                        ->where('proveedor_id', $proveedorId)
                        ->whereIn('producto_id', $faltantes)
                        ->get(['producto_id', 'precio_lista as precio', 'moneda'])
                        ->keyBy('producto_id');

                    $preciosPorProducto = $preciosPorProducto->union($preciosPivot);
                }
            }

            return response()->json($productos->map(function ($p) use ($preciosPorProducto) {
                $precio = $preciosPorProducto->get($p->id);

                return [
                    'id' => $p->id,
                    'legacy_prod_id' => $p->legacy_prod_id,
                    'nombre' => $p->nombre,
                    'descripcion' => $p->descripcion,
                    'unidad' => $p->unidad,
                    'sku' => $p->sku,
                    'ultimo_precio' => $precio ? (float) $precio->precio : null,
                    'moneda_precio' => $precio->moneda ?? null,
                ];
            }));
        }
}

