@extends('layouts.admin')

@section('content')
@php
  $bloqueado = in_array($oc->estado_normalizado, ['autorizada','verificada','cancelada']);
  $esObraCivil = $oc->obra?->esObraCivil() ?? false;
  $tieneExplosion = $oc->obra?->admiteExplosionInsumos() ?? false;
  $fuenteMaterial = old('fuente_material', $esObraCivil || $requisicionOrigen?->esDeInsumosCiviles() ? 'explosion' : 'catalogo');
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
            @if(app(\App\Services\Compras\FacturaOrdenCompraService::class)->esFacturable($oc))
                @include('ordencompra.partials.adjuntar-factura', ['etiqueta' => 'Ver o adjuntar facturas'])
            @endif
            @if($oc->esEntregaDirecta() && strtoupper((string) $oc->estado) === 'AUTORIZADA' && $oc->detalles->contains(fn ($detalle) => round((float) $detalle->cantidad - (float) $detalle->cantidad_recibida, 3) > 0))
                @can(\App\Models\CompraRecepcionDirecta::PERMISO_CONFIRMAR)
                    <a href="{{ route('ordenes_compra.recepciones_directas.create', $oc) }}" class="inline-flex rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white"> {{ $oc->esEntregaOficina() ? 'Recibir en oficina' : 'Recibir directo en obra' }}</a>
                @endcan
            @endif
            <!-- @if(!$bloqueado)
                <form method="POST" action="{{ route('ordenes_compra.autorizar',$oc->id) }}" class="inline">
                    @csrf
                    <button class="bg-green-600 text-white px-3 py-1 rounded">Autorizar</button>
                </form>
            @endif -->
            @if(!$esObraCivil && !$bloqueado)
            <button type="button"
                  id="btnModalProducto"
                  class="px-3 py-2 rounded-xl text-sm border border-slate-200 text-slate-700 hover:bg-slate-50">
              + Producto
          </button>
            @endif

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

    const modalNombre = document.getElementById('mp_nombre');
    function openModal(nombre = '') {
        form.reset();
        errorBox.classList.add('hidden');
        errorBox.innerText = '';
        backdrop.classList.remove('hidden');
        modal.classList.remove('hidden');

        modalNombre.value = nombre;
        modalNombre.focus();
    }

    function closeModal() {
        backdrop.classList.add('hidden');
        modal.classList.add('hidden');
    }

    btnOpen?.addEventListener('click', () => openModal(document.getElementById('descProducto')?.value.trim()));
    document.addEventListener('oc:crear-producto', (event) => openModal(event.detail));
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
            const payload = {
                nombre: document.getElementById('mp_nombre').value.trim(),
                sku: document.getElementById('mp_sku').value.trim(),
                unidad: document.getElementById('mp_unidad').value.trim(),
                tipo: 'PRODUCTO',
                activo: 1,
                alta_orden_compra: true,
                descripcion: document.getElementById('mp_descripcion').value.trim(),
            };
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

            closeModal();
            document.dispatchEvent(new CustomEvent('oc:producto-creado', { detail: data.producto }));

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
        {{--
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
        --}}

        @unless($bloqueado)
            @if($oc->es_caja_chica)
                <input form="formEncabezadoOc" type="hidden" name="es_caja_chica" value="1">
            @endif
            @if($oc->gastos_sin_factura)
                <input form="formEncabezadoOc" type="hidden" name="gastos_sin_factura" value="1">
            @endif
        @endunless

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
            <select form="formEncabezadoOc" name="obra_id" id="edit_obra_id" class="w-full border p-2 rounded disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400" @disabled($bloqueado)>
                <option value="">Compra general</option>
                @foreach($obras as $o)
                    <option value="{{ $o->id }}" @selected(old('obra_id', $oc->obra_id) == $o->id)>{{ $o->nombre }}</option>
                @endforeach
            </select>
            @error('obra_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Centro de costo</label>
            <select form="formEncabezadoOc" name="centro_costo_id" id="edit_centro_costo_id" class="w-full border p-2 rounded disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400" @disabled($bloqueado)>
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

        <div id="edit_tipo_cambio_campo" @if(old('moneda', $oc->moneda ?? 'MXN') === 'MXN') hidden @endif>
            <label class="block text-xs font-semibold text-slate-600 mb-1">
                Tipo de cambio <span id="edit_tc_required_label" class="text-xs text-red-600 font-bold {{ old('moneda', $oc->moneda ?? 'MXN') === 'MXN' ? 'hidden' : '' }}">* (Obligatorio para USD/EUR)</span>
            </label>
            <input form="formEncabezadoOc" type="number" step="0.0001" min="0.0001" name="tipo_cambio" id="edit_tipo_cambio_input" value="{{ old('tipo_cambio', in_array($oc->moneda, ['USD', 'EUR'], true) ? $oc->tipo_cambio : '') }}" class="w-full border p-2 rounded" @disabled($bloqueado || old('moneda', $oc->moneda ?? 'MXN') === 'MXN')>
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
            <textarea id="ocComentarios" form="formEncabezadoOc" name="comentarios" rows="2" class="w-full border p-2 rounded" @disabled($bloqueado)>{{ old('comentarios', $oc->comentarios) }}</textarea>
            @unless($bloqueado)
                <div id="ocComentariosBorrador" hidden class="mt-1 space-x-3 text-xs">
                    <button type="button" id="ocComentariosRecuperar" class="font-semibold text-blue-700 hover:underline">Recuperar comentarios sin guardar</button>
                    <button type="button" id="ocComentariosDescartar" class="text-slate-600 hover:underline">Descartar copia</button>
                </div>
            @endunless
        </div>

        <input form="formEncabezadoOc" type="hidden" name="planeacion_gasto_id" value="{{ old('planeacion_gasto_id', $oc->planeacion_gasto_id) }}">
        @if ($oc->planeacionGasto)
            <div>
                <p class="mb-1 text-xs font-semibold text-slate-600">Cargo de Planeación</p>
                <p class="text-sm text-slate-800">{{ $oc->planeacionGasto->partida ?: 'General' }} · {{ $oc->planeacionGasto->concepto }}</p>
            </div>
        @endif
    </div>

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
        @if($oc->esEntregaDirecta())
            @include('compras.recepciones-directas.partials.avance_orden')
            @include('compras.recepciones-directas.partials.historial')
        @endif
    @endcan
    @if(!$bloqueado)
    <form method="POST" action="{{ route('ordenes_compra.detalles.store',$oc->id) }}"
          class="grid grid-cols-1 md:grid-cols-12 gap-2 mb-4" id="formAgregarPartida">
        <p id="ocPartidaEstado" role="status" aria-live="polite" class="hidden md:col-span-12 text-sm"></p>
        @csrf
        @if($errors->hasAny(['fuente_material', 'fuera_explosion_civil', 'producto_id', 'obra_civil_insumo_id', 'obra_requisicion_detalle_id', 'unidad', 'cantidad', 'notas']))
            <ul role="alert" class="md:col-span-12 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                @foreach($errors->getMessages() as $campo => $mensajes)
                    @if(in_array($campo, ['fuente_material', 'fuera_explosion_civil', 'producto_id', 'obra_civil_insumo_id', 'obra_requisicion_detalle_id', 'unidad', 'cantidad', 'notas'], true))
                        @foreach($mensajes as $mensaje)<li>{{ $mensaje }}</li>@endforeach
                    @endif
                @endforeach
            </ul>
        @endif
        @if($requisicionOrigen)
            <div class="md:col-span-12">
                <span class="text-sm text-slate-500">Requisición de origen</span>
                <div class="font-semibold text-[#0B265A]">{{ $requisicionOrigen->folio }}</div>
            </div>
        @elseif($oc->modalidad_entrega === \App\Models\OrdenCompra::ENTREGA_OBRA_DIRECTA && $partidasRequisicion->isNotEmpty())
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
        
        @if($tieneExplosion)
            <div class="md:col-span-12">
                <label for="fuente_material" class="block text-sm font-semibold text-[#0B265A]">Origen del material</label>
                <select id="fuente_material" name="fuente_material" class="w-full rounded border p-2 md:w-auto">
                    <option value="explosion" @selected($fuenteMaterial === 'explosion')>Explosión de insumos de esta obra</option>
                    <option value="catalogo" @selected($fuenteMaterial === 'catalogo')>Catálogo de inventario</option>
                </select>
                <label id="campo_fuera_explosion" class="mt-2 items-center gap-2 text-sm text-slate-700 {{ $fuenteMaterial === 'catalogo' ? 'inline-flex' : 'hidden' }}">
                    <input type="checkbox" id="fuera_explosion_civil" name="fuera_explosion_civil" value="1" @checked(old('fuera_explosion_civil')) @disabled($fuenteMaterial !== 'catalogo')>
                    El material no estaba en la explosión de insumos
                </label>
                <p id="fuente_material_error" role="alert" class="mt-1 hidden text-sm text-red-700"></p>
            </div>
        @endif

  <!-- <input id="descProducto" name="descripcion"class="border p-2 col-span-2" placeholder="Descripción / buscar producto..."  autocomplete="off"> -->
   <div class="col-span-2">
        <div class="relative">
        <input id="descProducto" name="descripcion" class="w-full border p-2 rounded" placeholder="{{ $tieneExplosion && $fuenteMaterial === 'explosion' ? 'Descripción / buscar insumo de la explosión...' : 'Descripción / buscar producto...' }}" autocomplete="off">
        <div id="sugerenciasProductos" class="absolute left-0 top-full z-50 mt-1 w-full bg-white border border-slate-200 rounded-lg shadow hidden max-h-60 overflow-auto"></div>
        </div>
        <label for="descProducto" class="text-[10px] text-slate-400 block mt-1 ml-1 uppercase font-bold">Material</label>
        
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
        <input name="notas" type="text" maxlength="255" value="{{ old('notas') }}" placeholder="{{ $requisicionOrigen ? 'Motivo del adicional' : 'Notas del detalle' }}" class="w-full border p-2 rounded" @required($requisicionOrigen !== null)>
        <span class="text-[10px] text-slate-400 block mt-1 ml-1 uppercase font-bold">{{ $requisicionOrigen ? 'Motivo' : 'Notas' }}</span>
    </div>

        <div class="flex flex-col">
        <button type="submit" id="ocAgregarPartida" class="bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700 transition-colors disabled:opacity-60">
            {{ $requisicionOrigen ? 'Agregar adicional' : 'Agregar' }}
        </button>
        <span class="text-[10px] text-transparent mt-1 ml-1 select-none">-</span> <!-- Espaciador para alinear -->
    </div>
    </form>
    @endif

    {{-- Detalles --}}
    <div class="overflow-x-auto">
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
      <tbody id="ocPartidas">
@foreach($oc->detalles as $d)
    @include('ordencompra.partials.partida')
@endforeach
</tbody>
    </table>
    </div>
</div>

<script>
(function () {
    const resumen = document.getElementById('ocTotalesResumen');
    const subtotalTotal = document.getElementById('ocSubtotalTotal');
    const ivaTotal = document.getElementById('ocIvaTotal');
    const totalGeneral = document.getElementById('ocTotalGeneral');
    const partidas = document.getElementById('ocPartidas');
    const csrf = document.querySelector('input[name="_token"]')?.value;

    if (!resumen || !partidas || !document.getElementById('formAgregarPartida')) return;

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

    function roundMoney(value) {
        return Math.round((value + Number.EPSILON * Math.abs(value)) * 100) / 100;
    }

    function lineAmounts(input) {
        const row = input.closest('tr');
        const priceInput = row.querySelector('.js-precio-oc-input');
        const cantidadInput = row.querySelector('.js-cantidad-oc-input');
        const baseModificada = [priceInput, cantidadInput].some(field => field && normalizedValue(field) !== field.dataset.originalValue);
        const precio = numberFrom(priceInput?.value ?? input.dataset.precioUnitario);
        const cantidad = numberFrom(cantidadInput?.value ?? input.dataset.cantidad);
        const bruto = roundMoney(precio * cantidad);
        const descuento = baseModificada
            ? roundMoney(bruto * (numberFrom(input.dataset.descuentoPorcentaje) / 100))
            : numberFrom(input.dataset.descuento);
        const subtotal = baseModificada ? roundMoney(bruto - descuento) : numberFrom(input.dataset.subtotal);
        const ivaCalculado = roundMoney(subtotal * (numberFrom(input.dataset.iva) / 100));
        const iva = input.value.trim() === '' ? ivaCalculado : numberFrom(input.value, ivaCalculado);
        const otros = numberFrom(input.dataset.otros);
        const retenciones = baseModificada
            ? roundMoney(subtotal * (numberFrom(input.dataset.retencionPorcentaje) / 100))
            : numberFrom(input.dataset.retenciones);

        return { bruto, descuento, subtotal, ivaCalculado, iva, otros, retenciones, total: roundMoney(subtotal + iva + otros - retenciones) };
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
        const subtotal = lineAmounts(ivaInput).subtotal.toFixed(2);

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
        let subtotal = 0;
        let iva = 0;
        let otros = 0;
        let retenciones = 0;

        partidas.querySelectorAll('.js-iva-real-input').forEach((input) => {
            const amounts = lineAmounts(input);
            const row = input.closest('tr');
            const modoIva = row.querySelector('[data-modo-iva]');
            const neto = row.querySelector('[data-subtotal-neto]');
            const descuento = row.querySelector('[data-descuento-linea]');
            const retencion = row.querySelector('[data-retencion-linea]');

            input.placeholder = amounts.ivaCalculado.toFixed(2);
            if (modoIva) modoIva.textContent = input.value.trim() === '' ? 'Automático' : 'Manual';
            document.getElementById(input.dataset.subtotalTarget).textContent = money.format(amounts.bruto);
            document.getElementById(input.dataset.importeTarget).textContent = money.format(amounts.total);
            if (neto) neto.textContent = money.format(amounts.subtotal);
            if (descuento) descuento.textContent = money.format(-amounts.descuento);
            if (retencion) retencion.textContent = money.format(-amounts.retenciones);

            subtotal += amounts.subtotal;
            iva += amounts.iva;
            otros += amounts.otros;
            retenciones += amounts.retenciones;
        });

        if (subtotalTotal) subtotalTotal.textContent = money.format(roundMoney(subtotal));
        if (ivaTotal) ivaTotal.textContent = money.format(roundMoney(iva));
        document.getElementById('ocOtrosTotal').textContent = money.format(roundMoney(otros));
        if (totalGeneral) totalGeneral.textContent = money.format(Math.max(0, roundMoney(subtotal + iva + otros - retenciones)));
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

            const resultado = await res.json().catch(() => null);
            if (!res.ok || !resultado?.ok) throw new Error(resultado?.message || 'No se pudo guardar el detalle.');

            const detalle = resultado.detalle;
            let valorGuardado;
            if (input.classList.contains('js-precio-oc-input')) {
                valorGuardado = numberFrom(detalle.precio_unitario).toFixed(4);
            } else if (input.classList.contains('js-cantidad-oc-input')) {
                valorGuardado = numberFrom(detalle.cantidad).toFixed(4);
            } else {
                valorGuardado = detalle.iva_importe_manual === null ? '' : numberFrom(detalle.iva_importe_manual).toFixed(2);
            }

            input.dataset.originalValue = valorGuardado;
            input.value = valorGuardado;
            rowInputs(input).forEach((rowInput) => {
                rowInput.dataset.cantidad = detalle.cantidad;
                rowInput.dataset.precioUnitario = detalle.precio_unitario;
                rowInput.dataset.subtotal = detalle.subtotal;
                rowInput.dataset.descuento = detalle.descuento_calculado;
                rowInput.dataset.retenciones = detalle.retenciones;
            });
            recalcTotals();
            setStatus(input, 'Guardado', 'text-emerald-600');
            window.setTimeout(() => setStatus(input, ''), 1800);
        } catch (error) {
            setStatus(input, error.message || 'Error al guardar', 'text-red-600');
        } finally {
            input.disabled = false;
        }
    }

    let guardadoPendiente = Promise.resolve();
    function programarGuardado(input) {
        guardadoPendiente = guardadoPendiente.then(() => saveInput(input));
    }

    function activarPartidas(contenedor) {
        contenedor.querySelectorAll('.js-detalle-auto-save').forEach((input) => {
            input.addEventListener('input', () => {
                syncPriceStatus(input);
                recalcTotals();
                setStatus(input, normalizedValue(input) === (input.dataset.originalValue || '') ? '' : 'Sin guardar');
            });
            input.addEventListener('blur', () => programarGuardado(input));
            input.addEventListener('change', () => programarGuardado(input));
            syncPriceStatus(input);
        });
    }

    document.addEventListener('oc:partida-agregada', (event) => {
        activarPartidas(event.detail);
        recalcTotals();
    });
    activarPartidas(partidas);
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
    const tcCampo = document.getElementById('edit_tipo_cambio_campo');

    function syncTipoCambio() {
        if (!monedaSelect || !tcInput) return;
        const isMxn = monedaSelect.value === 'MXN';
        tcCampo.hidden = isMxn;
        tcInput.disabled = isMxn || monedaSelect.disabled;
        tcInput.required = !tcInput.disabled;
        tcLabel?.classList.toggle('hidden', isMxn);
        tcInput.classList.toggle('border-amber-400', !isMxn);
        tcInput.classList.toggle('bg-amber-50', !isMxn);
    }

    monedaSelect?.addEventListener('change', () => {
        tcInput.value = '';
        syncTipoCambio();
    });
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
            if (e.defaultPrevented) return;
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
@include('ordencompra.partials.edicion-asincrona')
@endsection
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('descProducto');
    const box   = document.getElementById('sugerenciasProductos');

    const fuenteMaterial = document.getElementById('fuente_material');
    const fuenteError = document.getElementById('fuente_material_error');
    const extra = document.getElementById('fuera_explosion_civil');
    const campoExtra = document.getElementById('campo_fuera_explosion');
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
    let versionBusqueda = 0;

    function limpiarSeleccion() {
        if (productoId) productoId.value = '';
        if (civilConceptId) civilConceptId.value = '';
        if (obraCivilInsumoId) obraCivilInsumoId.value = '';
        if (legacyId) legacyId.value = '';
        if (meta) meta.innerText = '';
        if (fuenteError) fuenteError.classList.add('hidden');
        unidad?.querySelector('[data-unidad-material]')?.remove();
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
        if (!cantidadDisponible || !obraCivilInsumoId?.value) {
            return;
        }

        const disponible = Number(cantidadInput?.dataset.cantidadDisponible || 0);
        const importeDisponible = Number(cantidadInput?.dataset.importeDisponible || 0);
        const unidadTexto = cantidadInput?.dataset.unidad ? ` ${cantidadInput.dataset.unidad}` : '';

        cantidadDisponible.classList.remove('hidden');
        cantidadDisponible.innerText = `Disponible: ${formatNumber(disponible)}${unidadTexto} / ${formatMoney(importeDisponible)}`;
    }

    function validarCantidadCivilDisponible() {
        if (!cantidadInput || !cantidadAlerta || !obraCivilInsumoId?.value) {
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

    function actualizarFuente() {
        const explosion = fuenteMaterial?.value === 'explosion';
        if (extra && campoExtra) {
            campoExtra.classList.toggle('hidden', explosion);
            campoExtra.classList.toggle('inline-flex', !explosion);
            extra.disabled = explosion;
            if (explosion) extra.checked = false;
        }
        input.placeholder = explosion ? 'Buscar insumo por nombre o código' : 'Buscar producto por nombre o SKU';
    }

    function seleccionarMaterial(material, explosion) {
        limpiarSeleccion();
        if (explosion) {
            obraCivilInsumoId.value = material.insumoId || material.id;
        } else {
            productoId.value = material.id;
            legacyId.value = material.legacy || '';
        }
        if (unidad) {
            const codigo = (material.unidad || '').trim().toUpperCase();
            if (codigo && !Array.from(unidad.options).some(option => option.value === codigo)) {
                const opcion = new Option(codigo, codigo);
                opcion.dataset.unidadMaterial = '';
                unidad.add(opcion);
            }
            unidad.value = codigo;
        }
        if (precioInput) precioInput.value = material.precio ? Number(material.precio).toFixed(4) : '';
        if (cantidadInput) {
            cantidadInput.dataset.cantidadDisponible = material.cantidadDisponible || '0';
            cantidadInput.dataset.importeDisponible = material.importeDisponible || '0';
            cantidadInput.dataset.unidad = material.unidad || '';
            actualizarCantidadCivilDisponible();
            validarCantidadCivilDisponible();
        }
        input.value = material.nombre || input.value;
        if (meta) {
            const precio = material.precio ? ' · P.U. ' + Number(material.precio).toFixed(2) + ' ' + (material.moneda || '') : '';
            meta.textContent = (explosion ? 'Código: ' : 'SKU: ') + (material.sku || '—')
                + (material.descripcion ? ' · ' + material.descripcion : '') + precio;
        }
        box.classList.add('hidden');
        box.replaceChildren();
    }

    document.addEventListener('oc:producto-creado', (event) => {
        clearTimeout(timer);
        versionBusqueda++;
        if (fuenteMaterial?.value === 'explosion') {
            fuenteMaterial.value = 'catalogo';
            fuenteMaterial.dispatchEvent(new Event('change'));
        }
        seleccionarMaterial(event.detail, false);
        if (extra && !extra.disabled) extra.checked = true;
        (unidad?.value ? cantidadInput : unidad)?.focus();
    });

    if (fuenteMaterial) {
        actualizarFuente();
        fuenteMaterial.addEventListener('change', () => {
            clearTimeout(timer);
            versionBusqueda++;
            limpiarSeleccion();
            input.value = '';
            if (unidad) unidad.value = '';
            if (cantidadInput) cantidadInput.value = '';
            box.classList.add('hidden');
            box.replaceChildren();
            actualizarFuente();
            input.focus();
        });
        fuenteMaterial.form.addEventListener('submit', (event) => {
            const seleccionado = fuenteMaterial.value === 'explosion' ? obraCivilInsumoId?.value : productoId?.value;
            if (seleccionado) return;
            event.preventDefault();
            fuenteError.textContent = 'Elige un material de los resultados para agregarlo.';
            fuenteError.classList.remove('hidden');
            input.focus();
        }, true);
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const version = ++versionBusqueda;
        const explosion = fuenteMaterial?.value === 'explosion';
        limpiarSeleccion();
        box.classList.add('hidden');
        box.replaceChildren();

        const q = input.value.trim();

        if (q.length < 2) return;

        timer = setTimeout(async () => {
            try {
                const urlBusqueda = explosion ? urlInsumosObra : urlProductos;
                const params = new URLSearchParams({ q });

                if (!explosion && proveedor?.value) {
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
                if (version !== versionBusqueda) return;

                if (!data.length) {
                    const mensaje = document.createElement('p');
                    mensaje.className = 'px-3 py-2 text-sm text-slate-600';
                    mensaje.textContent = explosion ? 'No se encontraron insumos en esta obra.' : 'No se encontraron productos. ¿Deseas agregarlo?';
                    const accion = document.createElement('button');
                    accion.type = 'button';
                    accion.className = 'px-3 pb-2 text-sm font-semibold text-blue-700 hover:underline';
                    accion.textContent = explosion ? 'Buscar en catálogo' : 'Crear producto';
                    accion.addEventListener('click', () => {
                        box.classList.add('hidden');
                        if (explosion) {
                            fuenteMaterial.value = 'catalogo';
                            fuenteMaterial.dispatchEvent(new Event('change'));
                            input.value = q;
                            input.dispatchEvent(new Event('input'));
                        } else {
                            document.dispatchEvent(new CustomEvent('oc:crear-producto', { detail: q }));
                        }
                    });
                    box.replaceChildren(mensaje, accion);
                    box.classList.remove('hidden');
                    return;
                }

                box.innerHTML = data.map(p => {
                    const precio = p.ultimo_precio !== null && p.ultimo_precio !== undefined && p.ultimo_precio !== ''
                        ? Number(p.ultimo_precio).toFixed(4)
                        : '';
                    const metaLinea = explosion
                        ? `Codigo: ${escapeHtml(p.sku ?? '-')} - Unidad: ${escapeHtml(p.unidad ?? '-')} - P.U.: ${precio ? Number(precio).toFixed(2) : '-'}`
                        : `SKU: ${escapeHtml(p.sku ?? '-')} - Unidad: ${escapeHtml(p.unidad ?? '-')}${precio ? ` - Ultimo precio: ${Number(precio).toFixed(2)} ${escapeHtml(p.moneda_precio ?? '')}` : ''}`;

                    const extra = p.descripcion && p.descripcion !== p.nombre
                        ? `<div class="text-xs text-slate-400">${escapeHtml(p.descripcion)}</div>` : '';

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
                    item.addEventListener('click', () => seleccionarMaterial(item.dataset, explosion));
                });

            } catch (error) {
                console.error(explosion ? 'Error en el fetch de insumos de obra:' : 'Error en el fetch de productos:', error);
                if (version === versionBusqueda) {
                    const mensaje = document.createElement('p');
                    mensaje.className = 'px-3 py-2 text-sm text-red-700';
                    mensaje.textContent = 'No se pudo realizar la búsqueda. Inténtalo de nuevo.';
                    box.replaceChildren(mensaje);
                    box.classList.remove('hidden');
                }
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



