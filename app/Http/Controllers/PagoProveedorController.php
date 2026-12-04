<?php

namespace App\Http\Controllers;

use App\Models\CuentaBancoEmpresa;
use App\Models\OrdenCompra;
use App\Models\PagoProveedor;
use App\Models\SatCfdi;
use App\Services\Compras\FacturaOrdenCompraService;
use App\Services\OrdenCompraNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PagoProveedorController extends Controller
{
    // public function index(Request $request)
    // {
    //     $this->authorizePermission('pagos_proveedores.view.access');
    //     $fechaInicio = $request->fecha_inicio
    //         ? now()->parse($request->fecha_inicio)->startOfDay()
    //         : now()->startOfWeek()->startOfDay();

    //     $fechaFin = $request->fecha_fin
    //         ? now()->parse($request->fecha_fin)->endOfDay()
    //         : now()->endOfWeek()->endOfDay();

    //     $pagos = PagoProveedor::query()
    //         ->with(['ordenCompra.obra', 'ordenCompra.centroCosto', 'proveedor', 'cuentaBancoEmpresa', 'programadoPor'])
    //         ->whereBetween('fecha_programada', [$fechaInicio->toDateString(), $fechaFin->toDateString()])
    //         ->when($request->estatus, fn ($q, $estatus) => $q->where('estatus', $estatus))
    //         ->orderBy('fecha_programada')
    //         ->orderBy('id')
    //         ->paginate(25)
    //         ->withQueryString();

    //     return view('pagos_proveedores.index', [
    //         'pagos' => $pagos,
    //         'fechaInicio' => $fechaInicio,
    //         'fechaFin' => $fechaFin,
    //         'semanaAnteriorInicio' => $fechaInicio->copy()->subWeek()->toDateString(),
    //         'semanaAnteriorFin' => $fechaFin->copy()->subWeek()->toDateString(),
    //         'semanaSiguienteInicio' => $fechaInicio->copy()->addWeek()->toDateString(),
    //         'semanaSiguienteFin' => $fechaFin->copy()->addWeek()->toDateString(),
    //     ]);
    // }
    public function index(Request $request)
{
    $this->authorizePermission('pagos_proveedores.view.access');

    $request->validate([
        'fecha_inicio' => ['nullable', 'date'],
        'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
    ]);

    $fechaInicio = $request->filled('fecha_inicio')
        ? \Carbon\Carbon::parse($request->fecha_inicio)->startOfDay()
        : null;

    $fechaFin = $request->filled('fecha_fin')
        ? \Carbon\Carbon::parse($request->fecha_fin)->endOfDay()
        : null;

    $pagos = PagoProveedor::query()
        ->with([
            'ordenCompra.obra',
            'ordenCompra.centroCosto',
            'ordenCompra.registradoPor',
            'ordenCompra.autorizadoPor',
            'factura',
            'proveedor',
            'cuentaBancoEmpresa',
            'programadoPor',
            'autorizadoPor',
            'pagadoPor',
        ])
        ->when($fechaInicio, fn ($q) =>
            $q->whereDate('fecha_programada', '>=', $fechaInicio->toDateString())
        )
        ->when($fechaFin, fn ($q) =>
            $q->whereDate('fecha_programada', '<=', $fechaFin->toDateString())
        )
        ->when($request->estatus, fn ($q, $estatus) =>
            $q->where('estatus', $estatus)
        )
        ->when($request->filled('proveedor'), function ($q) use ($request) {
                $busqueda = trim($request->input('proveedor'));

                $q->whereHas('proveedor', function ($proveedor) use ($busqueda) {
                    $proveedor->where(function ($consulta) use ($busqueda) {
                        $consulta->where('nombre', 'like', "%{$busqueda}%")
                            ->orWhere('rfc', 'like', "%{$busqueda}%");
                    });
                });
            })
        ->orderBy('fecha_programada')
        ->orderBy('id')
        ->paginate(25)
        ->withQueryString();

    // Referencia para los botones semanales; no aplica ningún filtro.
    $semanaBase = ($fechaInicio ?? $fechaFin ?? now())
        ->copy()
        ->startOfWeek();

    return view('pagos_proveedores.index', [
        'pagos' => $pagos,
        'fechaInicio' => $fechaInicio,
        'fechaFin' => $fechaFin,
        'semanaAnteriorInicio' => $semanaBase->copy()->subWeek()->toDateString(),
        'semanaAnteriorFin' => $semanaBase->copy()->subWeek()->endOfWeek()->toDateString(),
        'semanaSiguienteInicio' => $semanaBase->copy()->addWeek()->toDateString(),
        'semanaSiguienteFin' => $semanaBase->copy()->addWeek()->endOfWeek()->toDateString(),
    ]);
}

    public function imprimirProgramados(Request $request)
    {
        $this->authorizePermission('pagos_proveedores.view.access');

        $request->validate([
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'proveedor' => ['nullable', 'string', 'max:150'],
        ]);

        $fechaInicio = $request->filled('fecha_inicio')
            ? \Carbon\Carbon::parse($request->fecha_inicio)->startOfDay()
            : null;

        $fechaFin = $request->filled('fecha_fin')
            ? \Carbon\Carbon::parse($request->fecha_fin)->endOfDay()
            : null;

        $pagos = PagoProveedor::query()
            ->with([
                'ordenCompra.obra',
                'ordenCompra.centroCosto',
                'proveedor',
                'cuentaBancoEmpresa',
                'programadoPor',
            ])
            ->where('estatus', 'programado')
            ->when($fechaInicio, fn ($q) =>
                $q->whereDate('fecha_programada', '>=', $fechaInicio->toDateString())
            )
            ->when($fechaFin, fn ($q) =>
                $q->whereDate('fecha_programada', '<=', $fechaFin->toDateString())
            )
            ->when($request->filled('proveedor'), function ($q) use ($request) {
                $busqueda = trim($request->input('proveedor'));

                $q->whereHas('proveedor', function ($proveedor) use ($busqueda) {
                    $proveedor->where(function ($consulta) use ($busqueda) {
                        $consulta->where('nombre', 'like', "%{$busqueda}%")
                            ->orWhere('rfc', 'like', "%{$busqueda}%");
                    });
                });
            })
            ->orderBy('fecha_programada')
            ->orderBy('id')
            ->get();

        return view('pagos_proveedores.imprimir_programados', [
            'pagos' => $pagos,
            'fechaInicio' => $fechaInicio,
            'fechaFin' => $fechaFin,
            'proveedorFiltro' => $request->input('proveedor'),
            'total' => $pagos->sum('monto'),
        ]);
    }
    public function create(Request $request, FacturaOrdenCompraService $facturacion)
    {
        $this->authorizePermission('pagos_proveedores.schedule.access');
        $seleccion = $request->validate([
            'orden_compra_id' => ['nullable', 'integer'],
            'sat_cfdi_id' => ['nullable', 'integer'],
        ]);
        $ordenes = $this->ordenesProgramables()->with([
            'proveedor', 'obra', 'centroCosto',
            'facturasProveedor' => fn ($relacion) => $facturacion->conSaldos($relacion->getQuery())->orderBy('fecha_emision')->orderBy('id'),
        ])->get();

        $facturasPorOrden = $ordenes->mapWithKeys(fn (OrdenCompra $oc) => [$oc->id => $oc->facturasProveedor
            ->filter(fn (SatCfdi $factura) => $facturacion->esProgramable($oc, $factura))
            ->map(function (SatCfdi $factura) use ($oc, $facturacion) {
                $dias = (int) ($oc->proveedor->dias_credito ?? 0);
                $sugerida = $factura->fecha_emision->copy()->addDays($dias);

                return [
                    'id' => $factura->id, 'folio' => trim($factura->serie.' '.$factura->folio) ?: $factura->uuid,
                    'emision' => $factura->fecha_emision->format('d/m/Y'),
                    'sugerida' => $sugerida->toDateString(), 'sugerida_texto' => $sugerida->format('d/m/Y'),
                    'saldo' => $facturacion->saldoProgramable($factura), 'moneda' => $factura->moneda ?: 'MXN',
                    'dias' => $dias,
                ];
            })->values()])->filter(fn ($facturas) => $facturas->isNotEmpty());
        $ordenes = $ordenes->filter(fn (OrdenCompra $oc) => $facturasPorOrden->has($oc->id));
        $ordenSeleccionada = (int) old('orden_compra_id', $seleccion['orden_compra_id'] ?? 0);
        $facturaSeleccionada = (int) old('sat_cfdi_id', $seleccion['sat_cfdi_id'] ?? 0);
        $cuentasBanco = CuentaBancoEmpresa::where('activa', true)->orderByDesc('principal')->orderBy('banco')->get();

        return view('pagos_proveedores.create', compact('ordenes', 'ordenSeleccionada', 'facturaSeleccionada', 'facturasPorOrden', 'cuentasBanco'));
    }

    public function store(Request $request, OrdenCompraNotificationService $notifications, FacturaOrdenCompraService $facturacion)
    {
        $this->authorizePermission('pagos_proveedores.schedule.access');
        $data = $request->validate([
            'orden_compra_id' => ['required', 'integer', 'exists:ordenes_compra,id'],
            'sat_cfdi_id' => ['required', 'integer', 'exists:sat_cfdis,id'],
            'fecha_programada' => ['required', 'date'],
            'cuenta_banco_empresa_id' => ['nullable', 'integer', 'exists:cuentas_banco_empresa,id'],
            'monto' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,999999999999.99'],
            'metodo_pago' => ['nullable', 'string', 'max:50'],
            'referencia' => ['nullable', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string'],
        ]);

        $pago = DB::transaction(function () use ($data, $facturacion) {
            $oc = $this->ordenesProgramables()->lockForUpdate()->find($data['orden_compra_id']);
            if (!$oc || !$facturacion->esFacturable($oc)) {
                throw ValidationException::withMessages(['orden_compra_id' => 'La OC no está disponible para programar el pago.']);
            }

            $factura = $oc->facturasProveedor()->lockForUpdate()->find($data['sat_cfdi_id']);
            if (!$factura) {
                throw ValidationException::withMessages(['sat_cfdi_id' => 'Selecciona una factura relacionada con esta orden.']);
            }
            $factura = $facturacion->conSaldos(SatCfdi::query())->findOrFail($factura->id);
            if (!$facturacion->esProgramable($oc, $factura)) {
                throw ValidationException::withMessages(['sat_cfdi_id' => 'La factura debe coincidir con la OC y tener saldo disponible para programar.']);
            }
            if ((float) $data['monto'] > $facturacion->saldoProgramable($factura)) {
                throw ValidationException::withMessages(['monto' => 'El monto excede el saldo por programar de la factura.']);
            }

            return PagoProveedor::create($data + [
                'proveedor_id' => $oc->proveedor_id,
                'moneda' => $factura->moneda ?: 'MXN',
                'estatus' => 'programado',
                'programado_by' => auth()->id(),
            ]);
        }, 3);

        $notifications->pagoProgramado($pago);

        return redirect()->route('pagos-proveedores.index')->with('success', 'Pago programado correctamente.');
    }

    public function autorizar(PagoProveedor $pago)
    {
        $this->authorizePermission('pagos_proveedores.authorize.access');
        if ($pago->estatus !== 'programado') {
            return back()->with('error', 'Solo se pueden autorizar pagos programados.');
        }

        $pago->update([
            'estatus' => 'autorizado',
            'autorizado_by' => auth()->id(),
            'autorizado_at' => now(),
        ]);

        return back()->with('success', 'Pago autorizado.');
    }

    public function pagar(Request $request, PagoProveedor $pago)
    {
        $this->authorizePermission('pagos_proveedores.pay.access');
        if ($pago->estatus !== 'autorizado') {
            return back()->with('error', 'Solo se pueden ejecutar pagos autorizados.');
        }

        $data = $request->validate([
            'fecha_pago' => ['required', 'date'],
            'referencia' => ['nullable', 'string', 'max:255'],
        ]);

        $pago->update([
            'estatus' => 'pagado',
            'fecha_pago' => $data['fecha_pago'],
            'referencia' => $data['referencia'] ?? $pago->referencia,
            'pagado_by' => auth()->id(),
            'pagado_at' => now(),
        ]);

        return back()->with('success', 'Pago marcado como ejecutado.');
    }

    public function cancelar(PagoProveedor $pago)
    {
        $this->authorizePermission('pagos_proveedores.cancel.access');
        if ($pago->estatus === 'pagado') {
            return back()->with('error', 'No se puede cancelar un pago ya ejecutado.');
        }

        $pago->update(['estatus' => 'cancelado']);

        return back()->with('success', 'Programacion cancelada.');
    }


    private function authorizePermission(string $permission, string $message = 'No tienes permiso para realizar esta accion.'): void
    {
        $user = auth()->user();

        if (!$user || !$user->can($permission)) {
            throw new AuthorizationException($message);
        }
    }

    private function ordenesProgramables()
    {
        return OrdenCompra::query()
            ->whereIn('estado', ['AUTORIZADA', 'VERIFICADA'])
            ->where(function ($q) {
                $q->whereNull('es_caja_chica')
                    ->orWhere('es_caja_chica', false);
            })
            ->where(function ($q) {
                $q->whereNull('gastos_sin_factura')
                    ->orWhere('gastos_sin_factura', false);
            })
            ->whereNotNull('proveedor_id')
            ->whereHas('proveedor')
            ->whereDoesntHave('pagosProveedor', function ($q) {
                $q->whereNull('sat_cfdi_id')->whereIn('estatus', PagoProveedor::ESTATUS_COMPROMETIDOS);
            })
            ->orderByDesc('fecha')
            ->orderByDesc('id');
    }
}
