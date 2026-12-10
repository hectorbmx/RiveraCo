@php
    $saldo = $cobro->saldo_pendiente;
    $pagado = (float) $cobro->cobros_locales_sum;
    $moneda = $cobro->moneda ?: 'MXN';
    $importe = fn ($monto) => '$'.number_format((float) $monto, 2).' '.$moneda;
    $fecha = $cobro->ultimo_cobro_local?->format('d/m/Y');
    $etiqueta = match (true) {
        $saldo > 0 && $pagado > 0 => 'Cobro parcial. Cobrado: '.$importe($pagado).'. Pendiente: '.$importe($saldo).'.',
        $saldo > 0 => 'Pendiente de cobro: '.$importe($saldo),
        $pagado <= 0 && (float) $cobro->notas_aplicadas_sum > 0 => 'Saldo cubierto por nota de crédito',
        $pagado <= 0 => 'Sin saldo pendiente',
        (float) $cobro->notas_aplicadas_sum > 0 => 'Liquidada con nota de crédito. Último cobro: '.$fecha,
        default => 'Pagada el '.$fecha,
    };
    $color = match (true) {
        $saldo > 0 && $pagado > 0 => 'border-amber-200 bg-amber-50 text-amber-800',
        $saldo > 0 => 'border-red-200 bg-red-50 text-red-700',
        $pagado > 0 => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        default => 'border-slate-200 bg-slate-50 text-slate-600',
    };
    $clase = 'inline-flex h-8 w-8 items-center justify-center rounded-lg border '.$color;
@endphp

@if ($saldo > 0)
    <button type="button" class="{{ $clase }}" title="{{ $etiqueta }}" aria-label="Registrar cobro local. {{ $etiqueta }}"
            data-abrir-cobro data-factura="{{ $cobro->id }}" data-accion="{{ route('sat.facturacion.cobros-locales.store', $cobro) }}"
            data-folio="{{ trim($cobro->serie.'-'.$cobro->folio, '-') ?: 'Factura #'.$cobro->id }}"
            data-saldo="{{ number_format($saldo, 2, '.', '') }}" data-importe="{{ $importe($saldo) }}"
            data-clave="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/>
        </svg>
    </button>
@else
    <span class="{{ $clase }}" title="{{ $etiqueta }}">
        <span class="sr-only">{{ $etiqueta }}</span>
        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="9"/>
            @if ($pagado > 0)
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m3-9H11a2 2 0 000 4h2a2 2 0 010 4H9"/>
            @else
                <path stroke-linecap="round" d="M8 12h8"/>
            @endif
        </svg>
    </span>
@endif
