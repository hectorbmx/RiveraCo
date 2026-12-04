@extends('layouts.admin')

@section('title', 'Facturas de la orden de compra')

@section('content')
<div class="mx-auto max-w-6xl space-y-5 p-6">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-[#0B265A]">Facturas de {{ $ordenCompra->folio }}</h1>
            <p class="text-sm text-slate-600">{{ $ordenCompra->proveedor->nombre }} · {{ $ordenCompra->proveedor->rfc }}</p>
        </div>
        <a href="{{ route('ordenes_compra.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold">Volver a órdenes</a>
    </header>

    @if(session('success'))<p role="status" class="rounded-lg bg-emerald-50 p-3 text-emerald-800">{{ session('success') }}</p>@endif
    @if($errors->any())
        <ul role="alert" class="list-inside list-disc rounded-lg bg-red-50 p-3 text-red-800">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="grid gap-4 border-b border-slate-200 p-4 text-sm sm:grid-cols-3">
            <div><div class="text-slate-500">Total de la OC</div><strong>${{ number_format((float) $ordenCompra->total, 2) }} {{ $moneda }}</strong></div>
            <div><div class="text-slate-500">Total facturado en {{ $moneda }}</div><strong>${{ number_format($facturado, 2) }}</strong></div>
            <div><div class="text-slate-500">Diferencia OC − facturas en {{ $moneda }}</div><strong>${{ number_format((float) $ordenCompra->total - $facturado, 2) }}</strong></div>
        </div>
        @if($tienePagoAnterior)
            <p class="border-b border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">La OC ya tiene un pago activo o pagado que se registró sin factura. Revísalo antes de programar otro.</p>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#0B265A] text-white"><tr>
                    <th scope="col" class="px-4 py-3">Factura</th><th scope="col" class="px-4 py-3">Emisión</th>
                    <th scope="col" class="px-4 py-3 text-right">Total</th><th scope="col" class="px-4 py-3 text-right">Saldo por programar</th>
                    <th scope="col" class="px-4 py-3 text-right">Acciones</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($facturas as $factura)
                        @php
                            $saldo = $service->saldoProgramable($factura);
                            $monedaFactura = strtoupper($factura->moneda ?: 'MXN');
                        @endphp
                        <tr>
                            <td class="px-4 py-3"><div class="font-semibold">{{ trim($factura->serie.' '.$factura->folio) ?: 'CFDI' }}</div><div class="text-xs text-slate-500">{{ $factura->uuid }}</div></td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $factura->fecha_emision?->format('d/m/Y') ?: '—' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-right">${{ number_format((float) $factura->total, 2) }} {{ $monedaFactura }}</td>
                            <td class="px-4 py-3 text-right">
                                @if($factura->programacion_sat_pendiente)
                                    <span class="text-amber-800">Programación SAT activa</span>
                                @else
                                    ${{ number_format($saldo, 2) }} {{ $monedaFactura }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($factura->xml_path)<a href="{{ route('ordenes_compra.facturas.xml', [$ordenCompra, $factura]) }}" class="font-semibold text-blue-700 hover:underline">XML</a>@endif
                                @if($monedaFactura !== $moneda)
                                    <span class="ml-2 text-amber-800">Moneda distinta a la OC</span>
                                @elseif(!$tienePagoAnterior && $saldo > 0 && $factura->fecha_emision)
                                    @can('pagos_proveedores.schedule.access')
                                        <a href="{{ route('pagos-proveedores.create', ['orden_compra_id' => $ordenCompra->id, 'sat_cfdi_id' => $factura->id]) }}"
                                           class="ml-2 font-semibold text-blue-700 hover:underline">Programar pago</a>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">La orden está pendiente de factura.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-4">
        <h2 class="mb-3 text-lg font-semibold text-[#0B265A]">Adjuntar XML de la factura</h2>
        <form action="{{ route('ordenes_compra.facturas.store', $ordenCompra) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
            @csrf
            <label for="xml" class="sr-only">Archivo XML del proveedor</label>
            <input id="xml" type="file" name="xml" accept=".xml,application/xml,text/xml" required class="max-w-full rounded-lg border border-slate-300 p-2 text-sm">
            <button class="rounded-lg bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white">Adjuntar factura</button>
        </form>
    </section>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 p-4">
            <h2 class="text-lg font-semibold text-[#0B265A]">Facturas del proveedor en el sistema</h2>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <label for="factura_busqueda" class="sr-only">Buscar factura por folio o UUID</label>
                <input type="search" id="factura_busqueda" name="q" value="{{ $busqueda }}" placeholder="Folio o UUID" class="rounded-lg border-slate-300 text-sm">
                <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold">Buscar</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#0B265A] text-white"><tr><th scope="col" class="px-4 py-3">Factura</th><th scope="col" class="px-4 py-3">Emisión</th><th scope="col" class="px-4 py-3 text-right">Total</th><th scope="col" class="px-4 py-3"><span class="sr-only">Acción</span></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($candidatas as $factura)
                        <tr>
                            <td class="px-4 py-3"><div class="font-semibold">{{ trim($factura->serie.' '.$factura->folio) ?: 'CFDI' }}</div><div class="text-xs text-slate-500">{{ $factura->uuid }}</div></td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $factura->fecha_emision->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-right">${{ number_format((float) $factura->total, 2) }} {{ $factura->moneda ?: 'MXN' }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('ordenes_compra.facturas.store', $ordenCompra) }}">
                                    @csrf
                                    <input type="hidden" name="factura_id" value="{{ $factura->id }}">
                                    <button class="font-semibold text-blue-700 hover:underline">Relacionar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Sin facturas disponibles para relacionar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($candidatas->hasPages())<div class="border-t border-slate-200 p-4">{{ $candidatas->links() }}</div>@endif
    </section>
</div>
@endsection
