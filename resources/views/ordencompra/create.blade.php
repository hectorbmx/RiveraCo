@extends('layouts.admin')

@section('content')
<div class="w-full px-5 py-5">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-xl font-semibold text-slate-900">Nueva orden de compra</h1>
        <a href="{{ $solicitudCompra ? route('ordenes_compra.solicitudes_requisicion') : route('ordenes_compra.index', request('area_codigo') ? ['area_codigo' => request('area_codigo')] : []) }}"
           class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
            {{ $solicitudCompra ? 'Volver a solicitudes' : 'Regresar a órdenes' }}
        </a>
    </div>

    @if($errors->any())
        <div role="alert" class="mb-4 rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-semibold">No se pudo crear la orden. Revisa lo siguiente:</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('ordenes_compra.store') }}" class="space-y-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm" data-loading-form data-loading-message="Creando orden de compra...">
        @csrf

        @if($solicitudCompra)
            <input type="hidden" name="solicitud_compra_requisicion_id" value="{{ $solicitudCompra->id }}">
            <p class="text-sm font-semibold text-[#0B265A]">
                Solicitud {{ $solicitudCompra->folio }} · Requisición {{ $solicitudCompra->requisicion->folio }}
            </p>
        @endif

        <div class="flex flex-wrap items-center gap-2">
            <label class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-800">
                <input type="checkbox" name="es_caja_chica" value="1" class="rounded border-amber-300" @checked(old('es_caja_chica'))>
                Orden de caja chica
            </label>

            <label class="inline-flex items-center gap-2 rounded-lg border border-purple-200 bg-purple-50 px-3 py-1.5 text-sm font-medium text-purple-800">
                <input type="checkbox" name="gastos_sin_factura" value="1" class="rounded border-purple-300" @checked(old('gastos_sin_factura'))>
                Gastos sin factura
            </label>
        </div>

        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            @include('ordencompra.partials.entrega')
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Área</label>
                <select name="area_id" id="area_id" data-huentitan-area-id="{{ $huentitanAreaId ?? '' }}" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @foreach($areas as $a)
                        <option value="{{ $a->id }}" {{ (old('area_id', $selectedAreaId ?? null) == $a->id) ? 'selected' : '' }}>{{ $a->nombre }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Hidden para planeacion_gasto_id --}}
            <input type="hidden" name="planeacion_gasto_id" id="planeacion_gasto_id" value="{{ old('planeacion_gasto_id') }}">
            <input type="hidden" name="civil_partida_id" id="civil_partida_id" value="{{ old('civil_partida_id') }}">

            <div id="huentitan_origen_field" class="hidden">
                <label class="block text-sm font-semibold text-slate-700 mb-1">Origen de compra HUENTITAN</label>
                <select name="huentitan_origen_compra" id="huentitan_origen_compra" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @php
                        $origenCompra = old('huentitan_origen_compra', $selectedObra ? 'obra' : 'stock');
                    @endphp
                    <option value="stock" @selected($origenCompra === 'stock')>Stock / almacen</option>
                    <option value="orden_fabricacion" @selected(old('huentitan_origen_compra') === 'orden_fabricacion')>Orden de fabricacion</option>
                    <option value="obra" @selected($origenCompra === 'obra')>Obra</option>
                    <option value="salida_obra" @selected(old('huentitan_origen_compra') === 'salida_obra')>Salida a obra</option>
                </select>
            </div>
            <div id="obra_field_wrapper" class="relative">
                <label id="obra_label" for="obra_id" class="block text-sm font-semibold text-slate-700 mb-1">Obra</label>
                <select
                    name="obra_id"
                    id="obra_id"
                    class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 disabled:bg-slate-100 disabled:text-slate-400"
                    data-partidas-url="{{ route('ordenes_compra.partidas_obra', ['obra_id' => '__ID__']) }}"
                    data-requisiciones-url="{{ route('ordenes_compra.requisiciones_obra', ['obra' => '__ID__']) }}"
                    data-material-requests-url="{{ route('ordenes_compra.solicitudes_material_obra', ['obra' => '__ID__']) }}"
                    data-search-url="{{ route('ordenes_compra.obras.buscar') }}"
                >
                    <option value="">Compra general</option>
                    @if($selectedObra)
                        <option value="{{ $selectedObra->id }}" data-tipo-obra="{{ strtoupper((string) $selectedObra->tipo_obra) }}" selected>
                            {{ $selectedObra->nombre }}{{ $selectedObra->clave_obra ? ' · ' . $selectedObra->clave_obra : '' }}
                        </option>
                    @endif
                </select>
                <button type="button" id="obra_buscar" aria-expanded="false" aria-controls="obra_busqueda"
                    aria-labelledby="obra_label obra_seleccion"
                    class="hidden w-full items-center justify-between gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-left text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    <span id="obra_seleccion" class="truncate"></span>
                    <span aria-hidden="true" class="shrink-0 text-slate-500">⌕</span>
                </button>
                <div id="obra_busqueda" class="absolute z-50 mt-1 hidden w-full rounded-md border border-slate-200 bg-white p-2 shadow-lg">
                    <input type="search" id="obra_termino" aria-label="Buscar obra por nombre o clave" autocomplete="off" maxlength="100"
                        placeholder="Buscar por nombre o clave"
                        class="w-full rounded-md border-slate-300 text-sm">
                    <button type="button" id="obra_compra_general" class="mt-1 w-full rounded px-2 py-2 text-left text-sm hover:bg-blue-50 focus:bg-blue-50">
                        Compra general
                    </button>
                    <p id="obra_busqueda_estado" role="status" class="px-2 text-xs text-slate-600"></p>
                    <div id="obra_resultados" class="max-h-56 overflow-auto"></div>
                </div>
                @error('obra_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div id="requisicion_compra_wrapper" class="hidden md:col-span-2">
                <label for="obra_requisicion_id" class="block text-sm font-semibold text-slate-700">Requisición autorizada</label>
                <select id="obra_requisicion_id" name="obra_requisicion_id"
                        data-old="{{ $solicitudCompra?->obra_requisicion_id ?? old('obra_requisicion_id') }}"
                        class="w-full rounded-md border-slate-300 text-sm" disabled>
                    <option value="">Selecciona una requisición</option>
                </select>
                <p id="requisicion_compra_estado" role="status" class="mt-1 text-sm text-slate-600"></p>
                <p id="requisicion_compra_partida" class="mt-1 text-sm font-semibold text-slate-700"></p>
                <ul id="requisicion_compra_materiales" class="mt-1 list-inside list-disc text-sm text-slate-700"></ul>
            </div>

            <fieldset id="partidas_wrapper" class="hidden md:col-span-2 lg:col-span-4">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="partida_select" class="mb-1 block text-sm font-semibold text-slate-700">Partida presupuestal</label>
                        <select id="partida_select" class="w-full rounded-md border-slate-300 text-sm" disabled>
                            <option value="">Selecciona una partida</option>
                        </select>
                    </div>
                    <div>
                        <label for="subpartida_select" class="mb-1 block text-sm font-semibold text-slate-700">Subpartida o concepto</label>
                        <select id="subpartida_select" class="w-full rounded-md border-slate-300 text-sm" disabled>
                            <option value="">Selecciona un concepto</option>
                        </select>
                        @error('planeacion_gasto_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <p id="partidas_estado" class="mt-2 text-sm text-slate-600" role="status"></p>
            </fieldset>

            <div class="relative">
                <label class="block text-sm font-semibold text-slate-700 mb-1">Proveedor</label>

                {{-- ID real que se envia en el form --}}
                <input type="hidden" name="proveedor_id" id="proveedor_id" value="{{ old('proveedor_id') }}">
                <input type="hidden" name="proveedor_texto" id="proveedor_texto" value="{{ old('proveedor_texto') }}">

                {{-- Input visible --}}
                <input
                    type="text"
                    id="proveedor_busqueda"
                    class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    placeholder="Proveedor opcional si es caja chica / sin factura..."
                    autocomplete="off"
                    value="{{ old('proveedor_texto') }}"
                >

                {{-- Lista de resultados --}}
                <div
                    id="proveedor_resultados"
                    class="absolute left-0 top-full z-50 mt-1 w-full bg-white border rounded shadow hidden max-h-64 overflow-auto"
                ></div>

                @error('proveedor_id')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Centro de costo</label>
                <select name="centro_costo_id" id="centro_costo_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 disabled:bg-slate-100 disabled:text-slate-400">
                    <option value="">Sin centro de costo</option>
                    @foreach($centrosCosto as $centro)
                        <option value="{{ $centro->id }}" {{ old('centro_costo_id') == $centro->id ? 'selected' : '' }}>
                            {{ $centro->codigo ? $centro->codigo . ' - ' : '' }}{{ $centro->nombre }}
                        </option>
                    @endforeach
                </select>
                <p id="centro_costo_hint" class="mt-1 hidden text-xs text-slate-500">Deshabilitado porque la compra esta ligada a una obra.</p>
                @error('centro_costo_id')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div id="huentitan_purchase_wrapper" class="col-span-full hidden rounded-lg border border-blue-100 bg-blue-50/40 p-3 shadow-sm" data-pending-url="{{ route('ordenes_compra.huentitan_materiales_pendientes') }}">
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                    <div id="huentitan_obra_slot" class="hidden"></div>

                    <div id="huentitan_orden_wrapper" class="hidden">
                        <label class="block text-sm font-semibold text-slate-800 mb-1">Orden de fabricacion</label>
                        <select name="huentitan_orden_fabricacion_id" id="huentitan_orden_fabricacion_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            <option value="">Selecciona una orden</option>
                        </select>
                    </div>

                    <div id="huentitan_salida_wrapper" class="hidden">
                        <label class="block text-sm font-semibold text-slate-800 mb-1">Salida a obra</label>
                        <select name="huentitan_salida_id" id="huentitan_salida_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            <option value="">Selecciona una salida</option>
                        </select>
                    </div>
                </div>

                <div id="huentitan_materiales_wrapper" class="mt-4 hidden">
                    <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <label class="block text-sm font-semibold text-slate-800">Materiales HUENTITAN pendientes de compra</label>
                            <p class="text-xs text-slate-500">Selecciona solo los renglones que iran con este proveedor. Los renglones seleccionados se cargaran a esta OC y quedaran ligados a su origen.</p>
                        </div>
                        <span id="huentitan_materiales_selected_count" class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-blue-700 shadow-sm">0 seleccionados</span>
                    </div>

                    <p id="huentitan_materiales_cargando" class="hidden text-xs text-slate-400">Cargando materiales marcados...</p>
                    <p id="huentitan_materiales_sin_datos" class="hidden text-xs text-slate-400">No hay materiales marcados para compra en este origen HUENTITAN.</p>

                    <div id="huentitan_materiales_table_wrapper" class="hidden overflow-x-auto rounded-lg border border-slate-200 bg-white">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-3 py-2 text-left">Usar</th>
                                    <th class="px-3 py-2 text-left">Codigo</th>
                                    <th class="px-3 py-2 text-left">Material</th>
                                    <th class="px-3 py-2 text-right">Requerido</th>
                                    <th class="px-3 py-2 text-right">Faltante</th>
                                    <th class="px-3 py-2 text-right">Sugerido</th>
                                    <th class="px-3 py-2 text-right">Costo est.</th>
                                </tr>
                            </thead>
                            <tbody id="huentitan_materiales_body" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div id="material_request_wrapper" class="col-span-full hidden rounded-lg border border-blue-100 bg-blue-50/40 p-4 shadow-sm">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <label class="block text-sm font-semibold text-slate-800">Materiales aprobados pendientes de OC</label>
                        <p class="text-xs text-slate-500">Selecciona solo los renglones que iran con este proveedor. Puedes ajustar la cantidad a cargar.</p>
                    </div>
                    <span id="material_request_selected_count" class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-blue-700 shadow-sm">0 seleccionados</span>
                </div>

                <p id="material_requests_cargando" class="text-xs text-slate-400 mt-1 hidden">Cargando materiales aprobados...</p>
                <p id="material_requests_sin_datos" class="text-xs text-slate-400 mt-1 hidden">Esta obra no tiene materiales aprobados pendientes de OC.</p>

                <div id="material_request_table_wrapper" class="hidden overflow-x-auto rounded-lg border border-slate-200 bg-white">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2 text-left">Usar</th>
                                <th class="px-3 py-2 text-left">Solicitud</th>
                                <th class="px-3 py-2 text-left">Codigo</th>
                                <th class="px-3 py-2 text-left">Material</th>
                                <th class="px-3 py-2 text-right">Autorizado</th>
                                <th class="px-3 py-2 text-right">OC borrador</th>
                                <th class="px-3 py-2 text-right">Pendiente</th>
                                <th class="px-3 py-2 text-right">Precio tope</th>
                                <th class="px-3 py-2 text-right">Precio OC</th>
                                <th class="px-3 py-2 text-right">A cargar</th>
                            </tr>
                        </thead>
                        <tbody id="material_request_items_body" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>

                @error('obra_civil_material_request_items')
                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                @enderror
                @error('obra_civil_material_request_items.*.quantity')
                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                @enderror
                @error('obra_civil_material_request_items.*.price')
                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                @enderror
            </div>

{{-- ─────────────────────────────────────────────────────────────────────────
     Script — agregar dentro del @push('scripts') existente,
     DESPUÉS del script del buscador de proveedores.
     ───────────────────────────────────────────────────────────────────────── --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const solicitudSelect = document.getElementById('mantenimiento_abastecimiento_select');
    const solicitudHidden = document.getElementById('mantenimiento_abastecimiento_id');

    if (!solicitudSelect || !solicitudHidden) return;

    const sincronizarSolicitud = () => {
        solicitudHidden.value = solicitudSelect.value;
    };

    solicitudSelect.addEventListener('change', sincronizarSolicitud);
    sincronizarSolicitud();
});

(function () {
    const obra = document.getElementById('obra_id');
    const wrapper = document.getElementById('obra_field_wrapper');
    const button = document.getElementById('obra_buscar');
    const panel = document.getElementById('obra_busqueda');
    const input = document.getElementById('obra_termino');
    const selection = document.getElementById('obra_seleccion');
    const results = document.getElementById('obra_resultados');
    const status = document.getElementById('obra_busqueda_estado');
    let timer;
    let search;

    function syncSelection() {
        selection.textContent = obra.selectedOptions[0].textContent.trim();
    }

    function close() {
        clearTimeout(timer);
        search?.abort();
        panel.classList.add('hidden');
        button.setAttribute('aria-expanded', 'false');
    }

    function select(item) {
        const previous = obra.value;
        obra.options.length = 1;
        if (item) {
            const label = item.clave_obra ? item.nombre + ' · ' + item.clave_obra : item.nombre;
            const option = new Option(label, item.id, false, true);
            option.dataset.tipoObra = String(item.tipo_obra || '').toUpperCase();
            obra.add(option);
            obra.value = option.value;
        }
        if (obra.value !== previous) obra.dispatchEvent(new Event('change', { bubbles: true }));
        close();
        button.focus();
    }

    async function load(term) {
        const request = new AbortController();
        search = request;
        const url = new URL(obra.dataset.searchUrl);
        url.searchParams.set('q', term);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error('No se pudieron buscar las obras.');
            const items = await response.json();
            if (request.signal.aborted) return;

            for (const item of items) {
                const result = document.createElement('button');
                result.type = 'button';
                result.className = 'block w-full rounded px-2 py-2 text-left text-sm hover:bg-blue-50 focus:bg-blue-50';
                result.textContent = item.clave_obra ? item.nombre + ' · ' + item.clave_obra : item.nombre;
                result.addEventListener('click', () => select(item));
                results.append(result);
            }
            status.textContent = items.length === 0 ? 'No se encontraron obras.' : '';
        } catch {
            if (!request.signal.aborted) status.textContent = 'No se pudieron buscar las obras.';
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        search?.abort();
        results.replaceChildren();
        const term = input.value.trim();
        status.textContent = term.length < 2 ? 'Escribe al menos dos caracteres.' : 'Buscando obras…';
        if (term.length >= 2) timer = setTimeout(() => load(term), 250);
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            results.firstElementChild?.focus();
        }
    });
    button.addEventListener('click', () => {
        if (!panel.classList.contains('hidden')) {
            close();
            return;
        }
        input.value = '';
        results.replaceChildren();
        status.textContent = 'Escribe al menos dos caracteres.';
        panel.classList.remove('hidden');
        button.setAttribute('aria-expanded', 'true');
        input.focus();
    });
    document.getElementById('obra_compra_general').addEventListener('click', () => select(null));
    wrapper.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.classList.contains('hidden')) {
            event.preventDefault();
            close();
            button.focus();
        }
    });
    wrapper.addEventListener('focusout', event => {
        if (event.relatedTarget && !wrapper.contains(event.relatedTarget)) close();
    });
    document.addEventListener('click', event => {
        if (!wrapper.contains(event.target)) close();
    });
    obra.addEventListener('change', syncSelection);
    syncSelection();
    obra.hidden = true;
    document.getElementById('obra_label').htmlFor = button.id;
    button.classList.replace('hidden', 'inline-flex');
})();

(function () {
    const obra = document.getElementById('obra_id');
    const wrapper = document.getElementById('partidas_wrapper');
    const partida = document.getElementById('partida_select');
    const concepto = document.getElementById('subpartida_select');
    const destino = document.getElementById('planeacion_gasto_id');
    const centroCosto = document.getElementById('centro_costo_id');
    const estado = document.getElementById('partidas_estado');
    const money = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    let carga;
    let conceptosPorPartida = new Map();
    let partidaHeredadaId = '';

    window.addEventListener('requisicion-compra-partida', (event) => {
        const anterior = partidaHeredadaId;
        partidaHeredadaId = String(event.detail || '');
        if (partidaHeredadaId) {
            carga?.abort();
            wrapper.classList.add('hidden');
            concepto.disabled = true;
            destino.value = partidaHeredadaId;
        } else if (anterior) {
            cargarPartidas();
        }
    });

    function mostrarConceptos(seleccion = '') {
        const opciones = conceptosPorPartida.get(partida.value) || [];
        concepto.replaceChildren(new Option('Selecciona un concepto', ''));
        for (const item of opciones) {
            concepto.add(new Option(item.concepto || 'Concepto #' + item.id, item.id));
        }
        concepto.disabled = opciones.length === 0;
        concepto.required = opciones.length > 0;
        concepto.value = opciones.some(item => String(item.id) === seleccion) ? seleccion : '';
        actualizarConcepto();
    }

    function actualizarConcepto() {
        destino.value = concepto.value;
        const item = (conceptosPorPartida.get(partida.value) || []).find(item => String(item.id) === concepto.value);
        estado.textContent = item
            ? 'Disponible ' + money.format(item.disponible) + ' de ' + money.format(item.tope) + '. La orden completa se cargará a este concepto.'
            : '';
    }

    async function cargarPartidas(seleccion = '') {
        if (partidaHeredadaId) return;
        carga?.abort();
        partida.replaceChildren(new Option('Selecciona una partida', ''));
        partida.disabled = true;
        conceptosPorPartida = new Map();
        mostrarConceptos();

        const obraId = obra.value;
        const esPilas = obraId && obra.selectedOptions[0]?.dataset.tipoObra === 'PILAS';
        wrapper.classList.toggle('hidden', !esPilas);
        if (!esPilas) return;

        const solicitud = new AbortController();
        carga = solicitud;
        estado.textContent = 'Cargando partidas…';
        try {
            const url = obra.dataset.partidasUrl.replace('__ID__', obraId);
            const respuesta = await fetch(url, { headers: { Accept: 'application/json' }, signal: solicitud.signal });
            if (!respuesta.ok) throw new Error('No se pudieron cargar las partidas.');
            const items = await respuesta.json();
            if (solicitud.signal.aborted || obra.value !== obraId) return;

            for (const item of items) {
                const grupo = item.partida || 'General';
                if (!conceptosPorPartida.has(grupo)) conceptosPorPartida.set(grupo, []);
                conceptosPorPartida.get(grupo).push(item);
            }
            for (const [grupo, conceptos] of conceptosPorPartida) {
                partida.add(new Option(grupo, grupo));
                if (seleccion && conceptos.some(item => String(item.id) === seleccion)) partida.value = grupo;
            }
            partida.disabled = conceptosPorPartida.size === 0;
            mostrarConceptos(seleccion);
            if (partida.disabled) estado.textContent = 'Esta obra aún no tiene conceptos de Planeación.';
        } catch {
            if (!solicitud.signal.aborted) estado.textContent = 'No se pudieron cargar las partidas de esta obra.';
        }
    }

    obra.addEventListener('change', () => {
        if (obra.value && centroCosto) centroCosto.value = '';
        cargarPartidas();
    });
    partida.addEventListener('change', () => mostrarConceptos());
    concepto.addEventListener('change', actualizarConcepto);
    centroCosto?.addEventListener('change', () => {
        if (centroCosto.value && obra.value) {
            obra.value = '';
            obra.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
    cargarPartidas(destino.value);
})();
</script>

<script>
(function () {
    const obra = document.getElementById('obra_id');
    const selector = document.getElementById('obra_requisicion_id');
    const wrapper = document.getElementById('requisicion_compra_wrapper');
    const estado = document.getElementById('requisicion_compra_estado');
    const partida = document.getElementById('requisicion_compra_partida');
    const materiales = document.getElementById('requisicion_compra_materiales');
    const entrega = document.getElementById('modalidad_entrega');
    const almacen = document.getElementById('almacen_destino_id');
    const area = document.getElementById('area_id');
    const requisicionSolicitud = selector.form.elements.namedItem('solicitud_compra_requisicion_id') ? selector.dataset.old : '';
    const numero = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 3 });
    let solicitud;
    let requisiciones = [];

    function mostrarRequisicion() {
        const requisicion = requisiciones.find(item => String(item.id) === selector.value);
        window.dispatchEvent(new CustomEvent('requisicion-compra-partida', { detail: requisicion?.partida_id }));
        partida.textContent = requisicion?.partida
            ? 'Partida presupuestal: ' + requisicion.partida
            : (requisicion ? 'La requisición no tiene una partida presupuestal registrada.' : '');
        materiales.replaceChildren();
        if (!requisicion) return;

        entrega.value = 'obra_directa';
        entrega.dispatchEvent(new Event('change'));
        if (requisicion.almacen_id && [...almacen.options].some(option => option.value === String(requisicion.almacen_id))) {
            almacen.value = requisicion.almacen_id;
        }
        for (const item of requisicion.materiales) {
            const linea = document.createElement('li');
            linea.textContent = numero.format(item.cantidad) + ' ' + (item.unidad || '') + ' · ' + item.descripcion;
            materiales.append(linea);
        }
    }

    async function cargar(seleccion = '') {
        solicitud?.abort();
        requisiciones = [];
        selector.replaceChildren(new Option('Selecciona una requisición', ''));
        selector.disabled = true;
        mostrarRequisicion();
        const obraId = obra.disabled ? '' : obra.value;
        wrapper.classList.toggle('hidden', !obraId);
        if (!obraId) return;

        const consulta = new AbortController();
        solicitud = consulta;
        estado.textContent = 'Cargando requisiciones…';
        try {
            const respuesta = await fetch(obra.dataset.requisicionesUrl.replace('__ID__', obraId), {
                headers: { Accept: 'application/json' },
                signal: consulta.signal,
            });
            if (!respuesta.ok) throw new Error();
            const respuestaItems = await respuesta.json();
            if (consulta.signal.aborted || obra.value !== obraId || obra.disabled) return;
            const items = requisicionSolicitud
                ? respuestaItems.filter(item => String(item.id) === requisicionSolicitud)
                : respuestaItems;
            requisiciones = items;
            for (const item of items) {
                selector.add(new Option(item.es_civil ? item.folio + ' · Insumos de Obra Civil' : item.folio, item.id));
            }
            const idSeleccionado = requisicionSolicitud || seleccion;
            if (items.some(item => String(item.id) === idSeleccionado)) selector.value = idSeleccionado;
            selector.disabled = items.length === 0;
            estado.textContent = items.length ? '' : 'No hay requisiciones con saldo pendiente de compra.';
            mostrarRequisicion();
        } catch {
            if (!consulta.signal.aborted) estado.textContent = 'No se pudieron cargar las requisiciones.';
        }
    }

    selector.addEventListener('change', mostrarRequisicion);
    obra.addEventListener('change', () => cargar());
    area.addEventListener('change', () => cargar(selector.value));
    cargar(selector.dataset.old);
})();
</script>

<script>
(function () {
    const areaSelect = document.getElementById('area_id');
    const obraSelect = document.getElementById('obra_id');
    const obraFieldWrapper = document.getElementById('obra_field_wrapper');
    const origenField = document.getElementById('huentitan_origen_field');
    const huentitanObraSlot = document.getElementById('huentitan_obra_slot');
    const mainGrid = obraFieldWrapper?.parentElement;
    const wrapper = document.getElementById('huentitan_purchase_wrapper');
    const origenSelect = document.getElementById('huentitan_origen_compra');
    const ordenWrapper = document.getElementById('huentitan_orden_wrapper');
    const ordenSelect = document.getElementById('huentitan_orden_fabricacion_id');
    const salidaWrapper = document.getElementById('huentitan_salida_wrapper');
    const salidaSelect = document.getElementById('huentitan_salida_id');
    const materialesWrapper = document.getElementById('huentitan_materiales_wrapper');
    const tableWrapper = document.getElementById('huentitan_materiales_table_wrapper');
    const body = document.getElementById('huentitan_materiales_body');
    const msgCargando = document.getElementById('huentitan_materiales_cargando');
    const msgSinDatos = document.getElementById('huentitan_materiales_sin_datos');
    const selectedCount = document.getElementById('huentitan_materiales_selected_count');

    if (!areaSelect || !wrapper || !origenSelect || !ordenSelect || !salidaSelect || !body) return;

    const huentitanAreaId = String(areaSelect.dataset.huentitanAreaId || '');
    const pendingUrl = wrapper.dataset.pendingUrl;
    let ordenes = [];
    let salidas = [];
    let loaded = false;

    function isHuentitanArea() {
        return huentitanAreaId && String(areaSelect.value) === huentitanAreaId;
    }

    function numberFmt(value) {
        return Number(value || 0).toLocaleString('es-MX', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 4
        });
    }

    function moneyFmt(value) {
        return Number(value || 0).toLocaleString('es-MX', {
            style: 'currency',
            currency: 'MXN',
            minimumFractionDigits: 2,
            maximumFractionDigits: 4
        });
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function resetMaterials() {
        body.innerHTML = '';
        tableWrapper?.classList.add('hidden');
        msgCargando?.classList.add('hidden');
        msgSinDatos?.classList.add('hidden');
        selectedCount.textContent = '0 seleccionados';
    }

    function currentOriginConfig() {
        const origin = origenSelect.value;

        if (origin === 'salida_obra') {
            return {
                collection: salidas,
                select: salidaSelect,
                rowAttr: 'data-huentitan-salida-material-id',
                namePrefix: 'huentitan_salida_materiales',
                sourceLabel: (source) => `Salida ${source.folio || '-'}`,
                emptyText: 'No hay materiales faltantes marcados en esta salida a obra.',
            };
        }

        return {
            collection: ordenes,
            select: ordenSelect,
            rowAttr: 'data-huentitan-material-id',
            namePrefix: 'huentitan_orden_fabricacion_materiales',
            sourceLabel: (source) => `Orden ${source.folio || '-'}`,
            emptyText: 'No hay materiales marcados para compra en esta orden de fabricacion.',
        };
    }

    function syncSelectedCount() {
        const config = currentOriginConfig();
        let index = 0;

        body.querySelectorAll(`tr[${config.rowAttr}]`).forEach((row) => {
            const checkbox = row.querySelector('.js-huentitan-material-check');
            const hiddenId = row.querySelector('.js-huentitan-material-id');
            const quantity = row.querySelector('.js-huentitan-material-quantity');
            const price = row.querySelector('.js-huentitan-material-price');

            if (!checkbox?.checked) {
                hiddenId.disabled = true;
                quantity.disabled = true;
                price.disabled = true;
                hiddenId.removeAttribute('name');
                quantity.removeAttribute('name');
                price.removeAttribute('name');
                row.classList.remove('bg-blue-50');
                return;
            }

            hiddenId.disabled = false;
            quantity.disabled = false;
            price.disabled = false;
            hiddenId.name = `${config.namePrefix}[${index}][id]`;
            quantity.name = `${config.namePrefix}[${index}][quantity]`;
            price.name = `${config.namePrefix}[${index}][price]`;
            row.classList.add('bg-blue-50');
            index++;
        });

        selectedCount.textContent = `${index} seleccionado${index === 1 ? '' : 's'}`;
    }

    function renderOrdenOptions() {
        const current = ordenSelect.value;
        ordenSelect.innerHTML = '<option value="">Selecciona una orden</option>' + ordenes.map((orden) => {
            const label = `${orden.folio} - ${orden.producto || 'Producto'} (${numberFmt(orden.cantidad_solicitada)} ${orden.unidad || ''})`;
            return `<option value="${escapeHtml(orden.id)}">${escapeHtml(label)}</option>`;
        }).join('');

        if (current && ordenes.some((orden) => String(orden.id) === String(current))) {
            ordenSelect.value = current;
        }
    }

    function renderSalidaOptions() {
        const current = salidaSelect.value;
        salidaSelect.innerHTML = '<option value="">Selecciona una salida</option>' + salidas.map((salida) => {
            const label = `${salida.folio} - ${salida.obra || 'Obra'} (${salida.fecha || '-'})`;
            return `<option value="${escapeHtml(salida.id)}">${escapeHtml(label)}</option>`;
        }).join('');

        if (current && salidas.some((salida) => String(salida.id) === String(current))) {
            salidaSelect.value = current;
        }
    }

    function currentSource() {
        const config = currentOriginConfig();
        return config.collection.find((item) => String(item.id) === String(config.select.value));
    }

    function renderMaterials() {
        resetMaterials();
        const config = currentOriginConfig();
        const source = currentSource();

        if (!source) return;

        materialesWrapper?.classList.remove('hidden');
        const materiales = Array.isArray(source.materiales) ? source.materiales : [];

        if (!materiales.length) {
            if (msgSinDatos) {
                msgSinDatos.textContent = config.emptyText;
                msgSinDatos.classList.remove('hidden');
            }
            return;
        }

        tableWrapper?.classList.remove('hidden');
        body.innerHTML = materiales.map((material) => `
            <tr ${config.rowAttr}="${escapeHtml(material.id || '')}">
                <td class="px-3 py-3 align-top">
                    <input type="checkbox" class="js-huentitan-material-check rounded border-slate-300">
                    <input type="hidden" class="js-huentitan-material-id" value="${escapeHtml(material.id || '')}" disabled>
                    <input type="hidden" class="js-huentitan-material-quantity" value="${Number(material.cantidad_sugerida || material.faltante || material.cantidad_requerida || 0).toFixed(4)}" disabled>
                    <input type="hidden" class="js-huentitan-material-price" value="${Number(material.costo_unitario_estimado || 0).toFixed(4)}" disabled>
                </td>
                <td class="px-3 py-3 align-top font-semibold text-blue-700">${escapeHtml(material.codigo || '-')}</td>
                <td class="px-3 py-3 align-top">
                    <div class="font-medium text-slate-800">${escapeHtml(material.material || 'Material')}</div>
                    <div class="text-xs text-slate-400">${escapeHtml(config.sourceLabel(source))}</div>
                </td>
                <td class="px-3 py-3 text-right align-top">${numberFmt(material.cantidad_requerida)}<div class="text-xs text-slate-400">${escapeHtml(material.unidad || '')}</div></td>
                <td class="px-3 py-3 text-right align-top font-semibold text-amber-700">${numberFmt(material.faltante)}<div class="text-xs text-slate-400">${escapeHtml(material.unidad || '')}</div></td>
                <td class="px-3 py-3 text-right align-top font-semibold text-emerald-700">${numberFmt(material.cantidad_sugerida)}<div class="text-xs text-slate-400">${escapeHtml(material.unidad || '')}</div></td>
                <td class="px-3 py-3 text-right align-top">${moneyFmt(material.costo_unitario_estimado)}</td>
            </tr>
        `).join('');

        body.querySelectorAll('.js-huentitan-material-check').forEach((checkbox) => {
            checkbox.addEventListener('change', syncSelectedCount);
        });
        syncSelectedCount();
    }

    async function loadPendientes() {
        if (loaded || !pendingUrl) return;

        resetMaterials();
        materialesWrapper?.classList.remove('hidden');
        msgCargando?.classList.remove('hidden');

        try {
            const res = await fetch(pendingUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const payload = await res.json();
            ordenes = Array.isArray(payload.data) ? payload.data : [];
            salidas = Array.isArray(payload.salidas_obra) ? payload.salidas_obra : [];
            loaded = true;
            msgCargando?.classList.add('hidden');
            renderOrdenOptions();
            renderSalidaOptions();
            renderMaterials();
        } catch (error) {
            msgCargando?.classList.add('hidden');
            msgSinDatos?.classList.remove('hidden');
            console.error('Error cargando materiales HUENTITAN:', error);
        }
    }

    function moveObraToMainGrid() {
        if (!obraFieldWrapper || !mainGrid || !origenField) return;
        if (obraFieldWrapper.parentElement !== mainGrid) {
            mainGrid.insertBefore(obraFieldWrapper, origenField.nextSibling);
        }
    }

    function moveObraToHuentitanSlot() {
        if (!obraFieldWrapper || !huentitanObraSlot) return;
        if (obraFieldWrapper.parentElement !== huentitanObraSlot) {
            huentitanObraSlot.appendChild(obraFieldWrapper);
        }
    }

    function syncHuentitanUi() {
        const active = isHuentitanArea();
        const entregaDirecta = document.getElementById('modalidad_entrega')?.value === 'obra_directa';
        for (const option of origenSelect.options) {
            option.disabled = active && entregaDirecta && option.value !== 'obra';
        }
        if (active && entregaDirecta) origenSelect.value = 'obra';
        wrapper.classList.toggle('hidden', !active);
        origenField?.classList.toggle('hidden', !active);

        if (!active) {
            moveObraToMainGrid();
            obraFieldWrapper?.classList.remove('hidden');
            huentitanObraSlot?.classList.add('hidden');
            ordenWrapper?.classList.add('hidden');
            salidaWrapper?.classList.add('hidden');
            materialesWrapper?.classList.add('hidden');
            resetMaterials();
            return;
        }

        const origin = origenSelect.value;
        const fromProduction = origin === 'orden_fabricacion';
        const fromSalida = origin === 'salida_obra';
        const toWork = origin === 'obra';

        if (toWork) {
            moveObraToHuentitanSlot();
        } else {
            moveObraToMainGrid();
        }

        obraFieldWrapper?.classList.toggle('hidden', !toWork);
        huentitanObraSlot?.classList.toggle('hidden', !toWork);
        ordenWrapper?.classList.toggle('hidden', !fromProduction);
        salidaWrapper?.classList.toggle('hidden', !fromSalida);
        materialesWrapper?.classList.toggle('hidden', !(fromProduction || fromSalida));

        if (!toWork && obraSelect?.value) {
            obraSelect.value = '';
            obraSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }

        if (fromProduction || fromSalida) {
            loadPendientes();
        } else {
            ordenSelect.value = '';
            salidaSelect.value = '';
            resetMaterials();
        }
    }

    areaSelect.addEventListener('change', syncHuentitanUi);
    document.getElementById('modalidad_entrega')?.addEventListener('change', syncHuentitanUi);
    origenSelect.addEventListener('change', () => {
        ordenSelect.value = '';
        salidaSelect.value = '';
        resetMaterials();
        syncHuentitanUi();
    });
    ordenSelect.addEventListener('change', renderMaterials);
    salidaSelect.addEventListener('change', renderMaterials);

    syncHuentitanUi();
})();
</script>
<script>
(function () {
    const obraSelect = document.getElementById('obra_id');
    const wrapper = document.getElementById('material_request_wrapper');
    const body = document.getElementById('material_request_items_body');
    const tableWrapper = document.getElementById('material_request_table_wrapper');
    const msgCargando = document.getElementById('material_requests_cargando');
    const msgSinDatos = document.getElementById('material_requests_sin_datos');
    const selectedCount = document.getElementById('material_request_selected_count');

    if (!obraSelect || !wrapper || !body) return;

    const urlBase = obraSelect.dataset.materialRequestsUrl;
    let solicitudMateriales;

    function numberFmt(value) {
        return Number(value || 0).toLocaleString('es-MX', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 4
        });
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }
    function commercialMetrics(item) {
        const request = item.commercial_request;
        const lines = Array.isArray(request?.items) ? request.items : [];
        const commercialTotal = Number(request?.total_commercial_quantity || lines.reduce((sum, line) => sum + Number(line.commercial_quantity || 0), 0));
        const convertedTotal = Number(request?.converted_quantity || item.approved_quantity || 0);
        const units = [...new Set(lines.map((line) => line.unidad_compra || 'PZA').filter(Boolean))];
        const commercialUnit = units.length === 1 ? units[0] : 'PZA';
        const hasCommercial = lines.length > 0 && commercialTotal > 0 && convertedTotal > 0;
        const toCommercial = (quantity) => hasCommercial ? (Number(quantity || 0) / convertedTotal) * commercialTotal : Number(quantity || 0);
        const toBase = (quantity) => hasCommercial ? (Number(quantity || 0) / commercialTotal) * convertedTotal : Number(quantity || 0);

        return { request, lines, commercialTotal, convertedTotal, commercialUnit, hasCommercial, toCommercial, toBase };
    }

    function commercialRequestSummary(item) {
        const metrics = commercialMetrics(item);

        if (!metrics.hasCommercial) return '';

        const lineText = metrics.lines.map((line) => {
            const qty = numberFmt(line.commercial_quantity);
            const buyUnit = escapeHtml(line.unidad_compra || 'PZA');
            const description = escapeHtml(line.descripcion || line.sku || 'Material comercial');

            return `${qty} ${buyUnit} ${description}`;
        }).join('<br>');

        return `<div class="mt-2 rounded-md border border-emerald-100 bg-emerald-50 px-2 py-1 text-[11px] leading-snug text-emerald-800">${lineText}</div>`;
    }

    function syncCommercialQuantity(row) {
        const commercialInput = row.querySelector('.js-material-request-commercial-quantity');
        const quantity = row.querySelector('.js-material-request-quantity');
        if (!commercialInput || !quantity) return;

        const commercialTotal = Number(commercialInput.dataset.commercialTotal || 0);
        const convertedTotal = Number(commercialInput.dataset.convertedTotal || 0);
        const value = Number(commercialInput.value || 0);
        const clamped = Math.min(Math.max(value, 0), commercialTotal);
        const converted = commercialTotal > 0 ? (clamped / commercialTotal) * convertedTotal : 0;

        quantity.value = converted.toFixed(4);
    }

    function syncIndexes() {
        let index = 0;
        body.querySelectorAll('tr[data-request-item-id]').forEach((row) => {
            const checkbox = row.querySelector('.js-material-request-check');
            const hiddenId = row.querySelector('.js-material-request-id');
            const quantity = row.querySelector('.js-material-request-quantity');
            const price = row.querySelector('.js-material-request-price');
            const commercialQuantity = row.querySelector('.js-material-request-commercial-quantity');

            if (!checkbox?.checked) {
                hiddenId.disabled = true;
                quantity.disabled = true;
                quantity.removeAttribute('name');
                if (price) {
                    price.disabled = true;
                    price.removeAttribute('name');
                }
                commercialQuantity?.setAttribute('disabled', 'disabled');
                row.classList.remove('bg-blue-50');
                return;
            }

            syncCommercialQuantity(row);
            hiddenId.disabled = false;
            quantity.disabled = false;
            if (price) price.disabled = false;
            commercialQuantity?.removeAttribute('disabled');
            hiddenId.name = `obra_civil_material_request_items[${index}][id]`;
            quantity.name = `obra_civil_material_request_items[${index}][quantity]`;
            if (price) price.name = `obra_civil_material_request_items[${index}][price]`;
            row.classList.add('bg-blue-50');
            index++;
        });

        selectedCount.textContent = `${index} seleccionado${index === 1 ? '' : 's'}`;
    }

    function renderQuantityCell(value, unit, isCommercial = false) {
        const tone = isCommercial ? 'text-emerald-700' : 'text-slate-900';
        return `${numberFmt(value)}<div class="text-xs text-slate-400">${escapeHtml(unit)}</div>`;
    }

    function moneyFmt(value) {
        return Number(value || 0).toLocaleString('es-MX', {
            style: 'currency',
            currency: 'MXN',
            minimumFractionDigits: 2,
            maximumFractionDigits: 4
        });
    }

    function resetSolicitudes() {
        body.innerHTML = '';
        tableWrapper?.classList.add('hidden');
        msgCargando?.classList.add('hidden');
        msgSinDatos?.classList.add('hidden');
        selectedCount.textContent = '0 seleccionados';
    }

    function syncPriceStatus(row) {
        if (!row) return;

        const input = row.querySelector('.js-material-request-price');
        const status = row.querySelector('.js-material-request-price-status');
        if (!input || !status) return;

        const price = Number(input.value || 0);
        const limit = Number(input.dataset.precioTope || 0);

        input.classList.toggle('border-amber-500', price > limit);
        input.classList.toggle('bg-amber-50', price > limit);
        status.textContent = price > limit ? 'Requiere autorizacion por sobreprecio' : '';
    }

    function renderItems(items) {
        body.innerHTML = items.map((item) => {
            const requestItemId = Number(item.request_item_id || 0);
            const maxQuantity = Number(item.available_to_load_quantity || 0);
            const draftQuantity = Number(item.draft_quantity || 0);
            const unit = item.unidad || '';
            const metrics = commercialMetrics(item);
            const visibleUnit = metrics.hasCommercial ? metrics.commercialUnit : unit;
            const approvedVisible = metrics.hasCommercial ? metrics.toCommercial(item.approved_quantity) : Number(item.approved_quantity || 0);
            const draftVisible = metrics.hasCommercial ? metrics.toCommercial(draftQuantity) : draftQuantity;
            const maxVisible = metrics.hasCommercial ? metrics.toCommercial(maxQuantity) : maxQuantity;
            const draftBadge = draftVisible > 0
                ? `<div class="text-[11px] text-amber-600">Hay ${numberFmt(draftVisible)} ${escapeHtml(visibleUnit)} en borrador</div>`
                : '';
            const commercialSummary = commercialRequestSummary(item);
            const precioTope = Number(item.precio_tope ?? item.suggested_price ?? 0);
            const priceInput = `<input type="number" min="0" step="0.0001" value="${precioTope.toFixed(4)}" class="js-material-request-price w-28 rounded border border-slate-300 p-2 text-right" data-precio-tope="${precioTope}" disabled>` +
                `<div class="js-material-request-price-status mt-1 text-[11px] font-semibold text-amber-600"></div>`;
            const quantityInput = metrics.hasCommercial
                ? `<input type="number" min="0.0001" step="0.0001" max="${maxVisible}" value="${maxVisible}" class="js-material-request-commercial-quantity w-28 rounded border border-slate-300 p-2 text-right" data-commercial-total="${metrics.commercialTotal}" data-converted-total="${metrics.convertedTotal}" disabled>
                   <input type="hidden" class="js-material-request-quantity" max="${maxQuantity}" value="${maxQuantity}" disabled>
                   <div class="mt-1 text-xs text-slate-400">${escapeHtml(visibleUnit)}</div>`
                : `<input type="number" min="0.0001" step="0.0001" max="${maxQuantity}" value="${maxQuantity}" class="js-material-request-quantity w-28 rounded border border-slate-300 p-2 text-right" disabled>`;

            return `
                <tr data-request-item-id="${requestItemId}">
                    <td class="px-3 py-3 align-top">
                        <input type="checkbox" class="js-material-request-check rounded border-slate-300">
                        <input type="hidden" class="js-material-request-id" value="${requestItemId}" disabled>
                    </td>
                    <td class="px-3 py-3 align-top font-semibold text-blue-700">${escapeHtml(item.request_folio || '-')}</td>
                    <td class="px-3 py-3 align-top">${escapeHtml(item.codigo || '-')}</td>
                    <td class="px-3 py-3 align-top">
                        <div class="font-medium text-slate-800">${escapeHtml(item.concepto || 'Material')}</div>
                        <div class="text-xs text-slate-500">${escapeHtml(item.solicitante || 'Residente')}</div>
                        ${commercialSummary}
                        ${item.resident_notes ? `<div class="mt-1 text-xs text-slate-400">${escapeHtml(item.resident_notes)}</div>` : ''}
                    </td>
                    <td class="px-3 py-3 text-right align-top">${renderQuantityCell(approvedVisible, visibleUnit, metrics.hasCommercial)}</td>
                    <td class="px-3 py-3 text-right align-top">${renderQuantityCell(draftVisible, visibleUnit, metrics.hasCommercial)}${draftBadge}</td>
                    <td class="px-3 py-3 text-right align-top font-semibold text-emerald-700">${renderQuantityCell(maxVisible, visibleUnit, metrics.hasCommercial)}</td>
                    <td class="px-3 py-3 text-right align-top font-semibold text-slate-700">${moneyFmt(precioTope)}</td>
                    <td class="px-3 py-3 text-right align-top">
                        ${priceInput}
                    </td>
                    <td class="px-3 py-3 text-right align-top">
                        ${quantityInput}
                    </td>
                </tr>
            `;
        }).join('');

        body.querySelectorAll('.js-material-request-check').forEach((checkbox) => {
            checkbox.addEventListener('change', syncIndexes);
        });
        body.querySelectorAll('.js-material-request-price').forEach((input) => {
            input.addEventListener('input', () => syncPriceStatus(input.closest('tr')));
            syncPriceStatus(input.closest('tr'));
        });
        body.querySelectorAll('.js-material-request-quantity, .js-material-request-commercial-quantity').forEach((input) => {
            input.addEventListener('input', () => {
                const max = Number(input.max || 0);
                const value = Number(input.value || 0);
                if (value > max) input.value = max;
                syncIndexes();
            });
        });

        syncIndexes();
    }
    async function cargarSolicitudes(obraId) {
        solicitudMateriales?.abort();
        resetSolicitudes();

        if (!obraId || !urlBase) {
            wrapper.classList.add('hidden');
            return;
        }

        wrapper.classList.remove('hidden');
        msgCargando?.classList.remove('hidden');
        const solicitud = new AbortController();
        solicitudMateriales = solicitud;

        try {
            const url = urlBase.replace('__ID__', obraId);
            const res = await fetch(url, { headers: { 'Accept': 'application/json' }, signal: solicitud.signal });

            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const payload = await res.json();
            if (solicitud.signal.aborted) return;
            const items = Array.isArray(payload.data) ? payload.data : [];

            msgCargando?.classList.add('hidden');

            if (!items.length) {
                msgSinDatos?.classList.remove('hidden');
                return;
            }

            tableWrapper?.classList.remove('hidden');
            renderItems(items);
        } catch (error) {
            if (solicitud.signal.aborted) return;
            msgCargando?.classList.add('hidden');
            msgSinDatos?.classList.remove('hidden');
            console.error('Error cargando materiales aprobados:', error);
        }
    }

    obraSelect.addEventListener('change', () => cargarSolicitudes(obraSelect.value));

    if (obraSelect.value) {
        cargarSolicitudes(obraSelect.value);
    }
})();
</script>

            <div>
                <label>Fecha</label>
                <input type="date" name="fecha" id="fecha_oc" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" value="{{ date('Y-m-d') }}">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Moneda</label>
                <select name="moneda" id="moneda_select" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="MXN" @selected(old('moneda', 'MXN') === 'MXN')>MXN (Pesos)</option>
                    <option value="USD" @selected(old('moneda') === 'USD')>USD (Dólares)</option>
                    <option value="EUR" @selected(old('moneda') === 'EUR')>EUR (Euros)</option>
                </select>
                @error('moneda')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">IVA base (%)</label>
                <select name="iva" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @foreach($tiposIva as $tipo)
                        <option value="{{ (float) $tipo->porcentaje }}" @selected(old('iva', $tipo->default ? $tipo->porcentaje : null) == $tipo->porcentaje)>
                            {{ $tipo->nombre }} ({{ number_format((float) $tipo->porcentaje, 2) }}%)
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">
                    Tipo de cambio <span id="tc_required_label" class="text-xs text-red-600 font-bold {{ old('moneda', 'MXN') === 'MXN' ? 'hidden' : '' }}">* (Obligatorio para USD/EUR)</span>
                </label>
                <input type="number" step="0.0001" min="0.0001" name="tipo_cambio" id="tipo_cambio_input" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100" value="{{ old('tipo_cambio', old('moneda', 'MXN') === 'MXN' ? '1' : '') }}" placeholder="Ej. 18.50">
                @error('tipo_cambio')
                    <p class="text-sm text-red-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label>Tipo de pago</label>
                <select name="tipo_pago" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Selecciona metodo</option>
                    <option value="PUE">PUE - Pago en una sola exhibicion</option>
                    <option value="PPD">PPD - Pago en parcialidades o diferido</option>
                </select>
            </div>

            <div>
                <label>Forma de pago</label>
                <select name="forma_pago" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Selecciona forma</option>
                    <option value="01">01 - Efectivo</option>
                    <option value="02">02 - Cheque nominativo</option>
                    <option value="03">03 - Transferencia electronica de fondos</option>
                    <option value="04">04 - Tarjeta de credito</option>
                    <option value="28">28 - Tarjeta de debito</option>
                    <option value="99">99 - Por definir</option>
                </select>
            </div>

            <div id="proveedor_credito_field" class="xl:col-span-1">
                <label class="block text-sm font-medium mb-1">Fecha sugerida de pago</label>
                <input
                    type="text"
                    id="proveedor_fecha_pago_input"
                    value="Selecciona un proveedor"
                    readonly
                    class="w-full rounded-md border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-700"
                >
                <p id="proveedor_credito_note" class="mt-1 text-xs text-slate-500">
                    Se calcula con la fecha de la OC y los dias de credito del proveedor.
                </p>
            </div>

            <div class="xl:col-span-2">
                <label for="mantenimiento_abastecimiento_select" class="block text-sm font-medium mb-1">Solicitud de mantenimiento</label>
                <input type="hidden" name="mantenimiento_abastecimiento_id" id="mantenimiento_abastecimiento_id" value="{{ old('mantenimiento_abastecimiento_id') }}">
                <select id="mantenimiento_abastecimiento_select"
                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    <option value="">Compra manual / sin solicitud</option>
                    @foreach(($solicitudesMantenimientoPendientes ?? []) as $solicitud)
                        @php
                            $mantenimiento = $solicitud->mantenimiento;
                            $equipo = $mantenimiento?->maquina?->codigo
                                ?? $mantenimiento?->maquina?->nombre
                                ?? $mantenimiento?->vehiculo?->placas
                                ?? $mantenimiento?->vehiculo?->modelo
                                ?? 'Equipo no especificado';
                            $servicio = $mantenimiento?->servicioPreventivoTipo?->nombre
                                ?? $mantenimiento?->categoria_mantenimiento
                                ?? 'Servicio de mantenimiento';
                        @endphp
                        <option value="{{ $solicitud->id }}" @selected(old('mantenimiento_abastecimiento_id') == $solicitud->id)>
                            {{ $solicitud->folio }} - {{ $equipo }} - {{ $servicio }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Selecciona una solicitud con saldo pendiente. La orden cargará las partidas aún no comprometidas; conserva solo las que venda este proveedor para poder generar otra OC con el resto.</p>
                @error('mantenimiento_abastecimiento_id')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <button class="rounded-md bg-blue-600 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-200">
            Crear orden
        </button>
    </form>
</div>

<div id="ocLoadingOverlay" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-950/45 backdrop-blur-sm">
    <div class="w-full max-w-sm rounded-xl bg-white p-6 text-center shadow-2xl">
        <div class="mx-auto mb-4 h-10 w-10 animate-spin rounded-full border-4 border-slate-200 border-t-[#0B265A]"></div>
        <div id="ocLoadingMessage" class="text-sm font-semibold text-slate-800">Guardando...</div>
        <div class="mt-1 text-xs text-slate-500">Espera un momento.</div>
    </div>
</div>
<script>
(function () {
    const overlay = document.getElementById('ocLoadingOverlay');
    const message = document.getElementById('ocLoadingMessage');

    const monedaSelect = document.getElementById('moneda_select');
    const tcInput = document.getElementById('tipo_cambio_input');
    const tcLabel = document.getElementById('tc_required_label');

    function syncTipoCambio() {
        if (!monedaSelect || !tcInput) return;
        const isMxn = monedaSelect.value === 'MXN';
        if (!isMxn) {
            tcLabel?.classList.remove('hidden');
            tcInput.setAttribute('required', 'required');
            tcInput.classList.add('border-amber-400', 'bg-amber-50');
            if (tcInput.value === '1' || tcInput.value === '1.0000') {
                tcInput.value = '';
            }
        } else {
            tcLabel?.classList.add('hidden');
            tcInput.removeAttribute('required');
            tcInput.classList.remove('border-amber-400', 'bg-amber-50');
            if (!tcInput.value || parseFloat(tcInput.value) <= 0) {
                tcInput.value = '1';
            }
        }
    }

    monedaSelect?.addEventListener('change', syncTipoCambio);
    syncTipoCambio();

    window.mostrarCargaOc = function (texto) {
        if (message) message.textContent = texto || 'Guardando...';
        overlay?.classList.remove('hidden');
        overlay?.classList.add('flex');
    };

    window.ocultarCargaOc = function () {
        overlay?.classList.add('hidden');
        overlay?.classList.remove('flex');
    };

    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (monedaSelect && tcInput && monedaSelect.value !== 'MXN') {
                const val = parseFloat(tcInput.value);
                if (isNaN(val) || val <= 0) {
                    e.preventDefault();
                    alert('Debes ingresar un tipo de cambio válido mayor a 0 cuando la moneda es ' + monedaSelect.value + '.');
                    tcInput.focus();
                    return false;
                }
            }
            window.mostrarCargaOc(form.dataset.loadingMessage || 'Guardando...');
            form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
                button.disabled = true;
                button.classList.add('opacity-70', 'cursor-not-allowed');
            });
        });
    });
})();
</script>
@stack('scripts')

@endsection
@push('scripts')
<script>
(function () {
    console.log('=== INICIO DEBUG BUSCADOR PROVEEDORES ===');

    const input = document.getElementById('proveedor_busqueda');
    const hiddenId = document.getElementById('proveedor_id');
    const hiddenTxt = document.getElementById('proveedor_texto');
    const box = document.getElementById('proveedor_resultados');
    const fechaOc = document.getElementById('fecha_oc');
    const fechaPagoInput = document.getElementById('proveedor_fecha_pago_input');
    const creditoNote = document.getElementById('proveedor_credito_note');

    console.log('Elementos encontrados:', {
        input: !!input,
        hiddenId: !!hiddenId,
        hiddenTxt: !!hiddenTxt,
        box: !!box
    });

    if (!input || !hiddenId || !box) {
        console.error('❌ FALTAN ELEMENTOS DEL DOM');
        return;
    }

    console.log('✅ Todos los elementos encontrados');

    let timer = null;
    let lastFetchController = null;
    let selectedDiasCredito = null;

    function formatDateMx(date) {
        return date.toLocaleDateString('es-MX', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
    }

    function syncCreditoHint() {
        if (!fechaPagoInput || !creditoNote) return;

        if (selectedDiasCredito === null || !hiddenId.value) {
            fechaPagoInput.value = 'Selecciona un proveedor';
            creditoNote.textContent = 'Se calcula con la fecha de la OC y los dias de credito del proveedor.';
            fechaPagoInput.classList.remove('border-blue-200', 'bg-blue-50', 'text-blue-900');
            fechaPagoInput.classList.add('border-slate-300', 'bg-slate-50', 'text-slate-700');
            return;
        }

        const dias = Number(selectedDiasCredito || 0);
        creditoNote.textContent = `Credito del proveedor: ${dias} dia${dias === 1 ? '' : 's'}. Puedes usar esta fecha como referencia al programar el pago.`;
        fechaPagoInput.classList.remove('border-slate-300', 'bg-slate-50', 'text-slate-700');
        fechaPagoInput.classList.add('border-blue-200', 'bg-blue-50', 'text-blue-900');

        if (fechaOc?.value) {
            const baseDate = new Date(`${fechaOc.value}T00:00:00`);
            if (!Number.isNaN(baseDate.getTime())) {
                baseDate.setDate(baseDate.getDate() + dias);
                fechaPagoInput.value = formatDateMx(baseDate);
            } else {
                fechaPagoInput.value = 'Fecha de OC no valida';
            }
        } else {
            fechaPagoInput.value = 'Captura la fecha de la OC';
        }
    }

    function closeBox() {
        console.log('🔒 Cerrando dropdown');
        box.classList.add('hidden');
        box.innerHTML = '';
    }

    function openBox() {
        console.log('🔓 Abriendo dropdown');
        box.classList.remove('hidden');
    }

    function setSelected(id, nombre, diasCredito) {
        console.log('✅ Proveedor seleccionado:', { id, nombre, diasCredito });
        hiddenId.value = id;
        input.value = nombre;
        if (hiddenTxt) hiddenTxt.value = nombre;
        selectedDiasCredito = Number(diasCredito || 0);
        syncCreditoHint();
        closeBox();
    }

    function render(items) {
        console.log('🎨 Renderizando items:', items);

        if (!items || !items.length) {
            box.innerHTML = `<div class="p-2 text-sm text-slate-500">Sin resultados</div>`;
            openBox();
            return;
        }

        box.innerHTML = items.map(i => `
            <button type="button"
                class="w-full text-left px-3 py-2 hover:bg-slate-50 border-b last:border-b-0"
                data-id="${i.id}"
                data-nombre="${String(i.nombre || '').replace(/"/g, '&quot;')}"
                data-dias-credito="${Number(i.dias_credito || 0)}"
            >
                <div class="font-medium">${i.nombre ?? ''}</div>
                ${i.rfc ? `<div class="text-xs text-slate-500">RFC: ${i.rfc}</div>` : ``}
                <div class="text-xs text-blue-700">${Number(i.dias_credito || 0)} dias credito</div>
            </button>
        `).join('');

        openBox();

        box.querySelectorAll('button[data-id]').forEach(btn => {
            btn.addEventListener('click', () => {
                setSelected(btn.dataset.id, btn.dataset.nombre, btn.dataset.diasCredito);
            });
        });
    }

    async function search(q) {
        console.log('🔍 Iniciando búsqueda para:', q);

        if (q.length < 3) {
            console.log('⚠️ Búsqueda cancelada: menos de 3 caracteres');
            hiddenId.value = '';
            closeBox();
            return;
        }

        if (lastFetchController) {
            console.log('⏹️ Abortando petición anterior');
            lastFetchController.abort();
        }
        lastFetchController = new AbortController();

        try {
            const url = `{{ route('proveedores.buscar') }}?q=${encodeURIComponent(q)}`;
            console.log('📡 Haciendo fetch a:', url);

            const res = await fetch(url, {
                signal: lastFetchController.signal,
                headers: { 'Accept': 'application/json' }
            });

            console.log('📥 Respuesta HTTP:', res.status, res.statusText);

            if (!res.ok) {
                const errorText = await res.text();
                console.error('❌ Error en respuesta:', errorText);
                throw new Error(`HTTP ${res.status}: ${errorText}`);
            }

            const data = await res.json();
            console.log('✅ Datos recibidos:', data);

            render(Array.isArray(data) ? data : []);
        } catch (e) {
            if (e.name === 'AbortError') {
                console.log('⏹️ Petición abortada');
                return;
            }
            console.error('❌ Error en búsqueda:', e);
            box.innerHTML = `<div class="p-2 text-sm text-red-600">Error: ${e.message}</div>`;
            openBox();
        }
    }

    input.addEventListener('input', (e) => {
        const q = e.target.value.trim();
        console.log('⌨️ Input evento:', q, '(length:', q.length, ')');

        hiddenId.value = '';
        selectedDiasCredito = null;
        syncCreditoHint();
        if (hiddenTxt) hiddenTxt.value = q;

        clearTimeout(timer);
        console.log('⏱️ Timer reiniciado, esperando 250ms...');
        timer = setTimeout(() => {
            console.log('⏰ Timer ejecutado, llamando search()');
            search(q);
        }, 250);
    });

    fechaOc?.addEventListener('change', syncCreditoHint);

    document.addEventListener('click', (e) => {
        if (!box.contains(e.target) && e.target !== input) {
            console.log('👆 Click fuera, cerrando dropdown');
            closeBox();
        }
    });

    console.log('=== BUSCADOR INICIALIZADO CORRECTAMENTE ===');
})();
</script>
@endpush




