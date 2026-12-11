@extends('layouts.admin')

@section('title', 'Detalle complemento de pago')

@section('content')
<div x-data="detalleComplementoPago()" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    @php
        $serieComplemento = data_get($pago->facturapi_response, 'series');
        $folioComplemento = data_get($pago->facturapi_response, 'folio_number');
        $serieFolioComplemento = trim(($serieComplemento ? $serieComplemento . '-' : '') . ($folioComplemento ?? ''));
        $estadoSolicitud = data_get($pago->facturapi_response, 'cancellation_status');
        $tipoAcuseCancelacion = $pago->tipoAcuseCancelacion();
        $reintentarCancelacion = $pago->estado === 'timbrado' && in_array($estadoSolicitud, ['rejected', 'expired'], true);
    @endphp
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Complemento de pago</h1>
            <p class="text-sm text-slate-500 mt-1">
                Folio: <span class="font-semibold text-slate-700">{{ $serieFolioComplemento !== '' ? $serieFolioComplemento : '-' }}</span>
                <span class="mx-2 text-slate-300">|</span>
                UUID: <span class="font-mono">{{ $pago->uuid ?: 'Sin UUID' }}</span>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('sat.complementos-pago.index') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Complementos
            </a>
            @if($pago->factura)
                <a href="{{ route('sat.facturacion.show', $pago->factura) }}"
                   class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Ver factura
                </a>
            @endif
            @if($pago->facturapi_invoice_id && in_array($pago->estado, ['cancelacion_pendiente', 'cancelado'], true))
                <form method="POST" action="{{ route('sat.facturacion.pagos.sincronizar-cancelacion', $pago) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800 hover:bg-amber-100">
                        Actualizar estatus SAT
                    </button>
                </form>
            @endif
            @if($pago->facturapi_invoice_id && $pago->estado === 'timbrado')
                <form method="POST"
                      action="{{ route('sat.facturacion.pagos.cancelar', $pago) }}"
                      onsubmit="return confirm('¿Enviar una solicitud de cancelación para este complemento de pago?');">
                    @csrf
                    <input type="hidden" name="motivo_cancelacion" value="02">
                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-xl bg-red-600 px-4 py-3 text-sm font-semibold text-white hover:bg-red-700">
                        {{ $reintentarCancelacion ? 'Volver a solicitar cancelación' : 'Cancelar complemento completo' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if(session('success'))<div class="mb-4 rounded-xl bg-emerald-50 text-emerald-900 p-4" role="status">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="mb-4 rounded-xl bg-amber-50 text-amber-900 p-4" role="status">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="mb-4 rounded-xl bg-red-50 text-red-900 p-4" role="alert">{{ session('error') }}</div>@endif
    @if($pago->error_message)<div class="mb-4 rounded-xl bg-amber-50 text-amber-900 p-4" role="alert">{{ $pago->error_message }}</div>@endif
    @if($pago->solicitud_id && in_array($pago->estado, ['en_proceso', 'pendiente_confirmacion'], true))
        <form method="POST" action="{{ route('sat.complementos-pago.reintentar', $pago) }}" class="mb-5">@csrf<button type="submit" class="rounded-xl bg-[#0B265A] text-white px-4 py-3">Consultar / reintentar el mismo complemento</button><p class="mt-2 text-sm text-slate-600">Se conserva el reparto y la solicitud original; no se generará otro recibo por reintentar.</p></form>
    @endif
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <p class="text-sm text-slate-500">Monto pagado</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">${{ number_format($pago->monto, 2) }}</p>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <p class="text-sm text-slate-500">Saldo anterior</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">${{ number_format($pago->saldo_anterior, 2) }}</p>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <p class="text-sm text-slate-500">Saldo insoluto</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">${{ number_format($pago->saldo_insoluto, 2) }}</p>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <p class="text-sm text-slate-500">Estado</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $pago->estado === 'cancelacion_pendiente' ? 'Cancelación en curso' : ucfirst($pago->estado) }}</p>
            @if($reintentarCancelacion)
                <p class="mt-1 text-sm font-medium text-amber-800">{{ $estadoSolicitud === 'rejected' ? 'Solicitud rechazada' : 'Solicitud vencida' }}</p>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <h2 class="px-5 py-4 bg-[#0B265A] text-white font-semibold">Facturas relacionadas ({{ $pago->documentos->count() }})</h2>
                <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50"><tr><th class="p-4 text-left">Factura / obra</th><th class="p-4 text-right">Parcialidad</th><th class="p-4 text-right">Saldo anterior</th><th class="p-4 text-right">Aplicado</th><th class="p-4 text-right">Saldo restante</th></tr></thead><tbody class="divide-y">
                @foreach($pago->documentos as $documento)
                    <tr><td class="p-4"><a class="font-semibold text-blue-800" href="{{ route('sat.facturacion.show', $documento->factura) }}">{{ trim(($documento->factura->serie ? $documento->factura->serie.'-' : '').$documento->factura->folio) ?: 'Factura #'.$documento->sat_factura_id }}</a><div class="text-xs font-mono text-slate-500 break-all">{{ $documento->factura->uuid }}</div><div class="text-xs text-slate-500">{{ $documento->factura->obra?->nombre ?: 'Sin obra' }}</div></td><td class="p-4 text-right">{{ $documento->numero_parcialidad }}</td><td class="p-4 text-right">{{ number_format($documento->saldo_anterior, 2) }}</td><td class="p-4 text-right font-semibold text-emerald-700">{{ number_format($documento->importe_aplicado, 2) }}</td><td class="p-4 text-right">{{ number_format($documento->saldo_insoluto, 2) }}</td></tr>
                @endforeach
                </tbody></table></div><p class="p-4 text-xs text-slate-500">Importes en {{ $pago->moneda }}. El XML y PDF corresponden a un solo complemento con todas estas facturas. Cancelarlo afecta al comprobante completo.</p>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900">Pagos internos ligados</h2>
                    <span class="text-xs text-slate-500">{{ $pago->pagosInternosObra->count() }} registro(s)</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200">
                            <tr class="text-slate-500 uppercase text-xs tracking-wide">
                                <th class="px-5 py-4 text-left">Fecha</th>
                                <th class="px-5 py-4 text-left">Obra</th>
                                <th class="px-5 py-4 text-left">Referencia</th>
                                <th class="px-5 py-4 text-right">Monto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($pago->pagosInternosObra as $pagoInterno)
                                <tr>
                                    <td class="px-5 py-4">{{ $pagoInterno->fecha_pago?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-5 py-4">
                                        @if($pagoInterno->obra)
                                            <a href="{{ route('obras.edit', $pagoInterno->obra) }}"
                                               class="font-semibold text-indigo-700 hover:text-indigo-900 hover:underline">
                                                {{ $pagoInterno->obra->nombre ?? 'Obra #' . $pagoInterno->obra->id }}
                                            </a>
                                        @else
                                            <span class="text-slate-400">Sin obra</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <div>{{ $pagoInterno->referencia ?: '-' }}</div>
                                        <div class="text-xs text-slate-500">{{ $pagoInterno->metodoPago?->nombre ?: '' }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-right font-semibold">${{ number_format($pagoInterno->monto, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-slate-500">
                                        Este complemento no tiene pagos internos ligados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <h2 class="text-lg font-semibold text-slate-900 mb-4">Datos del complemento</h2>
                <div class="space-y-3 text-sm">
                    <div>
                        <div class="text-xs font-semibold text-slate-500 uppercase">Folio complemento</div>
                        <div class="font-semibold text-slate-900">{{ $serieFolioComplemento !== '' ? $serieFolioComplemento : '-' }}</div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500 uppercase">Fecha pago</div>
                        <div class="font-semibold text-slate-900">{{ $pago->fecha_pago?->format('d/m/Y H:i') ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500 uppercase">Forma de pago</div>
                        <div>{{ config('sat_catalogs.formas_pago.' . $pago->forma_pago) ?? $pago->forma_pago }}</div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500 uppercase">Parcialidad</div>
                        <div>{{ $pago->documentos->count() > 1 ? 'Por factura (ver desglose)' : ($pago->numero_parcialidad ?: '-') }}</div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500 uppercase">Facturapi ID</div>
                        <div class="font-mono text-xs break-all">{{ $pago->facturapi_invoice_id ?: '-' }}</div>
                    </div>
                    @if($pago->estado === 'cancelado')
                        <div>
                            <div class="text-xs font-semibold text-slate-500 uppercase">Cancelado</div>
                            <div>{{ $pago->fecha_cancelacion?->format('d/m/Y H:i') ?: '-' }}</div>
                            <div class="text-xs text-slate-500">Motivo {{ $pago->motivo_cancelacion ?: '-' }}</div>
                        </div>
                    @endif
                </div>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <h2 class="text-lg font-semibold text-slate-900 mb-4">Archivos</h2>
                <div class="space-y-2">
                    @if($pago->xml_path)
                        <a href="{{ route('sat.facturacion.pagos.xml', $pago) }}"
                           class="group relative flex items-center justify-center gap-3 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm font-bold text-blue-700 transition hover:border-blue-200 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                            </svg>
                            <span>Descargar XML</span>
                        </a>
                    @endif
                    @if($pago->pdf_path)
                        @include('sat.facturacion._ver_pdf', ['urlPdf' => route('sat.facturacion.pagos.pdf', $pago)])
                        <a href="{{ route('sat.facturacion.pagos.pdf', ['pago' => $pago, 'download' => 1]) }}"
                           download
                           class="group relative flex items-center justify-center gap-3 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm font-bold text-red-700 transition hover:border-red-200 hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500/20">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 9h1.5m1.5 0H13m-4 4h1.5m1.5 0H13m-4 4h1.5m1.5 0H13" />
                            </svg>
                            <span>Descargar PDF</span>
                        </a>
                    @endif
                    @if($pago->xml_path || $pago->pdf_path)
                        <button type="button"
                                @click="envioOpen = true"
                                class="group relative w-full flex items-center justify-center gap-3 rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm font-bold text-indigo-700 transition hover:border-indigo-200 hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span>Enviar por correo</span>
                        </button>
                    @endif
                    @if($tipoAcuseCancelacion && Route::has('sat.facturacion.pagos.acuse'))
                        <a href="{{ route('sat.facturacion.pagos.acuse', [$pago, 'pdf']) }}"
                           class="group relative flex items-center justify-center gap-3 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm font-bold text-red-700 transition hover:border-red-200 hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500/20">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M9 8h3m-5 13h10a2 2 0 002-2V7.414a1 1 0 00-.293-.707l-3.414-3.414A1 1 0 0014.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            <span>{{ $tipoAcuseCancelacion === 'solicitud' ? 'Acuse de solicitud PDF' : 'Acuse PDF' }}</span>
                        </a>
                        <a href="{{ route('sat.facturacion.pagos.acuse', [$pago, 'xml']) }}"
                           class="group relative flex items-center justify-center gap-3 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm font-bold text-blue-700 transition hover:border-blue-200 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                            </svg>
                            <span>{{ $tipoAcuseCancelacion === 'solicitud' ? 'Acuse de solicitud XML' : 'Acuse XML' }}</span>
                        </a>
                    @endif
                    @if(!$pago->xml_path && !$pago->pdf_path)
                        <p class="text-sm text-slate-500">No hay archivos guardados.</p>
                    @endif
                </div>
            </section>
        </aside>
    </div>

    @if(!empty($pago->facturapi_response))
        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mt-6">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-lg font-semibold text-slate-900">Respuesta Facturapi</h2>
            </div>
            <pre class="p-5 text-xs overflow-x-auto bg-slate-950 text-slate-100">{{ json_encode($pago->facturapi_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </section>
    @endif

    <div x-show="envioOpen"
         x-cloak
         x-transition.opacity
         class="fixed inset-0 z-[150] flex items-center justify-center bg-slate-900/40 backdrop-blur-sm">
        <div @click.away="envioOpen = false"
             class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Enviar complemento de pago</h2>
                    <p class="text-sm text-slate-500">XML y PDF del complemento se enviaran adjuntos.</p>
                </div>
                <button type="button" @click="envioOpen = false" class="text-slate-400 hover:text-slate-600 text-2xl">&times;</button>
            </div>

            <form method="POST"
                  action="{{ route('sat.facturacion.pagos.enviar', $pago) }}"
                  @submit="loading = true; envioOpen = false"
                  class="p-6 space-y-5">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Correo destino</label>
                    <input type="email"
                           name="email_destino"
                           x-model="envioEmail"
                           required
                           class="w-full rounded-xl border-slate-200 focus:border-indigo-300 focus:ring-indigo-200">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Correo adicional</label>
                    <input type="email"
                           name="email_adicional"
                           x-model="envioEmailAdicional"
                           class="w-full rounded-xl border-slate-200 focus:border-indigo-300 focus:ring-indigo-200"
                           placeholder="Opcional">
                </div>

                <div class="rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
                    Se enviara a <strong x-text="envioEmail || 'sin correo'"></strong><template x-if="envioEmailAdicional"><span> y <strong x-text="envioEmailAdicional"></strong></span></template>.
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button"
                            @click="envioOpen = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Cerrar
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 shadow-md">
                        Enviar complemento
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="loading" x-cloak x-transition.opacity
         class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-2xl p-8 shadow-2xl flex flex-col items-center">
            <svg class="animate-spin h-10 w-10 text-indigo-600 mb-4" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            <p class="text-slate-900 font-bold">Procesando solicitud...</p>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
    function detalleComplementoPago() {
        return {
            envioOpen: false,
            envioEmail: @json(old('email_destino', $pago->factura?->email_destino ?? $pago->factura?->cliente?->email ?? '')),
            envioEmailAdicional: @json(old('email_adicional', '')),
            loading: false,
        }
    }
</script>
@endpush
