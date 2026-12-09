@extends('layouts.admin')

@section('title', 'Dashboard de máquinas')

@section('content')
<style>
    .dashboard-maquinas-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        align-items: start;
        gap: 1rem;
    }

    @media (min-width: 640px) {
        .dashboard-maquinas-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (min-width: 1200px) {
        .dashboard-maquinas-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }

    .dashboard-maquina { border-left: 4px solid #64748b; }
    .dashboard-maquina[data-estado="operativa"] { border-left-color: #047857; }
    .dashboard-maquina[data-estado="en_reparacion"] { border-left-color: #b45309; }
    .dashboard-maquina[data-estado="fuera_servicio"] { border-left-color: #b91c1c; }
    .dashboard-maquina-personal { max-height: 10rem; overflow-y: auto; }
</style>

@php
    $coloresEstado = [
        'operativa' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'en_reparacion' => 'border-amber-200 bg-amber-50 text-amber-700',
        'fuera_servicio' => 'border-rose-200 bg-rose-50 text-rose-700',
    ];
    $coloresUbicacion = [
        'en_obra' => 'border-blue-200 bg-blue-50 text-blue-700',
        'en_camino' => 'border-amber-200 bg-amber-50 text-amber-700',
        'en_reparacion' => 'border-amber-200 bg-amber-50 text-amber-700',
    ];
    $tonoNeutro = 'border-slate-200 bg-slate-50 text-slate-700';
@endphp

<section aria-labelledby="dashboard-maquinas-titulo">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 id="dashboard-maquinas-titulo" class="text-2xl font-bold text-[#0B265A]">Máquinas</h1>
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="vista" value="maquinas">
                <label for="dashboard-maquina-estado" class="text-sm font-semibold text-[#0B265A]">Estado</label>
                <select id="dashboard-maquina-estado" name="estado" onchange="this.form.requestSubmit()"
                        class="rounded-lg border border-slate-300 bg-white py-2 pl-3 pr-8 text-sm text-slate-800">
                    <option value="">Todos</option>
                    @foreach ($estados as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected($estado === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                <label for="dashboard-maquina-ubicacion" class="text-sm font-semibold text-[#0B265A]">Ubicación</label>
                <select id="dashboard-maquina-ubicacion" name="ubicacion" onchange="this.form.requestSubmit()"
                        class="rounded-lg border border-slate-300 bg-white py-2 pl-3 pr-8 text-sm text-slate-800">
                    <option value="">Todas</option>
                    @foreach ($ubicaciones as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected($ubicacion === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">Filtrar</button></noscript>
            </form>
            <a href="{{ route('maquinas.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-[#0B265A] hover:bg-slate-50">
                Vista de lista
            </a>
        </div>
    </div>

    <div class="dashboard-maquinas-grid">
        @forelse ($maquinas as $maquina)
            @php
                $estadoMaquina = $maquina->estado === 'fuera_de_servicio' ? 'fuera_servicio' : $maquina->estado;
                $asignacionesAbiertas = (int) $maquina->asignaciones_abiertas_count;
                $enObra = $maquina->ubicacion === 'en_obra';
                $obra = $enObra && $asignacionesAbiertas === 1 ? $maquina->asignacionActiva?->obra : null;
                $fin = $obra?->fecha_fin_programada;
                $personal = $personalPorObra->get($obra?->id);
            @endphp
            <article class="dashboard-maquina min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"
                     data-estado="{{ $estadoMaquina }}">
                <header class="flex items-start justify-between gap-2 border-b border-slate-200 bg-slate-50 px-3 py-2">
                    <div class="min-w-0">
                        @if ($maquina->codigo)
                            <p class="break-words text-xs font-semibold text-blue-800">{{ $maquina->codigo }}</p>
                        @endif
                        <h2 class="break-words text-base font-bold leading-tight text-[#0B265A]">
                            <a href="{{ route('maquinas.show', $maquina) }}" class="hover:underline">{{ $maquina->nombre ?: 'Máquina' }}</a>
                        </h2>
                    </div>
                    @if ($obra)
                        <div class="shrink-0 text-right text-xs">
                            <p class="text-slate-600">{{ $fin ? 'Fin programado' : 'Sin fecha programada' }}</p>
                            @if ($fin)
                                <time datetime="{{ $fin->toDateString() }}" class="font-semibold {{ $fin->lt(today()) ? 'text-amber-800' : 'text-slate-800' }}">
                                    {{ $fin->format('d/m/Y') }}
                                </time>
                                @if ($fin->lt(today())) <span class="block text-amber-800">Fecha vencida</span> @endif
                            @endif
                        </div>
                    @endif
                </header>
                <div class="space-y-2 px-3 py-2">
                    <dl class="flex flex-wrap gap-2 text-xs font-semibold">
                        <div>
                            <dt class="sr-only">Estado</dt>
                            <dd class="rounded-lg border px-2 py-1 {{ $coloresEstado[$estadoMaquina] ?? $tonoNeutro }}">
                                {{ $estados[$estadoMaquina] ?? ($estadoMaquina ?: 'Sin estado') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="sr-only">Ubicación</dt>
                            <dd class="rounded-lg border px-2 py-1 {{ $coloresUbicacion[$maquina->ubicacion] ?? $tonoNeutro }}">
                                {{ $ubicaciones[$maquina->ubicacion] ?? 'Sin ubicación' }}
                            </dd>
                        </div>
                    </dl>

                    @if ($asignacionesAbiertas > 1)
                        <p class="text-xs text-amber-800"><strong>Requiere revisión</strong> · {{ $asignacionesAbiertas }} asignaciones abiertas</p>
                    @elseif ($obra)
                        <a href="{{ route('obras.edit', $obra) }}" class="block break-words text-sm font-semibold text-[#0B265A] hover:underline">
                            @if ($obra->clave_obra){{ $obra->clave_obra }} · @endif{{ $obra->nombre }}
                        </a>
                    @elseif ($enObra)
                        <p class="text-sm text-slate-600">{{ $asignacionesAbiertas ? 'Obra no disponible' : 'Sin obra asignada' }}</p>
                    @endif
                </div>
                @if ($personal?->isNotEmpty())
                    <div class="border-t border-slate-200 px-3 py-2">
                        <h3 id="personal-maquina-{{ $maquina->id }}" class="text-xs font-semibold text-[#0B265A]">
                            Personal de obra ({{ $personal->count() }})
                        </h3>
                        <ul aria-labelledby="personal-maquina-{{ $maquina->id }}" @if ($personal->count() > 3) tabindex="0" @endif
                            class="dashboard-maquina-personal divide-y divide-slate-200 text-xs">
                            @foreach ($personal as $persona)
                                <li class="break-words py-1">
                                    <span class="font-semibold text-slate-800">{{ $persona['nombre'] }}</span>
                                    <span class="text-slate-600"> · {{ $persona['puesto'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </article>
        @empty
            <p class="col-span-full rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
                {{ $estado || $ubicacion ? 'No hay máquinas con los filtros seleccionados.' : 'No hay máquinas registradas.' }}
            </p>
        @endforelse
    </div>
</section>
@endsection
