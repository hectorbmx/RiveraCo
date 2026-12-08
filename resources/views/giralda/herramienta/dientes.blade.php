@php($total = $asignaciones->sum(fn ($registro) => $registro->consumos->sum('piezas')))
<section class="space-y-3 rounded-lg border bg-white p-4">
    <h2 class="font-semibold text-[#0B265A]">Dientes usados <span class="ml-2 text-sm text-slate-600">{{ $total }} piezas</span></h2>
    @if ($asignaciones->whereNotNull('salida_at')->isNotEmpty())
        <form method="GET" class="flex flex-wrap items-end gap-3 text-sm">
            <input type="hidden" name="tab" value="dientes">
            <label>Folio de salida de Giralda
                <input name="folio" value="{{ $folio }}" required maxlength="50" class="block rounded-md border-slate-300">
            </label>
            <button class="rounded-md border border-slate-300 px-3 py-2 font-semibold">Buscar partidas</button>
        </form>
        @if ($documento)
            <form method="POST" action="{{ route('giralda.herramienta.dientes', $bote) }}" class="flex flex-wrap items-end gap-3 text-sm">
                @csrf
                <label>Asignación
                    <select name="asignacion_id" required class="block rounded-md border-slate-300">
                        @foreach ($asignaciones->whereNotNull('salida_at')->where('asignacionMaquina.obra_id', $documento->obra_id) as $registro)
                            <option value="{{ $registro->id }}">{{ $registro->asignacionMaquina->obra?->nombre }} · {{ $registro->asignacionMaquina->maquina?->codigo }} · {{ $registro->salida_at->format('d/m/Y') }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Partida de dientes
                    <select name="detalle_id" required class="block rounded-md border-slate-300">
                        <option value="">Selecciona una partida</option>
                        @foreach ($documento->detalles as $detalle)
                            <option value="{{ $detalle->id }}">{{ $detalle->producto?->sku }} · {{ $detalle->producto?->nombre }} · {{ $detalle->cantidad }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Piezas usadas <input name="piezas" type="number" min="1" required class="block w-28 rounded-md border-slate-300"></label>
                <label>Fecha de uso <input name="fecha" type="date" required value="{{ now()->toDateString() }}" class="block rounded-md border-slate-300"></label>
                <label>Notas <input name="notas" maxlength="255" class="block rounded-md border-slate-300"></label>
                <button class="rounded-md bg-[#0B265A] px-3 py-2 font-semibold text-white">Registrar uso</button>
            </form>
        @elseif ($folio !== '')
            <p class="text-sm text-amber-800">No se encontró una salida aplicada para una de las obras del bote.</p>
        @endif
    @endif
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-[#0B265A] text-white"><tr><th class="p-2">Fecha</th><th class="p-2">Obra y máquina</th><th class="p-2">Producto</th><th class="p-2">Piezas</th><th class="p-2">Salida</th><th class="p-2">Notas</th></tr></thead>
            <tbody class="divide-y">
                @foreach ($asignaciones->groupBy('asignacionMaquina.obra_id') as $porObra)
                    @if ($porObra->sum(fn ($registro) => $registro->consumos->sum('piezas')))
                        <tr class="bg-slate-50"><th colspan="6" class="p-2">{{ $porObra->first()->asignacionMaquina->obra?->nombre }} · {{ $porObra->sum(fn ($registro) => $registro->consumos->sum('piezas')) }} piezas</th></tr>
                    @endif
                    @foreach ($porObra as $registro)
                        @foreach ($registro->consumos->sortByDesc('fecha') as $consumo)
                            <tr><td class="p-2">{{ $consumo->fecha->format('d/m/Y') }}</td><td class="p-2">{{ $registro->asignacionMaquina->obra?->nombre }} · {{ $registro->asignacionMaquina->maquina?->codigo }}</td><td class="p-2">{{ $consumo->detalle->producto?->sku }} · {{ $consumo->detalle->producto?->nombre }}</td><td class="p-2">{{ $consumo->piezas }}</td><td class="p-2"><a class="text-blue-800 underline" href="{{ route('inventario.documentos.show', $consumo->detalle->documento) }}">{{ $consumo->detalle->documento->folio }}</a></td><td class="p-2">{{ $consumo->notas ?? '—' }}</td></tr>
                        @endforeach
                    @endforeach
                @endforeach
                @unless ($total)
                    <tr><td colspan="6" class="p-4 text-slate-600">Todavía no hay consumo registrado.</td></tr>
                @endunless
            </tbody>
        </table>
    </div>
</section>
