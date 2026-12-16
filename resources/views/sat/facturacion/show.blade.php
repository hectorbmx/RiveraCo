@extends('layouts.admin')

@section('title', 'Detalle factura')

@section('content')
@php
    $totalPagado = $factura->pagos()
        ->whereIn('estado', ['timbrado', 'cancelacion_pendiente'])
        ->sum('sat_factura_pago_documentos.importe_aplicado');

    $saldoPendiente = $factura->saldo_pendiente;

    // Total de notas de crédito timbradas relacionadas.
    // Pásalo desde el controlador como $totalNotasCredito (ver nota abajo).
    $totalNotasCredito = (float) ($totalNotasCredito ?? 0);
    $saldoNeto = (float) ($factura->total ?? 0) - $totalNotasCredito;

    $esPPD = $factura->metodo_pago === 'PPD';
    $mostrarNC = $totalNotasCredito > 0;
    $mostrarSaldo = $esPPD && $factura->estado !== 'cancelada';
    $estadoSolicitud = data_get($factura->facturapi_response, 'cancellation_status');
    $tipoAcuseCancelacion = $factura->tipoAcuseCancelacion();
    $reintentarCancelacion = $factura->estado === 'timbrada' && in_array($estadoSolicitud, ['rejected', 'expired'], true);
    $accionCancelacion = $reintentarCancelacion ? 'Volver a solicitar cancelación' : 'Cancelar CFDI';

    $kpis = 3 + ($mostrarNC ? 1 : 0) + ($mostrarSaldo ? 1 : 0);
    $gridKpis = match ($kpis) {
        5 => 'lg:grid-cols-5',
        4 => 'lg:grid-cols-4',
        default => 'lg:grid-cols-3',
    };
@endphp

<div x-data="detalleFactura()" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    {{-- TOASTS --}}
    <div class="fixed top-5 right-5 z-[100] flex flex-col gap-3 w-80">
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
                 class="flex items-center p-4 rounded-2xl bg-emerald-50 border border-emerald-200 shadow-lg text-emerald-700">
                <div class="flex-shrink-0 mr-3">
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                </div>
                <div class="text-sm font-medium">{{ session('success') }}</div>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 7000)"
                 class="flex items-center p-4 rounded-2xl bg-red-50 border border-red-200 shadow-lg text-red-700">
                <div class="flex-shrink-0 mr-3">
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                </div>
                <div class="text-sm font-medium">{{ session('error') ?? ($errors->first('sustitucion_uuid') ?: $errors->first('motivo_cancelacion') ?: 'Ocurrió un error en la solicitud.') }}</div>
            </div>
        @endif
    </div>

    {{-- HEADER + BARRA DE ACCIONES --}}
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900">
                    Factura {{ $factura->serie }}-{{ $factura->folio }}
                </h1>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ $factura->estado == 'timbrada' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                    {{ $factura->estado === 'cancelacion_solicitada' ? 'Cancelación en curso' : ucfirst($factura->estado) }}
                </span>
                @if($reintentarCancelacion)
                    <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-900">
                        {{ $estadoSolicitud === 'rejected' ? 'Solicitud rechazada' : 'Solicitud vencida' }}
                    </span>
                @endif
            </div>
            <p class="text-sm text-slate-500 mt-1">
                UUID: {{ $factura->uuid ?? 'Sin UUID' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2" aria-label="Acciones de factura" role="group">
            @if($factura->xml_path)
                <a href="{{ route('sat.facturacion.xml', $factura) }}"
                   aria-label="Descargar XML" title="Descargar XML"
                   class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white transition hover:border-blue-200 hover:bg-blue-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                    </svg>
                </a>
            @endif

            @if($factura->pdf_path)
                @include('sat.facturacion._ver_pdf', ['urlPdf' => route('sat.facturacion.pdf', ['factura' => $factura, 'preview' => 1]), 'compacto' => true])

                <a href="{{ route('sat.facturacion.pdf', $factura) }}"
                   download aria-label="Descargar PDF" title="Descargar PDF"
                   class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white transition hover:border-red-200 hover:bg-red-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </a>
            @endif

            {{-- ENVIAR (dropdown) --}}
            @php($accionEnvio = ($factura->email_enviado_at || $factura->whatsapp_enviado_at) ? 'Reenviar factura' : 'Enviar factura')
            <div class="relative">
                <button type="button"
                        @click="enviarMenu = !enviarMenu"
                        x-bind:aria-expanded="enviarMenu" aria-label="{{ $accionEnvio }}" title="{{ $accionEnvio }}"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-indigo-200 bg-white text-indigo-700 transition hover:border-indigo-300 hover:bg-indigo-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10l19-9-9 19-2-9-8-2z" />
                    </svg>
                </button>

                <div x-show="enviarMenu" x-cloak x-transition
                     @click.outside="enviarMenu = false"
                     class="absolute right-0 z-50 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
                    <button type="button"
                            @click="enviarMenu = false; abrirEnvio(@js(route('sat.facturacion.enviar', $factura)), 'Enviar factura', 'XML y PDF se enviaran adjuntos.', 'Enviar factura')"
                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-indigo-700 hover:bg-indigo-50">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        {{ $factura->email_enviado_at ? 'Reenviar por correo' : 'Enviar por correo' }}
                    </button>
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
                       @click="enviarMenu = false"
                       class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-emerald-700 hover:bg-emerald-50">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
                            <path d="M12.004 2c-5.522 0-10 4.477-10 10 0 1.766.464 3.484 1.343 5.006L2 22l5.13-1.345A9.955 9.955 0 0012.004 22c5.523 0 10-4.477 10-10s-4.477-10-10-10zm0 18.176a8.152 8.152 0 01-4.155-1.14l-.298-.177-3.045.799.813-2.97-.194-.306a8.156 8.156 0 01-1.253-4.382c0-4.507 3.667-8.176 8.177-8.176 4.51 0 8.177 3.669 8.177 8.176 0 4.508-3.667 8.176-8.177 8.176z"/>
                        </svg>
                        {{ $factura->whatsapp_enviado_at ? 'Reenviar por WhatsApp' : 'Enviar por WhatsApp' }}
                    </a>
                </div>
            </div>

            @if($esPPD && $factura->estado !== 'cancelada' && $saldoPendiente > 0)
                <button type="button"
                        @click="pagoOpen = true"
                        aria-label="Registrar pago" title="Registrar pago"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                </button>
            @endif

            @if($factura->estado === 'timbrada' && $factura->facturapi_invoice_id)
                <button type="button"
                        @click="enviarMenu = false; cancelacionOpen = true"
                        aria-label="{{ $accionCancelacion }}" title="{{ $accionCancelacion }}"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-red-200 bg-red-50 text-red-700 hover:bg-red-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </button>
            @endif

            @if($factura->estado === 'cancelacion_solicitada' && $factura->facturapi_invoice_id)
                <form method="POST" action="{{ route('sat.facturacion.sincronizar-cancelacion', $factura) }}" @submit="loading = true">
                    @csrf
                    <button type="submit" aria-label="Actualizar estatus SAT" title="Actualizar estatus SAT"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7v5h-5m5 0a8 8 0 1 0-2 5" />
                        </svg>
                    </button>
                </form>
            @endif

            {{-- MÁS ACCIONES (⋯) --}}
            @if($tipoAcuseCancelacion)
                <div class="relative">
                    <button type="button"
                            @click="masMenu = !masMenu"
                            x-bind:aria-expanded="masMenu" aria-label="Más acciones" title="Más acciones"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zm6 0a2 2 0 11-4 0 2 2 0 014 0zm6 0a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    </button>

                    <div x-show="masMenu" x-cloak x-transition
                         @click.outside="masMenu = false"
                         class="absolute right-0 z-50 mt-2 w-60 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">

                        <a href="{{ route('sat.facturacion.acuse', [$factura, 'pdf']) }}"
                           class="flex w-full items-center rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                            {{ $tipoAcuseCancelacion === 'solicitud' ? 'Acuse de solicitud PDF' : 'Acuse de cancelación PDF' }}
                        </a>
                        <a href="{{ route('sat.facturacion.acuse', [$factura, 'xml']) }}"
                           class="flex w-full items-center rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                            {{ $tipoAcuseCancelacion === 'solicitud' ? 'Acuse de solicitud XML' : 'Acuse de cancelación XML' }}
                        </a>
                        @if($tipoAcuseCancelacion === 'solicitud')
                            <p class="px-3 py-2 text-xs text-slate-500">El acuse de solicitud no confirma que la factura ya esté cancelada.</p>
                        @endif
                    </div>
                </div>
            @endif

            <a href="{{ route('sat.facturacion.index') }}"
               aria-label="Volver a facturación" title="Volver a facturación"
               class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m7 7-7-7 7-7" />
                </svg>
            </a>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 {{ $gridKpis }} gap-4 mb-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="block text-xs uppercase tracking-[0.18em] text-slate-500">Subtotal</span>
            <span class="mt-1 block text-xl font-bold text-slate-900">${{ number_format((float) ($factura->subtotal ?? 0), 2) }}</span>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <span class="block text-xs uppercase tracking-[0.18em] text-slate-500">IVA</span>
            <span class="mt-1 block text-xl font-bold text-slate-900">${{ number_format((float) ($factura->iva ?? 0), 2) }}</span>
        </div>

        @if($mostrarNC)
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 shadow-sm">
                <span class="block text-xs uppercase tracking-[0.18em] text-red-600">Notas de crédito</span>
                <span class="mt-1 block text-xl font-bold text-red-700">−${{ number_format($totalNotasCredito, 2) }}</span>
            </div>
        @endif

        @if($mostrarSaldo)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 shadow-sm">
                <span class="block text-xs uppercase tracking-[0.18em] text-amber-600">Saldo pendiente</span>
                <span class="mt-1 block text-xl font-bold text-amber-700">${{ number_format($saldoPendiente, 2) }}</span>
                <span class="block text-xs text-amber-600">Pagado: ${{ number_format($totalPagado, 2) }}</span>
            </div>
        @endif

        <div class="col-span-2 lg:col-span-1 rounded-2xl border border-slate-800 bg-slate-950 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs uppercase tracking-[0.18em] text-slate-400">Total</span>
                <span class="text-xs uppercase tracking-[0.24em] text-slate-500">{{ $factura->moneda ?: 'MXN' }}</span>
            </div>
            @if($mostrarNC)
                <span class="mt-1 block text-sm text-slate-400">${{ number_format((float) ($factura->total ?? 0), 2) }}</span>
                <span class="block text-xs text-slate-400">Saldo neto</span>
                <span class="block text-2xl font-black text-amber-300">${{ number_format($saldoNeto, 2) }}</span>
            @else
                <span class="mt-1 block text-2xl font-black text-amber-300">${{ number_format((float) ($factura->total ?? 0), 2) }}</span>
            @endif
        </div>
    </div>

    {{-- DATOS GENERALES --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-sm mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-4">
            <div>
                <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Emisor</span>
                <p class="font-medium text-slate-800">{{ $factura->empresa->nombre ?? '—' }}</p>
            </div>
            <div>
                <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Receptor</span>
                <p class="font-medium text-slate-800">{{ $factura->receptor_nombre }}</p>
            </div>
            <div>
                <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">RFC receptor</span>
                <p class="font-medium text-indigo-600">{{ $factura->receptor_rfc }}</p>
            </div>
            <div>
                <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Uso CFDI</span>
                <p class="font-medium text-slate-800">{{ $factura->uso_cfdi }}</p>
            </div>
            <div>
                <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Método de pago</span>
                <p class="font-medium text-slate-800">
                    {{ $factura->metodo_pago }}
                    @if($factura->metodo_pago === 'PUE')
                        <span class="text-slate-500 text-xs">(Una sola exhibición)</span>
                    @elseif($factura->metodo_pago === 'PPD')
                        <span class="text-slate-500 text-xs">(Parcialidades o diferido)</span>
                    @endif
                </p>
            </div>
            <div>
                <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Forma de pago</span>
                <p class="font-medium text-slate-800">{{ $factura->forma_pago }}</p>
            </div>
            <div>
                <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Fecha de timbrado</span>
                <p class="font-medium text-slate-800">{{ $factura->fecha_timbrado?->format('d/m/Y H:i') ?? 'No registrada' }}</p>
            </div>
            <div>
                <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Timbrado por</span>
                <p class="font-medium {{ ($factura->timbradoPor || $borradorFacturado?->facturador) ? 'text-slate-800' : 'text-slate-400' }}">
                    {{ $factura->timbradoPor?->name ?? $borradorFacturado?->facturador?->name ?? 'No registrado' }}
                </p>
            </div>
        </div>
    </div>

    {{-- COMPLEMENTO CONSTRUCCIÓN --}}
    @if(!empty($complementoConstruccion))
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-sm mb-6">
            <h2 class="text-base font-semibold text-slate-900 mb-4">Complemento servicios parciales de construcción</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-4">
                <div>
                    <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Permiso / licencia</span>
                    <p class="font-medium text-slate-900">{{ data_get($complementoConstruccion, 'num_per_lico_aut') ?: '-' }}</p>
                </div>
                <div class="lg:col-span-2">
                    <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Calle</span>
                    <p class="font-medium text-slate-900">
                        {{ data_get($complementoConstruccion, 'calle') ?: '-' }}
                        {{ data_get($complementoConstruccion, 'no_exterior') }}
                        @if(data_get($complementoConstruccion, 'no_interior'))
                            Int. {{ data_get($complementoConstruccion, 'no_interior') }}
                        @endif
                    </p>
                </div>
                <div>
                    <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Código postal</span>
                    <p class="font-medium text-slate-900">{{ data_get($complementoConstruccion, 'codigo_postal') ?: '-' }}</p>
                </div>
                <div>
                    <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Colonia</span>
                    <p class="font-medium text-slate-900">{{ data_get($complementoConstruccion, 'colonia') ?: '-' }}</p>
                </div>
                <div>
                    <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Localidad</span>
                    <p class="font-medium text-slate-900">{{ data_get($complementoConstruccion, 'localidad') ?: '-' }}</p>
                </div>
                <div>
                    <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Municipio</span>
                    <p class="font-medium text-slate-900">{{ data_get($complementoConstruccion, 'municipio') ?: '-' }}</p>
                </div>
                <div>
                    <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Estado</span>
                    <p class="font-medium text-slate-900">{{ data_get($complementoConstruccion, 'estado') ?: '-' }}</p>
                </div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <span class="text-slate-500 block text-xs uppercase tracking-[0.18em] mb-1">Referencia</span>
                    <p class="font-medium text-slate-900">{{ data_get($complementoConstruccion, 'referencia') ?: '-' }}</p>
                </div>
            </div>
        </div>
    @endif

    {{-- CONCEPTOS --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden text-sm mb-6">
        <div class="px-5 py-4"><h2 class="text-base font-semibold text-slate-900">Conceptos</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#0B265A] text-white">
                    <tr class="text-xs uppercase">
                        <th class="px-5 py-3 text-left">Descripción</th>
                        <th class="px-5 py-3 text-left whitespace-nowrap">Clave SAT</th>
                        <th class="px-5 py-3 text-right">Cantidad</th>
                        <th class="px-5 py-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($factura->conceptos as $concepto)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4 font-medium text-slate-900">{{ $concepto->descripcion }}</td>
                            <td class="px-5 py-4 text-slate-600 whitespace-nowrap">{{ $concepto->clave_producto_servicio }}</td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">{{ number_format($concepto->cantidad, 2) }}</td>
                            <td class="px-5 py-4 text-right font-semibold whitespace-nowrap">${{ number_format($concepto->total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- NOTAS DE CRÉDITO --}}
    @include('sat.facturacion._notas_credito_relacionadas')

    {{-- COMPLEMENTOS DE PAGO (solo PPD o si ya existen) --}}
    @if($esPPD || $factura->pagos->count() > 0)
        <details open class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white text-sm shadow-sm">
            <summary class="cursor-pointer px-6 py-4 font-semibold text-[#0B265A]">
                Complementos de pago ({{ $factura->pagos->count() }})
            </summary>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-[#0B265A] text-white">
                        <tr class="text-xs uppercase">
                            <th class="px-5 py-3 text-left">UUID</th>
                            <th class="px-5 py-3 text-center">Parcialidad</th>
                            <th class="px-5 py-3 text-center">Fecha</th>
                            <th class="px-5 py-3 text-center">Forma Pago</th>
                            <th class="px-5 py-3 text-right">Monto</th>
                            <th class="px-5 py-3 text-right">Saldo Insoluto</th>
                            <th class="px-5 py-3 text-center">Estado</th>
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse($factura->pagos as $pago)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <div class="font-medium text-slate-900 text-xs">{{ $pago->uuid ?? 'Sin UUID' }}</div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    {{ ($pago->pivot?->numero_parcialidad ?? $pago->numero_parcialidad) }}
                                </td>
                                <td class="px-5 py-4 text-center">
                                    {{ $pago->fecha_pago?->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-5 py-4 text-center">
                                    {{ $pago->forma_pago }}
                                </td>
                                <td class="px-5 py-4 text-right font-semibold text-emerald-700">
                                    ${{ number_format(($pago->pivot?->importe_aplicado ?? $pago->monto), 2) }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    ${{ number_format(($pago->pivot?->saldo_insoluto ?? $pago->saldo_insoluto), 2) }}
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                        'bg-emerald-50 text-emerald-700 border border-emerald-200' => $pago->estado === 'timbrado',
                                        'bg-red-50 text-red-700 border border-red-200' => $pago->estado === 'cancelado',
                                        'bg-amber-50 text-amber-700 border border-amber-200' => !in_array($pago->estado, ['timbrado', 'cancelado']),
                                    ])>
                                        {{ ucfirst($pago->estado) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        @if($pago->xml_path)
                                            <a href="{{ route('sat.facturacion.pagos.xml', $pago) }}"
                                               title="Descargar XML"
                                               aria-label="Descargar XML del complemento"
                                               class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-blue-100 bg-blue-50 text-blue-600 transition hover:border-blue-200 hover:bg-blue-100 hover:text-blue-700">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                                                </svg>
                                            </a>
                                        @endif

                                        @if($pago->pdf_path)
                                            <a href="{{ route('sat.facturacion.pagos.pdf', ['pago' => $pago, 'download' => 1]) }}"
                                               download
                                               title="Descargar PDF"
                                               aria-label="Descargar PDF del complemento"
                                               class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-red-100 bg-red-50 text-red-600 transition hover:border-red-200 hover:bg-red-100 hover:text-red-700">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                                </svg>
                                            </a>
                                        @endif

                                        @if($pago->xml_path || $pago->pdf_path)
                                            <button type="button"
                                                    title="Enviar por correo"
                                                    aria-label="Enviar complemento de pago por correo"
                                                    @click="abrirEnvio(@js(route('sat.facturacion.pagos.enviar', $pago)), 'Enviar complemento de pago', 'XML y PDF del complemento se enviaran adjuntos.', 'Enviar complemento')"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-indigo-100 bg-indigo-50 text-indigo-600 transition hover:border-indigo-200 hover:bg-indigo-100 hover:text-indigo-700">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                                </svg>
                                            </button>
                                        @endif

                                        @if($pago->puedeEliminarError() && !$pago->pagos_internos_obra_exists)
                                            <form method="POST" action="{{ route('sat.facturacion.pagos.destroy', [$factura, $pago]) }}"
                                                  onsubmit="return confirm('¿Eliminar el registro del complemento en error de todas las facturas vinculadas?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg px-2 py-1 font-semibold text-red-700 hover:bg-red-50">Eliminar</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-4 text-center text-slate-500">No hay complementos de pago relacionados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </details>
    @endif

    {{-- MODAL DE CANCELACIÓN --}}
    <div x-show="cancelacionOpen"
         x-cloak
         x-transition.opacity
         class="fixed inset-0 z-[150] flex items-center justify-center bg-slate-900/40 backdrop-blur-sm">

        <div @click.away="cancelacionOpen = false"
             class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">

            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <h2 class="text-lg font-semibold text-slate-900">{{ $accionCancelacion }}</h2>
                <button @click="cancelacionOpen = false" class="text-slate-400 hover:text-slate-600 text-2xl">&times;</button>
            </div>

            <form method="POST" action="{{ route('sat.facturacion.cancelar', $factura) }}" @submit="loading = true; cancelacionOpen = false" class="p-6 space-y-5">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Motivo de cancelación SAT</label>
                    <select name="motivo_cancelacion" x-model="motivoCancelacion"
                            class="w-full rounded-xl border-slate-200 focus:border-red-300 focus:ring-red-200">
                        <option value="01">01 - Comprobante emitido con errores con relación</option>
                        <option value="02">02 - Comprobante emitido con errores sin relación</option>
                        <option value="03">03 - No se llevó a cabo la operación</option>
                        <option value="04">04 - Operación nominativa relacionada en factura global</option>
                    </select>
                </div>

                <div x-show="motivoCancelacion === '01'" x-transition>
                    <label class="block text-sm font-medium text-slate-700 mb-2">UUID CFDI sustituto</label>
                    <input type="text" name="sustitucion_uuid" placeholder="UUID de la nueva factura" maxlength="80"
                           x-bind:required="motivoCancelacion === '01'" x-bind:disabled="motivoCancelacion !== '01'"
                           class="w-full rounded-xl border-slate-200 focus:border-red-300 focus:ring-red-200">
                </div>

                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 italic">
                    @if($reintentarCancelacion && $estadoSolicitud === 'rejected')
                        El receptor deberá aceptar expresamente la nueva solicitud para que se cancele el CFDI.
                    @else
                        Esta acción solicitará la cancelación fiscal ante el SAT.
                    @endif
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="cancelacionOpen = false" class="px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cerrar</button>
                    <button type="submit" class="rounded-xl bg-red-600 px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 shadow-md">
                        Confirmar cancelación
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL AGREGAR PAGO A FACTURA --}}
    <div x-show="pagoOpen"
         x-cloak
         x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm">

        <div @click.away="pagoOpen = false"
             class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-slate-200">

            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <h2 class="text-lg font-semibold text-slate-900">Registrar pago</h2>
                <button type="button" @click="pagoOpen = false" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>

            <form method="POST"
                  action="{{ route('sat.facturacion.pagos.store', $factura) }}"
                  class="p-6 space-y-5">
                @csrf
                <input type="hidden" name="solicitud_id" value="{{ old('solicitud_id', (string) \Illuminate\Support\Str::uuid()) }}">

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Fecha de pago</label>
                    <input type="datetime-local"
                           name="fecha_pago"
                           value="{{ old('fecha_pago', \Carbon\Carbon::now('America/Mexico_City')->format('Y-m-d\TH:i')) }}"
                           class="w-full rounded-xl border-slate-200 focus:border-emerald-300 focus:ring-emerald-200">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Forma de pago</label>
                    <select name="forma_pago"
                            class="w-full rounded-xl border-slate-200 focus:border-emerald-300 focus:ring-emerald-200">
                        <option value="03">03 - Transferencia electrónica de fondos</option>
                        <option value="01">01 - Efectivo</option>
                        <option value="02">02 - Cheque nominativo</option>
                        <option value="04">04 - Tarjeta de crédito</option>
                        <option value="28">28 - Tarjeta de débito</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Impuestos</label>
                    <p class="text-sm text-slate-600">Se obtendrán de la factura en FacturAPI, prorrateados al importe pagado.</p>
                    @if(($factura->moneda ?: 'MXN') !== 'MXN')
                        <label class="block mt-3 text-sm font-medium">Tipo de cambio del pago a MXN<input type="number" name="tipo_cambio" min="0.000001" step="0.000001" required class="mt-2 w-full rounded-xl border-slate-300"></label>
                    @else
                        <input type="hidden" name="tipo_cambio" value="1">
                    @endif
                </div>

                <div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-3">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <div class="text-xs text-slate-500">Monto factura</div>
                            <div class="text-sm font-bold text-slate-900">${{ number_format($factura->total, 2) }}</div>
                        </div>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                            <div class="text-xs text-emerald-600">Pagos registrados</div>
                            <div class="text-sm font-bold text-emerald-700">${{ number_format($totalPagado, 2) }}</div>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                            <div class="text-xs text-amber-600">Saldo pendiente</div>
                            <div class="text-sm font-bold text-amber-700">${{ number_format($saldoPendiente, 2) }}</div>
                        </div>
                    </div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Monto pagado</label>
                    <input type="number"
                           name="monto"
                           step="0.01"
                           min="0.01"
                           max="{{ $saldoPendiente }}"
                           value="{{ $saldoPendiente }}"
                           class="w-full rounded-xl border-slate-200 focus:border-emerald-300 focus:ring-emerald-200">
                </div>

                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    Este pago generará un CFDI tipo P con complemento de pago.
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button"
                            @click="pagoOpen = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Cerrar
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                        Generar complemento
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL ENVIO FACTURA --}}
    <div x-show="envioOpen"
         x-cloak
         x-transition.opacity
         class="fixed inset-0 z-[150] flex items-center justify-center bg-slate-900/40 backdrop-blur-sm">
        <div @click.away="envioOpen = false"
             class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900" x-text="envioTitulo"></h2>
                    <p class="text-sm text-slate-500" x-text="envioDescripcion"></p>
                </div>
                <button type="button" @click="envioOpen = false" class="text-slate-400 hover:text-slate-600 text-2xl">&times;</button>
            </div>

            <form method="POST"
                  action="{{ route('sat.facturacion.enviar', $factura) }}" x-bind:action="envioAction"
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
                            class="rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 shadow-md"
                            x-text="envioSubmitLabel">
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL DE CARGA (VELO) --}}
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
    function detalleFactura() {
        return {
            cancelacionOpen: false,
            motivoCancelacion: '02',
            envioOpen: false,
            envioAction: @json(route('sat.facturacion.enviar', $factura)),
            envioTitulo: 'Enviar factura',
            envioDescripcion: 'XML y PDF se enviaran adjuntos.',
            envioSubmitLabel: 'Enviar factura',
            envioEmail: @json(old('email_destino', $factura->email_destino ?? $factura->cliente?->email ?? '')),
            envioEmailAdicional: @json(old('email_adicional', '')),
            loading: false,
            pagoOpen: false,
            enviarMenu: false,
            masMenu: false,
            abrirEnvio(action, titulo, descripcion, submitLabel) {
                this.envioAction = action;
                this.envioTitulo = titulo;
                this.envioDescripcion = descripcion;
                this.envioSubmitLabel = submitLabel;
                this.envioOpen = true;
            },
        }
    }
</script>
@endpush
