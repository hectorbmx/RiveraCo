<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><h2 class="text-lg font-semibold text-[#0B265A]">Documentos del empleado</h2>
        <p class="text-sm text-slate-500">Aquí puedes cargar, consultar y administrar el expediente documental del empleado.</p></div>
        <button type="button" id="abrir-modal-documento" class="rounded-lg bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900">+ Nuevo documento</button>
    </div>

    {{-- Errores del formulario de documentos --}}
    @if ($errors->revisionDocumento->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->revisionDocumento->first() }}
        </div>
    @endif

    @if ($errors->any() && old('_formulario') === 'documento')
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            Revisa los campos del formulario de documentos.
        </div>
    @endif

    {{-- Formulario de carga --}}
    <dialog id="modal-documento" aria-labelledby="titulo-modal-documento" class="w-[calc(100%-2rem)] max-w-3xl max-h-[90vh] rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/60">
        <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-6 py-4">
            <h3 id="titulo-modal-documento" class="text-lg font-semibold text-[#0B265A]">Subir nuevo documento</h3>
            <button type="button" id="cerrar-modal-documento" class="rounded-lg px-3 py-1 text-xl text-slate-500 hover:bg-slate-100" aria-label="Cerrar">&times;</button>
        </div>
        <form 
                method="POST"
                action="{{ route('empleados.documentos.store', $empleado) }}"
                enctype="multipart/form-data"
                class="space-y-4 p-6"
                onsubmit="const boton = this.querySelector('[type=submit]'); boton.disabled = true; boton.textContent = 'Guardando documento...';"
            >
            @csrf
            <input type="hidden" name="_formulario" value="documento">
            @if($errors->any() && old('_formulario') === 'documento')<div role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">Revisa los datos indicados. Si seleccionaste un archivo, vuelve a elegirlo.</div>@endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                {{-- Tipo --}}
                <div>
                    <label for="documento_tipo_id" class="block text-sm font-medium text-slate-700 mb-1">
                        Tipo de documento <span class="text-red-500">*</span>
                    </label>

                    <!-- <select id="tipo_documento"
                            name="tipo_documento"
                            class="w-full rounded-lg border-slate-300 focus:border-[#0B265A] focus:ring-[#0B265A]">
                        <option value="">Selecciona una opción</option>
                        @foreach(\App\Models\EmpleadoDocumento::TIPOS as $tipo)
                            <option value="{{ $tipo }}" {{ old('tipo_documento') === $tipo ? 'selected' : '' }}>
                                {{ str_replace('_', ' ', $tipo) }}
                            </option>
                        @endforeach
                    </select> -->
                <select id="documento_tipo_id"
        name="documento_tipo_id"
        class="w-full rounded-lg border-slate-300 focus:border-[#0B265A] focus:ring-[#0B265A] text-sm shadow-sm transition-all">

    <option value="" class="text-slate-400">Selecciona el tipo de documento</option>

    @foreach($documentosTipos as $tipo)
        <option value="{{ $tipo->id }}"
            {{ old('documento_tipo_id') == $tipo->id ? 'selected' : '' }}
            class="{{ $tipo->obligatorio ? 'font-bold' : '' }}">

            {{ $tipo->nombre }} {{ $tipo->obligatorio ? '— (OBLIGATORIO)' : '' }}

        </option>
    @endforeach
</select>

                    @error('documento_tipo_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Nombre --}}
                <div>
                    <label for="nombre_documento" class="block text-sm font-medium text-slate-700 mb-1">
                        Nombre del documento
                    </label>

                    <input id="nombre_documento"
                           type="text"
                           name="nombre_documento"
                           value="{{ old('nombre_documento') }}"
                           placeholder="Ej. Licencia chofer Jalisco 2026"
                           class="w-full rounded-lg border-slate-300 focus:border-[#0B265A] focus:ring-[#0B265A]">

                    @error('nombre_documento')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Fecha documento --}}
                <div>
                    <label for="fecha_documento" class="block text-sm font-medium text-slate-700 mb-1">
                        Fecha del documento
                    </label>

                    <input id="fecha_documento"
                           type="date"
                           name="fecha_documento"
                           value="{{ old('fecha_documento') }}"
                           class="w-full rounded-lg border-slate-300 focus:border-[#0B265A] focus:ring-[#0B265A]">

                    @error('fecha_documento')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Fecha vencimiento --}}
                <div>
                    <label for="fecha_vencimiento" class="block text-sm font-medium text-slate-700 mb-1">
                        Fecha de vencimiento
                    </label>

                    <input id="fecha_vencimiento"
                           type="date"
                           name="fecha_vencimiento"
                           value="{{ old('fecha_vencimiento') }}"
                           class="w-full rounded-lg border-slate-300 focus:border-[#0B265A] focus:ring-[#0B265A]">

                    <p class="text-xs text-slate-400 mt-1">
                        Por ahora aplica principalmente para licencia de conducir.
                    </p>

                    @error('fecha_vencimiento')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Observaciones --}}
                <div class="md:col-span-2">
                    <label for="observaciones" class="block text-sm font-medium text-slate-700 mb-1">
                        Observaciones
                    </label>

                    <textarea id="observaciones"
                              name="observaciones"
                              rows="3"
                              class="w-full rounded-lg border-slate-300 focus:border-[#0B265A] focus:ring-[#0B265A]"
                              placeholder="Notas internas del documento">{{ old('observaciones') }}</textarea>

                    @error('observaciones')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Archivo --}}
                <div class="md:col-span-2">
                    <label for="archivo" class="block text-sm font-medium text-slate-700 mb-1">
                        Archivo <span class="text-red-500">*</span>
                    </label>

                    <input id="archivo"
                           type="file"
                           name="archivo"
                           accept=".pdf,.jpg,.jpeg,.png,.webp"
                           class="block w-full text-sm text-slate-600
                                  file:mr-4 file:rounded-lg file:border-0
                                  file:bg-[#0B265A] file:px-4 file:py-2
                                  file:text-sm file:font-medium file:text-white
                                  hover:file:bg-[#091f47]">

                    <p class="text-xs text-slate-400 mt-1">
                        Formatos permitidos: PDF, JPG, JPEG, PNG, WEBP. Máximo 10 MB.
                    </p>

                    @error('archivo')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" id="cancelar-modal-documento" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancelar</button>
                <button type="submit"
                        class="inline-flex items-center rounded-lg bg-[#0B265A] px-4 py-2 text-sm font-medium text-white hover:bg-[#091f47]">
                    Guardar documento
                </button>
            </div>
        </form>
    </dialog>
    {{-- Tabla de documentos --}}
    <div class="rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-sm font-semibold text-slate-700">Historial de documentos</h3>
            @can('empleados.access')
                @if(($documentos ?? collect())->count())
                    <form id="descargar-documentos-seleccion" method="POST" action="{{ route('empleados.documentos.descargar-seleccion', $empleado) }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900">Descargar seleccionados en ZIP</button>
                    </form>
                @endif
            @endcan
        </div>

        @error('documentos')<div role="alert" class="bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

        @if(($documentos ?? collect())->count())
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-[#0B265A] text-white">
                        <tr>
                            @can('empleados.access')<th class="px-3 py-3 text-left"><label class="inline-flex items-center gap-2"><input type="checkbox" id="seleccionar-todos-documentos" aria-label="Seleccionar todos los documentos"> Todos</label></th>@endcan
                            <th class="px-3 py-3 text-left font-semibold">Tipo</th>
                            <th class="px-3 py-3 text-left font-semibold">Nombre</th>
                            <th class="px-3 py-3 text-left font-semibold">Fecha</th>
                            <th class="px-3 py-3 text-left font-semibold">Vencimiento</th>
                            <th class="px-3 py-3 text-left font-semibold">Vigente</th>
                            <th class="px-3 py-3 text-left font-semibold">Validación</th>
                            <th class="px-3 py-3 text-left font-semibold">Archivo</th>
                            <th class="px-3 py-3 text-left font-semibold">Acciones</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach($documentos as $doc)
                            @php
                                $fileUrl = $doc->archivo_path ? Storage::disk('public')->url(ltrim($doc->archivo_path, '/')) : null;
                                $nombreMostrar = $doc->nombre_documento ?: str_replace('_', ' ', $doc->tipo_documento);
                            @endphp

                            <tr id="documento-{{ $doc->id }}" class="scroll-mt-24 hover:bg-slate-50 target:bg-blue-50">
                                @can('empleados.access')<td class="px-3 py-3 align-top"><input type="checkbox" form="descargar-documentos-seleccion" name="documentos[]" value="{{ $doc->id }}" class="seleccion-documento" aria-label="Seleccionar {{ $nombreMostrar }}" @disabled(!$fileUrl)></td>@endcan
                                <td class="px-3 py-3 align-top">
                                    {{ str_replace('_', ' ', $doc->tipo_documento) }}
                                </td>

                                <td class="px-3 py-3 align-top">
                                    <div class="font-medium text-slate-800">
                                        {{ $nombreMostrar }}
                                    </div>

                                    @if($doc->archivo_nombre_original)
                                        <div class="text-xs text-slate-500 mt-1 break-all">
                                            Archivo original: {{ $doc->archivo_nombre_original }}
                                        </div>
                                    @endif

                                    @if($doc->observaciones)
                                        <div class="text-xs text-slate-500 mt-1 break-words">
                                            {{ $doc->observaciones }}
                                        </div>
                                    @endif
                                </td>

                                <td class="px-3 py-3 align-top whitespace-nowrap">
                                    {{ $doc->fecha_documento ? $doc->fecha_documento->format('d/m/Y') : '—' }}
                                </td>

                                <td class="px-3 py-3 align-top whitespace-nowrap">
                                    {{ $doc->fecha_vencimiento ? $doc->fecha_vencimiento->format('d/m/Y') : '—' }}
                                </td>

                                <td class="px-3 py-3 align-top">
                                    @if($doc->vigente)
                                        <span class="inline-flex rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-700">
                                            Sí
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600">
                                            Histórico
                                        </span>
                                    @endif
                                </td>

                                <td class="px-3 py-3 align-top">
                                    @if($doc->estatus_validacion === 'validado')
                                        <span class="inline-flex rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-700">
                                            Validado
                                        </span>
                                    @elseif($doc->estatus_validacion === 'rechazado')
                                        <span class="inline-flex rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-700">
                                            Rechazado
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-yellow-100 px-2 py-1 text-xs font-medium text-yellow-700">
                                            Pendiente
                                        </span>
                                    @endif

                                    @if($doc->validado_en)
                                        <div class="text-xs text-slate-500 mt-1">
                                            {{ $doc->validado_en->format('d/m/Y H:i') }}
                                            @if($doc->validador)
                                                <span class="block">{{ $doc->validador->name }}</span>
                                            @endif
                                        </div>
                                    @endif
                                    @if($doc->motivo_rechazo)
                                        <p class="mt-1 max-w-64 whitespace-pre-wrap break-words text-xs text-red-700">{{ $doc->motivo_rechazo }}</p>
                                    @endif
                                </td>

                                <td class="px-3 py-3 align-top">
                                    @if($fileUrl)
                                        <a href="{{ $fileUrl }}"
                                           target="_blank"
                                           class="text-blue-600 hover:underline">
                                            Ver archivo
                                        </a>

                                        @if($doc->mime_type)
                                            <div class="text-xs text-slate-500 mt-1 break-all">
                                                {{ $doc->mime_type }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <td class="px-3 py-3 align-top">
                                    <div class="flex items-center gap-2 whitespace-nowrap">
                                        @can(\App\Http\Controllers\EmpleadoDocumentoController::PERMISO_VALIDAR_DOCUMENTOS)
                                            @if($doc->vigente && $doc->archivo_path && $doc->estatus_validacion === 'pendiente')
                                                <form method="POST" action="{{ route('empleados.documentos.revisar', [$empleado, $doc]) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" name="decision" value="validado"
                                                            title="Validar" aria-label="Validar"
                                                            class="inline-flex items-center justify-center rounded-lg border border-green-300 p-2 text-green-700 hover:bg-green-50">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M20 6 9 17l-5-5" />
                                                        </svg>
                                                    </button>
                                                </form>
                                                <button type="button"
                                                        data-rechazar-toggle="{{ $doc->id }}"
                                                        aria-expanded="false"
                                                        aria-controls="rechazo-doc-{{ $doc->id }}"
                                                        title="Rechazar" aria-label="Rechazar"
                                                        class="inline-flex items-center justify-center rounded-lg border border-amber-300 p-2 text-amber-700 hover:bg-amber-50">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M18 6 6 18" />
                                                        <path d="m6 6 12 12" />
                                                    </svg>
                                                </button>
                                            @endif
                                        @endcan

                                        <form method="POST"
                                              action="{{ route('empleados.documentos.destroy', [$empleado, $doc]) }}"
                                              onsubmit="return confirm('¿Seguro que deseas eliminar este documento?');">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    title="Eliminar" aria-label="Eliminar"
                                                    class="inline-flex items-center justify-center rounded-lg border border-red-300 p-2 text-red-600 hover:bg-red-50">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M3 6h18" />
                                                    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                                                    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                                                    <line x1="10" x2="10" y1="11" y2="17" />
                                                    <line x1="14" x2="14" y1="11" y2="17" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>

                                    @can(\App\Http\Controllers\EmpleadoDocumentoController::PERMISO_VALIDAR_DOCUMENTOS)
                                        @if($doc->vigente && $doc->archivo_path && $doc->estatus_validacion === 'pendiente')
                                            <form id="rechazo-doc-{{ $doc->id }}" method="POST" action="{{ route('empleados.documentos.revisar', [$empleado, $doc]) }}" class="hidden mt-2 w-56 space-y-2">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="decision" value="rechazado">
                                                <label for="motivo-rechazo-{{ $doc->id }}" class="block text-xs font-medium text-slate-700">Motivo del rechazo</label>
                                                <textarea id="motivo-rechazo-{{ $doc->id }}" name="motivo_rechazo" required maxlength="1000" rows="2"
                                                          class="w-full rounded-lg border-slate-300 text-xs"></textarea>
                                                <div class="flex items-center gap-2">
                                                    <button type="submit" class="rounded-lg bg-red-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-800">
                                                        Confirmar rechazo
                                                    </button>
                                                    <button type="button" data-rechazar-cerrar="{{ $doc->id }}" class="rounded-lg border border-slate-300 px-2 py-1 text-xs text-slate-600 hover:bg-slate-50">
                                                        Cancelar
                                                    </button>
                                                </div>
                                            </form>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-4 py-8 text-sm text-slate-500 bg-white">
                Este empleado todavía no tiene documentos cargados.
            </div>
        @endif
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('modal-documento');
        const abrir = document.getElementById('abrir-modal-documento');
        abrir?.addEventListener('click', () => modal.showModal());
        document.getElementById('cerrar-modal-documento')?.addEventListener('click', () => modal.close());
        document.getElementById('cancelar-modal-documento')?.addEventListener('click', () => modal.close());
        modal?.addEventListener('click', event => { if (event.target === modal) modal.close(); });
        if (@json($errors->any() && old('_formulario') === 'documento')) modal?.showModal();
        document.querySelectorAll('[data-rechazar-toggle]').forEach((boton) => {
            boton.addEventListener('click', () => {
                const docId = boton.dataset.rechazarToggle;
                const form = document.getElementById(`rechazo-doc-${docId}`);
                if (!form) return;
                const abierto = !form.classList.toggle('hidden');
                boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
                if (abierto) {
                    document.getElementById(`motivo-rechazo-${docId}`)?.focus();
                }
            });
        });
        document.querySelectorAll('[data-rechazar-cerrar]').forEach((boton) => {
            boton.addEventListener('click', () => {
                const docId = boton.dataset.rechazarCerrar;
                const form = document.getElementById(`rechazo-doc-${docId}`);
                const toggle = document.querySelector(`[data-rechazar-toggle="${docId}"]`);
                form?.classList.add('hidden');
                toggle?.setAttribute('aria-expanded', 'false');
            });
        });
        const todos = document.getElementById('seleccionar-todos-documentos');
        const opciones = Array.from(document.querySelectorAll('.seleccion-documento:not(:disabled)'));
        if (!todos) return;
        const actualizar = function () {
            const seleccionados = opciones.filter(opcion => opcion.checked).length;
            todos.checked = opciones.length > 0 && seleccionados === opciones.length;
            todos.indeterminate = seleccionados > 0 && seleccionados < opciones.length;
        };
        todos.addEventListener('change', function () { opciones.forEach(opcion => { opcion.checked = todos.checked; }); actualizar(); });
        opciones.forEach(opcion => opcion.addEventListener('change', actualizar));
    });
</script>
