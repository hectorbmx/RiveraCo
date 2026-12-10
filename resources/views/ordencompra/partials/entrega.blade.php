@php
    $modoEntrega = old('modalidad_entrega', $oc->modalidad_entrega ?? 'almacen');
    $almacenEntrega = old('almacen_destino_id', $oc->almacen_destino_id ?? '');
    $destinoBloqueado = ($bloqueado ?? false) || ($entregaBloqueada ?? false);
    $vinculoPrevio = ($solicitudCompra ?? null) || ($oc->obra_id ?? null) || ($oc->mantenimiento_abastecimiento_id ?? null)
        || ($oc->solicitud_compra_requisicion_id ?? null) || ($oc->planeacion_gasto_id ?? null);
@endphp
<div>
    <label class="mb-1 block text-sm font-semibold text-slate-700" for="modalidad_entrega">Lugar de entrega</label>
    <select id="modalidad_entrega" name="modalidad_entrega" @if($formId ?? null) form="{{ $formId }}" @endif
            class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm disabled:bg-slate-100" @disabled($destinoBloqueado)>
        <option value="almacen" @selected($modoEntrega === 'almacen')>Almacén</option>
        <option value="obra_directa" @selected($modoEntrega === 'obra_directa')>Entrega directa a obra</option>
        <option value="oficina_directa" @selected($modoEntrega === 'oficina_directa') @disabled($vinculoPrevio && $modoEntrega !== 'oficina_directa')>Entrega directa a oficina</option>
    </select>
    @error('modalidad_entrega')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    @if($vinculoPrevio && $modoEntrega !== 'oficina_directa' && ! $destinoBloqueado)
        <p class="mt-1 text-xs text-slate-500">Para elegir oficina, primero desvincula la obra, requisición o solicitud de origen.</p>
    @endif
</div>
<div>
    <label class="mb-1 block text-sm font-semibold text-slate-700" for="almacen_destino_id">Almacén responsable</label>
    <select id="almacen_destino_id" name="almacen_destino_id" @if($formId ?? null) form="{{ $formId }}" @endif
            class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm disabled:bg-slate-100" @disabled($destinoBloqueado)>
        <option value="">Selecciona para entrega directa</option>
        @foreach($almacenesEntrega as $almacenEntregaOpcion)
            <option value="{{ $almacenEntregaOpcion->id }}" @selected((string) $almacenEntrega === (string) $almacenEntregaOpcion->id)>{{ $almacenEntregaOpcion->nombre }}</option>
        @endforeach
    </select>
    @error('almacen_destino_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const entrega = document.getElementById('modalidad_entrega');
    const obra = document.getElementById('obra_id') ?? document.getElementById('edit_obra_id');
    const centro = document.getElementById('centro_costo_id') ?? document.getElementById('edit_centro_costo_id');
    const buscarObra = document.getElementById('obra_buscar');
    const camposOficina = [
        'almacen_destino_id', 'mantenimiento_abastecimiento_select', 'mantenimiento_abastecimiento_id',
        'huentitan_origen_compra', 'huentitan_orden_fabricacion_id', 'huentitan_salida_id',
    ].map(id => document.getElementById(id)).filter(Boolean);
    const campos = [obra, centro, buscarObra, ...camposOficina].filter(Boolean);
    const bloqueoInicial = new Map(campos.map(campo => [campo, campo.disabled]));

    function sincronizarObraYCentro() {
        const oficina = entrega.value === 'oficina_directa';
        const bloquearObra = oficina || (!obra.value && Boolean(centro.value));
        obra.disabled = bloquearObra || bloqueoInicial.get(obra);
        centro.disabled = (!oficina && !centro.value && Boolean(obra.value)) || bloqueoInicial.get(centro);

        if (buscarObra) {
            buscarObra.disabled = obra.disabled || bloqueoInicial.get(buscarObra);
            if (buscarObra.disabled) {
                buscarObra.setAttribute('aria-expanded', 'false');
                document.getElementById('obra_busqueda')?.classList.add('hidden');
            }
        }
    }

    function sincronizarDestino() {
        const oficina = entrega.value === 'oficina_directa';
        for (const campo of camposOficina) {
            if (oficina && campo.id !== 'huentitan_origen_compra') {
                campo.value = '';
            }
            campo.disabled = oficina || bloqueoInicial.get(campo);
        }

        if (oficina) obra.value = '';
        sincronizarObraYCentro();
        if (oficina) obra.dispatchEvent(new Event('change', { bubbles: true }));
    }

    obra.addEventListener('change', sincronizarObraYCentro);
    centro.addEventListener('change', sincronizarObraYCentro);
    entrega.addEventListener('change', sincronizarDestino);
    sincronizarDestino();
});
</script>
@endpush
