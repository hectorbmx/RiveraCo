@extends('layouts.admin')

@section('title', 'Empleados')

@section('content')
<style>
    .empleados-filtros-fila {
        display: flex;
        flex-wrap: wrap;
        align-items: end;
        gap: .625rem .75rem;
    }

    .empleados-filtros-campos {
        display: grid;
        flex: 1 1 24rem;
        grid-template-columns: minmax(0, 1fr) minmax(6.5rem, .45fr) minmax(8rem, .65fr);
        gap: .5rem;
        max-width: 40rem;
        min-width: 0;
    }

    .empleados-filtros-acciones {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem;
        margin-left: auto;
    }

    .empleados-filtros-acciones > div > :is(a, button) {
        display: inline-flex;
        align-items: center;
        height: 38px;
    }

    @media (max-width: 639px) {
        .empleados-filtros-campos {
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        }

        .empleados-filtros-buscar {
            grid-column: 1 / -1;
        }

        .empleados-filtros-acciones {
            margin-left: 0;
        }
    }
</style>
<div class="max-w-9xl mx-auto">



    @php
        $areaFiltroOpciones = ['' => 'Todas'];

        foreach ($areas as $item) {
            $areaFiltroOpciones[$item->id] = trim(($item->codigo ? $item->codigo . ' - ' : '') . $item->nombre);
        }

        $documentosSortActual = $documentosSort ?? request('documentos_sort');
        $documentosNextSort = $documentosSortActual === 'desc' ? 'asc' : 'desc';
        $documentosSortUrl = route('empleados.index', array_merge(request()->except('page'), ['documentos_sort' => $documentosNextSort]));
        $perPageActual = $perPage ?? (int) request('per_page', 15);
        $perPageOpciones = [15, 25, 50, 100];
        $filtrosFoto = request()->except(['page', 'sin_foto']);
        if (!$sinFoto) {
            $filtrosFoto['sin_foto'] = 1;
        }
    @endphp

    @if(auth()->user()?->can('empleados.access') && auth()->user()?->can(\App\Http\Controllers\EmpleadoDocumentoController::PERMISO_EXPORTAR_EXPEDIENTES))
        <form id="formExportarExpedientes" method="POST" action="{{ route('empleados.documentos.exportar') }}"
              data-total="{{ $empleados->total() }}">
            @csrf
            <input type="hidden" name="q" value="{{ $search }}">
            <input type="hidden" name="estatus" value="{{ $estatus }}">
            <input type="hidden" name="area" value="{{ $area }}">
            <input type="hidden" name="sin_foto" value="{{ $sinFoto ? 1 : 0 }}">
        </form>
        @push('scripts')
        <script>
        document.getElementById('formExportarExpedientes').addEventListener('submit', (evento) => {
            const total = Number(evento.currentTarget.dataset.total);
            const seleccion = total === 1 ? '1 empleado' : total + ' empleados';
            if (!window.confirm('¿Descargar los documentos vigentes de ' + seleccion + ' del listado filtrado?')) {
                evento.preventDefault();
            }
        });
        </script>
        @endpush
    @endif

    <x-filters.card action="{{ route('empleados.index') }}" columns="empleados-filtros-fila" class="mb-6">
        @if($sinFoto)
            <input type="hidden" name="sin_foto" value="1">
        @endif
        @if($perPageActual !== 15)
            <input type="hidden" name="per_page" value="{{ $perPageActual }}">
        @endif
        @if($documentosSortActual)
            <input type="hidden" name="documentos_sort" value="{{ $documentosSortActual }}">
        @endif
        <div class="empleados-filtros-campos">
            <x-filters.input
                name="q"
                label="Buscar"
                :value="$search ?? ''"
                placeholder="Nombre, área o puesto..."
                span="empleados-filtros-buscar min-w-0"
                type="search"
                glow />

            <x-filters.select
                name="estatus"
                label="Estatus"
                :value="$estatus ?? 'activo'"
                :options="['activo' => 'Activos', 'baja' => 'Baja', 'todos' => 'Todos']"
                span="min-w-0" />

            <x-filters.select
                name="area"
                label="Área"
                :value="$area ?? ''"
                :options="$areaFiltroOpciones"
                span="min-w-0" />
        </div>

        <div class="empleados-filtros-acciones">
            <x-filters.actions
                submit-label="Filtrar"
                clear-url="{{ route('empleados.index') }}"
                span="" />

            <a href="{{ route('empleados.index', $filtrosFoto) }}"
               aria-label="{{ $sinFoto ? 'Quitar filtro Sin foto' : 'Filtrar empleados sin foto' }}"
               class="whitespace-nowrap rounded-xl border px-3 py-2 text-sm font-semibold shadow-sm transition
                      {{ $sinFoto ? 'border-[#FFC107] bg-[#FFC107] text-[#0B265A]' : 'border-white/25 bg-white/10 text-white hover:bg-white/20' }}">
                {{ $sinFoto ? 'Sin foto activo' : 'Sin foto' }}
            </a>

            <a href="{{ route('usuarios.export', request()->query()) }}"
               title="Exportar a Excel"
               class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-3 py-2 rounded-xl shadow transition flex items-center gap-1.5 text-xs h-[38px] whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Excel
            </a>

            @if(auth()->user()?->can('empleados.access') && auth()->user()?->can(\App\Http\Controllers\EmpleadoDocumentoController::PERMISO_EXPORTAR_EXPEDIENTES))
                <button type="submit" form="formExportarExpedientes" @disabled($empleados->total() === 0)
                        class="h-[38px] whitespace-nowrap rounded-xl border border-white/25 bg-white/10 px-3 text-xs font-semibold text-white shadow transition hover:bg-white/20 disabled:cursor-not-allowed disabled:opacity-50">
                    Exportar expedientes
                </button>
            @endif

            <a href="{{ route('empleados.create') }}"
               class="bg-[#FFC107] text-[#0B265A] font-semibold px-3 py-2 rounded-xl shadow hover:bg-[#e0ac05] transition flex items-center gap-1.5 text-xs h-[38px] whitespace-nowrap mb-[2px]">
                + Nuevo empleado
            </a>
        </div>
    </x-filters.card>

    {{-- Mensaje flash --}}
    @if(session('success'))
        <div class="mb-4 p-3 rounded-lg bg-green-100 text-green-700 text-sm">
            {{ session('success') }}
        </div>
    @endif

    @error('expedientes')
        <p role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ $message }}</p>
    @enderror

    @php
        $avanceGeneral = $resumenCaptura['documentos_posibles'] > 0
            ? round(($resumenCaptura['documentos_cargados'] / $resumenCaptura['documentos_posibles']) * 100)
            : 0;

        $avanceGeneralBar = match (true) {
            $avanceGeneral >= 100 => 'bg-emerald-500',
            $avanceGeneral >= 70 => 'bg-yellow-500',
            $avanceGeneral >= 40 => 'bg-orange-500',
            default => 'bg-red-500',
        };
    @endphp

    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-500">
                    Avance general de captura de documentos
                </p>
                <div class="mt-2 flex items-end gap-3">
                    <span class="text-3xl font-bold text-[#0B265A]">{{ $avanceGeneral }}%</span>
                    <span class="pb-1 text-sm text-slate-500">
                        {{ $resumenCaptura['documentos_cargados'] }} / {{ $resumenCaptura['documentos_posibles'] }} documentos
                    </span>
                </div>
            </div>

            <div class="text-left md:text-right">
                <div class="text-sm font-medium text-slate-700">
                    {{ $resumenCaptura['empleados_completos'] }} / {{ $resumenCaptura['empleados_totales'] }} empleados completos
                </div>
                <div class="text-xs text-slate-500">
                    Relación según documentos obligatorios configurados
                </div>
            </div>
        </div>

        <div class="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
            <div class="h-full rounded-full {{ $avanceGeneralBar }}" style="width: {{ $avanceGeneral }}%"></div>
        </div>
    </div>

    {{-- Tabla --}}
    <div class="bg-white rounded-2xl shadow overflow-hidden">
        <table class="min-w-full text-sm">
            <thead  class="bg-[#0B265A] text-white">
                <tr class="text-left text-slate-500 border-b">
                    <th class="py-2 px-3">Empleado</th>
                    <th class="py-2 px-3">Área</th>
                    <th class="py-2 px-3">Puesto</th>
                    <th class="py-2 px-3">Sueldo</th>
                    <th class="py-2 px-3">
                        <a href="{{ $documentosSortUrl }}"
                           class="inline-flex items-center gap-1 text-white hover:text-[#FFC107] transition"
                           title="Ordenar por avance de documentos">
                            <span>Documentos</span>
                            @if($documentosSortActual === 'desc')
                                <span class="text-[10px]">&darr;</span>
                            @elseif($documentosSortActual === 'asc')
                                <span class="text-[10px]">&uarr;</span>
                            @else
                                <span class="text-[10px] opacity-60">&updownarrow;</span>
                            @endif
                        </a>
                    </th>
                    <th class="py-2 px-3">Estatus</th>
                    <th class="py-2 px-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($empleados as $emp)
                    <tr class="border-b last:border-b-0 hover:bg-slate-50">
                      <td class="py-2 px-3">
                        <!-- Enlace en el nombre -->
                        <a href="{{ route('empleados.edit', ['empleado' => $emp->id_Empleado, 'tab' => 'datos']) }}" 
                        class="font-medium text-slate-800 hover:text-blue-600 transition-colors">
                            {{ $emp->Apellidos }} {{ $emp->Nombre }}
                        </a>
                        <br>
                        <span class="text-xs text-slate-400">
                            ID: {{ $emp->id_Empleado }} · Ingreso:
                            {{ $emp->Fecha_ingreso ? $emp->Fecha_ingreso->format('d/m/Y') : '-' }}
                        </span>
                    </td>
                        <td class="py-2 px-3">{{ $emp->areaRef->nombre ?? '-' }}</td>
                        <td class="py-2 px-3">{{ $emp->Puesto ?? '-' }}</td>
                        <td class="py-2 px-3">
                            @if(!is_null($emp->Sueldo_real ?? $emp->Sueldo))
                                ${{ number_format($emp->Sueldo_real ?? $emp->Sueldo, 2) }}
                            @else
                                -
                            @endif
                        </td>
                        @php
                            $obligatoriosIds = $documentosObligatorios
                                ->pluck('id')
                                ->toArray();

                            $documentosUltimosPorTipo = $emp->documentos
                                ->filter(fn($doc) => $doc->documento_tipo_id)
                                ->sortByDesc('created_at')
                                ->unique('documento_tipo_id');

                            $documentosCargadosIds = $documentosUltimosPorTipo
                                ->pluck('documento_tipo_id')
                                ->unique()
                                ->toArray();

                            $totalObligatorios = count($obligatoriosIds);

                            $documentosFaltantes = $documentosObligatorios
                                ->whereNotIn('id', $documentosCargadosIds)
                                ->pluck('nombre')
                                ->values();

                            $totalCargados = collect($obligatoriosIds)
                                ->filter(fn($id) => in_array($id, $documentosCargadosIds))
                                ->count();

                            $porcentajeDocumentos = $totalObligatorios > 0
                                ? round(($totalCargados / $totalObligatorios) * 100)
                                : 0;

                            $colorBarra = match (true) {
                                $porcentajeDocumentos >= 100 => 'bg-green-500',
                                $porcentajeDocumentos >= 70 => 'bg-yellow-500',
                                $porcentajeDocumentos >= 40 => 'bg-orange-500',
                                default => 'bg-red-500',
                            };

                            $colorTexto = match (true) {
                                $porcentajeDocumentos >= 100 => 'text-green-700',
                                $porcentajeDocumentos >= 70 => 'text-yellow-700',
                                $porcentajeDocumentos >= 40 => 'text-orange-700',
                                default => 'text-red-700',
                            };
                        @endphp

                        <td class="py-2 px-3">
                            <div class="w-36 rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600"
                                 tabindex="0"
                                 aria-describedby="documentos-tooltip-{{ $emp->id_Empleado }}"
                                 x-data="tooltipDocumentosEmpleado('documentos-tooltip-{{ $emp->id_Empleado }}')"
                                 x-ref="activador"
                                 @mouseenter="sobre = true; mostrar()"
                                 @mouseleave="sobre = false; ocultarSiInactivo()"
                                 @focus="enfocado = true; mostrar()"
                                 @blur="enfocado = false; ocultarSiInactivo()"
                                 @keydown.escape.window="visible = false"
                                 @scroll.window.capture="if (visible) posicionar()"
                                 @resize.window="if (visible) posicionar()">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs font-semibold {{ $colorTexto }}">
                                        {{ $porcentajeDocumentos }}%
                                    </span>
                                    <span class="text-[11px] text-slate-500">
                                        {{ $totalCargados }}/{{ $totalObligatorios }}
                                    </span>
                                </div>

                                <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-2 {{ $colorBarra }} rounded-full"
                                         style="width: {{ $porcentajeDocumentos }}%">
                                    </div>
                                </div>

                                <template x-teleport="body">
                                    <div id="documentos-tooltip-{{ $emp->id_Empleado }}"
                                         role="tooltip" x-cloak x-show="visible"
                                         class="pointer-events-none fixed z-50 w-72 max-w-[calc(100vw-1rem)] rounded-xl border border-slate-200 bg-white p-3 text-left shadow-xl">
                                        @if($documentosFaltantes->isEmpty())
                                            <div class="text-xs font-semibold text-green-700">
                                                Expediente completo
                                            </div>
                                        @else
                                            <div class="mb-2 text-xs font-semibold text-slate-700">
                                                Documentos faltantes
                                            </div>
                                            <ul class="space-y-1 text-xs text-slate-600">
                                                @foreach($documentosFaltantes->take(5) as $documentoFaltante)
                                                    <li class="flex gap-1.5">
                                                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-red-400"></span>
                                                        <span>{{ $documentoFaltante }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>

                                            @if($documentosFaltantes->count() > 5)
                                                <div class="mt-2 text-xs font-medium text-slate-500">
                                                    +{{ $documentosFaltantes->count() - 5 }} más
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </template>
                            </div>
                        </td>
                        <td class="py-2 px-3">
                            @if((int)$emp->Estatus === 2)
                                <span class="inline-flex px-2 py-1 rounded-full text-xs bg-red-100 text-red-700">Baja</span>
                            @else
                                <span class="inline-flex px-2 py-1 rounded-full text-xs bg-green-100 text-green-700">Activo</span>
                            @endif
                        </td>
                        <td class="py-2 px-3 text-right space-x-2">
                        <a href="{{ route('empleados.edit', ['empleado' => $emp->id_Empleado, 'tab' => 'datos']) }}"
                            title="Expediente"
                            class="inline-flex items-center p-1 text-blue-600 hover:text-blue-800 rounded transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                            </a>

                         <form action="{{ route('empleados.toggle-status', $emp->id_Empleado) }}"
      method="POST"
      class="inline-block"
      onsubmit="return confirm('¿Cambiar estatus de este empleado?')">
    @csrf
    @method('PATCH')

    <button type="submit"
            class="group relative inline-flex items-center p-1 rounded transition-colors {{ (int)$emp->Estatus === 2 ? 'text-green-600 hover:text-green-800' : 'text-red-600 hover:text-red-800' }}">
        
        @if((int)$emp->Estatus === 2)
            <!-- Ícono para Reactivar (Power/Activar) -->
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5.636 5.636a9 9 0 1 0 12.728 0M12 3v9" />
            </svg>
        @else
            <!-- Ícono para Dar de baja (Usuario desactivado/bloqueado) -->
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
            </svg>
        @endif

        <!-- Tooltip dinámico -->
        <span class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-1 px-2 whitespace-nowrap shadow-lg z-10 font-normal">
            {{ (int)$emp->Estatus === 2 ? 'Reactivar' : 'Dar de baja' }}
        </span>
    </button>
</form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-6 text-center text-slate-500">
                            No hay empleados registrados todavía.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <form method="GET" action="{{ route('empleados.index') }}" class="flex items-center gap-2 text-sm text-slate-600">
            @foreach(request()->except(['page', 'per_page']) as $key => $value)
                @if(is_array($value))
                    @foreach($value as $item)
                        <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                    @endforeach
                @else
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach

            <span>Mostrar</span>
            <select name="per_page"
                    onchange="this.form.submit()"
                    class="rounded-lg border-slate-300 text-sm focus:border-[#0B265A] focus:ring-[#0B265A]">
                @foreach($perPageOpciones as $opcion)
                    <option value="{{ $opcion }}" @selected((int) $perPageActual === $opcion)>
                        {{ $opcion }}
                    </option>
                @endforeach
            </select>
            <span>registros</span>
        </form>

        <div class="min-w-0 xl:flex-1">
            {{ $empleados->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function tooltipDocumentosEmpleado(id) {
        return {
            visible: false,
            sobre: false,
            enfocado: false,

            mostrar() {
                this.visible = true;
                this.$nextTick(() => {
                    if (this.visible) this.posicionar();
                });
            },

            ocultarSiInactivo() {
                if (!this.sobre && !this.enfocado) this.visible = false;
            },

            posicionar() {
                const tooltip = document.getElementById(id);
                const activador = this.$refs.activador.getBoundingClientRect();
                const ancho = tooltip.offsetWidth;
                const alto = tooltip.offsetHeight;
                const margen = 8;
                const derecha = document.documentElement.clientWidth - ancho - margen;
                const abajo = activador.bottom + margen;
                const arriba = activador.top - alto - margen;
                const limiteInferior = document.documentElement.clientHeight - alto - margen;
                const top = abajo <= limiteInferior ? abajo : Math.max(margen, arriba);

                tooltip.style.left = Math.max(margen, Math.min(activador.left, derecha)) + 'px';
                tooltip.style.top = top + 'px';
            },
        };
    }
</script>
@endpush
