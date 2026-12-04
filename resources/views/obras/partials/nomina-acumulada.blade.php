<p class="break-words text-base font-semibold text-[#0B265A]">${{ number_format($costos['nomina'], 2) }}</p>
@if($costos['nomina_estimada'] > 0)
    <p class="text-xs text-slate-600">
        Estimada
        @if($costos['nomina_confirmada'] > 0)
            ${{ number_format($costos['nomina_estimada'], 2) }}
        @endif
    </p>
@endif
@if($costos['nomina_confirmada'] > 0)
    <p class="text-xs text-green-800">
        Confirmada
        @if($costos['nomina_estimada'] > 0)
            ${{ number_format($costos['nomina_confirmada'], 2) }}
        @endif
    </p>
@endif
