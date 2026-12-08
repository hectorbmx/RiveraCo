@extends('layouts.admin')
@section('title', 'Herramienta de Giralda')
@section('content')
<div class="mx-auto max-w-7xl space-y-4" x-data="{ importar: @js($errors->has('archivo')) }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-[#0B265A]">Herramienta de Giralda</h1>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="importar = !importar" :aria-expanded="importar.toString()" aria-controls="herramienta-importacion"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-[#0B265A] hover:bg-slate-50">
                Importar Excel
            </button>
            <a href="{{ route('giralda.herramienta.create') }}" class="rounded-xl bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white hover:opacity-90">
                + Nueva herramienta
            </a>
        </div>
    </div>
    @include('giralda.herramienta.mensajes')
    <form id="herramienta-importacion" x-show="importar" x-cloak method="POST"
          action="{{ route('giralda.herramienta.preview') }}" enctype="multipart/form-data"
          class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 text-sm">
        @csrf
        <label class="space-y-1">
            <span class="block font-semibold">Archivo BOTES BORES</span>
            <input type="file" name="archivo" accept=".xls,.xlsx" required class="block max-w-full">
        </label>
        <button class="rounded-md border border-slate-300 px-3 py-2 font-semibold">Previsualizar</button>
    </form>
    @if ($preview)
        <section class="space-y-3 rounded-lg border bg-white p-4">
            <h2 class="font-semibold">{{ count($preview['filas']) }} registros en el archivo</h2>
            <p class="text-sm text-slate-600">Los botes importados quedan por verificar. La ubicación del Excel es una referencia para la revisión física.</p>
            <div class="max-h-80 overflow-auto">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 bg-[#0B265A] text-white"><tr><th class="p-2">Fila</th><th class="p-2">Código</th><th class="p-2">Tipo</th><th class="p-2">Ubicación en Excel</th><th class="p-2">Observaciones</th></tr></thead>
                    <tbody class="divide-y">
                        @foreach ($preview['filas'] as $fila)
                            <tr><td class="p-2">{{ $fila['fila'] }}</td><td class="p-2">{{ $fila['codigo'] }}</td><td class="p-2">{{ \App\Models\GiraldaBote::TIPOS[$fila['tipo']] }}</td><td class="p-2">{{ $fila['ubicacion_inicial'] ?? '—' }}</td><td class="p-2">{{ $fila['notas_iniciales'] ?? '—' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <form method="POST" action="{{ route('giralda.herramienta.import') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $preview['token'] }}">
                <button class="rounded-md bg-[#0B265A] px-3 py-2 text-sm font-semibold text-white">Confirmar importación</button>
            </form>
        </section>
    @endif
    <form method="GET" action="{{ route('giralda.herramienta.index') }}" class="rounded-2xl bg-[#0B265A] p-4 shadow-lg">
        <div class="grid grid-cols-1 items-end gap-3 md:grid-cols-12">
            <div class="md:col-span-6">
                <label for="herramienta-buscar" class="mb-1 block text-xs font-semibold text-white/85">Buscar</label>
                <input id="herramienta-buscar" name="q" value="{{ $q }}" placeholder="Nombre o código"
                       class="w-full rounded-xl border border-amber-300 bg-white px-3 py-2 text-sm transition focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-yellow-200">
            </div>
            <div class="md:col-span-3">
                <label for="herramienta-filtro-tipo" class="mb-1 block text-xs font-semibold text-white/85">Tipo</label>
                <select id="herramienta-filtro-tipo" name="tipo"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300/70">
                    <option value="">Todos los tipos</option>
                    @foreach (\App\Models\GiraldaBote::TIPOS as $clave => $tipo)
                        <option value="{{ $clave }}" @selected(request('tipo') === $clave)>{{ $tipo }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 md:col-span-3 md:justify-end">
                <button class="rounded-xl bg-[#FFC107] px-4 py-2 text-sm font-semibold text-[#0B265A] shadow-sm hover:opacity-90">Filtrar</button>
                <a href="{{ route('giralda.herramienta.index') }}"
                   class="rounded-xl border border-white/25 bg-white/10 px-4 py-2 text-sm text-white shadow-sm hover:bg-white/20">Limpiar</a>
            </div>
        </div>
    </form>
    <div class="overflow-hidden rounded-2xl bg-white shadow">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-[#0B265A] bg-[#0B265A] text-xs text-white">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Código</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Herramienta</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Apertura</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Ubicación</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Estado</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($botes as $bote)
                        @php
                            $situacion = $bote->situacion;
                            $colorEstado = match ($situacion) {
                                'Disponible' => 'bg-green-100 text-green-700',
                                'En obra' => 'bg-blue-100 text-blue-800',
                                'Reservado', 'Por verificar' => 'bg-amber-100 text-amber-800',
                                'En taller' => 'bg-orange-100 text-orange-800',
                                default => 'bg-slate-100 text-slate-700',
                            };
                            $fichaUrl = route('giralda.herramienta.show', $bote);
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $bote->herramienta->codigo }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ $fichaUrl }}" class="font-semibold text-[#0B265A] decoration-[#FFC107] decoration-2 underline-offset-4 transition hover:text-blue-700 hover:underline">{{ $bote->herramienta->nombre }}</a>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700">{{ $bote->apertura_m ? $bote->apertura_m.' m' : '—' }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $bote->asignacionActiva?->salida_at ? $bote->asignacionActiva->asignacionMaquina->obra?->nombre : ($bote->verificado_at ? 'Giralda' : ($bote->ubicacion_inicial ?? '—')) }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex whitespace-nowrap rounded-lg px-2 py-1 text-xs font-semibold {{ $colorEstado }}">{{ $situacion }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ $fichaUrl }}" aria-label="Ver {{ $bote->herramienta->nombre }}"
                                   class="inline-flex items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 shadow-sm transition hover:border-blue-300 hover:bg-blue-100">Ver</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">No hay herramientas con los filtros actuales.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($botes->hasPages())
            <div class="border-t border-slate-200 p-4">{{ $botes->links() }}</div>
        @endif
    </div>
</div>
@endsection
