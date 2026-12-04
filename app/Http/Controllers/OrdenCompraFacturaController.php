<?php

namespace App\Http\Controllers;

use App\Models\OrdenCompra;
use App\Models\PagoProveedor;
use App\Models\SatCfdi;
use App\Services\Compras\FacturaOrdenCompraService;
use Illuminate\Http\Request;

class OrdenCompraFacturaController extends Controller
{
    public function index(Request $request, OrdenCompra $ordenCompra, FacturaOrdenCompraService $service)
    {
        $this->autorizar();
        abort_unless($service->esFacturable($ordenCompra), 404);

        $busqueda = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));
        $candidatas = $service->candidatas($ordenCompra)
            ->when($busqueda !== '', fn ($query) => $query->where(fn ($filtro) => $filtro
                ->where('uuid', 'like', "%{$busqueda}%")->orWhere('folio', 'like', "%{$busqueda}%")))
            ->latest('fecha_emision')->orderByDesc('id')->paginate(15)->withQueryString();
        $facturas = $service->conSaldos($ordenCompra->facturasProveedor()->getQuery())->latest('fecha_emision')->get();
        $moneda = strtoupper($ordenCompra->moneda ?: 'MXN');
        $facturado = $facturas->filter(fn ($factura) => strtoupper($factura->moneda ?: 'MXN') === $moneda)->sum('total');
        $tienePagoAnterior = $ordenCompra->pagosProveedor()->whereNull('sat_cfdi_id')
            ->whereIn('estatus', PagoProveedor::ESTATUS_COMPROMETIDOS)->exists();

        return view('ordencompra.facturas', compact('ordenCompra', 'candidatas', 'facturas', 'busqueda', 'moneda', 'facturado', 'tienePagoAnterior', 'service'));
    }

    public function store(Request $request, OrdenCompra $ordenCompra, FacturaOrdenCompraService $service)
    {
        $this->autorizar();
        $datos = $request->validate([
            'factura_id' => ['required_without:xml', 'nullable', 'integer', 'exists:sat_cfdis,id', 'prohibits:xml'],
            'xml' => ['required_without:factura_id', 'nullable', 'file', 'mimes:xml,txt', 'max:5120', 'prohibits:factura_id'],
        ], [], ['factura_id' => 'factura', 'xml' => 'archivo XML']);

        $service->relacionar($ordenCompra, $datos['factura_id'] ?? null, $request->file('xml'));

        return redirect()->route('ordenes_compra.facturas.index', $ordenCompra)->with('success', 'Factura relacionada con la orden de compra.');
    }

    public function xml(OrdenCompra $ordenCompra, SatCfdi $factura)
    {
        $this->autorizar();
        abort_unless((int) $factura->orden_compra_id === (int) $ordenCompra->id && $factura->xml_path && is_file($factura->xml_path), 404);

        return response()->download($factura->xml_path, 'factura-'.$factura->id.'.xml', ['Content-Type' => 'application/xml']);
    }

    private function autorizar(): void
    {
        abort_unless(auth()->user()?->canAny(['ordenes_compra.edit.access', 'ordenes de compra.access']), 403);
    }
}
