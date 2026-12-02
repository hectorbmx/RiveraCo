<div class="mb-3">
    <label for="planeacion_gasto_id" class="block text-sm font-semibold text-slate-700">Partida presupuestal</label>
    @if($editable)
        <select id="planeacion_gasto_id" name="planeacion_gasto_id" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
            <option value="">Selecciona una partida</option>
            @foreach($partidasPresupuestales as $partida)
                <option value="{{ $partida->id }}" @selected((string) old('planeacion_gasto_id', $requisicion->planeacion_gasto_id ?? '') === (string) $partida->id)>
                    {{ $partida->partida }} · {{ $partida->concepto }}
                </option>
            @endforeach
        </select>
        @error('planeacion_gasto_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
    @else
        @php($partida = $requisicion->partidaPresupuestal)
        <p class="mt-1 text-sm text-slate-700">{{ $partida ? $partida->partida . ' · ' . $partida->concepto : 'Sin partida presupuestal registrada' }}</p>
    @endif
</div>
