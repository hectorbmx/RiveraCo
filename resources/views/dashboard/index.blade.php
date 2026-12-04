@extends('layouts.admin')

@section('title', 'Dashboard 2.0')

@section('content')
<style>
    .dashboard-obras-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        align-items: start;
        gap: 1rem;
    }

    @media (min-width: 640px) {
        .dashboard-obras-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (min-width: 1200px) {
        .dashboard-obras-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }

    .dashboard-obra {
        --borde-obra: #b8c5d3;
        --acento-obra: #64748b;
        border: 1px solid var(--borde-obra);
        border-left: 4px solid var(--acento-obra);
    }

    .dashboard-obra[data-tipo="PILAS"] {
        --borde-obra: #9fbfe9;
        --acento-obra: #2563b0;
    }

    .dashboard-obra[data-tipo="POZOS"] {
        --borde-obra: #91c9bc;
        --acento-obra: #0f766e;
    }

    .dashboard-obra[data-tipo="CIVIL"],
    .dashboard-obra[data-tipo="OBRA_CIVIL"] {
        --borde-obra: #dec18c;
        --acento-obra: #b36b10;
    }

    .dashboard-obra-cover {
        background: linear-gradient(135deg, #e6eefb, #f6faff);
        min-height: 112px;
    }
</style>

<section aria-labelledby="dashboard-obras-titulo">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 id="dashboard-obras-titulo" class="text-2xl font-bold text-[#0B265A]">Obras activas</h1>
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                <label for="dashboard-tipo-obra" class="text-sm font-semibold text-[#0B265A]">Tipo de obra</label>
                <select id="dashboard-tipo-obra" name="tipo_obra" onchange="this.form.requestSubmit()"
                        class="rounded-lg border border-slate-300 bg-white py-2 pl-3 pr-8 text-sm text-slate-800">
                    <option value="todas" @selected($tipo === 'todas')>Todas</option>
                    <option value="pilas" @selected($tipo === 'pilas')>Pilas</option>
                    <option value="pozos" @selected($tipo === 'pozos')>Pozos</option>
                    <option value="civil" @selected($tipo === 'civil')>Civil</option>
                </select>
                <noscript><button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">Filtrar</button></noscript>
            </form>
            <span class="rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs font-semibold text-green-800">
                Solo obras activas · {{ $obras->total() }}
            </span>
        </div>
    </div>

    @if($obras->isEmpty())
        <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
            {{ $tipo === 'todas' ? 'No hay obras en ejecución disponibles para tu perfil.' : 'No hay obras en ejecución de este tipo.' }}
        </p>
    @else
        <div class="dashboard-obras-grid">
            @foreach($obras as $tarjeta)
                @php($obra = $tarjeta['obra'])
                <article class="dashboard-obra min-w-0 overflow-hidden rounded-xl bg-white shadow-sm"
                         data-tipo="{{ strtoupper(trim((string) $obra->tipo_obra)) }}">
                    <header class="dashboard-obra-cover flex items-center justify-between gap-2 px-4 py-3">
                        <div class="min-w-0 space-y-1 break-words">
                            <p class="text-xs font-semibold text-blue-800">{{ $obra->clave_obra ?: 'Sin folio' }}</p>
                            <h2 class="text-lg font-bold leading-tight text-[#0B265A]">
                                <a class="hover:underline" href="{{ route('obras.edit', $obra) }}">{{ $obra->nombre }}</a>
                            </h2>
                            @if($tarjeta['monto_obra'] !== null)
                                <p class="text-sm font-semibold text-green-800">
                                    <span class="sr-only">Costo de la obra</span>
                                    ${{ number_format((float) $tarjeta['monto_obra'], 2) }} MXN
                                </p>
                            @else
                                <p class="text-sm text-slate-600">Sin costo registrado</p>
                            @endif
                        </div>
                        <img src="{{ asset('images/presupuesto-perforadora.png') }}" alt="" width="64" height="64" class="h-16 w-16 shrink-0 object-contain">
                    </header>

                    <div class="space-y-4 p-4">
                        <dl class="space-y-2">
                            <div>
                                <dt class="text-xs text-slate-600">{{ $tarjeta['maquinas']->count() > 1 ? 'Máquinas asignadas' : 'Máquina asignada' }}</dt>
                                <dd class="break-words text-sm font-semibold text-slate-800">{{ $tarjeta['maquinas']->implode(', ') ?: 'Por asignar' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-600">{{ $tarjeta['residentes']->count() > 1 ? 'Residentes asignados' : 'Residente asignado' }}</dt>
                                <dd class="break-words text-sm font-semibold text-slate-800">{{ $tarjeta['residentes']->implode(', ') ?: 'Por asignar' }}</dd>
                            </div>
                        </dl>

                        <div class="space-y-3 border-t border-slate-200 pt-3">
                            @foreach([
                                ['Avance de obra', $tarjeta['avance'], '#1666bb', $tarjeta['base_avance']],
                                ['Avance facturado', $tarjeta['facturado'], '#7c3aed', 'Facturas emitidas sobre el monto de la obra'],
                                ['Avance cobrado', $tarjeta['cobrado'], '#09865d', 'Cobros sobre el monto de la obra'],
                            ] as [$etiqueta, $porcentaje, $color, $base])
                                <div>
                                    <div class="flex flex-wrap items-baseline justify-between gap-1 text-xs text-slate-600">
                                        <span title="{{ $base }}">{{ $etiqueta }}</span>
                                        @if($porcentaje !== null)
                                            <strong class="text-slate-800">{{ $porcentaje }}%</strong>
                                        @else
                                            <span>Sin base registrada</span>
                                        @endif
                                    </div>
                                    @if($porcentaje !== null)
                                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                            <div class="h-full rounded-full" style="width: {{ min(100, $porcentaje) }}%; background-color: {{ $color }}"></div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="space-y-3 border-t border-slate-200 pt-3">
                            <div class="grid grid-cols-2 gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs text-slate-600">Otros gastos</p>
                                    <p class="break-words text-base font-semibold text-[#0B265A]">${{ number_format($tarjeta['costos']['otros_gastos'], 2) }}</p>
                                </div>
                                <div class="min-w-0 text-right">
                                    <p class="text-xs text-slate-600">Nómina acumulada</p>
                                    @include('obras.partials.nomina-acumulada', ['costos' => $tarjeta['costos']])
                                </div>
                            </div>
                            <div class="border-t border-slate-200 pt-2">
                                <p class="text-xs text-slate-600">Costo acumulado · MXN</p>
                                <p class="break-words text-lg font-bold text-[#0B265A]">${{ number_format($tarjeta['costos']['gastado'], 2) }}</p>
                            </div>
                        </div>
                    </div>

                    <details class="border-t border-slate-200 bg-slate-50">
                        <summary class="cursor-pointer px-4 py-3 text-xs font-semibold text-[#0B265A]">
                            Personal asignado ({{ $tarjeta['personal']->count() }})
                        </summary>
                        <ul class="divide-y divide-slate-200 px-4 pb-3 text-sm">
                            @forelse($tarjeta['personal'] as $persona)
                                <li class="break-words py-2">
                                    <span class="font-semibold text-slate-800">{{ $persona['nombre'] }}</span>
                                    <span class="block text-xs text-slate-600">{{ $persona['puesto'] }}</span>
                                </li>
                            @empty
                                <li class="py-2 text-slate-600">Todavía no hay personal asignado.</li>
                            @endforelse
                        </ul>
                    </details>
                </article>
            @endforeach
        </div>

        @if($obras->hasPages())
            <div class="mt-5">{{ $obras->links() }}</div>
        @endif
    @endif
</section>
@endsection
