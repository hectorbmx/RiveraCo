<div class="space-y-4">
    @if (in_array($bote->situacion, ['Disponible', 'En taller']))
        <section aria-labelledby="herramienta-mantenimiento-nuevo" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h2 id="herramienta-mantenimiento-nuevo" class="font-semibold text-[#0B265A]">Registrar mantenimiento</h2>
            <form method="POST" action="{{ route('giralda.herramienta.mantenimientos', $bote) }}" class="space-y-5">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="space-y-1">
                        <x-input-label for="mantenimiento-tipo" value="Tipo" />
                        <select id="mantenimiento-tipo" name="tipo" class="block h-10 w-full rounded-md border-gray-300 bg-white text-sm text-black shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="inspeccion" @selected(old('tipo') === 'inspeccion')>Inspección</option>
                            <option value="reparacion" @selected(old('tipo') === 'reparacion')>Reparación</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <x-input-label for="mantenimiento-condicion-inicial" value="Condición inicial" />
                        <x-text-input id="mantenimiento-condicion-inicial" name="condicion_antes" maxlength="255"
                                      :value="old('condicion_antes')" class="block h-10 w-full text-sm" />
                    </div>
                    <div class="space-y-1">
                        <x-input-label for="mantenimiento-condicion-final" value="Condición final" />
                        <x-text-input id="mantenimiento-condicion-final" name="condicion_despues" required maxlength="255"
                                      :value="old('condicion_despues')" class="block h-10 w-full text-sm" />
                    </div>
                    <div class="space-y-1 sm:col-span-2">
                        <x-input-label for="mantenimiento-trabajo" value="Trabajo realizado" />
                        <textarea id="mantenimiento-trabajo" name="trabajo" rows="5" required maxlength="3000"
                                  class="block w-full rounded-md border-gray-300 bg-white text-sm text-black shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('trabajo') }}</textarea>
                    </div>
                    <div class="grid gap-4 sm:col-span-2 sm:grid-cols-2 lg:col-span-1 lg:grid-cols-1">
                        <div class="space-y-1">
                            <x-input-label for="mantenimiento-costo" value="Costo registrado" />
                            <x-text-input id="mantenimiento-costo" name="costo" type="number" min="0" step="0.01"
                                          :value="old('costo')" class="block h-10 w-full text-sm tabular-nums" />
                        </div>
                        <div class="space-y-1">
                            <x-input-label for="mantenimiento-estado" value="Estado al terminar" />
                            <select id="mantenimiento-estado" name="liberar" class="block h-10 w-full rounded-md border-gray-300 bg-white text-sm text-black shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="0" @selected((string) old('liberar', '0') === '0')>En taller</option>
                                <option value="1" @selected((string) old('liberar') === '1')>Disponible en Giralda</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end border-t border-slate-200 pt-4">
                    <button class="rounded-xl bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Guardar mantenimiento</button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="herramienta-mantenimiento-historial" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <h2 id="herramienta-mantenimiento-historial" class="px-4 py-4 font-semibold text-[#0B265A] sm:px-6">Historial de mantenimientos</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-[#0B265A] bg-[#0B265A] text-xs text-white">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Fecha</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Tipo</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Trabajo realizado</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Condición inicial</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Condición final</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Costo</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Registró</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($mantenimientos as $registro)
                        <tr class="align-top hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $registro->finalizado_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 font-semibold text-[#0B265A]">{{ $registro->tipo === 'inspeccion' ? 'Inspección' : 'Reparación' }}</td>
                            <td class="whitespace-pre-line break-words px-4 py-3 text-slate-700">{{ $registro->trabajo }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $registro->condicion_antes ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $registro->condicion_despues }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700">{{ $registro->costo !== null ? '$'.number_format((float) $registro->costo, 2) : '—' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $registro->usuario?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Todavía no hay mantenimientos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
