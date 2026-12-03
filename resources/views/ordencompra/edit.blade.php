@extends('layouts.admin')

@section('content')
@php
  $bloqueado = in_array($oc->estado_normalizado, ['autorizada','verificada','cancelada']);
  $esObraCivil = in_array(strtoupper((string) ($oc->obra->tipo_obra ?? '')), ['OBRA_CIVIL', 'CIVIL'], true);
  $unidadesInventario = \App\Support\Inventario\UnidadMedidaCatalogo::opciones();
@endphp

<div class="p-6">
    <div class="flex justify-between mb-4">
        <div>
            <h1 class="text-xl font-semibold">
                Orden {{ $oc->folio }}
                @if($oc->es_caja_chica)
                    <span class="ml-2 align-middle rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">Caja chica</span>
                @endif
                @if($oc->gastos_sin_factura)
                    <span class="ml-2 align-middle rounded-full border border-purple-200 bg-purple-50 px-2 py-0.5 text-xs font-semibold text-purple-700">Sin Factura</span>
                @endif
            </h1>
            @if($oc->solicitudCompraRequisicion)
                <p class="mt-1 text-sm text-slate-600">
                    Solicitud {{ $oc->solicitudCompraRequisicion->folio }} · Requisición {{ $oc->solicitudCompraRequisicion->requisicion->folio }}
                </p>
            @endif
        </div>

        <div class="space-x-2">
            @if($oc->modalidad_entrega === 'obra_directa' && strtoupper((string) $oc->estado) === 'AUTORIZADA' && $oc->detalles->contains(fn ($detalle) => round((float) $detalle->cantidad - (float) $detalle->cantidad_recibida, 3) > 0))
                @can(\App\Models\CompraRecepcionDirecta::PERMISO_CONFIRMAR)
                    <a href="{{ route('ordenes_compra.recepciones_directas.create', $oc) }}" class="inline-flex rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">Recibir directo en obra</a>
                @endcan
            @endif
            <!-- @if(!$bloqueado)
                <form method="POST" action="{{ route('ordenes_compra.autorizar',$oc->id) }}" class="inline">
                    @csrf
                    <button class="bg-green-600 text-white px-3 py-1 rounded">Autorizar</button>
                </form>
            @endif -->
            @unless($esObraCivil)
            <button type="button"
                  id="btnModalProducto"
                  class="px-3 py-2 rounded-xl text-sm border border-slate-200 text-slate-700 hover:bg-slate-50">
              + Producto
          </button>
            @endunless

            @if(!$bloqueado)
                <form method="POST" action="{{ route('ordenes_compra.update', $oc->id) }}" id="formEncabezadoOc" class="inline" data-loading-form data-loading-message="Guardando orden de compra...">
                    @csrf
                    @method('PUT')

                    {{-- si tienes campos editables del encabezado, se envían aquí --}}
                    {{-- si no, puedes mandar algo mínimo o quitar el form y solo redirigir --}}
                    <button class="bg-blue-600 text-white px-3 py-1 rounded">
                        Guardar
                    </button>
                </form>
            @endif


            @canany(['ordenes_compra.print.access', 'ordenes_compra.imprimir'])
                <a href="{{ route('ordenes_compra.print', $oc->id) }}"
                   target="_blank"
                   class="inline-flex items-center gap-2 rounded bg-slate-900 px-3 py-1 text-white hover:bg-slate-700"
                   title="Imprimir OC">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                    </svg>
                    <span>Imprimir</span>
                </a>
            @endcanany

            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('ordenes_compra.index') }}"
               class="inline-flex items-center gap-2 rounded bg-gray-600 px-3 py-1 text-white hover:bg-gray-700"
               title="Regresar">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Regresar</span>
            </a>
        </div>
    </div>

    @if($errors->has('unidad_cotizacion') || $errors->has('precio_unitario') || $errors->has('cantidad_cotizada') || $errors->has('articulo_proveedor'))
        <div role="alert" class="mb-4 rounded bg-red-100 p-3 text-sm text-red-800">
            {{ $errors->first('unidad_cotizacion') ?: ($errors->first('precio_unitario') ?: ($errors->first('cantidad_cotizada') ?: $errors->first('articulo_proveedor'))) }}
        </div>
    @endif

{{-- Modal: Crear producto rápido --}}
<div id="modalProductoBackdrop" class="fixed inset-0 bg-black/40 hidden z-50"></div>

<div id="modalProducto" class="fixed inset-0 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="w-full max-w-lg bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b flex items-center justify-between">
                <h3 class="text-lg font-semibold text-[#0B265A]">Crear producto</h3>
                <button type="button" id="btnCerrarModalProducto" class="text-slate-500 hover:text-slate-800">✕</button>
            </div>

            <div class="p-6">
                <div id="modalProductoError" class="hidden mb-3 p-3 bg-red-100 text-red-700 rounded-lg text-sm"></div>

                <form id="formCrearProducto" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nombre *</label>
                        <input name="nombre" id="mp_nombre" required
                               class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm"
                               placeholder="Ej. Cámara de seguridad">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">SKU</label>
                            <input name="sku" id="mp_sku"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm"
                                   placeholder="Opcional">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Unidad</label>
                            <select name="unidad" id="mp_unidad" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm">
                                <option value="">Sin unidad</option>
                                @foreach($unidadesInventario as $codigo => $nombre)
                                    <option value="{{ $codigo }}">{{ $codigo }} - {{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <input type="hidden" name="tipo" value="PRODUCTO">
                    <input type="hidden" name="activo" value="1">

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Descripción</label>
                        <textarea name="descripcion" id="mp_descripcion" rows="3"
                                  class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm"
                                  placeholder="Opcional"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button"
                                id="btnCancelarModalProducto"
                                class="px-4 py-2 rounded-xl text-sm border border-slate-200 text-slate-600 hover:bg-slate-50">
                            Cancelar
                        </button>

                        <button type="submit"
                                id="btnGuardarProducto"
                                class="bg-[#0B265A] text-white px-4 py-2 rounded-xl text-sm hover:opacity-90">
                            Crear y usar
                        </button>
                        
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const btnOpen   = document.getElementById('btnModalProducto');
    const modal     = document.getElementById('modalProducto');
    const backdrop  = document.getElementById('modalProductoBackdrop');
    const btnClose  = document.getElementById('btnCerrarModalProducto');
    const btnCancel = document.getElementById('btnCancelarModalProducto');
    const form      = document.getElementById('formCrearProducto');
    const errorBox  = document.getElementById('modalProductoError');

    const csrf = document.querySelector('input[name="_token"]')?.value;

    const inputDetalleProductoId = document.getElementById('detalle_producto_id');
    const inputDetalleLegacyId   = document.getElementById('detalle_legacy_prod_id');
    const inputDetalleDesc       = document.getElementById('detalle_descripcion');
    const inputDetalleUnidad     = document.getElementById('detalle_unidad');
    let urlVinculoInsumo = '';
    let unidadVinculoInsumo = '';
    let productoRegistrado = null;

    function openModal() {
        errorBox.classList.add('hidden');
        errorBox.innerText = '';
        backdrop.classList.remove('hidden');
        modal.classList.remove('hidden');

        // sugerencia: precargar nombre con lo que el usuario ya escribió en descripción
        if (inputDetalleDesc && !document.getElementById('mp_nombre').value) {
            document.getElementById('mp_nombre').value = inputDetalleDesc.value || '';
        }
    }

    function closeModal() {
        backdrop.classList.add('hidden');
        modal.classList.add('hidden');
    }

    btnOpen?.addEventListener('click', function () {
        urlVinculoInsumo = '';
        unidadVinculoInsumo = '';
        productoRegistrado = null;
        openModal();
    });
    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-registrar-producto-insumo]');
        if (!button) return;
        urlVinculoInsumo = button.form.action;
        unidadVinculoInsumo = button.dataset.unidad;
        productoRegistrado = null;
        form.reset();
        document.getElementById('mp_nombre').value = button.dataset.nombre.slice(0, 255);
        document.getElementById('mp_unidad').value = button.dataset.unidad;
        openModal();
    });
    document.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-consultar-productos]');
        if (!button) return;

        const searchForm = button.form;
        const query = searchForm.querySelector('input[type="search"]').value.trim();
        const status = searchForm.querySelector('[role="status"]');
        const select = searchForm.elements.producto_id;
        select.replaceChildren(new Option('Selecciona un producto', ''));
        if (query.length < 2) {
            status.textContent = 'Escribe al menos dos caracteres.';
            return;
        }

        button.disabled = true;
        status.textContent = 'Buscando…';
        try {
            const url = new URL(searchForm.dataset.buscarProductoInsumo, window.location.origin);
            url.searchParams.set('q', query);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const products = await response.json();
            for (const product of products) {
                select.add(new Option([product.nombre, product.sku, product.unidad].filter(Boolean).join(' · '), product.id));
            }
            status.textContent = products.length ? '' : 'No se encontraron productos activos.';
        } catch {
            status.textContent = 'No se pudieron buscar los productos.';
        } finally {
            button.disabled = false;
        }
    });
    btnClose?.addEventListener('click', closeModal);
    btnCancel?.addEventListener('click', closeModal);
    backdrop?.addEventListener('click', closeModal);

    form?.addEventListener('submit', async function (e) {
        e.preventDefault();

        errorBox.classList.add('hidden');
        errorBox.innerText = '';

        const btnSave = document.getElementById('btnGuardarProducto');
        btnSave.disabled = true;
        window.mostrarCargaOc?.('Creando producto...');

        try {
            if (!productoRegistrado) {
                const payload = {
                    nombre: document.getElementById('mp_nombre').value.trim(),
                    sku: document.getElementById('mp_sku').value.trim(),
                    unidad: document.getElementById('mp_unidad').value.trim(),
                    tipo: 'PRODUCTO',
                    activo: 1,
                    descripcion: document.getElementById('mp_descripcion').value.trim(),
                };
                if (urlVinculoInsumo && (!payload.unidad || payload.unidad !== unidadVinculoInsumo)) {
                    throw new Error(`Selecciona la unidad ${unidadVinculoInsumo} para registrar el producto de este insumo.`);
                }

                const res = await fetch("{{ route('productos.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json();

                if (!res.ok || !data.ok) {
                    const message = data.errors ? Object.values(data.errors).flat().join(' ') : data.message;
                    throw new Error(message || 'No se pudo crear el producto.');
                }

                productoRegistrado = data.producto;
            }

            const p = productoRegistrado;
            if (urlVinculoInsumo) {
                const vinculo = await fetch(urlVinculoInsumo, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ producto_id: p.id }),
                });
                const resultado = await vinculo.json();
                if (!vinculo.ok) {
                    throw new Error(resultado.errors ? Object.values(resultado.errors).flat().join(' ') : resultado.message);
                }
                window.location.reload();
                return;
            }

            // ✅ autollenar el detalle
            if (inputDetalleProductoId) inputDetalleProductoId.value = p.id;
            if (inputDetalleLegacyId) inputDetalleLegacyId.value = p.legacy_prod_id || '';

            if (inputDetalleDesc) inputDetalleDesc.value = p.nombre || '';
            if (inputDetalleUnidad) inputDetalleUnidad.value = p.unidad || '';

            closeModal();

        } catch (err) {
            window.ocultarCargaOc?.();
            errorBox.innerText = err.message || 'Error desconocido.';
            errorBox.classList.remove('hidden');
        } finally {
            window.ocultarCargaOc?.();
            btnSave.disabled = false;
        }
    });
})();
</script>


    <div class="bg-white border rounded-xl p-4 mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        <div class="col-span-full flex flex-wrap items-center gap-3">
            <label class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">
                <input form="formEncabezadoOc" type="checkbox" name="es_caja_chica" value="1" class="rounded border-amber-300" @checked(old('es_caja_chica', $oc->es_caja_chica)) @disabled($bloqueado)>
                Caja chica
            </label>

            <label class="inline-flex items-center gap-2 rounded-lg border border-purple-200 bg-purple-50 px-3 py-2 text-xs font-semibold text-purple-800">
                <input form="formEncabezadoOc" type="checkbox" name="gastos_sin_factura" value="1" class="rounded border-purple-300" @checked(old('gastos_sin_factura', $oc->gastos_sin_factura)) @disabled($bloqueado)>
                Gastos sin factura
            </label>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Proveedor</label>
            <select form="formEncabezadoOc" name="proveedor_id" id="oc_proveedor_id" class="w-full border p-2 rounded" @disabled($bloqueado)>
                <option value="" @selected(! old('proveedor_id', $oc->proveedor_id))>Sin proveedor</option>
                @foreach($proveedores as $p)
                    <option value="{{ $p->id }}" @selected(old('proveedor_id', $oc->proveedor_id) == $p->id)>{{ $p->nombre }}</option>
                @endforeach
            </select>
            @error('proveedor_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Area</label>
            <select form="formEncabezadoOc" name="area_id" class="w-full border p-2 rounded" @disabled($bloqueado)>
                @foreach($areas as $a)
                    <option value="{{ $a->id }}" @selected(old('area_id', $oc->area_id) == $a->id)>{{ $a->nombre }}</option>
                @endforeach
            </select>
            @error('area_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>

        @include('ordencompra.partials.entrega', ['formId' => 'formEncabezadoOc'])

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Obra</label>
            <select form="formEncabezadoOc" name="obra_id" id="edit_obra_id" class="w-full border p-2 rounded" @disabled($bloqueado)>
                <option value="">Compra general</option>
                @foreach($obras as $o)
                    <option value="{{ $o->id }}" @selected(old('obra_id', $oc->obra_id) == $o->id)>{{ $o->nombre }}</option>
                @endforeach
            </select>
            @error('obra_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Centro de costo</label>
            <select form="formEncabezadoOc" name="centro_costo_id" id="edit_centro_costo_id" class="w-full border p-2 rounded" @disabled($bloqueado)>
                <option value="">Sin centro de costo</option>
                @foreach($centrosCosto as $centro)
                    <option value="{{ $centro->id }}" @selected(old('centro_costo_id', $oc->centro_costo_id) == $centro->id)>
                        {{ $centro->codigo ? $centro->codigo . ' - ' : '' }}{{ $centro->nombre }}
                    </option>
                @endforeach
            </select>
            @error('centro_costo_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Fecha</label>
            <input form="formEncabezadoOc" type="date" name="fecha" value="{{ old('fecha', optional($oc->fecha)->format('Y-m-d')) }}" class="w-full border p-2 rounded" @disabled($bloqueado)>
            @error('fecha')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Moneda</label>
            <select form="formEncabezadoOc" name="moneda" id="edit_moneda_select" class="w-full border p-2 rounded" @disabled($bloqueado)>
                @foreach(['MXN','USD','EUR'] as $moneda)
                    <option value="{{ $moneda }}" @selected(old('moneda', $oc->moneda ?? 'MXN') === $moneda)>{{ $moneda }}</option>
                @endforeach
            </select>
            @error('moneda')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">
                Tipo de cambio <span id="edit_tc_required_label" class="text-xs text-red-600 font-bold {{ old('moneda', $oc->moneda ?? 'MXN') === 'MXN' ? 'hidden' : '' }}">* (Obligatorio para USD/EUR)</span>
            </label>
            <input form="formEncabezadoOc" type="number" step="0.0001" min="0.0001" name="tipo_cambio" id="edit_tipo_cambio_input" value="{{ old('tipo_cambio', $oc->tipo_cambio ?? ($oc->moneda === 'MXN' || !$oc->moneda ? '1' : '')) }}" class="w-full border p-2 rounded" @disabled($bloqueado)>
            @error('tipo_cambio')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Cotizacion</label>
            <input form="formEncabezadoOc" name="cotizacion" value="{{ old('cotizacion', $oc->cotizacion) }}" class="w-full border p-2 rounded" @disabled($bloqueado)>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Atencion</label>
            <input form="formEncabezadoOc" name="atencion" value="{{ old('atencion', $oc->atencion) }}" class="w-full border p-2 rounded" @disabled($bloqueado)>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Tipo pago</label>
            <select form="formEncabezadoOc" name="tipo_pago" class="w-full border p-2 rounded" @disabled($bloqueado)>
                <option value="">Selecciona metodo</option>
                <option value="PUE" @selected(old('tipo_pago', $oc->tipo_pago) === 'PUE')>PUE - Pago en una sola exhibicion</option>
                <option value="PPD" @selected(old('tipo_pago', $oc->tipo_pago) === 'PPD')>PPD - Pago en parcialidades o diferido</option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Forma pago</label>
            <select form="formEncabezadoOc" name="forma_pago" class="w-full border p-2 rounded" @disabled($bloqueado)>
                <option value="">Selecciona forma</option>
                @foreach([
                    '01' => '01 - Efectivo',
                    '02' => '02 - Cheque nominativo',
                    '03' => '03 - Transferencia electronica de fondos',
                    '04' => '04 - Tarjeta de credito',
                    '28' => '28 - Tarjeta de debito',
                    '99' => '99 - Por definir',
                ] as $clave => $label)
                    <option value="{{ $clave }}" @selected(old('forma_pago', $oc->forma_pago) == $clave)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-4">
            <label class="block text-xs font-semibold text-slate-600 mb-1">Comentarios</label>
            <textarea form="formEncabezadoOc" name="comentarios" rows="2" class="w-full border p-2 rounded" @disabled($bloqueado)>{{ old('comentarios', $oc->comentarios) }}</textarea>
        </div>

        <input form="formEncabezadoOc" type="hidden" name="planeacion_gasto_id" value="{{ old('planeacion_gasto_id', $oc->planeacion_gasto_id) }}">
        @if ($oc->planeacionGasto)
            <div>
                <p class="mb-1 text-xs font-semibold text-slate-600">Cargo de Planeación</p>
                <p class="text-sm text-slate-800">{{ $oc->planeacionGasto->partida ?: 'General' }} · {{ $oc->planeacionGasto->concepto }}</p>
            </div>
        @endif
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const obra = document.getElementById('edit_obra_id');
        const centro = document.getElementById('edit_centro_costo_id');
        obra?.addEventListener('change', () => {
            if (obra.value && centro) centro.value = '';
        });
        centro?.addEventListener('change', () => {
            if (centro.value && obra) obra.value = '';
        });
    });
    </script>

    {{-- Totales --}}
    <div id="ocTotalesResumen"
         class="grid grid-cols-4 gap-4 mb-4"
         data-subtotal="{{ number_format((float) $oc->subtotal_calc, 2, '.', '') }}"
         data-otros="{{ number_format((float) $oc->otros_monto_calc, 2, '.', '') }}"
         data-retenciones="{{ number_format((float) $oc->retenciones_monto_calc, 2, '.', '') }}">
        <div>Subtotal: <span id="ocSubtotalTotal">${{ number_format($oc->subtotal_calc,2) }}</span></div>
        <div>IVA: <span id="ocIvaTotal">${{ number_format($oc->iva_monto_calc,2) }}</span></div>
        <div>Otros: <span id="ocOtrosTotal">${{ number_format($oc->otros_monto_calc,2) }}</span></div>
        <div class="font-semibold">Total: <span id="ocTotalGeneral">${{ number_format($oc->total_calc,2) }}</span></div>
    </div>

    {{-- Agregar detalle --}}
    @can(\App\Models\CompraRecepcionDirecta::PERMISO_VER)
        @if($oc->modalidad_entrega === \App\Models\OrdenCompra::ENTREGA_OBRA_DIRECTA)
            @include('compras.recepciones-directas.partials.avance_orden')
            @include('compras.recepciones-directas.partials.historial')
        @endif
    @endcan
    @if(!$bloqueado)
    <form method="POST" action="{{ route('ordenes_compra.detalles.store',$oc->id) }}"
          class="grid grid-cols-1 md:grid-cols-12 gap-2 mb-4" data-loading-form data-loading-message="Agregando producto a la orden...">
        @csrf
        @if($oc->modalidad_entrega === \App\Models\OrdenCompra::ENTREGA_OBRA_DIRECTA)
        <div class="md:col-span-12">
            <label for="requisicion_partida" class="block text-sm">Partida de requisición (opcional)</label>
            <select id="requisicion_partida" name="obra_requisicion_detalle_id" class="w-full border p-2 rounded">
                <option value="">Compra sin requisición</option>
                @foreach($partidasRequisicion as $partida)
                    <option value="{{ $partida->id }}" @selected(old('obra_requisicion_detalle_id') == $partida->id)>
                        {{ $partida->requisicion->folio }} · {{ $partida->descripcion }} · Saldo {{ number_format((float) $partida->cantidad_autorizada - (float) $partida->cantidad_surtida, 3) }} {{ $partida->unidad }}
                    </option>
                @endforeach
            </select>
            <p class="text-xs text-slate-500">Selecciona el mismo producto de catálogo. El saldo autorizado se descuenta al confirmar la entrega a obra.</p>
        </div>
        @endif
        
  <!-- <input id="descProducto" name="descripcion"class="border p-2 col-span-2" placeholder="Descripción / buscar producto..."  autocomplete="off"> -->
   <div class="col-span-2">
        <div class="relative">
        <input id="descProducto" name="descripcion" class="w-full border p-2 rounded" placeholder="{{ $esObraCivil ? 'Descripcion / buscar insumo de la explosion...' : 'Descripcion / buscar producto...' }}" autocomplete="off">
        <div id="sugerenciasProductos" class="absolute left-0 top-full z-50 mt-1 w-full bg-white border border-slate-200 rounded-lg shadow hidden max-h-60 overflow-auto"></div>
        </div>
        <span class="text-[10px] text-slate-400 block mt-1 ml-1 uppercase font-bold">{{ $esObraCivil ? 'Insumo de explosion' : 'Descripcion del producto' }}</span>
        
        <div id="producto_meta" class="text-[11px] text-slate-400 mt-1 ml-1 leading-tight"></div>
    </div>

  <input type="hidden" name="producto_id" id="producto_id">
  <input type="hidden" name="civil_concept_id" id="civil_concept_id">
  <input type="hidden" name="obra_civil_insumo_id" id="obra_civil_insumo_id">
  <input type="hidden" name="legacy_prod_id" id="legacy_prod_id">
  <div>
      <select name="unidad" id="unidad" class="w-full border p-2 rounded uppercase">
          <option value="">Sin unidad</option>
          @foreach($unidadesInventario as $codigo => $nombre)
              <option value="{{ $codigo }}">{{ $codigo }} - {{ $nombre }}</option>
          @endforeach
      </select>
      <span class="text-[10px] text-slate-400 block mt-1 ml-1 uppercase font-bold">Unidad</span>
      <span class="text-[10px] text-slate-400 block mt-1 ml-1 leading-tight">Si el producto viene sin unidad, capturala aqui antes de guardar.</span>
  </div>


        <!-- <input name="descripcion" placeholder="Descripción" class="border p-2 col-span-2" required> -->
        <!-- <input name="cantidad" type="number" step="0.001" placeholder="Cant." class="border p-2">
        <input name="precio_unitario" type="number" step="0.0001" placeholder="Precio" class="border p-2">
        <input name="iva" type="number" step="0.01" placeholder="IVA" class="border p-2" value=""> -->
        <!-- Cantidad -->
    <div>
        <input name="cantidad" id="cantidad" type="number" step="0.001" placeholder="0.000" class="w-full border p-2 rounded">
        <span class="text-[10px] text-slate-400 block mt-1 ml-1 uppercase font-bold">Cantidad</span>
        <span id="civil_cantidad_disponible" class="hidden text-[11px] text-red-600 block mt-1 ml-1 leading-tight"></span>
        <span id="civil_cantidad_alerta" class="hidden text-[11px] text-red-600 block mt-1 ml-1 leading-tight"></span>
    </div>

    <!-- Precio -->
    <div>
        <input name="precio_unitario" id="precio_unitario" type="number" step="0.0001" placeholder="0.00" class="w-full border p-2 rounded">
        <span class="text-[10px] text-slate-400 block mt-1 ml-1 uppercase font-bold">Precio Unit.</span>
    </div>

    <!-- Descuento -->
    <div>
        <input name="descuento_porcentaje" type="number" step="0.01" min="0" max="100" placeholder="0.00" class="w-full border p-2 rounded">
        <span class="text-[10px] text-slate-400 block mt-1 ml-1 uppercase font-bold">% Desc.</span>
    </div>

    <!-- IVA -->
    <div>
        <select name="iva" class="w-full border p-2 rounded">
            @foreach($tiposIva as $tipo)
                <option value="{{ (float) $tipo->porcentaje }}" @selected($tipo->default)>
                    {{ $tipo->nombre }} ({{ number_format((float) $tipo->porcentaje, 2) }}%)
                </option>
            @endforeach
        </select>
        <span class="text-[10px] text-slate-400 block mt-1 ml-1 uppercase font-bold">% IVA</span>
    </div>
    {{-- Retención --}}
<div>
    <select name="tipo_retencion_id" class="w-full border p-2 rounded">
        <option value="">Sin retención</option>

        @foreach($tiposRetencion as $retencion)
            <option value="{{ $retencion->id }}">
                {{ $retencion->nombre }}
                ({{ number_format((float) $retencion->porcentaje, 2) }}%)
            </option>
        @endforeach
    </select>

    <span class="text-[10px] text-slate-400 block mt-1 ml-1 uppercase font-bold">
        Retención
    </span>
</div>

    <div class="md:col-span-2">
        <input name="notas" type="text" maxlength="255" placeholder="Notas del detalle" class="w-full border p-2 rounded">
        <span class="text-[10px] text-slate-400 block mt-1 ml-1 uppercase font-bold">Notas</span>
    </div>

        <div class="flex flex-col">
        <button class="bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700 transition-colors">
            Agregar
        </button>
        <span class="text-[10px] text-transparent mt-1 ml-1 select-none">-</span> <!-- Espaciador para alinear -->
    </div>
    </form>
    @endif

    {{-- Detalles --}}
    <table class="w-full text-sm border">
        <thead class="bg-[#0b2f6b] text-white">
        <tr>
            <th class="p-2 border">Descripción</th>
            <th class="p-2 border">Cant</th>
            <th class="p-2 border">Precio OC</th>
            <th class="p-2 border">Precio tope</th>
            <th class="p-2 border">SubTotal</th>
            <th class="p-2 border">Desc.</th>
            <th class="p-2 border">IVA</th>
            <th class="p-2 border">Retencion</th>
            <th class="p-2 border">Importe</th>
            <th class="p-2 border"></th>
        </tr>
        </thead>
      <tbody>
@foreach($oc->detalles as $d)
    @php
        $detailCommercialRequest = is_array($d->obra_civil_insumo_snapshot['commercial_request'] ?? null)
            ? $d->obra_civil_insumo_snapshot['commercial_request']
            : null;
        $detailCommercialLines = collect($detailCommercialRequest['items'] ?? [])->filter(fn ($line) => is_array($line));
        $detailCommercialTotal = (float) ($detailCommercialRequest['total_commercial_quantity'] ?? $detailCommercialLines->sum(fn ($line) => (float) ($line['commercial_quantity'] ?? 0)));
        $detailConvertedTotal = (float) ($detailCommercialRequest['converted_quantity'] ?? 0);
        $detailShowsCommercial = $detailCommercialLines->isNotEmpty() && $detailCommercialTotal > 0 && $detailConvertedTotal > 0;
        $detailDisplayQuantity = $detailShowsCommercial
            ? round(((float) $d->cantidad / $detailConvertedTotal) * $detailCommercialTotal, 4)
            : (float) $d->cantidad;
        $detailDisplayUnit = $detailShowsCommercial && $detailCommercialLines->pluck('unidad_compra')->filter()->unique()->count() === 1
            ? (string) $detailCommercialLines->pluck('unidad_compra')->filter()->first()
            : ($detailShowsCommercial ? 'PZA' : (string) $d->unidad);
        $detailDisplayPrice = $detailShowsCommercial && $detailDisplayQuantity > 0
            ? (float) $d->subtotal_bruto / $detailDisplayQuantity
            : (float) $d->precio_unitario;
        $cotizacion = $d->presentacionCotizacion();
        $compraEnKg = (bool) ($d->obra_civil_insumo_snapshot['presentacion_por_piezas'] ?? false);
        $datosProveedor = $d->obra_civil_insumo_snapshot['cotizacion_proveedor'] ?? null;
        if ($cotizacion) {
            $detailDisplayQuantity = $cotizacion['cantidad'];
            $detailDisplayUnit = $cotizacion['unidad'];
        }
        $detailIvaEffective = (float) ($d->iva_efectivo ?? $d->iva_calculado);
        $detailIvaInputValue = ! is_null($d->iva_importe_manual)
            ? (float) $d->iva_importe_manual
            : $detailIvaEffective;
        $detailPrecioTope = ! is_null($d->precio_tope)
            ? (float) $d->precio_tope
            : (float) ($d->obra_civil_insumo_snapshot['precio_unitario'] ?? 0);
        $detailHasPrecioTope = ! is_null($d->precio_tope) || ! is_null($d->obra_civil_material_request_item_id);
        $detailTieneSobreprecio = $detailHasPrecioTope && $detailPrecioTope > 0 && (float) $d->precio_unitario > $detailPrecioTope;
        // margen_informativo = (precio_tope - precio_unitario) * cantidad
    @endphp
    <tr>
        <td class="p-2 text-center">
            <div>{{ $d->descripcion }}</div>

            @if($d->producto)
                <div class="mt-1 text-[11px] text-slate-400">
                    SKU: {{ $d->producto->sku ?: '-' }}

                    @if($d->producto->descripcion)
                        · {{ $d->producto->descripcion }}
                    @endif
                </div>
            @endif

            @if(!$bloqueado && $d->requisicionDetalle?->item_type === \App\Models\ObraRequisicionDetalle::TIPO_INSUMO_CIVIL)
                <details class="mt-2 text-left text-xs">
                    <summary class="cursor-pointer font-semibold text-[#0B265A]">
                        {{ $d->producto_id ? 'Cambiar producto vinculado' : 'Vincular producto de inventario' }}
                    </summary>
                    <form method="POST" action="{{ route('ordenes_compra.detalles.vincular_producto_insumo', [$oc, $d]) }}"
                          data-buscar-producto-insumo="{{ route('productos.buscar') }}"
                          class="mt-2 space-y-2 rounded-lg border border-slate-200 p-2">
                        @csrf
                        @method('PATCH')
                        <div class="flex flex-wrap gap-2">
                            <input type="search" aria-label="Nombre o SKU del producto" placeholder="Nombre o SKU" maxlength="100"
                                   class="max-w-full rounded-lg border-slate-300 text-xs">
                            <button type="button" data-consultar-productos class="rounded-lg bg-slate-100 px-2 py-1 font-semibold text-slate-700">Buscar</button>
                        </div>
                        <select name="producto_id" required aria-label="Producto encontrado" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="">Selecciona un producto</option>
                        </select>
                        <p role="status" class="text-slate-500"></p>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" class="rounded-lg bg-[#0B265A] px-2 py-1 font-semibold text-white">Vincular</button>
                            <button type="button" data-registrar-producto-insumo data-nombre="{{ $d->descripcion }}" data-unidad="{{ $d->unidad }}"
                                    class="rounded-lg border border-slate-300 px-2 py-1 font-semibold text-slate-700">Registrar producto</button>
                        </div>
                    </form>
                </details>
            @endif

            @if($d->notas)
                <div class="mt-1 text-[11px] text-slate-500">
                    Nota: {{ $d->notas }}
                </div>
            @endif
        </td>

        <td class="p-2 text-center">
            @if(!$bloqueado && !$detailShowsCommercial)
                <input form="formEncabezadoOc"
                       name="detalles[{{ $d->id }}][cantidad]"
                       type="number"
                       step="0.0001"
                       min="0.0001"
                       class="js-detalle-auto-save js-cantidad-oc-input w-28 rounded border p-1.5 text-right"
                       value="{{ number_format((float) $d->cantidad, 4, '.', '') }}"
                       data-original-value="{{ number_format((float) $d->cantidad, 4, '.', '') }}"
                       data-update-url="{{ route('ordenes_compra.detalles.update', [$oc->id, $d->id]) }}"
                       data-producto-id="{{ $d->producto_id }}"
                       data-civil-concept-id="{{ $d->civil_concept_id }}"
                       data-obra-civil-insumo-id="{{ $d->obra_civil_insumo_id }}"
                       data-legacy-prod-id="{{ $d->legacy_prod_id }}"
                       data-descripcion="{{ $d->descripcion }}"
                       data-unidad="{{ $d->unidad }}"
                       data-cantidad="{{ $d->cantidad }}"
                       data-precio-unitario="{{ $d->precio_unitario }}"
                       data-descuento-porcentaje="{{ $d->descuento_porcentaje }}"
                       data-importe="{{ $d->importe }}"
                       data-iva="{{ $d->iva }}"
                       data-tipo-retencion-id="{{ $d->tipo_retencion_id }}"
                       data-otros-impuestos="{{ $d->otros_impuestos }}"
                       data-notas="{{ $d->notas }}"
                       data-auto-iva="{{ number_format((float) $d->iva_calculado, 2, '.', '') }}"
                       data-subtotal="{{ number_format((float) $d->subtotal, 2, '.', '') }}"
                       data-otros="{{ number_format((float) $d->otros_impuestos, 2, '.', '') }}"
                       data-retenciones="{{ number_format((float) $d->retenciones, 2, '.', '') }}"
                       data-importe-target="detalleImporte-{{ $d->id }}"
                       data-subtotal-target="detalleSubtotal-{{ $d->id }}">
                <div class="text-xs text-slate-400">{{ $detailDisplayUnit }}</div>
                <div class="js-detalle-auto-save-status mt-1 text-[11px] text-slate-400"></div>
            @else
                <div>{{ number_format($detailDisplayQuantity, 4) }} {{ $detailDisplayUnit }}</div>
                @if($cotizacion)
                    <div class="text-xs text-slate-500">{{ $cotizacion['descripcion'] }}</div>
                    <div class="text-xs text-slate-500">
                        {{ number_format($cotizacion['piezas'], 4) }} PZA / {{ number_format($cotizacion['kg'], 4) }} KG
                    </div>
                @endif
            @endif
        </td>

        <td class="p-2 text-center">
            @if($cotizacion)
                @if(!$bloqueado && (float) $d->cantidad_recibida <= 0)
                    @if($compraEnKg)
                        <div class="font-semibold">${{ number_format((float) $d->precio_unitario, 4) }} / KG</div>
                    @endif
                    <form method="POST" action="{{ route('ordenes_compra.detalles.update', [$oc->id, $d->id]) }}"
                          class="space-y-1" data-loading-form>
                        @csrf
                        @method('PUT')
                        <label class="block text-xs" for="unidad-cotizacion-{{ $d->id }}">Unidad del proveedor</label>
                        <select id="unidad-cotizacion-{{ $d->id }}" name="unidad_cotizacion"
                                class="js-unidad-cotizacion rounded border p-1">
                            @foreach($compraEnKg ? ['KG', 'TON'] : ['KG', 'PZA'] as $unidadCotizada)
                                <option value="{{ $unidadCotizada }}"
                                        data-factor="{{ $d->presentacionCotizacion($unidadCotizada)['factor'] }}"
                                        @selected(($datosProveedor['unidad'] ?? $detailDisplayUnit) === $unidadCotizada)>{{ $unidadCotizada }}</option>
                            @endforeach
                        </select>
                        @if($compraEnKg)
                            <label class="block text-xs" for="cantidad-cotizada-{{ $d->id }}">Cantidad cotizada</label>
                            <input id="cantidad-cotizada-{{ $d->id }}" name="cantidad_cotizada" type="number"
                                   required min="0.000001" step="0.000001" class="w-28 rounded border p-1.5 text-right"
                                   value="{{ $datosProveedor['cantidad'] ?? $d->cantidad }}"
                                   data-peso-orden="{{ $d->cantidad }}">
                            <p data-diferencia-cotizacion class="text-xs font-semibold text-amber-700" aria-live="polite"></p>
                            <label class="block text-xs" for="articulo-proveedor-{{ $d->id }}">Artículo del proveedor</label>
                            <input id="articulo-proveedor-{{ $d->id }}" name="articulo_proveedor" type="text" maxlength="100"
                                   class="w-28 rounded border p-1.5" value="{{ $datosProveedor['articulo'] ?? '' }}">
                        @endif
                        <label class="block text-xs" for="precio-cotizacion-{{ $d->id }}">Precio por unidad del proveedor</label>
                        <input id="precio-cotizacion-{{ $d->id }}" name="precio_unitario" type="number"
                               required min="0" step="0.0001" class="w-28 rounded border p-1.5 text-right"
                               value="{{ number_format($datosProveedor['precio_unitario'] ?? $cotizacion['precio'], 4, '.', '') }}">
                        <button class="block mx-auto text-xs font-semibold text-blue-700">Guardar cotización</button>
                    </form>
                @else
                    ${{ number_format($cotizacion['precio'], 4) }} / {{ $cotizacion['unidad'] }}
                    @if(!empty($datosProveedor['articulo']))
                        <div class="text-xs text-slate-600">Artículo {{ $datosProveedor['articulo'] }}</div>
                    @endif
                    @if($datosProveedor && (float) $datosProveedor['diferencia_kg'] !== 0.0)
                        <div class="text-xs text-amber-700">Diferencia cotizada {{ number_format($datosProveedor['diferencia_kg'], 3) }} kg</div>
                    @endif
                @endif
            @elseif(!$bloqueado)
                <input form="formEncabezadoOc"
                       name="detalles[{{ $d->id }}][precio_unitario]"
                       type="number"
                       step="0.0001"
                       min="0"
                       class="js-detalle-auto-save js-precio-oc-input w-28 rounded border p-1.5 text-right {{ $detailTieneSobreprecio ? 'border-amber-500 bg-amber-50' : '' }}"
                       value="{{ number_format((float) $d->precio_unitario, 4, '.', '') }}"
                       data-original-value="{{ number_format((float) $d->precio_unitario, 4, '.', '') }}"
                       data-update-url="{{ route('ordenes_compra.detalles.update', [$oc->id, $d->id]) }}"
                       data-producto-id="{{ $d->producto_id }}"
                       data-civil-concept-id="{{ $d->civil_concept_id }}"
                       data-obra-civil-insumo-id="{{ $d->obra_civil_insumo_id }}"
                       data-legacy-prod-id="{{ $d->legacy_prod_id }}"
                       data-descripcion="{{ $d->descripcion }}"
                       data-unidad="{{ $d->unidad }}"
                       data-cantidad="{{ $d->cantidad }}"
                       data-precio-unitario="{{ $d->precio_unitario }}"
                       data-precio-tope="{{ $detailHasPrecioTope ? number_format($detailPrecioTope, 4, '.', '') : '' }}"
                       data-descuento-porcentaje="{{ $d->descuento_porcentaje }}"
                       data-importe="{{ $d->importe }}"
                       data-iva="{{ $d->iva }}"
                       data-tipo-retencion-id="{{ $d->tipo_retencion_id }}"
                       data-otros-impuestos="{{ $d->otros_impuestos }}"
                       data-notas="{{ $d->notas }}"
                       data-auto-iva="{{ number_format((float) $d->iva_calculado, 2, '.', '') }}"
                       data-subtotal="{{ number_format((float) $d->subtotal, 2, '.', '') }}"
                       data-otros="{{ number_format((float) $d->otros_impuestos, 2, '.', '') }}"
                       data-retenciones="{{ number_format((float) $d->retenciones, 2, '.', '') }}"
                       data-importe-target="detalleImporte-{{ $d->id }}"
                       data-subtotal-target="detalleSubtotal-{{ $d->id }}">
                <div class="js-precio-oc-alert mt-1 text-[11px] font-semibold text-amber-600">{{ $detailTieneSobreprecio ? 'Requiere autorizacion por sobreprecio' : '' }}</div>
                <div class="js-detalle-auto-save-status mt-1 text-[11px] text-slate-400"></div>
            @else
                ${{ number_format((float) $d->precio_unitario, 2) }}
            @endif
        </td>

        <td class="p-2 text-center">
            @if($detailHasPrecioTope)
                <div class="font-semibold text-slate-700">${{ number_format($detailPrecioTope, 2) }} @if($cotizacion) / {{ $d->unidad }} @endif</div>
                @if($detailTieneSobreprecio)
                    @if($d->sobreprecio_autorizado_at)
                        <div class="text-[11px] font-semibold text-emerald-600">Sobreprecio autorizado</div>
                    @else
                        <div class="text-[11px] font-semibold text-amber-600">Sobreprecio pendiente</div>
                    @endif
                @endif
            @else
                <span class="text-slate-400">-</span>
            @endif
        </td>

        <td class="p-2 text-center">
            <div id="detalleSubtotal-{{ $d->id }}">${{ number_format((float) $d->subtotal_bruto, 2) }}</div>
            @if((float) $d->descuento_calculado > 0)
                <div class="text-[11px] text-slate-500">Neto: ${{ number_format((float) $d->subtotal, 2) }}</div>
            @endif
        </td>

        <td class="p-2 text-center">
            @if((float) $d->descuento_calculado > 0)
                <div class="text-red-600">-${{ number_format((float) $d->descuento_calculado, 2) }}</div>
                <div class="text-xs text-slate-500">{{ number_format((float) $d->descuento_porcentaje, 2) }}%</div>
            @else
                <span class="text-slate-400">-</span>
            @endif
        </td>

        {{-- IVA real/manual: si se deja vacio, vuelve al calculo por porcentaje. --}}
        <td class="p-2 text-center">
            @if(!$bloqueado)
                <input form="formEncabezadoOc"
                       name="detalles[{{ $d->id }}][iva_importe_manual]"
                       type="number"
                       step="0.01"
                       min="0"
                       class="js-detalle-auto-save js-iva-real-input w-28 rounded border p-1.5 text-right"
                       value="{{ number_format($detailIvaInputValue, 2, '.', '') }}"
                       data-original-value="{{ number_format($detailIvaInputValue, 2, '.', '') }}"
                       data-update-url="{{ route('ordenes_compra.detalles.update', [$oc->id, $d->id]) }}"
                       data-producto-id="{{ $d->producto_id }}"
                       data-civil-concept-id="{{ $d->civil_concept_id }}"
                       data-obra-civil-insumo-id="{{ $d->obra_civil_insumo_id }}"
                       data-legacy-prod-id="{{ $d->legacy_prod_id }}"
                       data-descripcion="{{ $d->descripcion }}"
                       data-unidad="{{ $d->unidad }}"
                       data-cantidad="{{ $d->cantidad }}"
                       data-precio-unitario="{{ $d->precio_unitario }}"
                       data-descuento-porcentaje="{{ $d->descuento_porcentaje }}"
                       data-importe="{{ $d->importe }}"
                       data-iva="{{ $d->iva }}"
                       data-tipo-retencion-id="{{ $d->tipo_retencion_id }}"
                       data-otros-impuestos="{{ $d->otros_impuestos }}"
                       data-notas="{{ $d->notas }}"
                       data-auto-iva="{{ number_format((float) $d->iva_calculado, 2, '.', '') }}"
                       data-subtotal="{{ number_format((float) $d->subtotal, 2, '.', '') }}"
                       data-otros="{{ number_format((float) $d->otros_impuestos, 2, '.', '') }}"
                       data-retenciones="{{ number_format((float) $d->retenciones, 2, '.', '') }}"
                       data-importe-target="detalleImporte-{{ $d->id }}"
                       data-subtotal-target="detalleSubtotal-{{ $d->id }}">
                <input form="formEncabezadoOc"
                       type="hidden"
                       name="detalles[{{ $d->id }}][iva_importe_manual_original]"
                       value="{{ is_null($d->iva_importe_manual) ? '' : number_format((float) $d->iva_importe_manual, 2, '.', '') }}">
                <input form="formEncabezadoOc"
                       type="hidden"
                       name="detalles[{{ $d->id }}][iva_calculado]"
                       value="{{ number_format((float) $d->iva_calculado, 2, '.', '') }}">
                <div class="js-detalle-auto-save-status js-iva-real-status mt-1 text-[11px] text-slate-400"></div>
            @else
                ${{ number_format($detailIvaEffective, 2) }}
            @endif
        </td>

        {{-- Retención --}}
        <td class="p-2 text-center">
            @if($d->tipoRetencion)
                <div class="font-medium text-slate-700">
                    {{ $d->tipoRetencion->nombre }}
                </div>

                <div class="text-xs text-slate-500">
                    {{ number_format((float) $d->retencion_porcentaje, 2) }}%
                </div>

                <div class="text-sm text-red-600">
                    -${{ number_format((float) $d->retenciones, 2) }}
                </div>
            @else
                <span class="text-slate-400">Sin retención</span>
            @endif
        </td>

        <td class="p-2 text-center font-semibold">
            <span id="detalleImporte-{{ $d->id }}">${{ number_format((float) $d->total, 2) }}</span>
        </td>

        <td class="p-2 text-center">
            @if(!$bloqueado)
                <form method="POST"
                      action="{{ route('ordenes_compra.detalles.destroy', [$oc->id, $d->id]) }}">
                    @csrf
                    @method('DELETE')

                    <button class="text-red-600">
                        Eliminar
                    </button>
                </form>
            @endif
        </td>
    </tr>
@endforeach
</tbody>
    </table>
</div>

<script>
(function () {
    const resumen = document.getElementById('ocTotalesResumen');
    const subtotalTotal = document.getElementById('ocSubtotalTotal');
    const ivaTotal = document.getElementById('ocIvaTotal');
    const totalGeneral = document.getElementById('ocTotalGeneral');
    document.querySelectorAll('.js-unidad-cotizacion').forEach((select) => {
        const price = select.form.elements.precio_unitario;
        const quantity = select.form.elements.cantidad_cotizada;
        const difference = select.form.querySelector('[data-diferencia-cotizacion]');
        let factor = Number(select.selectedOptions[0].dataset.factor);
        function mostrarDiferencia() {
            if (!quantity || !difference) return;
            const kg = Number(quantity.value) * (select.value === 'TON' ? 1000 : 1);
            const delta = kg - Number(quantity.dataset.pesoOrden);
            difference.textContent = quantity.value && Math.abs(delta) >= 0.0005
                ? `Diferencia cotizada: ${delta.toFixed(3)} kg`
                : '';
        }
        select.addEventListener('change', () => {
            const newFactor = Number(select.selectedOptions[0].dataset.factor);
            if (price.value !== '') {
                price.value = (Number(price.value) * factor / newFactor).toFixed(4);
            }
            if (quantity?.value) {
                quantity.value = (Number(quantity.value) / factor * newFactor).toFixed(6);
            }
            factor = newFactor;
            mostrarDiferencia();
        });
        quantity?.addEventListener('input', mostrarDiferencia);
        mostrarDiferencia();
    });

    const inputs = document.querySelectorAll('.js-detalle-auto-save');
    const ivaInputs = document.querySelectorAll('.js-iva-real-input');
    const csrf = document.querySelector('input[name="_token"]')?.value;

    if (!resumen || !inputs.length) return;

    const money = new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    function numberFrom(value, fallback = 0) {
        const parsed = Number.parseFloat(String(value ?? '').replace(',', ''));
        return Number.isFinite(parsed) ? parsed : fallback;
    }

    function normalizedValue(input) {
        if (input.classList.contains('js-cantidad-oc-input') || input.classList.contains('js-precio-oc-input')) {
            return input.value.trim() === '' ? '' : numberFrom(input.value).toFixed(4);
        }

        return input.value.trim() === '' ? '' : numberFrom(input.value).toFixed(2);
    }

    function setStatus(input, text, className = 'text-slate-400') {
        const status = input.closest('td')?.querySelector('.js-detalle-auto-save-status');
        if (!status) return;
        const isIvaStatus = status.classList.contains('js-iva-real-status');
        status.className = `js-detalle-auto-save-status mt-1 text-[11px] ${className}`;
        if (isIvaStatus) {
            status.classList.add('js-iva-real-status');
        }
        status.textContent = text;
    }

    function lineSubtotal(input) {
        const row = input.closest('tr');
        const priceInput = row?.querySelector('.js-precio-oc-input');
        const cantidadInput = row?.querySelector('.js-cantidad-oc-input');
        const price = numberFrom(priceInput?.value ?? input.dataset.precioUnitario);
        const cantidad = numberFrom(cantidadInput?.value ?? input.dataset.cantidad);
        const descuentoPorcentaje = numberFrom(input.dataset.descuentoPorcentaje);
        const bruto = cantidad * price;
        const descuento = bruto * (Math.min(Math.max(descuentoPorcentaje, 0), 100) / 100);

        return Math.max(0, bruto - descuento);
    }

    function syncPriceStatus(input) {
        if (!input.classList.contains('js-precio-oc-input')) return;

        const limit = numberFrom(input.dataset.precioTope, 0);
        const hasLimit = input.dataset.precioTope !== '';
        const isOver = hasLimit && limit > 0 && numberFrom(input.value) > limit;

        const alert = input.closest('td')?.querySelector('.js-precio-oc-alert');

        input.classList.toggle('border-amber-500', isOver);
        input.classList.toggle('bg-amber-50', isOver);
        if (alert) {
            alert.textContent = isOver ? 'Requiere autorizacion por sobreprecio' : '';
        }
    }

    function buildDetailPayload(input) {
        const payload = new FormData();
        payload.append('_token', csrf || '');
        payload.append('_method', 'PUT');
        payload.append('producto_id', input.dataset.productoId || '');
        payload.append('civil_concept_id', input.dataset.civilConceptId || '');
        payload.append('obra_civil_insumo_id', input.dataset.obraCivilInsumoId || '');
        payload.append('legacy_prod_id', input.dataset.legacyProdId || '');
        payload.append('descripcion', input.dataset.descripcion || '');
        payload.append('unidad', input.dataset.unidad || '');
        const row = input.closest('tr');
        const cantidadInput = row?.querySelector('.js-cantidad-oc-input');
        const priceInput = row?.querySelector('.js-precio-oc-input');
        const ivaInput = row?.querySelector('.js-iva-real-input');
        const cantidad = cantidadInput ? normalizedValue(cantidadInput) : (input.dataset.cantidad || '0');
        const precioUnitario = priceInput ? normalizedValue(priceInput) : (input.dataset.precioUnitario || '0');
        const subtotal = lineSubtotal(input).toFixed(2);

        payload.append('cantidad', cantidad || '0');
        payload.append('precio_unitario', precioUnitario || '0');
        payload.append('descuento_porcentaje', input.dataset.descuentoPorcentaje || '0');
        payload.append('importe', subtotal);
        payload.append('iva', input.dataset.iva || '0');
        payload.append('tipo_retencion_id', input.dataset.tipoRetencionId || '');
        payload.append('otros_impuestos', input.dataset.otrosImpuestos || '0');
        payload.append('notas', input.dataset.notas || '');
        payload.append('iva_importe_manual', ivaInput ? ivaInput.value.trim() : '');
        return payload;
    }

    function recalcTotals() {
        let subtotalGeneral = 0;
        let iva = 0;

        ivaInputs.forEach((input) => {
            const subtotal = lineSubtotal(input);
            const ivaPct = numberFrom(input.dataset.iva);
            const autoIva = subtotal * (ivaPct / 100);
            const otros = numberFrom(input.dataset.otros);
            const retenciones = numberFrom(input.dataset.retenciones);
            const ivaPartida = input.value.trim() === '' ? autoIva : numberFrom(input.value, autoIva);
            const importe = subtotal + ivaPartida + otros - retenciones;
            const target = document.getElementById(input.dataset.importeTarget);
            const subtotalTarget = document.getElementById(input.dataset.subtotalTarget);

            input.dataset.subtotal = subtotal.toFixed(2);
            input.dataset.autoIva = autoIva.toFixed(2);
            subtotalGeneral += subtotal;
            iva += ivaPartida;

            if (subtotalTarget) {
                subtotalTarget.textContent = money.format(subtotal);
            }

            if (target) {
                target.textContent = money.format(importe);
            }
        });

        const otrosGeneral = numberFrom(resumen.dataset.otros);
        const retencionesGeneral = numberFrom(resumen.dataset.retenciones);
        const total = subtotalGeneral + iva + otrosGeneral - retencionesGeneral;

        if (subtotalTotal) subtotalTotal.textContent = money.format(subtotalGeneral);
        if (ivaTotal) ivaTotal.textContent = money.format(iva);
        if (totalGeneral) totalGeneral.textContent = money.format(total);
    }

    function rowInputs(input) {
        return Array.from(input.closest('tr')?.querySelectorAll('.js-detalle-auto-save') || []);
    }
    async function saveInput(input) {
        if (!csrf || !input.dataset.updateUrl) return;

        const value = normalizedValue(input);
        if (value === (input.dataset.originalValue || '')) return;

        input.disabled = true;
        setStatus(input, 'Guardando...');

        try {
            const res = await fetch(input.dataset.updateUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: buildDetailPayload(input),
            });

            if (!res.ok) throw new Error('No se pudo guardar el detalle.');

            input.dataset.originalValue = value;
            input.value = value;
            if (input.classList.contains('js-cantidad-oc-input')) {
                rowInputs(input).forEach((rowInput) => {
                    rowInput.dataset.cantidad = value;
                    rowInput.dataset.importe = lineSubtotal(rowInput).toFixed(2);
                });
            }
            if (input.classList.contains('js-precio-oc-input')) {
                input.dataset.precioUnitario = value;
                rowInputs(input).forEach((rowInput) => {
                    rowInput.dataset.precioUnitario = value;
                    rowInput.dataset.importe = lineSubtotal(rowInput).toFixed(2);
                });
            }
            setStatus(input, 'Guardado', 'text-emerald-600');
            window.setTimeout(() => setStatus(input, ''), 1800);
        } catch (error) {
            setStatus(input, error.message || 'Error al guardar', 'text-red-600');
        } finally {
            input.disabled = false;
        }
    }

    inputs.forEach((input) => {
        input.addEventListener('input', () => {
            syncPriceStatus(input);
            inputs.forEach(syncPriceStatus);
            recalcTotals();
            setStatus(input, normalizedValue(input) === (input.dataset.originalValue || '') ? '' : 'Sin guardar');
        });
        input.addEventListener('blur', () => saveInput(input));
        input.addEventListener('change', () => saveInput(input));
    });

    inputs.forEach(syncPriceStatus);
    recalcTotals();
})();
</script>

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

    const monedaSelect = document.getElementById('edit_moneda_select');
    const tcInput = document.getElementById('edit_tipo_cambio_input');
    const tcLabel = document.getElementById('edit_tc_required_label');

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
            if (monedaSelect && tcInput && monedaSelect.value !== 'MXN' && form.id === 'formEncabezadoOc') {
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
@endsection
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('descProducto');
    const box   = document.getElementById('sugerenciasProductos');

    const esObraCivil = @json($esObraCivil);
    const urlProductos = "{{ route('productos.buscar') }}";
    const urlInsumosObra = "{{ route('ordenes_compra.insumos_obra.buscar', $oc->id) }}";

    const productoId = document.getElementById('detalle_producto_id') || document.getElementById('producto_id');
    const civilConceptId = document.getElementById('civil_concept_id');
    const obraCivilInsumoId = document.getElementById('obra_civil_insumo_id');
    const legacyId   = document.getElementById('detalle_legacy_prod_id') || document.getElementById('legacy_prod_id');
    const unidad     = document.getElementById('detalle_unidad') || document.getElementById('unidad');
    const meta        = document.getElementById('producto_meta');
    const proveedor   = document.getElementById('oc_proveedor_id');
    const precioInput = document.getElementById('precio_unitario');
    const cantidadInput = document.getElementById('cantidad');
    const cantidadAlerta = document.getElementById('civil_cantidad_alerta');
    const cantidadDisponible = document.getElementById('civil_cantidad_disponible');

    if (!input || !box || (!productoId && !civilConceptId && !obraCivilInsumoId)) {
        console.warn('Autocomplete: Faltan elementos esenciales en el DOM');
        return;
    }

    let timer = null;

    function limpiarSeleccion() {
        if (productoId) productoId.value = '';
        if (civilConceptId) civilConceptId.value = '';
        if (obraCivilInsumoId) obraCivilInsumoId.value = '';
        if (legacyId) legacyId.value = '';
        if (meta) meta.innerText = '';
        if (precioInput) precioInput.value = '';
        if (cantidadInput) cantidadInput.classList.remove('border-amber-500', 'bg-amber-50');
        if (cantidadDisponible) {
            cantidadDisponible.classList.add('hidden');
            cantidadDisponible.innerText = '';
        }
        if (cantidadAlerta) {
            cantidadAlerta.classList.add('hidden');
            cantidadAlerta.innerText = '';
        }
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatNumber(value, decimals = 2) {
        const number = Number(value ?? 0);
        return Number.isFinite(number) ? number.toLocaleString('es-MX', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) : '0.00';
    }

    function formatMoney(value) {
        const number = Number(value ?? 0);
        return Number.isFinite(number) ? number.toLocaleString('es-MX', { style: 'currency', currency: 'MXN' }) : '$0.00';
    }


    function actualizarCantidadCivilDisponible() {
        if (!esObraCivil || !cantidadDisponible || !obraCivilInsumoId?.value) {
            return;
        }

        const disponible = Number(cantidadInput?.dataset.cantidadDisponible || 0);
        const importeDisponible = Number(cantidadInput?.dataset.importeDisponible || 0);
        const unidadTexto = cantidadInput?.dataset.unidad ? ` ${cantidadInput.dataset.unidad}` : '';

        cantidadDisponible.classList.remove('hidden');
        cantidadDisponible.innerText = `Disponible: ${formatNumber(disponible)}${unidadTexto} / ${formatMoney(importeDisponible)}`;
    }

    function validarCantidadCivilDisponible() {
        if (!esObraCivil || !cantidadInput || !cantidadAlerta || !obraCivilInsumoId?.value) {
            return;
        }

        const cantidad = Number(cantidadInput.value || 0);
        const disponible = Number(cantidadInput.dataset.cantidadDisponible || 0);
        const unidadTexto = cantidadInput.dataset.unidad ? ` ${cantidadInput.dataset.unidad}` : '';

        if (cantidad > disponible) {
            cantidadInput.classList.add('border-amber-500', 'bg-amber-50');
            cantidadAlerta.classList.remove('hidden');
            cantidadAlerta.innerText = `Excede disponible: ${formatNumber(disponible)}${unidadTexto}. El disponible quedara negativo.`;
            return;
        }

        cantidadInput.classList.remove('border-amber-500', 'bg-amber-50');
        cantidadAlerta.classList.add('hidden');
        cantidadAlerta.innerText = '';
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);

        const q = input.value.trim();

        if (q.length < 2) {
            box.classList.add('hidden');
            box.innerHTML = '';
            limpiarSeleccion();
            return;
        }

        timer = setTimeout(async () => {
            try {
                const urlBusqueda = esObraCivil ? urlInsumosObra : urlProductos;
                const params = new URLSearchParams({ q });

                if (!esObraCivil && proveedor?.value) {
                    params.set('proveedor_id', proveedor.value);
                }

                const res = await fetch(`${urlBusqueda}?${params.toString()}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!res.ok) throw new Error('Error en la respuesta del servidor');

                const data = await res.json();

                if (!data.length) {
                    box.classList.add('hidden');
                    box.innerHTML = '';
                    return;
                }

                box.innerHTML = data.map(p => {
                    const precio = p.ultimo_precio !== null && p.ultimo_precio !== undefined && p.ultimo_precio !== ''
                        ? Number(p.ultimo_precio).toFixed(4)
                        : '';
                    const metaLinea = esObraCivil
                        ? `Codigo: ${escapeHtml(p.sku ?? '-')} - Unidad: ${escapeHtml(p.unidad ?? '-')} - P.U.: ${precio ? Number(precio).toFixed(2) : '-'}`
                        : `SKU: ${escapeHtml(p.sku ?? '-')} - Unidad: ${escapeHtml(p.unidad ?? '-')}${precio ? ` - Ultimo precio: ${Number(precio).toFixed(2)} ${escapeHtml(p.moneda_precio ?? '')}` : ''}`;

                    const extra = esObraCivil && p.descripcion
                        ? `<div class="text-xs text-slate-400">${escapeHtml(p.descripcion)}</div>`
                        : (p.descripcion ? `<div class="text-xs text-slate-400">${escapeHtml(p.descripcion)}</div>` : '');

                    return `
                    <div class="px-3 py-2 hover:bg-slate-100 cursor-pointer border-b border-slate-50 last:border-0"
                         data-id="${escapeHtml(p.id)}"
                         data-civil-id="${escapeHtml(p.civil_concept_id ?? '')}"
                         data-insumo-id="${escapeHtml(p.obra_civil_insumo_id ?? '')}"
                         data-legacy="${escapeHtml(p.legacy_prod_id ?? '')}"
                         data-nombre="${escapeHtml(p.nombre ?? '')}"
                         data-unidad="${escapeHtml(p.unidad ?? '')}"
                         data-sku="${escapeHtml(p.sku ?? '')}"
                         data-descripcion="${escapeHtml(p.descripcion ?? '')}"
                         data-precio="${escapeHtml(precio)}"
                         data-moneda="${escapeHtml(p.moneda_precio ?? '')}"
                         data-cantidad-disponible="${escapeHtml(p.cantidad_disponible ?? '')}"
                         data-importe-disponible="${escapeHtml(p.importe_disponible ?? '')}"
                         data-ordenes-count="${escapeHtml(p.ordenes_count ?? 0)}">
                        <div class="font-semibold text-slate-800">${escapeHtml(p.nombre)}</div>
                        <div class="text-xs text-slate-500">${metaLinea}</div>

                        ${extra}
                    </div>`;
                }).join('');

                box.classList.remove('hidden');

                box.querySelectorAll('[data-id]').forEach(item => {
                    item.addEventListener('click', () => {
                        if (esObraCivil) {
                            if (obraCivilInsumoId) obraCivilInsumoId.value = item.dataset.insumoId || item.dataset.id || '';
                            if (civilConceptId) civilConceptId.value = '';
                            if (productoId) productoId.value = '';
                            if (legacyId) legacyId.value = '';
                        } else {
                            if (productoId) productoId.value = item.dataset.id || '';
                            if (civilConceptId) civilConceptId.value = '';
                            if (obraCivilInsumoId) obraCivilInsumoId.value = '';
                            if (legacyId) legacyId.value = item.dataset.legacy || '';
                        }

                        if (unidad) unidad.value = item.dataset.unidad || '';
                        if (precioInput) precioInput.value = item.dataset.precio !== '' ? Number(item.dataset.precio).toFixed(4) : '';
                        if (cantidadInput) {
                            cantidadInput.dataset.cantidadDisponible = item.dataset.cantidadDisponible || '0';
                            cantidadInput.dataset.importeDisponible = item.dataset.importeDisponible || '0';
                            cantidadInput.dataset.unidad = item.dataset.unidad || '';
                            actualizarCantidadCivilDisponible();
                            validarCantidadCivilDisponible();
                        }

                        input.value = item.dataset.nombre || input.value;
                        if (meta) {
                            const clave = item.dataset.sku || '-';
                            const descripcion = item.dataset.descripcion || '';
                            const precio = item.dataset.precio !== '' ? ` - P.U.: ${Number(item.dataset.precio).toFixed(2)} ${item.dataset.moneda || ''}` : '';
                            meta.innerText = esObraCivil
                                ? `Codigo: ${clave}${descripcion ? ' - ' + descripcion : ''}${precio}`
                                : (descripcion ? `SKU: ${clave} - ${descripcion}${precio}` : `SKU: ${clave}${precio}`);
                        }

                        box.classList.add('hidden');
                        box.innerHTML = '';
                    });
                });

            } catch (error) {
                console.error(esObraCivil ? 'Error en el fetch de insumos de obra:' : 'Error en el fetch de productos:', error);
            }
        }, 300);
    });

    cantidadInput?.addEventListener('input', validarCantidadCivilDisponible);

    document.addEventListener('click', (e) => {
        if (!input.contains(e.target) && !box.contains(e.target)) {
            box.classList.add('hidden');
        }
    });
});
</script>



