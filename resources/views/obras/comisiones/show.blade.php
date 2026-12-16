@extends('layouts.admin')

@section('title', 'Detalle de comisión')

@section('content')

    @include('obras.comisiones.partials.resultado-guardado')

    <div class="flex items-center justify-between mb-4">
        <div>
            <h1 class="text-xl font-semibold text-slate-800">
                Detalle de comisión – {{ $obra->nombre_obra ?? $obra->clave_obra ?? 'Obra' }}
            </h1>
            <p class="text-sm text-slate-500">
                Cliente: {{ $obra->cliente->nombre_comercial ?? 'N/D' }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('obras.edit', ['obra' => $obra->id, 'tab' => 'comisiones']) }}"
               class="text-sm text-slate-600 hover:text-slate-800">
                ← Volver a comisiones de la obra
            </a>

            <a href="{{ route('obras.comisiones.print', [$obra, $comision]) }}"target ="blank"
               class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-700 text-white text-sm font-medium hover:bg-slate-800">
                Imprimir formato
            </a>
        </div>
    </div>

    {{-- ENCABEZADO --}}
    <div class="bg-white border rounded-xl shadow-sm p-6 mb-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-4">
            Datos generales del formato
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div>
                <div class="text-[11px] uppercase text-slate-500">Fecha</div>
                <div class="font-medium text-slate-800">
                    {{ $comision->fecha?->format('d/m/Y') ?? '—' }}
                </div>
            </div>

            <div>
                <div class="text-[11px] uppercase text-slate-500">Pila</div>
                <div class="font-medium text-slate-800">
                    {{ $comision->pila->numero_pila ?? '—' }}
                </div>
            </div>

            <div>
                <div class="text-[11px] uppercase text-slate-500">No. de pila trabajada</div>
                <div class="font-medium text-slate-800">
                    {{ $comision->numero_formato ?? '—' }}
                </div>
            </div>

            <div>
                <div class="text-[11px] uppercase text-slate-500">Residente</div>
                <div class="font-medium text-slate-800">
                    @php $res = $comision->residente ?? null; @endphp
                    {{ $res ? $res->Nombre . ' ' . $res->Apellidos : '—' }}
                </div>
            </div>

            <div class="md:col-span-2">
                <div class="text-[11px] uppercase text-slate-500">Nombre del cliente (en formato)</div>
                <div class="font-medium text-slate-800">
                    {{ $comision->cliente_nombre ?? ($obra->cliente->nombre_comercial ?? '—') }}
                </div>
            </div>
        </div>

        @if($comision->observaciones)
            <div class="mt-4">
                <div class="text-[11px] uppercase text-slate-500 mb-1">Observaciones</div>
                <p class="text-sm text-slate-700 whitespace-pre-line">
                    {{ $comision->observaciones }}
                </p>
            </div>
        @endif
    </div>

    @error('etapa')
        <p role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
    @enderror

    @php
        $etapasVisibles = $comision->etapas
            ->filter(fn ($etapa) => $puedeCapturarEtapas || $etapa->estado !== 'no_aplica')
            ->values();
        $accionesEtapas = collect($seguimientoComision['etapas'])->keyBy('etapa');
    @endphp

    @include('obras.comisiones.partials.seguimiento', ['seguimiento' => $seguimientoComision])

    {{-- MOVIMIENTOS POR ETAPA (APP MOVIL) --}}
    <div class="bg-white border rounded-xl shadow-sm p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-semibold text-slate-700">
                Movimientos por etapa
            </h2>
            <span class="text-xs text-slate-500">
                {{ $etapasVisibles->count() }} etapas
            </span>
        </div>

        @if($etapasVisibles->isEmpty())
            <p class="text-sm text-slate-500">
                No hay movimientos por etapa registrados desde la app movil.
            </p>
        @else
            @php
                $etapaLabels = [
                    'perforacion' => 'Perforacion',
                    'bentonita' => 'Bentonita',
                    'ademe' => 'Ademe',
                    'acero' => 'Colocacion de acero',
                    'tuberia_tremi' => 'Tubería tremi',
                    'colado' => 'Colado',
                ];

                $estadoLabels = [
                    'pendiente' => 'Pendiente',
                    'en_proceso' => 'En proceso',
                    'completada' => 'Completada',
                    'no_aplica' => 'No aplica',
                ];

                $estadoClases = [
                    'pendiente' => 'bg-orange-50 text-orange-700 border-orange-100',
                    'en_proceso' => 'bg-blue-50 text-blue-700 border-blue-100',
                    'completada' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                    'no_aplica' => 'bg-slate-100 text-slate-600 border-slate-200',
                ];
            @endphp

            <div class="space-y-4">
                @foreach($etapasVisibles as $etapa)
                    @php
                        $estado = $etapa->estado ?? 'pendiente';
                        $horaInicio = $etapa->hora_inicio ? substr((string) $etapa->hora_inicio, 0, 5) : null;
                        $horaFin = $etapa->hora_fin ? substr((string) $etapa->hora_fin, 0, 5) : null;
                        $colapsable = in_array($etapa->etapa, ['bentonita', 'ademe'], true) && $estado === 'no_aplica';
                    @endphp

                    <div id="etapa-{{ $etapa->etapa }}" class="border border-slate-200 rounded-xl p-4" @if($colapsable) x-data="{ abierta: false }" @endif>
                        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-semibold text-slate-800">
                                        {{ $etapaLabels[$etapa->etapa] ?? ucfirst($etapa->etapa) }}
                                    </h3>
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full border text-[11px] font-semibold {{ $estadoClases[$estado] ?? 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                        {{ $estadoLabels[$estado] ?? $estado }}
                                    </span>
                                </div>

                                <div class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-slate-600" @if($colapsable) x-cloak x-show="abierta" @endif>
                                    <span>
                                        Horario:
                                        <strong class="text-slate-800">
                                            {{ ($etapa->fecha_inicio ? \Carbon\Carbon::parse($etapa->fecha_inicio)->format('d/m/Y') . ' ' : '') . ($horaInicio ?? '--:--') }}
                                            - {{ ($etapa->fecha_fin ? \Carbon\Carbon::parse($etapa->fecha_fin)->format('d/m/Y') . ' ' : '') . ($horaFin ?? '--:--') }}
                                        </strong>
                                    </span>
                                    <span>
                                        Pila:
                                        <strong class="text-slate-800">
                                            {{ $etapa->pila->numero_pila ?? $comision->pila->numero_pila ?? 'N/D' }}
                                        </strong>
                                    </span>
                                    <span>Fotos: <strong class="text-slate-800">{{ $etapa->fotos->count() }}</strong></span>
                                    <span>Personal: <strong class="text-slate-800">{{ $etapa->personal->count() }}</strong></span>
                                </div>

                                @if($etapa->observaciones)
                                    <p class="mt-3 text-sm text-slate-700 whitespace-pre-line" @if($colapsable) x-cloak x-show="abierta" @endif>
                                        {{ $etapa->observaciones }}
                                    </p>
                                @endif
                            </div>
                            @if($colapsable)
                                <button type="button" @click="abierta = !abierta" :aria-expanded="abierta.toString()"
                                        aria-controls="detalle-etapa-{{ $etapa->etapa }}"
                                        aria-label="Mostrar u ocultar {{ $etapaLabels[$etapa->etapa] }}"
                                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 p-2 text-slate-600 hover:bg-slate-100 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700">
                                    <svg aria-hidden="true" class="h-5 w-5 transition-transform" :class="{ 'rotate-180': abierta }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                    </svg>
                                </button>
                            @else
                                @include('obras.comisiones.partials.acciones-etapa', [
                                    'accionEtapa' => $accionesEtapas->get($etapa->etapa),
                                ])
                            @endif
                        </div>
                        <div id="detalle-etapa-{{ $etapa->etapa }}" @if($colapsable) x-cloak x-show="abierta" @endif>
                        @if($colapsable)
                            <div class="mt-3">
                                @include('obras.comisiones.partials.acciones-etapa', [
                                    'accionEtapa' => $accionesEtapas->get($etapa->etapa),
                                ])
                            </div>
                        @endif
                        @include('obras.comisiones.partials.gestion-etapa')

                        @if(($etapaSeleccionada['etapa'] ?? null) === $etapa->etapa)
                            @include('obras.comisiones.partials.formulario-etapa')
                        @endif

                        <div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-4">
                            <div>
                                <div class="text-[11px] uppercase tracking-wide text-slate-500 font-semibold mb-2">
                                    Fotos
                                </div>

                                @if($etapa->fotos->isEmpty())
                                    <p class="text-sm text-slate-500">Sin fotos registradas.</p>
                                @else
                                    <div class="flex flex-wrap gap-3">
                                        @foreach($etapa->fotos as $foto)
                                            @php $fotoUrl = Storage::disk('public')->url(ltrim($foto->path, '/')); @endphp
                                            <div>
                                            <a href="{{ $fotoUrl }}" target="_blank" class="block group">
                                                <img src="{{ $fotoUrl }}"
                                                     alt="Foto {{ $etapaLabels[$etapa->etapa] ?? $etapa->etapa }}"
                                                     class="h-24 w-24 rounded-lg object-cover border border-slate-200 group-hover:ring-2 group-hover:ring-slate-300">
                                                @if($foto->size)
                                                    <div class="mt-1 text-[11px] text-slate-500 text-center">
                                                        {{ number_format($foto->size / 1024, 0) }} KB
                                                    </div>
                                                @endif
                                            </a>
                                            @include('obras.comisiones.partials.borrar-foto')
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div>
                                <div class="text-[11px] uppercase tracking-wide text-slate-500 font-semibold mb-2">
                                    Personal involucrado
                                </div>

                                @if($etapa->personal->isEmpty())
                                    <p class="text-sm text-slate-500">Sin personal registrado.</p>
                                @else
                                    <div class="overflow-x-auto border border-slate-100 rounded-lg">
                                        <table class="min-w-full text-xs md:text-sm">
                                            <thead class="bg-[#0B265A] text-white">
                                                <tr>
                                                    <th class="px-3 py-2 text-left">Empleado</th>
                                                    <th class="px-3 py-2 text-left">Rol</th>
                                                    <th class="px-3 py-2 text-left">Actividad</th>
                                                    <th class="px-3 py-2 text-right">Importe</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                @foreach($etapa->personal as $persona)
                                                    @php
                                                        $empleado = $persona->empleado ?? $persona->asignacionEmpleado?->empleado;
                                                        $rol = $persona->rol ?? $persona->asignacionEmpleado?->rol;
                                                    @endphp
                                                    <tr>
                                                        <td class="px-3 py-2 font-medium text-slate-800">
                                                            {{ $empleado?->nombre_completo ?? 'N/D' }}
                                                        </td>
                                                        <td class="px-3 py-2 text-slate-600">
                                                            {{ $rol?->nombre ?? 'N/D' }}
                                                        </td>
                                                        <td class="px-3 py-2 text-slate-600">
                                                            {{ $persona->actividad?->nombre ?? ($persona->comisiona ? 'Comisiona' : 'No comisiona') }}
                                                        </td>
                                                        <td class="px-3 py-2 text-right text-slate-700">
                                                            ${{ number_format((float) ($persona->importe_calculado ?? $persona->importe_comision), 2) }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if(false)
    {{-- PERSONAL EN LA OBRA --}}
    <div class="bg-white border rounded-xl shadow-sm p-6 mb-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-3">
            Personal en la obra
        </h2>

        @if($comision->personales->isEmpty())
            <p class="text-sm text-slate-500">
                No hay registros de personal para esta comisión.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-xs md:text-sm">
                    <thead class="bg-[#0B265A] border-b border-[#0B265A] text-white">
                        <tr>
                            <th class="py-2 px-2 text-left">Inicio</th>
                            <th class="py-2 px-2 text-left">Fin</th>
                            <th class="py-2 px-2 text-left">Comida (hrs)</th>
                            <th class="py-2 px-2 text-left">Horas laboradas</th>
                            <th class="py-2 px-2 text-left">Tiempo extra</th>
                            <th class="py-2 px-2 text-left">Personal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($comision->personales as $pers)
                            @php
                                $asig = $pers->asignacionEmpleado ?? null;
                                $emp  = $asig?->empleado;
                            @endphp
                            <tr class="border-b">
                                <td class="py-2 px-2">{{ $pers->hora_inicio ?? '—' }}</td>
                                <td class="py-2 px-2">{{ $pers->hora_fin ?? '—' }}</td>
                                <td class="py-2 px-2"> {{ $pers->comida_min ? number_format($pers->comida_min / 60, 2) : '0.00' }}</td>
                                <td class="py-2 px-2">{{ number_format($pers->horas_laboradas ?? 0, 2) }}</td>
                                <td class="py-2 px-2">{{ number_format($pers->tiempo_extra ?? 0, 2) }}</td>
                                <td class="py-2 px-2">
                                    @if($emp)
                                        <div class="flex flex-col">
                                            <span class="font-medium text-slate-800">
                                                {{ $emp->Nombre }} {{ $emp->Apellidos }}
                                            </span>
                                            <span class="text-[11px] text-slate-500">
                                                {{ $emp->Puesto ?? $emp->puesto_base }}
                                            </span>
                                        </div>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @endif

    {{-- DETALLE DE PERFORACIÓN (DIÁMETROS / VOLÚMENES) --}}
    <div class="bg-white border rounded-xl shadow-sm p-6 mb-6">
    <h2 class="text-sm font-semibold text-slate-700 mb-3">
        Detalle de perforación (diámetros, volúmenes y horarios)
    </h2>

    @if($comision->detalles->isEmpty())
        <p class="text-sm text-slate-500">
            No hay detalles de perforación capturados.
        </p>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs md:text-sm">
                <thead class="bg-[#0B265A] border-b border-[#0B265A] text-white">
                    <tr>
                        <th class="py-2 px-2 text-left">Pila</th>
                        <th class="py-2 px-2 text-left">Inicio</th>
                        <th class="py-2 px-2 text-left">Fin</th>

                        <th class="py-2 px-2 text-left">Diámetro</th>
                        <th class="py-2 px-2 text-left">Cant</th>
                        <th class="py-2 px-2 text-left">Prof.</th>
                        <th class="py-2 px-2 text-left">Mts. comisión</th>
                        <th class="py-2 px-2 text-left">Kg/acero</th>
                        <th class="py-2 px-2 text-left">Vol. bent.</th>
                        <th class="py-2 px-2 text-left">Vol. concr.</th>
                        <th class="py-2 px-2 text-left">Mts. Adem.</th>
                        <th class="py-2 px-2 text-left">Cant. camp.</th>
                        <th class="py-2 px-2 text-left">Adic.</th>
                    </tr>
                </thead>

              <tbody>
    @foreach($comision->detalles as $det)
        <tr class="border-b">
            {{-- Pila (código catálogo desde la cabecera) --}}
            <td class="py-2 px-2 font-semibold">
                {{ optional($comision->pila->catalogo ?? null)->codigo ?? optional($comision->pila)->tipo ?? '—' }}
                {{-- o simplemente: {{ optional($comision->pila)->tipo ?? '—' }} si ya tienes el tipo aquí --}}
            </td>

            {{-- Inicio / Fin perforación: vienen "pegados" desde el controlador --}}
            <td class="py-2 px-2">
                @if($det->hora_inicio_perf)
                    {{ \Carbon\Carbon::parse($det->hora_inicio_perf)->format('H:i') }}
                @else
                    —
                @endif
            </td>
            <td class="py-2 px-2">
                @if($det->hora_fin_perf)
                    {{ \Carbon\Carbon::parse($det->hora_fin_perf)->format('H:i') }}
                @else
                    —
                @endif
            </td>

            {{-- Resto de columnas --}}
            <td class="py-2 px-2">{{ $det->diametro ?? '—' }}</td>
            <td class="py-2 px-2">{{ $det->cantidad ?? '—' }}</td>
            <td class="py-2 px-2">{{ $det->profundidad ?? '—' }}</td>
            <td class="py-2 px-2">{{ $det->metros_sujetos_comision ?? '—' }}</td>
            <td class="py-2 px-2">{{ $det->kg_acero ?? '—' }}</td>
            <td class="py-2 px-2">{{ $det->vol_bentonita ?? '—' }}</td>
            <td class="py-2 px-2">{{ $det->vol_concreto ?? '—' }}</td>
            <td class="py-2 px-2">{{ $det->ml_ademe_bauer ?? '—' }}</td>
            <td class="py-2 px-2">{{ $det->campana_pzas ?? '—' }}</td>
            <td class="py-2 px-2">{{ $det->adicional ?? '—' }}</td>
        </tr>
    @endforeach
</tbody>


            </table>
        </div>
    @endif
</div>
{{-- COSTOS / ACTIVIDADES POR EMPLEADO --}}
<div class="bg-white border rounded-xl shadow-sm mb-6 overflow-hidden">
    <div class="bg-[#0B265A] px-6 py-3">
        <h2 class="text-sm font-semibold text-white">
            Resumen de comisiones por empleado
        </h2>
    </div>
    <div class="overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-[#0B265A] border-b border-[#0B265A]">
            <tr>
                <th class="px-4 py-2 text-left text-xs font-semibold text-white">Empleado</th>
                <th class="px-4 py-2 text-left text-xs font-semibold text-white">Rol</th>

                @foreach(($columnas ?? []) as $key => $label)
                    <th class="px-4 py-2 text-right text-xs font-semibold text-white">{{ $label }}</th>
                @endforeach

                {{-- <th class="px-4 py-2 text-right text-xs font-semibold text-white">T. extra</th> --}}
                <th class="px-4 py-2 text-right text-xs font-semibold text-white">Total</th>
            </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
            @forelse(($matriz ?? []) as $r)
                <tr>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $r['empleado'] }}</td>
                    <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $r['rol'] }}</td>

                    @foreach(($columnas ?? []) as $key => $label)
                        <td class="px-4 py-2 text-right">
                           ${{ number_format($r['conceptos'][$key] ?? 0, 2) }}
                        </td>
                    @endforeach

                    {{-- <td class="px-4 py-2 text-right">{{ number_format($r['importe_extra'] ?? 0, 2) }}</td> --}}
                    <td class="px-4 py-2 text-right font-semibold">{{ number_format($r['total'] ?? 0, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td class="px-4 py-6 text-center text-slate-500" colspan="{{ 3 + count($columnas ?? []) }}">
                        No hay personal registrado en esta comisión.
                    </td>
                </tr>
            @endforelse
        </tbody>

        @if(count($matriz ?? []))
            <tfoot class="bg-slate-50 border-t border-slate-200">
                <tr>
                    <td class="px-4 py-2 font-semibold text-slate-700" colspan="2">Totales</td>

                    @foreach(($columnas ?? []) as $key => $label)
                        <td class="px-4 py-2 text-right font-semibold">
                            {{ number_format($totalesCols[$key] ?? 0, 2) }}
                        </td>
                    @endforeach

                    {{-- <td class="px-4 py-2"></td> --}}
                    <td class="px-4 py-2 text-right font-bold">
                        {{ number_format($granTotal ?? 0, 2) }}
                    </td>
                </tr>
            </tfoot>
        @endif
    </table>
    </div>
</div>


    <!-- {{-- REPORTE DE PERFORACIÓN --}}
    <div class="bg-white border rounded-xl shadow-sm p-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-3">
            Reporte de perforación
        </h2>

        @if($comision->perforaciones->isEmpty())
            <p class="text-sm text-slate-500">
                No hay registros de reporte de perforación.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-xs md:text-sm">
                    <thead class="bg-[#0B265A] border-b border-[#0B265A] text-white">
                        <tr>
                            <th class="py-2 px-2 text-left">Inicio</th>
                            <th class="py-2 px-2 text-left">Término</th>
                            <th class="py-2 px-2 text-left">Información pila</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($comision->perforaciones as $perf)
                            <tr class="border-b">
                                <td class="py-2 px-2">{{ $perf->inicio ?? '—' }}</td>
                                <td class="py-2 px-2">{{ $perf->termino ?? '—' }}</td>
                                <td class="py-2 px-2">{{ $perf->info_pila ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div> -->

@endsection


