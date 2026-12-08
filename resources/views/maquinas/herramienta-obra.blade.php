@if (! $maquinasCompatibles->has($m->id))
    <span class="whitespace-nowrap text-xs text-slate-500">No aplica</span>
@elseif (! $asignacionActiva)
    <span class="whitespace-nowrap text-xs text-slate-500">Sin obra activa</span>
@elseif (! $herramientaDisponible)
    <span class="text-xs text-slate-500">Herramienta no disponible</span>
@else
    <div class="space-y-2 text-xs">
        @forelse ($asignacionActiva->botesAbiertos as $movimiento)
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-semibold text-[#0B265A]">{{ $movimiento->bote->herramienta->codigo }}</span>
                <span class="whitespace-nowrap rounded-md px-1.5 py-0.5 font-medium {{ $movimiento->salida_at ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $movimiento->salida_at ? 'En obra' : 'Reservado' }}
                </span>
            </div>
        @empty
            <p class="text-slate-500">Sin herramienta asignada</p>
        @endforelse

        @if ($canAsignarObra && (int) $m->asignaciones_vigentes_count === 1)
            @php($opcionesDeMaquina = $opcionesHerramienta->get($m->id, collect()))
            <details>
                <summary class="w-fit cursor-pointer rounded-lg border border-blue-200 bg-blue-50 px-2 py-1 font-semibold text-blue-800 hover:bg-blue-100">
                    Agregar herramienta
                </summary>
                @if ($opcionesDeMaquina->isEmpty())
                    <p class="mt-2 text-slate-600">No hay botes compatibles disponibles en Giralda.</p>
                @else
                    <form method="POST" action="{{ route('maquinas.herramienta.reservar', [$m, $asignacionActiva]) }}" class="mt-2 space-y-2">
                        @csrf
                        <fieldset class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2">
                            <legend class="px-1 font-semibold text-slate-700">Botes disponibles</legend>
                            @foreach ($opcionesDeMaquina as $opcion)
                                <label class="flex cursor-pointer items-center gap-2 rounded px-1 py-1 hover:bg-slate-50">
                                    <input type="checkbox" name="bote_ids[]" value="{{ $opcion['id'] }}"
                                           class="h-4 w-4 shrink-0 rounded border-slate-300 text-[#0B265A] focus:ring-blue-500">
                                    <span>{{ $opcion['nombre'] }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                        <button class="rounded-lg bg-[#0B265A] px-2 py-1.5 font-semibold text-white hover:opacity-90">Reservar en Giralda</button>
                    </form>
                @endif
            </details>
        @elseif ($canAsignarObra && (int) $m->asignaciones_vigentes_count > 1)
            <p class="text-amber-800">Revisa las asignaciones activas.</p>
        @endif
    </div>
@endif
