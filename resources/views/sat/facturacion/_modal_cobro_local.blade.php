<dialog id="modal-cobro-local" aria-labelledby="titulo-cobro-local"
        class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 shadow-xl">
    <form method="POST" enctype="multipart/form-data" class="space-y-4 p-5">
        @csrf
        <input type="hidden" name="factura_cobro_id" value="{{ old('factura_cobro_id') }}">
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key') }}">
        <div>
            <h2 id="titulo-cobro-local" class="text-lg font-semibold text-[#0B265A]">Registrar cobro local</h2>
            <p class="text-sm text-slate-600"><span data-cobro-folio></span> · Pendiente <span data-cobro-saldo></span></p>
        </div>
        @if (old('factura_cobro_id') && $errors->any())
            <ul data-errores-cobro role="alert" class="list-disc rounded-lg bg-red-50 py-2 pl-7 pr-3 text-sm text-red-800">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="block text-sm font-medium">Fecha de cobro
                <input type="date" name="fecha_pago" required max="{{ today('America/Mexico_City')->toDateString() }}"
                       value="{{ old('fecha_pago', today('America/Mexico_City')->toDateString()) }}"
                       class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="block text-sm font-medium">Importe
                <input type="number" name="monto" step="0.01" min="0.01" required value="{{ old('monto') }}"
                       class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="block text-sm font-medium">Cuenta bancaria
                <select name="cuenta_banco_empresa_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Sin cuenta</option>
                    @foreach ($cuentasCobro as $cuenta)
                        <option value="{{ $cuenta->id }}" @selected(old('cuenta_banco_empresa_id') == $cuenta->id)>{{ $cuenta->banco }} · {{ $cuenta->nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium">Método de cobro
                <select name="metodo_pago_empresa_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Sin método</option>
                    @foreach ($metodosCobro as $metodo)
                        <option value="{{ $metodo->id }}" @selected(old('metodo_pago_empresa_id') == $metodo->id)>{{ $metodo->nombre }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <label class="block text-sm font-medium">Referencia
            <input type="text" name="referencia" maxlength="120" value="{{ old('referencia') }}"
                   class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
        </label>
        <label class="block text-sm font-medium">Comprobante
            <input type="file" name="comprobante" accept=".pdf,.jpg,.jpeg,.png,.webp" class="mt-1 block w-full text-sm">
        </label>
        <div class="flex justify-end gap-2">
            <button type="button" data-cerrar-cobro class="rounded-xl border border-slate-200 px-4 py-2 text-sm">Cerrar</button>
            <button type="submit" class="rounded-xl bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white">Guardar cobro</button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('modal-cobro-local');
        const form = modal.querySelector('form');
        const factura = form.elements.factura_cobro_id;
        const fecha = form.elements.fecha_pago;
        const importe = form.elements.monto;
        const clave = form.elements.idempotency_key;
        const botones = Array.from(document.querySelectorAll('[data-abrir-cobro]'));

        function abrir(boton, restaurar = false) {
            const datos = boton.dataset;
            const errores = modal.querySelector('[data-errores-cobro]');
            if (errores) errores.hidden = !restaurar;
            if (!restaurar) {
                form.reset();
                fecha.value = fecha.max;
                importe.value = datos.saldo;
                clave.value = datos.clave;
                form.elements.referencia.value = '';
                form.elements.cuenta_banco_empresa_id.value = '';
                form.elements.metodo_pago_empresa_id.value = '';
            }
            form.action = datos.accion;
            factura.value = datos.factura;
            importe.max = datos.saldo;
            modal.querySelector('[data-cobro-folio]').textContent = datos.folio;
            modal.querySelector('[data-cobro-saldo]').textContent = datos.importe;
            modal.showModal();
        }

        botones.forEach(boton => boton.addEventListener('click', () => abrir(boton)));
        modal.querySelector('[data-cerrar-cobro]').addEventListener('click', () => modal.close());
        const anterior = botones.find(boton => boton.dataset.factura === factura.value);
        if (anterior) abrir(anterior, true);
    });
</script>
@endpush
