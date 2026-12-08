@php($opcionesBote = app(\App\Services\Maquinas\GiraldaBoteService::class)->opciones())
<fieldset x-data="{ opcionesBote: @js($opcionesBote), seleccionBote: [] }"
          x-effect="if ({{ $maquinaExpression }} !== undefined) seleccionBote = []"
          x-show="(opcionesBote[{{ $maquinaExpression }}] ?? []).length > 0"
          class="space-y-2 rounded-lg border border-slate-200 p-3">
    <legend class="px-1 text-sm font-semibold text-slate-700">Reservar botes de Giralda</legend>
    <template x-for="bote in opcionesBote[{{ $maquinaExpression }}] ?? []" :key="bote.id">
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="bote_ids[]" :value="bote.id" x-model="seleccionBote">
            <span x-text="bote.nombre"></span>
        </label>
    </template>
</fieldset>
