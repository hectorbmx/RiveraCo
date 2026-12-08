<section class="space-y-3 rounded-lg border bg-white p-4">
    <h2 class="font-semibold text-[#0B265A]">Movimientos en obra</h2>
    @if ($bote->situacion === 'Por verificar')
        <form method="POST" action="{{ route('giralda.herramienta.movimientos', $bote) }}" class="flex flex-wrap items-center gap-3 text-sm">
            @csrf
            <input type="hidden" name="accion" value="verificar">
            <span>Confirma que el bote se encuentra físicamente en Giralda.</span>
            <button class="rounded-md border border-slate-300 px-3 py-2 font-semibold">Verificar en Giralda</button>
        </form>
    @elseif ($bote->situacion === 'Disponible' && $destinos->isNotEmpty())
        <form method="POST" action="{{ route('giralda.herramienta.reservar', $bote) }}" class="flex flex-wrap items-end gap-3 text-sm">
            @csrf
            <label>Máquina en obra
                <select name="asignacion_id" required class="block rounded-md border-slate-300">
                    <option value="">Selecciona una asignación</option>
                    @foreach ($destinos as $destino)
                        <option value="{{ $destino->id }}">{{ $destino->maquina->codigo }} · {{ $destino->obra->nombre }}</option>
                    @endforeach
                </select>
            </label>
            <button class="rounded-md bg-[#0B265A] px-3 py-2 font-semibold text-white">Reservar</button>
        </form>
    @elseif ($bote->situacion === 'Disponible')
        <p class="text-sm text-slate-600">Configura las máquinas compatibles en la ficha. La reserva requiere que una de ellas esté asignada a una obra vigente.</p>
    @elseif ($actual)
        <form method="POST" action="{{ route('giralda.herramienta.movimientos', $bote) }}" class="flex flex-wrap items-end gap-3 text-sm">
            @csrf
            <input type="hidden" name="accion" value="{{ $actual->salida_at ? 'regreso' : 'salida' }}">
            @unless ($actual->salida_at)
                <label>Responsable <input name="responsable" required maxlength="255" class="block rounded-md border-slate-300"></label>
            @endunless
            <label>{{ $actual->salida_at ? 'Condición y desgaste al regresar' : 'Condición al salir' }}
                <input name="condicion" required maxlength="255" class="block rounded-md border-slate-300">
            </label>
            @if ($actual->salida_at)
                <label class="py-2"><input type="checkbox" name="taller" value="1"> Enviar a taller</label>
            @endif
            <button class="rounded-md bg-[#0B265A] px-3 py-2 font-semibold text-white">{{ $actual->salida_at ? 'Confirmar devolución' : 'Confirmar salida' }}</button>
        </form>
        @unless ($actual->salida_at)
            <form method="POST" action="{{ route('giralda.herramienta.movimientos', $bote) }}">
                @csrf
                <button name="accion" value="cancelar" class="text-sm font-semibold text-rose-700">Cancelar reserva</button>
            </form>
        @endunless
        @if ($actual->salida_at && $destinos->where('id', '!=', $actual->obra_maquina_id)->isNotEmpty())
            <details class="rounded-md border border-slate-200 p-3">
                <summary class="cursor-pointer text-sm font-semibold">Trasladar a otra asignación</summary>
                <form method="POST" action="{{ route('giralda.herramienta.movimientos', $bote) }}" class="mt-3 flex flex-wrap items-end gap-3 text-sm">
                    @csrf
                    <input type="hidden" name="accion" value="traslado">
                    <label>Destino
                        <select name="destino_id" required class="block rounded-md border-slate-300">
                            @foreach ($destinos->where('id', '!=', $actual->obra_maquina_id) as $destino)
                                <option value="{{ $destino->id }}">{{ $destino->maquina->codigo }} · {{ $destino->obra->nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Responsable <input name="responsable" required maxlength="255" class="block rounded-md border-slate-300"></label>
                    <label>Condición al trasladar <input name="condicion" required maxlength="255" class="block rounded-md border-slate-300"></label>
                    <button class="rounded-md bg-[#0B265A] px-3 py-2 font-semibold text-white">Confirmar traslado</button>
                </form>
            </details>
        @endif
    @endif

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-[#0B265A] text-white"><tr><th class="p-2">Obra y máquina</th><th class="p-2">Reserva</th><th class="p-2">Salida</th><th class="p-2">Cierre</th><th class="p-2">Responsable</th><th class="p-2">Condición al salir</th><th class="p-2">Condición al regresar</th></tr></thead>
            <tbody class="divide-y">
                @forelse ($asignaciones as $registro)
                    <tr>
                        <td class="p-2">{{ $registro->asignacionMaquina->obra?->nombre }} · {{ $registro->asignacionMaquina->maquina?->codigo }}</td>
                        <td class="p-2">{{ $registro->created_at->format('d/m/Y H:i') }}</td>
                        <td class="p-2">{{ $registro->salida_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="p-2">{{ $registro->cierre ? ucfirst($registro->cierre).' · '.$registro->cierre_at->format('d/m/Y H:i') : 'Abierto' }}</td>
                        <td class="p-2">{{ $registro->responsable ?? '—' }}</td>
                        <td class="p-2">{{ $registro->condicion_salida ?? '—' }}</td>
                        <td class="p-2">{{ $registro->condicion_regreso ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-4 text-slate-600">Todavía no hay movimientos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
