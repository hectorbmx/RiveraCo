@php
    $bote = $bote ?? null;
    $herramienta = $bote?->herramienta;
    $compatibles = old('maquinas', $bote?->maquinas->modelKeys() ?? []);
@endphp
<section aria-labelledby="herramienta-identificacion" class="space-y-4">
    <h2 id="herramienta-identificacion" class="font-semibold text-[#0B265A]">Identificación</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="space-y-1">
            <x-input-label for="herramienta-codigo" value="Código" />
            <x-text-input id="herramienta-codigo" name="codigo" maxlength="50" required
                          :value="old('codigo', $herramienta?->codigo)" class="block h-10 w-full text-sm" />
        </div>
        <div class="space-y-1">
            <x-input-label for="herramienta-nombre" value="Nombre" />
            <x-text-input id="herramienta-nombre" name="nombre" maxlength="150" required
                          :value="old('nombre', $herramienta?->nombre)" class="block h-10 w-full text-sm" />
        </div>
        <div class="space-y-1 sm:col-span-2 lg:col-span-1">
            <x-input-label for="herramienta-tipo" value="Tipo de herramienta" />
            <select id="herramienta-tipo" name="tipo" required class="block h-10 w-full rounded-md border-gray-300 bg-white text-sm text-black shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach (\App\Models\GiraldaBote::TIPOS as $clave => $tipo)
                    <option value="{{ $clave }}" @selected(old('tipo', $bote?->tipo) === $clave)>{{ $tipo }}</option>
                @endforeach
            </select>
        </div>
    </div>
</section>

<section aria-labelledby="herramienta-caracteristicas" class="space-y-4 border-t border-slate-200 pt-5">
    <h2 id="herramienta-caracteristicas" class="font-semibold text-[#0B265A]">Características</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach (['apertura_m' => 'Apertura (m)', 'diametro_m' => 'Diámetro del cuerpo (m)', 'altura_m' => 'Altura del cuerpo (m)', 'numero_dientes' => 'Número de dientes'] as $campo => $label)
            <div class="space-y-1">
                <x-input-label :for="'herramienta-'.$campo" :value="$label" />
                <x-text-input :id="'herramienta-'.$campo" :name="$campo" type="number"
                              :min="$campo === 'numero_dientes' ? '0' : '0.001'"
                              :step="$campo === 'numero_dientes' ? '1' : '0.001'"
                              :value="old($campo, $bote?->{$campo})" class="block h-10 w-full text-sm tabular-nums" />
            </div>
        @endforeach
        @foreach (['tipo_diente' => 'Tipo de diente', 'rima' => 'Rima', 'acople' => 'Acople', 'procedencia' => 'Procedencia'] as $campo => $label)
            <div class="space-y-1">
                <x-input-label :for="'herramienta-'.$campo" :value="$label" />
                <x-text-input :id="'herramienta-'.$campo" :name="$campo" maxlength="255"
                              :value="old($campo, $bote?->{$campo})" class="block h-10 w-full text-sm" />
            </div>
        @endforeach
        <div class="space-y-1 sm:col-span-2 lg:col-span-3">
            <x-input-label for="herramienta-descripcion" value="Descripción" />
            <textarea id="herramienta-descripcion" name="descripcion" rows="3" maxlength="3000"
                      class="block w-full rounded-md border-gray-300 bg-white text-sm text-black shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('descripcion', $herramienta?->descripcion) }}</textarea>
        </div>
    </div>
</section>

<fieldset class="min-w-0 space-y-3 border-t border-slate-200">
    <legend class="pr-3 font-semibold text-[#0B265A]">Máquinas compatibles</legend>
    <p class="text-sm text-slate-600">Marca las máquinas que pueden usar esta herramienta.</p>
    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @forelse ($maquinas as $maquina)
            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm hover:border-blue-300 hover:bg-blue-50">
                <input type="checkbox" name="maquinas[]" value="{{ $maquina->id }}" @checked(in_array($maquina->id, $compatibles))
                       class="h-4 w-4 shrink-0 rounded border-slate-300 text-[#0B265A] focus:ring-blue-500">
                <span class="min-w-0">
                    <span class="block font-semibold text-[#0B265A]">{{ $maquina->codigo }}</span>
                    <span class="block text-xs text-slate-600">{{ $maquina->nombre }}</span>
                </span>
            </label>
        @empty
            <span class="text-slate-600">No hay máquinas registradas.</span>
        @endforelse
    </div>
</fieldset>
