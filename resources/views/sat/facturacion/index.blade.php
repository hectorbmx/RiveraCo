@extends('layouts.admin')

@section('title', 'Facturación SAT')

@section('content')
<div class="max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 py-4">

    <div class="flex flex-col gap-3 mb-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                Facturación SAT
            </h1>

            <p class="text-sm text-slate-500">
                Emisión, consulta y control de facturas CFDI.
            </p>
        </div>

        <div class="flex flex-wrap gap-2 lg:justify-end">
            <a href="{{ route('clientes.index') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                Clientes
            </a>

            <a href="{{ route('sat.catalogos.conceptos') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                Catalogos
            </a>

            <a href="{{ route('sat.complementos-pago.index') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Complementos de pago
            </a>

            <a href="{{ route('sat.facturacion.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                <span>+</span>
                Nueva Factura
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- KPIS --}}
    @php
        $filtroBase = $busqueda !== '' ? ['q' => $busqueda] : [];
        $estadoCards = [
            [
                'estado' => null,
                'label' => 'Todas',
                'count' => $totalFacturas,
                'countClass' => 'text-slate-900',
                'activeClass' => 'border-[#0B265A] bg-[#0B265A] text-white shadow-md',
                'inactiveClass' => 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
            ],
            [
                'estado' => 'timbradas',
                'label' => 'Timbradas',
                'count' => $timbradas,
                'countClass' => 'text-emerald-600',
                'activeClass' => 'border-emerald-500 bg-emerald-50 text-emerald-800 shadow-sm ring-2 ring-emerald-100',
                'inactiveClass' => 'border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50',
            ],
            [
                'estado' => 'pendientes',
                'label' => 'Borradores',
                'count' => $pendientes,
                'countClass' => 'text-amber-600',
                'activeClass' => 'border-amber-500 bg-amber-50 text-amber-800 shadow-sm ring-2 ring-amber-100',
                'inactiveClass' => 'border-amber-200 bg-white text-amber-700 hover:bg-amber-50',
            ],
            [
                'estado' => 'canceladas',
                'label' => 'Canceladas',
                'count' => $canceladas,
                'countClass' => 'text-red-600',
                'activeClass' => 'border-red-500 bg-red-50 text-red-800 shadow-sm ring-2 ring-red-100',
                'inactiveClass' => 'border-red-200 bg-white text-red-700 hover:bg-red-50',
            ],
        ];
    @endphp

    <div class="mb-3 flex flex-wrap items-center gap-2">
        <div class="inline-flex min-h-10 items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm shadow-sm">
            <span class="font-medium text-slate-500">Total facturado</span>
            <span class="font-bold text-slate-900">${{ number_format($totalFacturado, 2) }}</span>
        </div>

        @foreach($estadoCards as $card)
            @php
                $activo = $estadoFiltro === $card['estado'];
                $queryCard = $card['estado'] ? array_merge($filtroBase, ['estado' => $card['estado']]) : $filtroBase;
            @endphp

            <a href="{{ route('sat.facturacion.index', $queryCard) }}"
               class="inline-flex min-h-10 items-center gap-3 rounded-xl border px-4 py-2 text-sm font-semibold transition {{ $activo ? $card['activeClass'] : $card['inactiveClass'] }}">
                <span>{{ $card['label'] }}</span>
                <span class="text-base font-bold {{ $activo ? '' : $card['countClass'] }}">{{ $card['count'] }}</span>
            </a>
        @endforeach
    </div>


    {{-- FILTROS --}}
    <x-filters.card action="{{ route('sat.facturacion.index') }}" class="mb-4 p-3">
        @if($estadoFiltro)
            <input type="hidden" name="estado" value="{{ $estadoFiltro }}">
        @endif

        <x-filters.input
            name="q"
            label="Buscar por RFC, cliente u obra"
            :value="$busqueda"
            placeholder="RFC, cliente u obra"
            span="md:col-span-9"
            type="search"
            glow />

        <x-filters.actions
            submit-label="Filtrar"
            clear-url="{{ route('sat.facturacion.index') }}"
            span="md:col-span-3" />
    </x-filters.card>

    {{-- TABLA --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm" data-facturacion-sort>
                <thead class="bg-[#0B265A] border-b border-[#0B265A] text-white">
                    <tr class="text-white uppercase text-xs tracking-wide">
                        <th class="px-5 py-4 text-left text-white">
                            <button type="button" data-sort-key="folio" title="Ordenar por folio" class="inline-flex items-center gap-1 font-semibold text-white hover:text-blue-100">
                                Folio <span data-sort-indicator="folio" aria-hidden="true">↕</span>
                            </button>
                        </th>
                        <th class="px-5 py-4 text-left text-white">
                            <button type="button" data-sort-key="fecha" title="Ordenar por fecha" class="inline-flex items-center gap-1 font-semibold text-white hover:text-blue-100">
                                Fecha <span data-sort-indicator="fecha" aria-hidden="true">↕</span>
                            </button>
                        </th>
                        <th class="px-5 py-4 text-left text-white">
                            <button type="button" data-sort-key="cliente" title="Ordenar por cliente" class="inline-flex items-center gap-1 font-semibold text-white hover:text-blue-100">
                                Cliente <span data-sort-indicator="cliente" aria-hidden="true">↕</span>
                            </button>
                        </th>
                        <th class="px-5 py-4 text-left">RFC</th>
                        <th class="px-5 py-4 text-left">Relación</th>
                        <th class="px-5 py-4 text-right text-white">
                            <button type="button" data-sort-key="total" title="Ordenar por total" class="inline-flex items-center gap-1 font-semibold text-white hover:text-blue-100">
                                Total <span data-sort-indicator="total" aria-hidden="true">↕</span>
                            </button>
                        </th>
                        <th class="px-5 py-4 text-right" title="Total menos pagos y notas de crédito aplicadas">Saldo</th>
                        <th class="px-5 py-4 text-center">Cobro local</th>
                        {{-- <th class="px-5 py-4 text-left">Estado</th> --}}
                        <th class="px-5 py-4 text-left">Estatus SAT</th>
                        <th class="px-5 py-4 text-right">Acciones</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
        @forelse($facturas as $factura)
            @php
                $esBorradorCfdi = $factura instanceof \App\Models\SatFacturaBorrador;
                $esBorradorObra = $factura instanceof \App\Models\ObraFacturaBorrador;
                $payload = $esBorradorCfdi ? ($factura->payload ?: []) : [];
                $conceptosBorrador = collect($payload['conceptos'] ?? []);
                $subtotalBorrador = $conceptosBorrador->sum(fn ($concepto) => (float) ($concepto['cantidad'] ?? 0) * (float) ($concepto['precio_unitario'] ?? 0));
                $tipoIvaBorrador = $payload['tipo_iva'] ?? '0.16';
                $ivaTasaBorrador = in_array($tipoIvaBorrador, ['0.16', '0.08'], true) ? (float) $tipoIvaBorrador : 0;
                $baseBorrador = max(0, $subtotalBorrador - (float) ($payload['amortizacion'] ?? 0) - (float) ($payload['descuento'] ?? 0));
                $totalBorrador = max(0, $baseBorrador + ($baseBorrador * $ivaTasaBorrador) - (float) ($payload['retenciones'] ?? 0));
                $estadoFactura = $esBorradorObra ? $factura->estatus : $factura->estado;
                $estadoCancelada = in_array($estadoFactura, ['cancelada', \App\Models\ObraFacturaBorrador::ESTATUS_CANCELADO], true);
                $totalFila = $esBorradorObra ? (float) $factura->total : ($esBorradorCfdi ? $totalBorrador : (float) $factura->total);
                $fechaFila = $esBorradorObra
                    ? optional($factura->fecha ?: $factura->created_at)->format('d/m/Y')
                    : ($esBorradorCfdi ? $factura->created_at->format('d/m/Y') : ($factura->fecha_emision?->format('d/m/Y') ?? $factura->created_at->format('d/m/Y')));
                $fechaOrdenFila = $esBorradorObra
                    ? optional($factura->fecha ?: $factura->created_at)->timestamp
                    : ($esBorradorCfdi ? $factura->created_at->timestamp : ($factura->fecha_emision?->timestamp ?? $factura->created_at->timestamp));
                $folioFila = $esBorradorObra
                    ? 'BF-' . str_pad($factura->id, 5, '0', STR_PAD_LEFT)
                    : ($esBorradorCfdi ? '' : trim(($factura->serie ? $factura->serie . '-' : '') . ($factura->folio ?: '')));
                $clienteFila = $esBorradorObra || $esBorradorCfdi
                    ? ($factura->cliente?->razon_social ?? $factura->cliente?->nombre_comercial ?? ($esBorradorCfdi ? ($factura->titulo ?: 'Borrador CFDI') : 'Cliente sin nombre'))
                    : ($factura->receptor_nombre ?? $factura->cliente?->razon_social ?? $factura->cliente?->nombre_comercial ?? 'Sin cliente');
            @endphp
          <tr
                    data-sort-row
                    data-sort-folio="{{ strtolower($folioFila) }}"
                    data-sort-fecha="{{ $fechaOrdenFila ?? 0 }}"
                    data-sort-cliente="{{ strtolower($clienteFila) }}"
                    data-sort-total="{{ $totalFila }}"
                    @class([
                        'hover:bg-slate-50' => !$estadoCancelada,
                        'bg-red-50/60 hover:bg-red-100/70 text-slate-500' => $estadoCancelada,
                    ])>
                <td class="px-5 py-4">
                    @if($esBorradorObra)
                        BF-{{ str_pad($factura->id, 5, '0', STR_PAD_LEFT) }}
                    @elseif($esBorradorCfdi)
                        <span class="text-slate-400">Sin folio</span>
                    @else
                        {{ trim(($factura->serie ? $factura->serie . '-' : '') . ($factura->folio ?: '')) ?: 'Sin folio' }}
                    @endif
                </td>

                <td class="px-5 py-4">{{ $fechaFila }}</td>

                <td class="px-5 py-4">
                    @if($factura->cliente)
                        <a href="{{ route('sat.facturacion.clientes.show', $factura->cliente) }}"
                           class="font-semibold text-indigo-700 hover:text-indigo-900 hover:underline">
                            @if($esBorradorObra)
                                {{ $factura->cliente->razon_social ?? $factura->cliente->nombre_comercial ?? 'Cliente sin nombre' }}
                            @elseif($esBorradorCfdi)
                                {{ $factura->cliente->razon_social ?? $factura->cliente->nombre_comercial ?? 'Cliente sin nombre' }}
                            @else
                                {{ $factura->receptor_nombre ?? $factura->cliente->razon_social ?? $factura->cliente->nombre_comercial }}
                            @endif
                        </a>
                    @else
                        {{ $esBorradorObra ? 'Cliente sin nombre' : ($esBorradorCfdi ? ($factura->titulo ?: 'Borrador CFDI') : ($factura->receptor_nombre ?? 'Sin cliente')) }}
                    @endif
                </td>

                <td class="px-5 py-4">
                    {{ ($factura->cliente->rfc ?? null) ?: ($factura->receptor_rfc ?? '-') }}
                </td>

                <td class="px-5 py-4">
                    @if($factura->obra)
                        Obra:
                        <a href="{{ route('obras.edit', $factura->obra) }}"
                           class="font-semibold text-indigo-700 hover:text-indigo-900 hover:underline">
                            {{ $factura->obra->nombre ?? $factura->obra->Nombre ?? 'Obra #' . $factura->obra->id }}
                        </a>
                    @elseif(!$esBorradorObra && !$esBorradorCfdi && $factura->ordenCompra)
                        OC: {{ $factura->ordenCompra->folio ?? 'OC #' . $factura->ordenCompra->id }}
                    @else
                        -
                    @endif
                </td>

                <td class="px-5 py-4 text-right font-semibold">
                    ${{ number_format($totalFila, 2) }}
                </td>

                <td class="whitespace-nowrap px-5 py-4 text-right font-semibold">
                    @if (!$esBorradorObra && !$esBorradorCfdi && $saldos->has($factura->id))
                        ${{ number_format($saldos->get($factura->id), 2) }}
                    @else
                        —
                    @endif
                </td>

                <td class="px-5 py-4 text-center">
                    @unless ($esBorradorObra || $esBorradorCfdi)
                        @if ($cobro = $cobrosPue->get($factura->id))
                            @include('sat.facturacion._estado_cobro_local', ['cobro' => $cobro])
                        @else
                            <span class="text-slate-500" title="El cobro local aplica a facturas PUE timbradas">—</span>
                        @endif
                    @else
                        <span class="text-slate-500">—</span>
                    @endunless
                </td>

                {{--
                <td class="px-5 py-4">
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium
                        @class([
                            'bg-emerald-50 text-emerald-700 border border-emerald-200' => in_array($estadoFactura, ['timbrada', \App\Models\ObraFacturaBorrador::ESTATUS_AUTORIZADO], true),
                            'bg-amber-50 text-amber-700 border border-amber-200' => in_array($estadoFactura, ['borrador', \App\Models\ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION], true),
                            'bg-red-50 text-red-700 border border-red-200' => in_array($estadoFactura, ['cancelada', \App\Models\ObraFacturaBorrador::ESTATUS_CANCELADO, \App\Models\ObraFacturaBorrador::ESTATUS_RECHAZADO], true),
                            'bg-slate-50 text-slate-700 border border-slate-200' => !in_array($estadoFactura, ['timbrada', 'borrador', 'cancelada', \App\Models\ObraFacturaBorrador::ESTATUS_AUTORIZADO, \App\Models\ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION, \App\Models\ObraFacturaBorrador::ESTATUS_CANCELADO, \App\Models\ObraFacturaBorrador::ESTATUS_RECHAZADO], true),
                        ])">
                        @if($esBorradorObra)
                            {{ \App\Models\ObraFacturaBorrador::estatusLabels()[$factura->estatus] ?? ucfirst($factura->estatus) }}
                        @elseif($esBorradorCfdi)
                            Borrador
                        @else
                            {{ ucfirst($factura->estado) }}
                        @endif
                    </span>
                </td>
                --}}
               <td class="px-5 py-4">
    @php
        $estatusSat = match (true) {
            $esBorradorObra || $esBorradorCfdi => 'pendiente',
            $factura->estado === 'cancelada' => 'cancelada',
            $factura->estado === 'cancelacion_solicitada' => 'solicitud_cancelacion',
            default => 'vigente',
        };

        $estatusSatLabel = match ($estatusSat) {
            'pendiente' => 'Borrador por timbrar',
            'vigente' => 'Vigente',
            'cancelada' => 'Cancelada',
            'solicitud_cancelacion' => 'En proceso de cancelacion',
        };
    @endphp

    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium
        @class([
            'bg-emerald-50 text-emerald-700 border border-emerald-200' => $estatusSat === 'vigente',
            'bg-red-50 text-red-700 border border-red-200' => $estatusSat === 'cancelada',
            'bg-amber-50 text-amber-700 border border-amber-200' => in_array($estatusSat, ['solicitud_cancelacion', 'pendiente'], true),
        ])">
        {{ $estatusSatLabel }}
    </span>
</td>
                <td class="px-5 py-4 text-right">
                    @if($esBorradorObra)
                        <div class="flex justify-end gap-3">
                            @if($factura->estatus === \App\Models\ObraFacturaBorrador::ESTATUS_AUTORIZADO)
                                <a href="{{ route('sat.facturacion.create', ['borrador_id' => $factura->id]) }}"
                                   class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                    Facturar
                                </a>
                            @endif
                            <a href="{{ route('obras.factura-borradores.show', [$factura->obra_id, $factura->id]) }}"
                               class="text-sm font-medium text-slate-600 hover:text-slate-800">
                                Detalle
                            </a>
                        </div>
                    @elseif($esBorradorCfdi)
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('sat.facturacion.create', ['cfdi_borrador_id' => $factura->id]) }}"
                               class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                Continuar
                            </a>

                            <form method="POST"
                                  action="{{ route('sat.facturacion.borradores.destroy', $factura) }}"
                                  onsubmit="return confirm('Eliminar este borrador CFDI? Esta accion no se puede deshacer.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-800">
                                    Borrar
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('sat.facturacion.show', $factura) }}"
                           class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                            Ver
                        </a>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="px-5 py-10 text-center text-slate-500">
                    No hay facturas que coincidan con los filtros.
                </td>
            </tr>
        @endforelse
    </tbody>
            </table>
            @if($facturas->hasPages())
                <div class="px-5 py-4 border-t border-slate-200">
                    {{ $facturas->links() }}
                </div>
            @endif
        </div>
    </div>

    @if ($puedeRegistrarCobro)
        @include('sat.facturacion._modal_cobro_local')
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const table = document.querySelector('[data-facturacion-sort]');
        if (!table) return;

        const tbody = table.querySelector('tbody');
        const state = {};

        table.querySelectorAll('[data-sort-key]').forEach((button) => {
            button.addEventListener('click', () => {
                const key = button.dataset.sortKey;
                state[key] = state[key] === 'asc' ? 'desc' : 'asc';
                const direction = state[key] === 'asc' ? 1 : -1;
                const rows = [...tbody.querySelectorAll('[data-sort-row]')];

                rows.sort((a, b) => {
                    const name = `sort${key.charAt(0).toUpperCase()}${key.slice(1)}`;
                    const first = a.dataset[name] || '';
                    const second = b.dataset[name] || '';

                    if (key === 'fecha' || key === 'total') {
                        return (Number(first) - Number(second)) * direction;
                    }

                    return first.localeCompare(second, 'es', { numeric: true, sensitivity: 'base' }) * direction;
                });

                rows.forEach((row) => tbody.appendChild(row));
                table.querySelectorAll('[data-sort-indicator]').forEach((indicator) => {
                    indicator.textContent = indicator.dataset.sortIndicator === key
                        ? (state[key] === 'asc' ? '↑' : '↓')
                        : '↕';
                });
            });
        });
    });
</script>
@endpush

