@extends('layouts.admin')

@section('title', 'Checadas')

@section('content')

{{-- ENCABEZADO --}}
<div class="mb-4 flex flex-wrap items-start justify-between gap-3">
    <div class="flex flex-col gap-1">
        <h1 class="text-2xl font-bold text-[#0B265A]">Checadas</h1>
        <p class="text-sm text-slate-500">Consulta y exportación de registros del reloj checador.</p>
    </div>
    @hasanyrole('admin|super-admin')
        @include('attendance.logs._manual_sync')
    @endhasanyrole
</div>

{{-- ALERTAS --}}
@if (session('success'))
    <div class="mb-4 p-3 rounded-lg bg-green-100 text-green-700 text-sm">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-4 p-3 rounded-lg bg-red-100 text-red-700 text-sm">
        {{ session('error') }}
    </div>
@endif

{{-- FILTROS --}}
@hasanyrole('admin|super-admin')
    @include('attendance.logs._connect_status')
@endhasanyrole

<x-filters.card action="{{ route('attendance.logs.index') }}" class="mb-6 p-3">
    {{-- Dispositivo --}}
    <div class="md:col-span-3">
        <label class="block text-xs font-semibold text-white/85 mb-1">Dispositivo</label>
        <select name="device_id" class="w-full border border-slate-200 rounded-xl bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300/70">
            <option value="">Todos</option>
            @foreach($devices as $d)
                <option value="{{ $d->id }}" @selected((string)$deviceId === (string)$d->id)>
                    {{ $d->name }} ({{ $d->ip }}:{{ $d->port }})
                </option>
            @endforeach
        </select>
    </div>

    {{-- Empleado --}}
    <div class="md:col-span-3 relative" id="employee-container">
        <label class="block text-xs font-semibold text-white/85 mb-1">Empleado</label>
        <input
            type="text"
            id="employeeSearch"
            class="w-full rounded-xl border border-amber-300 bg-white px-3 py-2 text-sm transition focus:border-amber-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-yellow-200"
            style="box-shadow: 0 0 0 3px rgba(255, 193, 7, 0.18), 0 0 20px rgba(255, 193, 7, 0.32);"
            placeholder="Buscar empleado..."
            autocomplete="off"
            value="{{ $selectedEmployee?->display_name ?? '' }}"
        />
        <input type="hidden" name="employee_id" id="employeeId" value="{{ $employeeId ?? '' }}"/>

        {{-- Lista de resultados --}}
        <div id="employeeResults"
             class="absolute z-[100] w-full bg-white border border-slate-200 rounded-xl shadow-lg mt-1 hidden max-h-60 overflow-y-auto">
        </div>
    </div>

    <x-filters.date
        name="from"
        label="Desde"
        :value="$from"
        span="md:col-span-2" />

    <x-filters.date
        name="to"
        label="Hasta"
        :value="$to"
        span="md:col-span-2" />

    <x-filters.actions
        submit-label="Filtrar"
        clear-url="{{ route('attendance.logs.index') }}"
        span="md:col-span-2">
        <button type="button"
                onclick="exportData(this.form)"
                class="inline-flex items-center justify-center gap-1 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Excel
        </button>
    </x-filters.actions>
</x-filters.card>

{{-- TABLA --}}
<div class="bg-white rounded-2xl shadow p-6">

    <div class="flex items-center justify-between mb-4">
        <div class="text-sm text-slate-600">
            Mostrando <span class="font-semibold">{{ $logs->count() }}</span> de
            <span class="font-semibold">{{ $logs->total() }}</span> registros
        </div>

        {{-- paginación arriba (opcional) --}}
        <div>
            {{ $logs->links() }}
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-[#0B265A] text-white">
                <tr class="text-left border-b">
                    <th scope="col" class="px-4 py-3">Hora y fecha</th>
                    <th scope="col" class="px-4 py-3">Empleado</th>
                    <th scope="col" class="px-4 py-3">Reloj</th>
                    <th scope="col" class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>

            <tbody>
                @forelse($logs as $log)
                    @php
                        $emp = $log->user;
                        $checkedAt = $log->checked_at;
                        $clockName = $log->device->name ?? ('Reloj #'.$log->attendance_device_id);
                    @endphp

                    <tr class="border-t hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3">
                            <time datetime="{{ $checkedAt->toIso8601String() }}" class="block">
                                <span class="font-semibold tabular-nums text-[#0B265A]">{{ $checkedAt->format('H:i:s') }}</span>
                                <span class="mt-1 flex items-center gap-2 text-xs text-slate-600">
                                    {{ $checkedAt->format('d/m/Y') }}
                                    @if ($checkedAt->isToday())
                                        <span class="rounded-full bg-blue-100 px-2 py-0.5 font-medium text-[#0B265A]">Hoy</span>
                                    @endif
                                </span>
                            </time>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-2 font-semibold text-slate-800">
                                @if($emp && auth()->user()->hasAnyRole(['admin', 'super-admin']))
                                    <button type="button" class="text-left text-[#0B265A] underline decoration-slate-300 underline-offset-4 hover:decoration-current"
                                            data-employee-link="{{ route('attendance.employees.link', $emp) }}"
                                            data-clock-name="{{ $emp->name ?? 'Sin nombre' }}"
                                            data-clock-label="{{ $clockName }} · Enroll {{ $log->enroll_id }} · UID {{ $log->device_uid }}"
                                            data-linked-name="{{ $emp->empleado?->nombre_completo }}">
                                        {{ $emp->display_name ?: 'Usuario del checador '.$log->enroll_id }}
                                    </button>
                                @else
                                    <span>{{ $emp?->display_name ?: 'Usuario del checador '.$log->enroll_id }}</span>
                                @endif
                                @unless($emp?->empleado)
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">Sin vincular</span>
                                @endunless
                            </div>
                        </td>

                        <td class="px-4 py-3">
                            <span class="font-medium text-slate-800">{{ $clockName }}</span>
                        </td>

                        <td class="px-4 py-3 text-right">
                            @if($emp)
                                <a href="{{ route('attendance.employees.show', ['employee' => $emp, 'from' => $from, 'to' => $to]) }}"
                                   class="bg-slate-100 hover:bg-slate-200 text-slate-800 px-3 py-1 rounded-lg text-xs font-semibold transition">
                                    Ver historial
                                </a>
                            @else
                                <span class="text-slate-400 text-xs">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                            No hay registros con esos filtros.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>
</div>

@hasanyrole('admin|super-admin')
    @include('attendance.logs._employee_link')
@endhasanyrole

@endsection
<script>
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('employeeSearch');
    const hidden = document.getElementById('employeeId');
    const results = document.getElementById('employeeResults');
    const deviceSelect = document.querySelector('select[name="device_id"]');

    if (!input || !results) return;

    let timer = null;
    let lastQuery = '';

    function closeResults() {
        results.classList.add('hidden');
        results.innerHTML = '';
    }

    function openResults() {
        results.classList.remove('hidden');
    }

    async function search(q) {
        const deviceId = deviceSelect ? deviceSelect.value : '';
        const url = new URL("{{ route('attendance.employees.search') }}", window.location.origin);
        url.searchParams.set('q', q);
        
        if (deviceId && deviceId !== '' && deviceId !== '0') {
            url.searchParams.set('device_id', deviceId);
        }

        try {
            const res = await fetch(url.toString(), { 
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            return (json && json.data) ? json.data : [];
        } catch (e) {
            console.error("Error en búsqueda:", e);
            return [];
        }
    }

    function render(items) {
        results.innerHTML = '';
        if (!items.length) {
            results.innerHTML = `<div class="p-3 text-sm text-slate-500">Sin resultados</div>`;
            openResults();
            return;
        }

        items.forEach(it => {
            const btn = document.createElement('button');
            btn.type = 'button';
            // Estilo Tailwind para los items
            btn.className = 'w-full text-left px-4 py-2 text-sm hover:bg-slate-100 border-b border-slate-50 last:border-none transition';
            btn.textContent = it.text;
            
            btn.onclick = () => {
                input.value = it.name;
                hidden.value = it.id;
                closeResults();
            };
            results.appendChild(btn);
        });
        openResults();
    }

    input.addEventListener('input', () => {
        hidden.value = ''; // Limpiar ID si el usuario escribe
        const q = input.value.trim();
        
        if (q.length < 2) { 
            closeResults(); 
            return; 
        }

        if (timer) clearTimeout(timer);
        timer = setTimeout(async () => {
            if (q === lastQuery) return;
            lastQuery = q;
            const items = await search(q);
            render(items);
        }, 300);
    });

    if (deviceSelect) {
        deviceSelect.addEventListener('change', () => {
            input.value = '';
            hidden.value = '';
            closeResults();
        });
    }

    // Cerrar al hacer click afuera
    document.addEventListener('click', (ev) => {
        if (!results.contains(ev.target) && ev.target !== input) {
            closeResults();
        }
    });
});
function exportData(form) {
    const url = new URL("{{ route('attendance.logs.export') }}", window.location.origin);
    for (const [name, value] of new FormData(form)) {
        if (value) url.searchParams.set(name, value);
    }
    window.location.href = url.toString();
}
</script>
