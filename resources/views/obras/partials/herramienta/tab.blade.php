<section aria-labelledby="obra-herramienta" class="space-y-4">
    <h2 id="obra-herramienta" class="text-lg font-semibold text-[#0B265A]">Herramienta asignada a la obra</h2>

    @php
        $verFicha = auth()->user()?->can('giralda.access');
    @endphp
    <div class="overflow-x-auto rounded-xl border border-slate-200">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-[#0B265A] text-xs text-white">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Código</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Herramienta</th>
                    <th scope="col" class="px-4 py-3 text-right font-semibold">Apertura</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Máquina</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Responsable</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Estado</th>
                    @if ($verFicha)
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Acciones</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($herramientasObra as $movimiento)
                    @php
                        $bote = $movimiento->bote;
                        $maquina = $movimiento->asignacionMaquina->maquina;
                        [$estado, $estilo] = match (true) {
                            $movimiento->salida_at && ! $movimiento->maquina_en_obra => ['Pendiente de devolución', 'bg-orange-100 text-orange-800'],
                            $movimiento->salida_at !== null => ['En obra', 'bg-blue-100 text-blue-800'],
                            ! $movimiento->maquina_en_obra => ['Reserva pendiente de cancelar', 'bg-amber-100 text-amber-800'],
                            default => ['Reservado', 'bg-amber-100 text-amber-800'],
                        };
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $bote->herramienta->codigo }}</td>
                        <td class="px-4 py-3 font-semibold text-[#0B265A]">{{ $bote->herramienta->nombre }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700">{{ $bote->apertura_m ? $bote->apertura_m.' m' : '—' }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $maquina ? $maquina->codigo.' · '.$maquina->nombre : '—' }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $movimiento->responsable ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex whitespace-nowrap rounded-lg px-2 py-1 text-xs font-semibold {{ $estilo }}">{{ $estado }}</span>
                        </td>
                        @if ($verFicha)
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('giralda.herramienta.show', ['bote' => $bote, 'tab' => 'movimientos']) }}"
                                   class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">Ver ficha</a>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $verFicha ? 7 : 6 }}" class="px-4 py-6 text-center text-slate-500">Esta obra todavía no tiene herramienta asignada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
