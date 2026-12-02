@extends('layouts.admin')

@section('title', 'Borrador de factura BF-' . str_pad((string) $borrador->id, 5, '0', STR_PAD_LEFT))

@section('content')
@php
    $estatusLabels = \App\Models\ObraFacturaBorrador::estatusLabels();
    $estatusLabel = $estatusLabels[$borrador->estatus] ?? ucfirst((string) $borrador->estatus);
    $badgeClass = match ($borrador->estatus) {
        \App\Models\ObraFacturaBorrador::ESTATUS_AUTORIZADO => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        \App\Models\ObraFacturaBorrador::ESTATUS_RECHAZADO => 'bg-red-50 text-red-700 border-red-200',
        \App\Models\ObraFacturaBorrador::ESTATUS_FACTURADO => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        \App\Models\ObraFacturaBorrador::ESTATUS_CANCELADO => 'bg-slate-100 text-slate-600 border-slate-200',
        default => 'bg-amber-50 text-amber-700 border-amber-200',
    };
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 mb-6">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900">
                    Borrador de factura BF-{{ str_pad((string) $borrador->id, 5, '0', STR_PAD_LEFT) }}
                </h1>
                <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $badgeClass }}">
                    {{ $estatusLabel }}
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">
                {{ $obra->nombre ?: 'Obra sin nombre' }} @if($obra->clave_obra) · {{ $obra->clave_obra }} @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('obras.edit', ['obra' => $obra->id, 'tab' => 'facturacion']) }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Ver obra
            </a>

            @can('obra_factura_borradores.print.access')
                <a href="{{ route('obras.factura-borradores.print', [$obra, $borrador]) }}"
                   target="_blank"
                   class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white hover:bg-slate-800">
                    Imprimir
                </a>
            @endcan

            @can('obra_factura_borradores.revoke_authorization.access')
                @if($borrador->estatus === \App\Models\ObraFacturaBorrador::ESTATUS_AUTORIZADO && !$borrador->sat_factura_id)
                    <form method="POST"
                          action="{{ route('obras.factura-borradores.revocar-autorizacion', [$obra, $borrador]) }}"
                          onsubmit="return confirm('Revocar la autorizacion de este borrador? Quedara editable nuevamente.');">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-700 hover:bg-amber-100">
                            Revocar autorizacion
                        </button>
                    </form>
                @endif
            @endcan

            @can('obra_factura_borradores.edit.access')
                @if(in_array($borrador->estatus, [\App\Models\ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION, \App\Models\ObraFacturaBorrador::ESTATUS_RECHAZADO], true))
                    <form method="POST"
                          action="{{ route('obras.factura-borradores.destroy', [$obra, $borrador]) }}"
                          onsubmit="return confirm('Eliminar este borrador de factura?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700 hover:bg-red-100">
                            Eliminar borrador
                        </button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900 mb-5">Datos principales</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Cliente</p>
                        <p class="mt-1 font-semibold text-slate-900">
                            {{ $borrador->cliente?->razon_social ?: $borrador->cliente?->nombre_comercial ?: '-' }}
                        </p>
                        <p class="text-sm text-slate-500">{{ $borrador->cliente?->rfc ?: 'RFC no capturado' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Fecha</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ optional($borrador->fecha)->format('d/m/Y') ?: '-' }}</p>
                        <p class="text-sm text-slate-500">Creado {{ optional($borrador->created_at)->format('d/m/Y H:i') }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Solicitado por</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $borrador->creador?->name ?: '-' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Autorizacion</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $borrador->autorizador?->name ?: 'Pendiente' }}</p>
                        <p class="text-sm text-slate-500">{{ optional($borrador->autorizado_at)->format('d/m/Y H:i') ?: '' }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900 mb-5">Datos fiscales</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Regimen fiscal</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $regimenesFiscales[$borrador->regimen_fiscal] ?? ($borrador->regimen_fiscal ?: '-') }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Uso CFDI</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $usosCfdi[$borrador->uso_cfdi] ?? $borrador->uso_cfdi }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Metodo de pago</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $metodosPagoCfdi[$borrador->metodo_pago] ?? $borrador->metodo_pago }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Forma de pago</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $formasPagoCfdi[$borrador->forma_pago] ?? ($borrador->forma_pago ?: '-') }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="flex items-center justify-between px-6 py-5 border-b border-slate-100">
                    <h2 class="text-lg font-semibold text-slate-900">Concepto</h2>
                    <span class="text-sm text-slate-500">1 concepto</span>
                </div>

                @can('obra_factura_borradores.edit.access')
                    @if(in_array($borrador->estatus, [\App\Models\ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION, \App\Models\ObraFacturaBorrador::ESTATUS_RECHAZADO], true))
                        <form method="POST" action="{{ route('obras.factura-borradores.update', [$obra, $borrador]) }}" class="px-6 py-5 border-b border-slate-100 bg-slate-50/70 space-y-3">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="fecha" value="{{ old('fecha', optional($borrador->fecha)->format('Y-m-d')) }}">
                            <input type="hidden" name="forma_pago" value="{{ old('forma_pago', $borrador->forma_pago) }}">
                            <input type="hidden" name="metodo_pago" value="{{ old('metodo_pago', $borrador->metodo_pago) }}">
                            <input type="hidden" name="uso_cfdi" value="{{ old('uso_cfdi', $borrador->uso_cfdi) }}">
                            <input type="hidden" name="sat_concepto_id" value="{{ old('sat_concepto_id', $borrador->sat_concepto_id) }}">
                            <input type="hidden" name="cantidad" value="{{ old('cantidad', $borrador->cantidad) }}">
                            <input type="hidden" name="subtotal" value="{{ old('subtotal', $borrador->subtotal) }}">
                            <input type="hidden" name="tipo_iva" value="{{ old('tipo_iva', $borrador->tipo_iva_resolved) }}">
                            <input type="hidden" name="iva_tasa" value="{{ old('iva_tasa', $borrador->iva_tasa) }}">
                            <input type="hidden" name="retencion_tipo" value="{{ old('retencion_tipo', $borrador->retencion_tipo ?: 'sin_retencion') }}">
                            <input type="hidden" name="retenciones" value="{{ old('retenciones', $borrador->retenciones) }}">
                            <input type="hidden" name="descuentos" value="{{ old('descuentos', $borrador->descuentos) }}">
                            <input type="hidden" name="amortizacion" value="{{ old('amortizacion', $borrador->amortizacion) }}">
                            <input type="hidden" name="amortizacion_leyenda" value="{{ old('amortizacion_leyenda', $borrador->amortizacion_leyenda) }}">
                            <input type="hidden" name="anticipo_uuid" value="{{ old('anticipo_uuid', $borrador->anticipo_uuid) }}">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Concepto modificado</label>
                                <textarea name="concepto_descripcion"
                                          rows="4"
                                          required
                                          maxlength="1000"
                                          class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('concepto_descripcion', $borrador->concepto_descripcion) }}</textarea>
                                <p class="mt-1 text-xs text-slate-500">El concepto SAT se conserva como base; esta descripcion editable se usara para imprimir y facturar.</p>
                                @error('concepto_descripcion')
                                    <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            @php
                                $cc = old('complemento_construccion', $borrador->complemento_construccion ?: []);
                                $usarCc = old('usar_complemento_construccion', $borrador->usar_complemento_construccion);
                            @endphp
                            <div class="rounded-xl border border-slate-200 bg-white p-4">
                                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                                    <input type="checkbox" name="usar_complemento_construccion" value="1" @checked((bool) $usarCc) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                    Agregar complemento Servicios Parciales de Construcción
                                </label>
                                <p class="mt-1 text-xs text-slate-500">Si desmarcas esta opción y guardas, el complemento se quitará del borrador.</p>

                                <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="md:col-span-3">
                                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Número de permiso, licencia o autorización</label>
                                        <input type="text" name="complemento_construccion[num_per_lico_aut]" value="{{ old('complemento_construccion.num_per_lico_aut', data_get($cc, 'num_per_lico_aut')) }}" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Calle</label>
                                        <input type="text" name="complemento_construccion[calle]" value="{{ old('complemento_construccion.calle', data_get($cc, 'calle')) }}" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Código postal</label>
                                        <input type="text" name="complemento_construccion[codigo_postal]" maxlength="5" value="{{ old('complemento_construccion.codigo_postal', data_get($cc, 'codigo_postal')) }}" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">No. exterior</label>
                                        <input type="text" name="complemento_construccion[no_exterior]" value="{{ old('complemento_construccion.no_exterior', data_get($cc, 'no_exterior', '.')) }}" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">No. interior</label>
                                        <input type="text" name="complemento_construccion[no_interior]" value="{{ old('complemento_construccion.no_interior', data_get($cc, 'no_interior', '.')) }}" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Colonia</label>
                                        <input type="text" name="complemento_construccion[colonia]" value="{{ old('complemento_construccion.colonia', data_get($cc, 'colonia', '.')) }}" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Localidad</label>
                                        <input type="text" name="complemento_construccion[localidad]" value="{{ old('complemento_construccion.localidad', data_get($cc, 'localidad')) }}" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Municipio</label>
                                        <input type="text" name="complemento_construccion[municipio]" value="{{ old('complemento_construccion.municipio', data_get($cc, 'municipio')) }}" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Estado</label>
                                        <select name="complemento_construccion[estado]" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            <option value="">Selecciona estado</option>
                                            @foreach(\App\Models\ObraFacturaBorrador::estadosSatMexico() as $estadoKey => $estadoLabel)
                                                <option value="{{ $estadoKey }}" @selected((string) old('complemento_construccion.estado', data_get($cc, 'estado')) === (string) $estadoKey)>{{ $estadoLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Referencia</label>
                                        <input type="text" name="complemento_construccion[referencia]" value="{{ old('complemento_construccion.referencia', data_get($cc, 'referencia', '.')) }}" class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                                    Guardar ajustes
                                </button>
                            </div>
                        </form>
                    @endif
                @endcan
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-6 py-3 text-left">Concepto SAT</th>
                                <th class="px-6 py-3 text-left">Descripcion</th>
                                <th class="px-6 py-3 text-right">Cantidad</th>
                                <th class="px-6 py-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr>
                                <td class="px-6 py-4 align-top">
                                    <div class="font-semibold text-slate-900">{{ $borrador->conceptoSat?->codigo ?: $borrador->conceptoSat?->clave_producto_servicio ?: '-' }}</div>
                                    <div class="text-xs text-slate-500">{{ $borrador->conceptoSat?->descripcion ?: '' }}</div>
                                </td>
                                <td class="px-6 py-4 align-top text-slate-700 whitespace-pre-line">{{ $borrador->concepto_descripcion }}</td>
                                <td class="px-6 py-4 align-top text-right tabular-nums">{{ number_format((float) $borrador->cantidad, 6) }}</td>
                                <td class="px-6 py-4 align-top text-right font-semibold tabular-nums">${{ number_format((float) $borrador->subtotal, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900 mb-5">Resumen</h2>

                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Subtotal</span>
                        <span class="font-semibold tabular-nums">${{ number_format((float) $borrador->subtotal, 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">{{ $borrador->tipo_iva_label }}</span>
                        <span class="font-semibold tabular-nums">${{ number_format((float) $borrador->iva, 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Retenciones{{ $borrador->retencion_tipo && $borrador->retencion_tipo !== 'sin_retencion' ? ' - ' . (\App\Models\ObraFacturaBorrador::retencionTipoLabels()[$borrador->retencion_tipo] ?? $borrador->retencion_tipo) : '' }}</span>
                        <span class="font-semibold text-amber-700 tabular-nums">- ${{ number_format((float) $borrador->retenciones, 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Descuentos</span>
                        <span class="font-semibold text-amber-700 tabular-nums">- ${{ number_format((float) $borrador->descuentos, 2) }}</span>
                    </div>
                    @if((float) $borrador->amortizacion > 0)
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-slate-500">{{ $borrador->amortizacion_leyenda ?: \App\Models\ObraFacturaBorrador::LEYENDA_AMORTIZACION }}</span>
                            <span class="font-semibold text-amber-700 tabular-nums">- ${{ number_format((float) $borrador->amortizacion, 2) }}</span>
                        </div>
                    @endif
                    <div class="border-t border-slate-200 pt-4 flex items-center justify-between gap-4">
                        <span class="text-base font-semibold text-slate-900">Total</span>
                        <span class="text-xl font-bold text-slate-950 tabular-nums">${{ number_format((float) $borrador->total, 2) }}</span>
                    </div>
                </div>
            </div>


            @if($borrador->complemento_construccion_activo)
                @php($cc = $borrador->complemento_construccion ?: [])
                <div class="rounded-2xl border border-blue-100 bg-blue-50/70 p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-slate-900 mb-4">Complemento construcción</h2>
                    <dl class="grid grid-cols-1 gap-3 text-sm">
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Permiso / licencia</dt><dd class="font-semibold text-slate-900">{{ data_get($cc, 'num_per_lico_aut') ?: '-' }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Inmueble</dt><dd class="font-semibold text-slate-900">{{ data_get($cc, 'calle') ?: '-' }}, CP {{ data_get($cc, 'codigo_postal') ?: '-' }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ubicación</dt><dd class="font-semibold text-slate-900">{{ data_get($cc, 'municipio') ?: '-' }}, {{ \App\Models\ObraFacturaBorrador::estadosSatMexico()[data_get($cc, 'estado')] ?? data_get($cc, 'estado', '-') }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Referencia</dt><dd class="font-semibold text-slate-900">{{ data_get($cc, 'referencia') ?: '-' }}</dd></div>
                    </dl>
                </div>
            @endif
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900 mb-5">Flujo del borrador</h2>

                <div class="space-y-5">
                    <div class="flex gap-3">
                        <div class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-sm font-bold text-emerald-700">
                            1
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Solicita</p>
                            <p class="font-semibold text-slate-900">{{ $borrador->creador?->name ?: '-' }}</p>
                            <p class="text-sm text-slate-500">{{ optional($borrador->created_at)->format('d/m/Y H:i') ?: '-' }}</p>
                        </div>
                    </div>

                    <div class="flex gap-3">
                        <div class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $borrador->autorizador ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }} text-sm font-bold">
                            2
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Autoriza</p>
                            <p class="font-semibold text-slate-900">{{ $borrador->autorizador?->name ?: 'Pendiente' }}</p>
                            <p class="text-sm text-slate-500">{{ optional($borrador->autorizado_at)->format('d/m/Y H:i') ?: '-' }}</p>
                        </div>
                    </div>

                    <div class="flex gap-3">
                        <div class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $borrador->sat_factura_id ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }} text-sm font-bold">
                            3
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Factura</p>
                            <p class="font-semibold text-slate-900">
                                @if($borrador->satFactura)
                                    Factura {{ $borrador->satFactura->uuid ?: '#' . $borrador->satFactura->id }}
                                @else
                                    Pendiente
                                @endif
                            </p>
                            <p class="text-sm text-slate-500">
                                @if($borrador->satFactura)
                                    {{ optional($borrador->satFactura->fecha_timbrado)->format('d/m/Y H:i') ?: optional($borrador->satFactura->created_at)->format('d/m/Y H:i') }}
                                @else
                                    Se completara al timbrar desde el borrador.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            @if($borrador->estatus === \App\Models\ObraFacturaBorrador::ESTATUS_RECHAZADO && $borrador->observaciones_revision)
                <div class="rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-700">
                    <p class="font-semibold">Observaciones de rechazo</p>
                    <p class="mt-2 whitespace-pre-line">{{ $borrador->observaciones_revision }}</p>
                </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900 mb-4">Siguiente accion</h2>

                @if($borrador->estatus === \App\Models\ObraFacturaBorrador::ESTATUS_PENDIENTE_REVISION)
                    <div class="space-y-3">
                        @can('obra_factura_borradores.authorize.access')
                            <form method="POST" action="{{ route('obras.factura-borradores.autorizar', [$obra, $borrador]) }}">
                                @csrf
                                <button type="submit"
                                        class="w-full inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                                    Autorizar borrador
                                </button>
                            </form>
                        @endcan

                        @can('obra_factura_borradores.reject.access')
                            <form method="POST" action="{{ route('obras.factura-borradores.rechazar', [$obra, $borrador]) }}" class="space-y-3">
                                @csrf
                                <label class="block text-sm font-medium text-slate-700">Observaciones de rechazo</label>
                                <textarea name="observaciones_revision"
                                          rows="3"
                                          class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                          placeholder="Motivo u observaciones para el solicitante"></textarea>
                                <button type="submit"
                                        class="w-full inline-flex items-center justify-center rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700 hover:bg-red-100">
                                    Rechazar borrador
                                </button>
                            </form>
                        @endcan

                        @cannot('obra_factura_borradores.authorize.access')
                            @cannot('obra_factura_borradores.reject.access')
                                <p class="text-sm text-slate-500">Este borrador esta pendiente de revision administrativa.</p>
                            @endcannot
                        @endcannot
                    </div>
                @elseif($borrador->estatus === \App\Models\ObraFacturaBorrador::ESTATUS_AUTORIZADO)
                    @can('obra_factura_borradores.invoice.access')
                        <p class="text-sm text-slate-500 mb-4">
                            El borrador esta autorizado y listo para facturarse.
                        </p>
                        <a href="{{ route('sat.facturacion.create', ['borrador_id' => $borrador->id]) }}"
                           class="w-full inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                            Facturar
                        </a>
                    @else
                        <p class="text-sm text-slate-500">El borrador ya fue autorizado y esta listo para facturacion.</p>
                    @endcan
                @elseif($borrador->estatus === \App\Models\ObraFacturaBorrador::ESTATUS_RECHAZADO)
                    <p class="text-sm text-slate-500">El borrador fue rechazado. Editalo para enviarlo nuevamente a revision.</p>
                @else
                    <p class="text-sm text-slate-500">No hay acciones pendientes para este borrador.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
