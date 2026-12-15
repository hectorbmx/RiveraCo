@extends('layouts.admin')

@section('title', 'Nueva requisicion')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Obra / Requisiciones</div>
            <h1 class="mt-1 text-2xl font-bold text-[#0B265A]">Nueva requisicion</h1>
            <p class="text-sm text-slate-500">
                {{ $obra->nombre }} · <span class="font-mono">{{ $obra->clave_obra }}</span>
            </p>
        </div>
        <a href="{{ $desdeInsumos ? route('obra_civil.insumos.index', $obra) : route('obras.edit', ['obra' => $obra->id, 'tab' => 'requisiciones']) }}"
           class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-[#0B265A] shadow-sm transition hover:bg-slate-50">
            {{ $desdeInsumos ? 'Volver a insumos' : 'Volver a requisiciones' }}
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <div class="font-semibold">Revisa la captura.</div>
            <ul class="mt-1 list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($puedeElegirOrigen)
        <form method="GET" action="{{ route('obras.requisiciones.create', $obra) }}"
              class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <label for="origen-requisicion" class="text-sm font-semibold text-[#0B265A]">Origen de materiales</label>
            <select id="origen-requisicion" name="desde_insumos" onchange="this.form.requestSubmit()"
                    class="rounded-xl border-slate-300 text-sm">
                <option value="0" @selected(!$desdeInsumos)>Catálogo de almacén y otros recursos</option>
                <option value="1" @selected($desdeInsumos)>Explosión de esta obra</option>
            </select>
            <noscript><button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Cambiar origen</button></noscript>
        </form>
    @endif

    <form method="POST"
          action="{{ route('obras.requisiciones.store', $obra) }}"
          class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
          data-catalogo-url="{{ route('obras.requisiciones.catalogo', $obra) }}">
        @csrf
        @if($desdeInsumos)
            <input type="hidden" name="desde_insumos" value="1">
        @endif

        <div class="border-b border-slate-200 pb-4">
            <h2 class="text-lg font-semibold text-slate-800">Captura de requisicion</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $desdeInsumos ? 'Selecciona los materiales de la lista de insumos cargada para esta obra y captura sus cantidades.' : 'Selecciona el tipo de requisicion para cargar el catalogo correspondiente.' }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 py-6 md:grid-cols-3">
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Obra fija</p>
                <p class="mt-2 text-sm font-semibold text-slate-800">{{ $obra->nombre }}</p>
                <p class="text-xs text-slate-500">{{ $obra->clave_obra }}</p>
            </div>
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Folio</p>
                <p class="mt-2 text-sm font-semibold text-slate-800">Se genera al guardar</p>
                <p class="text-xs text-slate-500">Formato: REQ-YY-CAT-0001</p>
            </div>
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Estado inicial</p>
                <p class="mt-2 text-sm font-semibold text-slate-800">Pendiente de revision</p>
                <p class="text-xs text-slate-500">Sin borrador en el MVP.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 pb-6 md:grid-cols-2">
            <div>
                <label for="tipo_requisicion_id" class="block text-sm font-semibold text-slate-700">Tipo de requisicion</label>
                <select id="tipo_requisicion_id"
                        name="tipo_requisicion_id"
                        class="mt-1 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-[#0B265A] focus:ring-[#0B265A]"
                        required>
                    <option value="">Selecciona una partida</option>
                    @foreach($tiposRequisicion as $tipo)
                        <option value="{{ $tipo->id }}" data-manual="{{ (int) $tipo->admiteCapturaManual() }}"
                                @selected(old('tipo_requisicion_id', $desdeInsumos && $tiposRequisicion->count() === 1 ? $tipo->id : null) == $tipo->id)>
                            {{ $tipo->numero_catalogo }} - {{ $desdeInsumos ? 'Explosión de insumos' : $tipo->nombre }}
                            {{ $tipo->admiteCapturaManual() ? ' (fuera de catálogo)' : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Este catalogo viene de Empresa Config y define el bloque CAT del folio.</p>
            </div>

            <div>
                @include('obras.requisiciones._partida_presupuestal', ['editable' => true])
                <label for="fecha_requerida" class="block text-sm font-semibold text-slate-700">Fecha requerida</label>
                <input id="fecha_requerida"
                       type="date"
                       name="fecha_requerida"
                       value="{{ old('fecha_requerida') }}"
                       class="mt-1 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-[#0B265A] focus:ring-[#0B265A]">
                <p class="mt-1 text-xs text-slate-500">Opcional por ahora.</p>
            </div>
        </div>

        @if ($tiposRequisicion->contains(fn ($tipo) => $tipo->admiteCapturaManual()))
            @php
                $manuales = collect(is_array(old('manuales')) ? old('manuales') : [])
                    ->filter(fn ($item) => is_array($item))->take(100)->values();
            @endphp
            <fieldset id="manual-panel" hidden disabled
                      x-data="{ filas: @js($manuales->isEmpty() ? [(object) []] : $manuales) }"
                      class="mb-6 space-y-4 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <legend class="font-semibold text-slate-800">Materiales fuera de catálogo</legend>
                <p class="text-sm text-slate-600">Se enviarán a revisión sin crear productos ni afectar existencias.</p>
                <template x-for="(fila, i) in filas" :key="i">
                    <div class="flex flex-wrap items-end gap-3">
                        <label class="flex-1 text-sm">Descripción
                            <input required maxlength="255" :name="'manuales['+i+'][descripcion]'" x-model="fila.descripcion"
                                   class="block w-full rounded-lg border-slate-300 text-sm">
                        </label>
                        <label class="text-sm">Unidad
                            <input required maxlength="30" :name="'manuales['+i+'][unidad]'" x-model="fila.unidad"
                                   class="block w-28 rounded-lg border-slate-300 text-sm">
                        </label>
                        <label class="text-sm">Cantidad
                            <input required type="number" min="0.001" max="999999.999" step="0.001"
                                   :name="'manuales['+i+'][cantidad]'" x-model="fila.cantidad"
                                   class="block w-36 rounded-lg border-slate-300 text-sm">
                        </label>
                        <button type="button" x-show="filas.length > 1" @click="filas.splice(i, 1)"
                                class="p-2 text-sm text-red-700">Quitar</button>
                    </div>
                </template>
                <button type="button" x-show="filas.length < 100" @click="filas.push({})"
                        class="rounded-lg bg-blue-700 px-3 py-2 text-sm text-white">Agregar material</button>
            </fieldset>
        @endif
        <div id="catalogo-panel" class="mb-6 rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex flex-col gap-3 border-b border-slate-200 pb-3 xl:flex-row xl:items-center xl:justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-800">Catalogo disponible</p>
                    <p id="catalogo-resumen" class="text-xs text-slate-500">Selecciona un tipo de requisicion para cargar opciones.</p>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                    <div id="catalogo-buscador-wrap" class="hidden min-w-0 sm:w-64">
                        <label for="catalogo-buscador" class="sr-only">Buscar en catalogo</label>
                        <input id="catalogo-buscador"
                               type="search"
                               autocomplete="off"
                               placeholder="Buscar producto, SKU o unidad"
                               class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-[#0B265A] focus:ring-[#0B265A]">
                    </div>
                    <div id="catalogo-filtros-wrap" class="hidden flex flex-col gap-2 sm:flex-row sm:items-center">
                        <div id="catalogo-filtro-estado-wrap" class="hidden">
                            <label for="catalogo-filtro-estado" class="sr-only">Estado de maquinaria</label>
                            <select id="catalogo-filtro-estado" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-[#0B265A] focus:ring-[#0B265A]">
                                <option value="">Todos los estados</option>
                            </select>
                        </div>
                        <div>
                            <label for="catalogo-filtro-disponibilidad" class="sr-only">Disponibilidad</label>
                            <select id="catalogo-filtro-disponibilidad" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-[#0B265A] focus:ring-[#0B265A]">
                                <option value="">Toda disponibilidad</option>
                                <option value="disponible">Disponible</option>
                                <option value="asignado_esta_obra">Asignado a esta obra</option>
                                <option value="asignado_otra_obra">Asignado a otra obra</option>
                            </select>
                        </div>
                    </div>
                    <span id="catalogo-contador" class="inline-flex w-fit items-center rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 ring-1 ring-slate-200">0 items</span>
                </div>
            </div>

            <div id="catalogo-estado" class="py-8 text-center text-sm text-slate-500">
                Sin catalogo cargado.
            </div>

            <div id="catalogo-lista" class="hidden max-h-96 divide-y divide-slate-200 overflow-y-auto"></div>
            <div id="selected-items-hidden"></div>
        </div>

        <div id="selected-items-cart" class="mb-6 hidden overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-[#0B265A]">
                Partidas seleccionadas
            </div>
            <div id="selected-items-cart-body" class="divide-y divide-slate-100"></div>
        </div>

        <div class="pb-6">
            <label for="observaciones" class="block text-sm font-semibold text-slate-700">Observaciones</label>
            <textarea id="observaciones"
                      name="observaciones"
                      rows="4"
                      class="mt-1 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-[#0B265A] focus:ring-[#0B265A]"
                      placeholder="Contexto general de la requisicion">{{ old('observaciones') }}</textarea>
        </div>

        <div class="flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
            <a href="{{ route('obras.edit', ['obra' => $obra->id, 'tab' => 'requisiciones']) }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Cancelar
            </a>
            <button type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-900">
                Crear requisicion
            </button>
        </div>
    </form>
</div>
@endsection

@php
    $equiposVehiculos = $vehiculos->map(fn ($vehiculo) => [
        'id' => $vehiculo->id,
        'label' => trim(($vehiculo->marca ?? '') . ' ' . ($vehiculo->modelo ?? '')),
        'identificador' => $vehiculo->placas ?: ($vehiculo->tipo ?: 'Sin identificador'),
    ])->values();
    $equiposMaquinas = $maquinas->map(fn ($maquina) => [
        'id' => $maquina->id,
        'label' => $maquina->nombre ?: ($maquina->codigo ?: 'Maquina'),
        'identificador' => $maquina->codigo ?: ($maquina->tipo ?: 'Sin identificador'),
    ])->values();
@endphp

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('form[data-catalogo-url]');
        const tipoSelect = document.getElementById('tipo_requisicion_id');
        const resumen = document.getElementById('catalogo-resumen');
        const contador = document.getElementById('catalogo-contador');
        const estado = document.getElementById('catalogo-estado');
        const lista = document.getElementById('catalogo-lista');
        const buscadorWrap = document.getElementById('catalogo-buscador-wrap');
        const buscador = document.getElementById('catalogo-buscador');
        const filtrosWrap = document.getElementById('catalogo-filtros-wrap');
        const filtroEstadoWrap = document.getElementById('catalogo-filtro-estado-wrap');
        const filtroEstado = document.getElementById('catalogo-filtro-estado');
        const filtroDisponibilidad = document.getElementById('catalogo-filtro-disponibilidad');
        const selectedItemsHidden = document.getElementById('selected-items-hidden');
        const selectedItemsCart = document.getElementById('selected-items-cart');
        const selectedItemsCartBody = document.getElementById('selected-items-cart-body');
        const equipos = {
            vehiculos: @json($equiposVehiculos),
            maquinas: @json($equiposMaquinas),
        };

        if (!form || !tipoSelect || !resumen || !contador || !estado || !lista) {
            return;
        }

        const catalogoUrl = form.dataset.catalogoUrl;
        const desdeInsumos = @js($desdeInsumos);
        let activeRequest = 0;
        let currentTipo = null;
        let catalogoItems = [];
        let searchTimer = null;
        const clavePresentacion = (insumoId, presentacionId) => `insumo-${insumoId}-${presentacionId}`;
        const selectedItems = new Map(@js($partidasAnteriores).map((item, index) => [
            item.material_comercial_id ? clavePresentacion(item.id, item.material_comercial_id) : `anterior-${index}`,
            item
        ]));

        const badgeClass = function (key) {
            if (key === 'asignado_esta_obra') {
                return 'bg-blue-50 text-blue-700 ring-blue-200';
            }

            if (key === 'asignado_otra_obra' || key === 'stock_bajo') {
                return 'bg-amber-50 text-amber-700 ring-amber-200';
            }

            if (key === 'stock_cero') {
                return 'bg-rose-50 text-rose-700 ring-rose-200';
            }

            return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
        };

        const estadoClass = function (estado) {
            if (estado === 'operativa') {
                return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
            }

            if (estado === 'fuera_servicio' || estado === 'en_reparacion') {
                return 'bg-amber-50 text-amber-700 ring-amber-200';
            }

            if (estado === 'baja_definitiva') {
                return 'bg-rose-50 text-rose-700 ring-rose-200';
            }

            return 'bg-slate-50 text-slate-700 ring-slate-200';
        };

        const escapeHtml = function (value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        };

        const setEmpty = function (message) {
            lista.classList.add('hidden');
            lista.innerHTML = '';
            estado.classList.remove('hidden');
            estado.textContent = message;
            contador.textContent = '0 items';
        };

        const normalizeQuantity = function (value) {
            const quantity = Number.parseFloat(value);

            if (!Number.isFinite(quantity) || quantity < 0.001) {
                return 0.001;
            }

            return quantity;
        };

        const formatQuantity = function (value) {
            return normalizeQuantity(value).toString();
        };

        const syncSelectedInputs = function () {
            if (!selectedItemsHidden) {
                return;
            }

            selectedItemsHidden.innerHTML = Array.from(selectedItems.values()).map(function (item, index) {
                const quantity = formatQuantity(item.quantity);

                return `
                    <input type="hidden" name="partidas[${index}][item_id]" value="${escapeHtml(item.id)}">
                    ${item.material_comercial_id ? `<input type="hidden" name="partidas[${index}][material_comercial_id]" value="${escapeHtml(item.material_comercial_id)}">` : ''}
                    <input type="hidden" name="partidas[${index}][cantidad_solicitada]" value="${escapeHtml(quantity)}">
                    <input type="hidden" name="partidas[${index}][equipo_tipo]" value="${escapeHtml(item.equipo_tipo || '')}">
                    <input type="hidden" name="partidas[${index}][vehiculo_id]" value="${escapeHtml(item.vehiculo_id || '')}">
                    <input type="hidden" name="partidas[${index}][maquina_id]" value="${escapeHtml(item.maquina_id || '')}">
                `;
            }).join('');
        };

        const renderSelectedCart = function () {
            if (!selectedItemsCart || !selectedItemsCartBody) {
                return;
            }

            if (!currentTipo && selectedItems.size === 0) {
                selectedItemsCart.classList.add('hidden');
                selectedItemsCartBody.innerHTML = '';
                return;
            }

            selectedItemsCart.classList.remove('hidden');

            if (selectedItems.size === 0) {
                selectedItemsCartBody.innerHTML = `
                    <div class="px-4 py-6 text-center text-sm text-slate-500">
                        Aun no hay partidas seleccionadas.
                    </div>
                `;
                return;
            }

            const rows = Array.from(selectedItems.entries()).map(function ([lineId, item]) {
                const id = String(lineId);
                const presentacion = item.presentaciones?.find(opcion => String(opcion.id) === String(item.material_comercial_id));
                const subtitle = item.subtitle || 'Sin SKU / unidad';
                const unidad = item.unidad || 'unidad';
                const stock = item.badge || (
                    item.stock_disponible !== null && item.stock_disponible !== undefined
                        ? `Disponible: ${Number(item.stock_disponible).toLocaleString('es-MX', { minimumFractionDigits: 3, maximumFractionDigits: 3 })}`
                        : 'Sin existencia'
                );
                const equipoOptions = function (tipo) {
                    const options = equipos[tipo] || [];
                    return options.map(function (equipo) {
                        const selected = String(item.equipo_id || '') === String(equipo.id) ? 'selected' : '';
                        return `<option value="${escapeHtml(equipo.id)}" ${selected}>${escapeHtml(equipo.label)} · ${escapeHtml(equipo.identificador)}</option>`;
                    }).join('');
                };
                const equipoDestino = currentTipo?.item_type === 'producto'
                    ? `
                        <div class="space-y-2">
                            <select data-cart-equipo-tipo-id="${escapeHtml(id)}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-[#0B265A] focus:ring-[#0B265A]">
                                <option value="">Sin desglose</option>
                                <option value="vehiculo" ${item.equipo_tipo === 'vehiculo' ? 'selected' : ''}>Vehiculo</option>
                                <option value="maquina" ${item.equipo_tipo === 'maquina' ? 'selected' : ''}>Maquina</option>
                            </select>
                            <select data-cart-equipo-id="${escapeHtml(id)}" class="${item.equipo_tipo ? '' : 'hidden'} w-full rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#0B265A] focus:ring-[#0B265A]">
                                <option value="">Selecciona equipo</option>
                                ${item.equipo_tipo ? equipoOptions(item.equipo_tipo + 's') : ''}
                            </select>
                        </div>
                    `
                    : '<span class="text-slate-400">No aplica</span>';

                return `
                    <tr class="border-t border-slate-200">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-800">${escapeHtml(presentacion?.descripcion || item.label || id)}</div>
                            ${presentacion ? `<div class="text-xs text-slate-500">${escapeHtml(item.label)}</div>` : ''}
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            <span class="block">${escapeHtml(subtitle)}</span>
                            <span class="text-xs text-slate-400">${escapeHtml(unidad)}</span>
                        </td>
                        ${desdeInsumos ? '' : `<td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ${badgeClass(item.badge_key)}">${escapeHtml(stock)}</span>
                        </td>`}
                        <td class="px-4 py-3">
                            ${presentacion ? `<div>${escapeHtml(item.quantity)} piezas</div>
                                <div class="text-xs text-slate-500">${(item.quantity * presentacion.peso_por_pieza).toFixed(3)} kg</div>` : `<input type="number"
                                   min="0.001"
                                   step="0.001"
                                   value="${escapeHtml(formatQuantity(item.quantity))}"
                                   data-cart-quantity-id="${escapeHtml(id)}"
                                   class="w-28 rounded-xl border-slate-300 text-sm shadow-sm focus:border-[#0B265A] focus:ring-[#0B265A]">`}
                        </td>
                        ${desdeInsumos ? '' : `<td class="px-4 py-3 align-top">${equipoDestino}</td>`}
                        <td class="px-4 py-3 text-right">
                            ${currentTipo?.item_type === 'producto' ? `<button type="button" data-duplicate-item-id="${escapeHtml(id)}" class="mr-2 inline-flex items-center justify-center rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-[#0B265A] transition hover:bg-blue-100" title="Duplicar partida">Duplicar</button>` : ''}
                            <button type="button"
                                    data-remove-item-id="${escapeHtml(id)}"
                                    class="inline-flex items-center justify-center rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                Quitar
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');

            selectedItemsCartBody.innerHTML = `
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-[#0B265A] text-left text-xs font-semibold uppercase tracking-wide text-white">
                            <tr>
                                <th class="px-4 py-3">${desdeInsumos ? 'Insumo de obra' : 'Producto'}</th>
                                <th class="px-4 py-3">${desdeInsumos ? 'Código / unidad' : 'SKU / unidad'}</th>
                                ${desdeInsumos ? '' : '<th class="px-4 py-3">Existencia</th>'}
                                <th class="px-4 py-3">Cantidad</th>
                                ${desdeInsumos ? '' : '<th class="px-4 py-3">Equipo destino</th>'}
                                <th class="px-4 py-3 text-right">Accion</th>
                            </tr>
                        </thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>
            `;

            selectedItemsCartBody.querySelectorAll('[data-duplicate-item-id]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const id = String(button.dataset.duplicateItemId);
                    const original = selectedItems.get(id);
                    if (!original) return;

                    const duplicateId = `${original.id}-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`;
                    selectedItems.set(duplicateId, {
                        ...original,
                        equipo_tipo: '',
                        equipo_id: '',
                        vehiculo_id: '',
                        maquina_id: '',
                        line_id: duplicateId
                    });
                    syncSelectedInputs();
                    renderSelectedCart();
                });
            });

            selectedItemsCartBody.querySelectorAll('[data-remove-item-id]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const id = String(button.dataset.removeItemId);
                    const removed = selectedItems.get(id);
                    selectedItems.delete(id);
                    if (removed?.material_comercial_id) {
                        const piezas = lista.querySelector(`[data-piezas-linea="${CSS.escape(id)}"]`);
                        if (piezas) {
                            piezas.value = '';
                            piezas.closest('tr').querySelector('[data-kg-linea]').textContent = '0.000';
                        }
                    }

                    const checkbox = Array.from(lista.querySelectorAll('.catalogo-item-checkbox'))
                        .find(function (catalogoCheckbox) {
                            return String(catalogoCheckbox.dataset.itemId || catalogoCheckbox.value) === String(removed?.id || '');
                        });
                    if (checkbox && !Array.from(selectedItems.values()).some(item => String(item.id) === String(checkbox.dataset.itemId || checkbox.value))) {
                        checkbox.checked = false;
                    }

                    syncSelectedInputs();
                    renderSelectedCart();
                });
            });

            selectedItemsCartBody.querySelectorAll('[data-cart-quantity-id]').forEach(function (input) {
                const updateQuantity = function (forceNormalize = false) {
                    const id = String(input.dataset.cartQuantityId);
                    const item = selectedItems.get(id);

                    if (!item) {
                        return;
                    }

                    const quantity = Number.parseFloat(input.value);

                    if (!Number.isFinite(quantity) || quantity < 0.001) {
                        if (!forceNormalize) {
                            return;
                        }

                        item.quantity = 0.001;
                        input.value = formatQuantity(item.quantity);
                    } else {
                        item.quantity = quantity;
                    }

                    selectedItems.set(id, item);
                    syncSelectedInputs();
                };

                input.addEventListener('input', function () {
                    updateQuantity(false);
                });
                input.addEventListener('change', function () {
                    updateQuantity(true);
                });
            });

            selectedItemsCartBody.querySelectorAll('[data-cart-equipo-tipo-id]').forEach(function (select) {
                select.addEventListener('change', function () {
                    const id = String(select.dataset.cartEquipoTipoId);
                    const item = selectedItems.get(id);
                    if (!item) return;

                    item.equipo_tipo = select.value || '';
                    item.equipo_id = '';
                    item.vehiculo_id = '';
                    item.maquina_id = '';
                    selectedItems.set(id, item);
                    syncSelectedInputs();
                    renderSelectedCart();
                });
            });

            selectedItemsCartBody.querySelectorAll('[data-cart-equipo-id]').forEach(function (select) {
                select.addEventListener('change', function () {
                    const id = String(select.dataset.cartEquipoId);
                    const item = selectedItems.get(id);
                    if (!item) return;

                    item.equipo_id = select.value || '';
                    item.vehiculo_id = item.equipo_tipo === 'vehiculo' ? item.equipo_id : '';
                    item.maquina_id = item.equipo_tipo === 'maquina' ? item.equipo_id : '';
                    selectedItems.set(id, item);
                    syncSelectedInputs();
                });
            });
        };

        const renderItems = function (items, tipo, options = {}) {
            const itemType = tipo?.item_type || items[0]?.item_type || 'item';
            const isProducto = itemType === 'producto';

            if (!items.length) {
                setEmpty(options.filtered || options.q ? 'Sin coincidencias para la busqueda o los filtros.' : 'No hay elementos disponibles para este tipo de requisicion.');
                contador.textContent = isProducto ? '0 resultados' : '0 items';
                renderSelectedCart();
                return;
            }

            estado.classList.add('hidden');
            lista.classList.remove('hidden');
            contador.textContent = isProducto
                ? `${items.length} ${items.length === 1 ? 'resultado' : 'resultados'}`
                : `${items.length} ${items.length === 1 ? 'item' : 'items'}`;

            const isMaquina = itemType === 'maquina';
            const headerMain = desdeInsumos ? 'Insumo de obra' : (isMaquina ? 'Maquina' : (isProducto ? 'Producto' : 'Nombre'));
            const headerSecondary = desdeInsumos ? 'Código / unidad' : (isMaquina ? 'Num. eco / tipo' : (isProducto ? 'SKU / unidad' : 'Puesto'));
            const headerAvailability = isProducto ? 'Existencia' : 'Disponibilidad';
            const gridColumns = desdeInsumos ? '32px minmax(0, 1.5fr) minmax(120px, 1fr)' : '32px minmax(0, 1.15fr) minmax(190px, 0.9fr) minmax(210px, 0.95fr)';
            const gridStyle = `display: grid; grid-template-columns: ${gridColumns}; align-items: center; column-gap: 12px;`;

            const rows = items.map(function (item) {
                const secondary = item.subtitle || (isMaquina ? 'Sin tipo' : (isProducto ? 'Sin SKU / unidad' : 'Sin puesto'));
                if (item.presentaciones?.length) {
                    return `
                        <details class="px-3 py-3">
                            <summary class="cursor-pointer text-sm font-semibold text-[#0B265A]">${escapeHtml(item.label)} · Elegir presentaciones</summary>
                            <div class="mt-2 overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-[#0B265A] text-white">
                                        <tr><th class="p-2">Presentación</th><th class="p-2">KG por pieza</th><th class="p-2">Piezas</th><th class="p-2">KG</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200">
                                        ${item.presentaciones.map(presentacion => {
                                            const clave = clavePresentacion(item.id, presentacion.id);
                                            const piezas = selectedItems.get(clave)?.quantity ?? '';
                                            return `
                                                <tr>
                                                    <td class="p-2">${escapeHtml(presentacion.descripcion)}</td>
                                                    <td class="p-2">${Number(presentacion.peso_por_pieza).toFixed(3)}</td>
                                                    <td class="p-2">
                                                        <input type="number" min="0" max="999999" step="1" value="${escapeHtml(piezas)}"
                                                               aria-label="Piezas de ${escapeHtml(presentacion.descripcion)}"
                                                               data-piezas-linea="${escapeHtml(clave)}" data-insumo-id="${escapeHtml(item.id)}"
                                                               data-presentacion-id="${escapeHtml(presentacion.id)}"
                                                               class="w-24 rounded-lg border-slate-300">
                                                    </td>
                                                    <td class="p-2" data-kg-linea>${(piezas * presentacion.peso_por_pieza).toFixed(3)}</td>
                                                </tr>`;
                                        }).join('')}
                                    </tbody>
                                </table>
                            </div>
                        </details>`;
                }
                const badgeText = item.asignacion?.obra_nombre || item.badge || 'Disponible';
                const obraClave = item.asignacion?.obra_clave
                    ? `<span class="block text-[11px] font-normal text-slate-500">${escapeHtml(item.asignacion.obra_clave)}</span>`
                    : '';
                const estadoBadge = isMaquina && item.estado_label
                    ? `<span class="mt-1 inline-flex w-fit rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ${estadoClass(item.estado)}">${escapeHtml(item.estado_label)}</span>`
                    : '';

                return `
                    <label class="cursor-pointer px-3 py-3 hover:bg-white" style="${gridStyle}">
                        <span class="flex justify-center">
                            <input type="checkbox"
                                   value="${escapeHtml(item.id)}"
                                   data-item-id="${escapeHtml(item.id)}"
                                   data-item-label="${escapeHtml(item.label)}"
                                   data-item-subtitle="${escapeHtml(secondary)}"
                                   data-item-badge="${escapeHtml(badgeText)}"
                                   data-item-badge-key="${escapeHtml(item.badge_key)}"
                                   data-item-unidad="${escapeHtml(item.unidad || '')}"
                                   data-stock-disponible="${escapeHtml(item.stock_disponible ?? '')}"
                                   ${Array.from(selectedItems.values()).some(selectedItem => String(selectedItem.id) === String(item.id)) ? 'checked' : ''}
                                   class="catalogo-item-checkbox rounded border-slate-300 text-[#0B265A] focus:ring-[#0B265A]">
                        </span>
                        <span class="min-w-0 text-sm font-semibold text-slate-800">
                            ${escapeHtml(item.label)}
                        </span>
                        <span class="min-w-0 text-sm font-medium text-slate-500">
                            <span class="block">${escapeHtml(secondary)}</span>
                            ${estadoBadge}
                        </span>
                        ${desdeInsumos ? '' : `<span class="min-w-0 text-right">
                            <span class="inline-flex max-w-full flex-col rounded-full px-2.5 py-1 text-xs font-semibold leading-tight ring-1 ${badgeClass(item.badge_key)}">
                                <span class="truncate">${escapeHtml(badgeText)}</span>
                                ${obraClave}
                            </span>
                        </span>`}
                    </label>
                `;
            }).join('');

            lista.innerHTML = `
                <div class="border-b border-[#0B265A]/20 bg-[#0B265A] px-3 py-2 text-xs font-semibold uppercase tracking-wide text-white" style="${gridStyle}">
                    <span></span>
                    <span>${headerMain}</span>
                    <span>${headerSecondary}</span>
                    ${desdeInsumos ? '' : `<span class="text-right">${headerAvailability}</span>`}
                </div>
                ${rows}
            `;

            lista.querySelectorAll('.catalogo-item-checkbox').forEach(function (checkbox) {
                checkbox.addEventListener('change', function () {
                    const id = String(checkbox.dataset.itemId || checkbox.value);

                    if (checkbox.checked) {
                        const current = selectedItems.get(id);
                        selectedItems.set(id, {
                            id: id,
                            label: checkbox.dataset.itemLabel || id,
                            subtitle: checkbox.dataset.itemSubtitle || '',
                            badge: checkbox.dataset.itemBadge || '',
                            badge_key: checkbox.dataset.itemBadgeKey || '',
                            unidad: checkbox.dataset.itemUnidad || '',
                            stock_disponible: checkbox.dataset.stockDisponible || '',
                            quantity: current?.quantity || 1,
                            equipo_tipo: current?.equipo_tipo || '',
                            equipo_id: current?.equipo_id || '',
                            vehiculo_id: current?.vehiculo_id || '',
                            maquina_id: current?.maquina_id || ''
                        });
                    } else {
                        Array.from(selectedItems.entries()).forEach(function ([lineId, selectedItem]) {
                            if (String(selectedItem.id) === id) {
                                selectedItems.delete(lineId);
                            }
                        });
                    }

                    syncSelectedInputs();
                    renderSelectedCart();
                });
            });

            lista.querySelectorAll('[data-piezas-linea]').forEach(function (input) {
                input.addEventListener('input', function () {
                    const insumo = items.find(item => String(item.id) === input.dataset.insumoId);
                    const presentacion = insumo.presentaciones.find(opcion => String(opcion.id) === input.dataset.presentacionId);
                    const piezas = input.valueAsNumber;
                    const clave = input.dataset.piezasLinea;
                    if (input.validity.valid && Number.isInteger(piezas) && piezas > 0) {
                        selectedItems.set(clave, { ...insumo, quantity: piezas, material_comercial_id: presentacion.id });
                        input.closest('tr').querySelector('[data-kg-linea]').textContent = (piezas * presentacion.peso_por_pieza).toFixed(3);
                    } else {
                        selectedItems.delete(clave);
                        input.closest('tr').querySelector('[data-kg-linea]').textContent = '0.000';
                    }
                    syncSelectedInputs();
                    renderSelectedCart();
                });
            });

            renderSelectedCart();
        };

        const normalizeSearch = value => String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es').trim();

        const applyCatalogoFilters = function () {
            if (!currentTipo) return;
            const query = normalizeSearch(buscador.value);
            const estadoValue = filtroEstado.value;
            const disponibilidad = filtroDisponibilidad.value;
            const isProducto = currentTipo.item_type === 'producto';
            const items = catalogoItems.filter(function (item) {
                const text = [item.label, item.subtitle, item.estado_label, item.ubicacion,
                    item.asignacion?.obra_nombre, item.asignacion?.obra_clave].join(' ');
                return (desdeInsumos || isProducto || !query || normalizeSearch(text).includes(query))
                    && (!estadoValue || String(item.estado || 'sin_estado') === estadoValue)
                    && (!disponibilidad || item.badge_key === disponibilidad);
            });
            renderItems(items, currentTipo, { q: query, filtered: Boolean(estadoValue || disponibilidad) });
            if (!isProducto) contador.textContent = `${items.length} de ${catalogoItems.length} items`;
        };

        const loadCatalogo = async function (options = {}) {
            const tipoId = tipoSelect.value;
            const query = String(options.q ?? '').trim();
            activeRequest += 1;
            const requestId = activeRequest;
            const manual = tipoSelect.selectedOptions[0]?.dataset.manual === '1';
            const panelManual = document.getElementById('manual-panel');
            if (panelManual) {
                panelManual.hidden = !manual;
                panelManual.disabled = !manual;
            }
            document.getElementById('catalogo-panel').hidden = manual;
            if (manual) return;

            if (!tipoId) {
                currentTipo = null;
                catalogoItems = [];
                selectedItems.clear();
                syncSelectedInputs();
                renderSelectedCart();
                resumen.textContent = 'Selecciona un tipo de requisicion para cargar opciones.';
                setEmpty('Sin catalogo cargado.');
                return;
            }

            resumen.textContent = 'Cargando catalogo...';
            setEmpty('Cargando opciones...');

            try {
                const url = new URL(catalogoUrl, window.location.origin);
                url.searchParams.set('tipo_id', tipoId);
                if (desdeInsumos) url.searchParams.set('desde_insumos', '1');
                if (query) {
                    url.searchParams.set('q', query);
                }
                url.searchParams.set('limit', options.limit ?? 100);
                url.searchParams.set('page', options.page ?? 1);

                const response = await fetch(url.toString(), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    throw new Error('No se pudo cargar el catalogo.');
                }

                const payload = await response.json();

                if (requestId !== activeRequest) {
                    return;
                }

                const tipo = payload.tipo || {};
                const items = Array.isArray(payload.items) ? payload.items : [];
                currentTipo = tipo;
                catalogoItems = items;
                const isProducto = tipo.item_type === 'producto';

                if (buscadorWrap) {
                    buscadorWrap.classList.toggle('hidden', !tipo.requiere_catalogo);
                    buscador.placeholder = desdeInsumos ? 'Buscar insumo, código o unidad' : isProducto ? 'Buscar producto, SKU o unidad'
                        : (tipo.item_type === 'maquina' ? 'Buscar máquina, código o tipo' : 'Buscar nombre, puesto u obra');
                }
                filtrosWrap.classList.toggle('hidden', !['maquina', 'empleado'].includes(tipo.item_type));
                filtroEstadoWrap.classList.toggle('hidden', tipo.item_type !== 'maquina');
                const estados = new Map(items.map(item => [item.estado || 'sin_estado', item.estado_label || 'Sin estado']));
                filtroEstado.innerHTML = '<option value="">Todos los estados</option>' + Array.from(estados, ([value, label]) =>
                    `<option value="${escapeHtml(value)}">${escapeHtml(label)}</option>`).join('');

                const origen = tipo.origen_catalogo ? `Origen: ${tipo.origen_catalogo}` : 'Origen no definido';
                const almacen = tipo.almacen?.nombre ? ` · Almacen: ${tipo.almacen.nombre}` : '';

                resumen.textContent = `${tipo.nombre || 'Tipo seleccionado'} · ${origen}${almacen}`;

                applyCatalogoFilters();
            } catch (error) {
                if (requestId !== activeRequest) {
                    return;
                }

                resumen.textContent = 'No se pudo cargar el catalogo.';
                setEmpty('Intenta seleccionar el tipo de requisicion nuevamente.');
            }
        };

        tipoSelect.addEventListener('change', function () {
            if (searchTimer) {
                clearTimeout(searchTimer);
            }

            if (buscador) {
                buscador.value = '';
            }
            currentTipo = null;
            catalogoItems = [];
            filtroEstado.value = '';
            filtroDisponibilidad.value = '';
            filtrosWrap.classList.add('hidden');
            buscadorWrap.classList.add('hidden');

            selectedItems.clear();
            syncSelectedInputs();
            renderSelectedCart();
            loadCatalogo();
        });

        if (buscador) {
            buscador.addEventListener('input', function () {
                if (!currentTipo) return;
                if (!desdeInsumos && currentTipo.item_type !== 'producto') {
                    applyCatalogoFilters();
                    return;
                }

                if (searchTimer) {
                    clearTimeout(searchTimer);
                }

                const query = buscador.value.trim();

                searchTimer = setTimeout(function () {
                    loadCatalogo({ q: query, limit: 100, page: 1 });
                }, 300);
            });
            buscador.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') event.preventDefault();
            });
        }

        filtroEstado.addEventListener('change', applyCatalogoFilters);
        filtroDisponibilidad.addEventListener('change', applyCatalogoFilters);

        if (tipoSelect.value) {
            syncSelectedInputs();
            loadCatalogo();
        }
    });
</script>
@endpush
















