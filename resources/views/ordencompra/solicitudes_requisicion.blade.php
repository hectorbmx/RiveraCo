@extends('layouts.admin')

@section('title', 'Solicitudes de orden de compra')

@section('content')
<div class="mx-auto max-w-7xl space-y-5 p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-[#0B265A]">Solicitudes de orden de compra</h1>
        <a href="{{ route('ordenes_compra.index') }}"
           class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-[#0B265A] hover:bg-slate-50">
            Volver a órdenes de compra
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#0B265A] text-white">
                    <tr>
                        <th scope="col" class="px-4 py-3">Solicitud</th>
                        <th scope="col" class="px-4 py-3">Obra</th>
                        <th scope="col" class="px-4 py-3">Material pendiente de compra</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($solicitudes as $pendiente)
                        @php
                            $solicitud = $pendiente['solicitud'];
                            $requisicion = $pendiente['requisicion'];
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 align-top">
                                <div class="font-semibold text-slate-900">{{ $solicitud->folio }}</div>
                                <div class="text-slate-600">Requisición {{ $requisicion->folio }}</div>
                                <div class="text-xs text-slate-500">{{ $requisicion->esDeInsumosCiviles() ? 'Insumos de Obra Civil' : 'Regular' }}</div>
                            </td>
                            <td class="px-4 py-3 align-top text-slate-700">
                                {{ $requisicion->obra->nombre }}
                                @if($requisicion->obra->clave_obra)
                                    <div class="text-xs text-slate-500">{{ $requisicion->obra->clave_obra }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-top text-slate-700">
                                <ul class="space-y-1">
                                    @foreach($pendiente['materiales'] as $linea)
                                        <li>
                                            <span class="whitespace-nowrap font-semibold tabular-nums">
                                                {{ number_format($linea['cantidad'], 3) }} {{ $linea['partida']->unidad }}
                                            </span>
                                            · {{ $linea['partida']->descripcion }}
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right align-top">
                                <a href="{{ route('ordenes_compra.create', ['solicitud_compra_requisicion_id' => $solicitud->id]) }}"
                                   class="inline-flex rounded-xl bg-[#0B265A] px-4 py-2 font-semibold text-white hover:bg-blue-900">
                                    Generar orden de compra
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                                No hay solicitudes con material pendiente de compra.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
