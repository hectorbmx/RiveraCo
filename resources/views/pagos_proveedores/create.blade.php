@extends('layouts.admin')

@section('title', 'Programar pago a proveedor')

@section('content')
@php
    $facturasOrdenInicial = collect($facturasPorOrden->get($ordenSeleccionada, []));
    $facturaInicial = $facturasOrdenInicial->firstWhere('id', $facturaSeleccionada)
        ?? ($facturasOrdenInicial->count() === 1 ? $facturasOrdenInicial->first() : null);
    $fechaSugeridaInicial = $facturaInicial['sugerida'] ?? now()->toDateString();
    $saldoInicial = isset($facturaInicial['saldo']) ? number_format((float) $facturaInicial['saldo'], 2, '.', '') : '';
@endphp
<div class="max-w-4xl mx-auto p-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-[#0B265A]">Programar pago a proveedor</h1>
            <p class="text-sm text-slate-500">Selecciona una orden autorizada y la factura con saldo disponible por programar.</p>
        </div>
        <a href="{{ route('pagos-proveedores.index') }}" class="text-sm text-slate-600 hover:underline">Volver</a>
    </div>

    @if(session('error'))
        <div class="mb-4 rounded-lg bg-red-100 p-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    @if($ordenes->isEmpty())
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
            No hay órdenes autorizadas con facturas disponibles para programar pago.
        </div>
    @endif

    <form method="POST" action="{{ route('pagos-proveedores.store') }}" class="bg-white rounded-2xl shadow p-6 space-y-5">
        @csrf

        <div>
            <label for="orden_compra_id" class="block text-sm font-medium text-slate-700 mb-1">Orden de compra</label>
            <input type="search"
                   id="orden_compra_search"
                   class="mb-2 w-full rounded-xl border-slate-300 text-sm"
                   placeholder="Buscar por folio, proveedor, destino o monto...">
            <select name="orden_compra_id" id="orden_compra_id" class="w-full rounded-xl border-slate-300" required>
                <option value="">Selecciona orden</option>
                @foreach($ordenes as $oc)
                    @php
                        $destino = $oc->obra?->nombre
                            ?? ($oc->centroCosto ? (($oc->centroCosto->codigo ? $oc->centroCosto->codigo.' - ' : '').$oc->centroCosto->nombre) : 'Compra general');
                    @endphp
                    <option value="{{ $oc->id }}"
                            @selected((int) $ordenSeleccionada === (int) $oc->id)>
                        {{ $oc->folio }} | {{ $oc->proveedor->nombre ?? '-' }} | {{ $destino }} | ${{ number_format($oc->total, 2) }} {{ $oc->moneda ?? 'MXN' }}
                    </option>
                @endforeach
            </select>
            @error('orden_compra_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="sat_cfdi_id" class="block text-sm font-medium text-slate-700 mb-1">Factura (CFDI)</label>
            <select name="sat_cfdi_id" id="sat_cfdi_id" class="w-full rounded-xl border-slate-300" required>
                <option value="">Selecciona factura</option>
                @foreach($facturasOrdenInicial as $factura)
                    <option value="{{ $factura['id'] }}"
                            @selected((int) ($facturaInicial['id'] ?? 0) === (int) $factura['id'])>
                        {{ $factura['folio'] }} | Emisión: {{ $factura['emision'] }} | Saldo: ${{ number_format((float) $factura['saldo'], 2) }} {{ $factura['moneda'] }}
                    </option>
                @endforeach
            </select>
            @error('sat_cfdi_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="fecha_programada" class="block text-sm font-medium text-slate-700 mb-1">Fecha probable de pago</label>
                <input type="date" name="fecha_programada" id="fecha_programada"
                       data-has-old-value="{{ old('fecha_programada') ? '1' : '0' }}"
                       value="{{ old('fecha_programada', $fechaSugeridaInicial) }}"
                       class="w-full rounded-xl border-slate-300" required>
                <p id="fecha_sugerida_hint" class="mt-1 text-xs text-slate-500">
                    @if($facturaInicial)
                        Sugerido: {{ $facturaInicial['sugerida_texto'] }} ({{ $facturaInicial['dias'] }} dia{{ $facturaInicial['dias'] === 1 ? '' : 's' }} de credito desde la fecha de la factura).
                    @else
                        Selecciona una factura para calcular la fecha sugerida con los dias de credito del proveedor.
                    @endif
                </p>
                @error('fecha_programada')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Cuenta bancaria</label>
                <select name="cuenta_banco_empresa_id" class="w-full rounded-xl border-slate-300">
                    <option value="">Selecciona cuenta</option>
                    @foreach($cuentasBanco as $cuenta)
                        <option value="{{ $cuenta->id }}" @selected(old('cuenta_banco_empresa_id') == $cuenta->id)>
                            {{ $cuenta->banco }} | {{ $cuenta->nombre }} | {{ $cuenta->numero_cuenta ?? $cuenta->clabe }}
                        </option>
                    @endforeach
                </select>
                @error('cuenta_banco_empresa_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Metodo de pago</label>
                <select name="metodo_pago" class="w-full rounded-xl border-slate-300">
                    <option value="">Selecciona metodo</option>
                    <option value="transferencia" @selected(old('metodo_pago') === 'transferencia')>Transferencia</option>
                    <option value="cheque" @selected(old('metodo_pago') === 'cheque')>Cheque</option>
                    <option value="efectivo" @selected(old('metodo_pago') === 'efectivo')>Efectivo</option>
                </select>
                @error('metodo_pago')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="monto" class="block text-sm font-medium text-slate-700 mb-1">Monto</label>
                <input type="number" step="0.01" min="0.01"
                       @if($saldoInicial !== '') max="{{ $saldoInicial }}" @endif
                       name="monto" id="monto"
                       data-has-old-value="{{ old('monto') !== null ? '1' : '0' }}"
                       value="{{ old('monto', $saldoInicial) }}"
                       class="w-full rounded-xl border-slate-300" required>
                <p id="monto_saldo_hint" class="mt-1 text-xs text-slate-500">
                    @if($facturaInicial)
                        Saldo disponible: ${{ number_format((float) $facturaInicial['saldo'], 2) }} {{ $facturaInicial['moneda'] }}
                    @else
                        Selecciona una factura para ver el saldo disponible.
                    @endif
                </p>
                @error('monto')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Referencia</label>
            <input name="referencia" value="{{ old('referencia') }}" class="w-full rounded-xl border-slate-300">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Observaciones</label>
            <textarea name="observaciones" rows="3" class="w-full rounded-xl border-slate-300">{{ old('observaciones') }}</textarea>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('pagos-proveedores.index') }}" class="rounded-xl border px-4 py-2 text-slate-700">Cancelar</a>
            <button class="rounded-xl bg-[#0B265A] px-5 py-2 font-semibold text-white">Programar pago</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const select = document.getElementById('orden_compra_id');
    const facturaSelect = document.getElementById('sat_cfdi_id');
    const search = document.getElementById('orden_compra_search');
    const monto = document.getElementById('monto');
    const montoHint = document.getElementById('monto_saldo_hint');
    const fechaProgramada = document.getElementById('fecha_programada');
    const fechaHint = document.getElementById('fecha_sugerida_hint');
    const originalOptions = Array.from(select?.options || []);
    const facturasPorOrden = @json($facturasPorOrden);
    let initialFacturaId = @json((int) ($facturaInicial['id'] ?? $facturaSeleccionada));

    function formatCurrency(value) {
        return Number(value).toLocaleString('es-MX', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function getFacturasOrden(ordenId) {
        return Array.isArray(facturasPorOrden[ordenId]) ? facturasPorOrden[ordenId] : [];
    }

    function syncFacturaSeleccionada() {
        const facturas = getFacturasOrden(select.value);
        const factura = facturas.find((item) => String(item.id) === String(facturaSelect.value));

        if (!factura) {
            if (monto) {
                if (monto.dataset.hasOldValue !== '1') {
                    monto.value = '';
                }
                monto.dataset.hasOldValue = '0';
                monto.removeAttribute('max');
            }
            if (montoHint) {
                montoHint.textContent = 'Selecciona una factura para ver el saldo disponible.';
            }
            if (fechaProgramada) {
                fechaProgramada.dataset.hasOldValue = '0';
            }
            if (fechaHint) {
                fechaHint.textContent = 'Selecciona una factura para calcular la fecha sugerida con los dias de credito del proveedor.';
            }
            return;
        }

        if (monto) {
            const saldo = Number(factura.saldo || 0).toFixed(2);
            monto.max = saldo;
            if (monto.dataset.hasOldValue !== '1') {
                monto.value = saldo;
            }
            monto.dataset.hasOldValue = '0';
        }
        if (montoHint) {
            montoHint.textContent = `Saldo disponible: $${formatCurrency(factura.saldo)} ${factura.moneda}`;
        }

        if (fechaProgramada) {
            if (fechaProgramada.dataset.hasOldValue !== '1' && factura.sugerida) {
                fechaProgramada.value = factura.sugerida;
            }
            fechaProgramada.dataset.hasOldValue = '0';
        }
        if (fechaHint) {
            const dias = Number(factura.dias || 0);
            fechaHint.textContent = `Sugerido: ${factura.sugerida_texto} (${dias} dia${dias === 1 ? '' : 's'} de credito desde la fecha de la factura).`;
        }
    }

    function syncOrdenSeleccionada() {
        const facturas = getFacturasOrden(select.value);
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = facturas.length > 0 ? 'Selecciona factura' : 'Sin facturas disponibles';

        facturaSelect.innerHTML = '';
        facturaSelect.appendChild(placeholder);

        facturas.forEach((factura) => {
            const option = document.createElement('option');
            option.value = String(factura.id);
            option.textContent = `${factura.folio} | Emisión: ${factura.emision} | Saldo: $${formatCurrency(factura.saldo)} ${factura.moneda}`;
            facturaSelect.appendChild(option);
        });

        facturaSelect.disabled = !select.value || facturas.length === 0;

        if (initialFacturaId && facturas.some((item) => Number(item.id) === Number(initialFacturaId))) {
            facturaSelect.value = String(initialFacturaId);
        } else if (facturas.length === 1) {
            facturaSelect.value = String(facturas[0].id);
        } else {
            facturaSelect.value = '';
        }
        initialFacturaId = 0;

        syncFacturaSeleccionada();
    }

    select?.addEventListener('change', syncOrdenSeleccionada);
    facturaSelect?.addEventListener('change', syncFacturaSeleccionada);

    search?.addEventListener('input', () => {
        const term = search.value.trim().toLowerCase();
        const currentValue = select.value;

        select.innerHTML = '';
        originalOptions.forEach((option) => {
            const isPlaceholder = option.value === '';
            const matches = isPlaceholder || option.textContent.toLowerCase().includes(term);

            if (matches) {
                select.appendChild(option);
            }
        });

        if (currentValue && Array.from(select.options).some((option) => option.value === currentValue)) {
            select.value = currentValue;
        } else {
            select.value = '';
            syncOrdenSeleccionada();
        }
    });

    syncOrdenSeleccionada();
});
</script>
@endsection
