{{-- MODAL FACTURAS RELACIONADAS --}}
<div x-show="openRelacion"
     x-cloak
     @keydown.escape.window="if (openRelacion) closeRelacionModal()"
     class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 px-4">

    <div @click.away="closeRelacionModal()"
         role="dialog" aria-modal="true" aria-labelledby="selector-facturas-titulo"
         class="max-h-[90vh] w-full max-w-5xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-xl">

        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200">
            <div>
                <h2 id="selector-facturas-titulo" class="text-lg font-semibold text-slate-900"
                    x-text="modoAnticipo ? 'Seleccionar CFDI de anticipo' : 'Seleccionar facturas relacionadas'"></h2>
                <p class="text-sm text-slate-500">
                    <span x-show="modoAnticipo">Elige el CFDI de ingreso que ampara el anticipo del cliente.</span>
                    <span x-show="!modoAnticipo">Busca CFDI emitidos desde Facturapi o descargados del SAT.</span>
                </p>
            </div>

            <button type="button"
                    @click="closeRelacionModal()"
                    aria-label="Cerrar selector de facturas" class="text-slate-400 hover:text-slate-600">
                ×
            </button>
        </div>

        <div class="p-6 space-y-4">
            <div class="flex flex-col md:flex-row gap-3">
                <input type="text"
                       x-ref="buscarFacturaRelacionada"
                       aria-label="Buscar factura relacionada"
                       x-model="relacionSearch"
                       maxlength="120"
                       @keydown.enter.prevent="fetchRelacionables()"
                       @input.debounce.350ms="fetchRelacionables()"
                       placeholder="Buscar por UUID, RFC, cliente, serie, folio..."
                       class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">

                <button type="button"
                        @click="fetchRelacionables()"
                        class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Buscar
                </button>
            </div>

            <div class="min-h-[260px] max-h-[430px] overflow-y-auto border border-slate-200 rounded-xl">
                <div x-show="relacionLoading" class="px-4 py-6 text-sm text-slate-500">
                    Buscando facturas...
                </div>

                <div x-show="!relacionLoading && (relacionError || relacionResults.length === 0)" class="px-4 py-6 text-sm text-slate-500">
                    <span role="status" x-text="relacionError || 'Sin facturas disponibles para relacionar.'"></span>
                </div>

                <table x-show="!relacionLoading && relacionResults.length > 0" class="w-full text-sm">
                    <thead class="sticky top-0 bg-[#0B265A] text-white">
                        <tr class="text-xs uppercase">
                            <th class="px-4 py-3 text-left">Factura</th>
                            <th class="px-4 py-3 text-left">Receptor</th>
                            <th class="px-4 py-3 text-left">UUID</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Acción</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        <template x-for="factura in relacionResults" :key="`${factura.source}-${factura.id}`">
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">
                                        <span x-text="factura.serie || 'S/S'"></span>-<span x-text="factura.folio || factura.id"></span>
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        <span x-text="factura.fecha_formateada || factura.fecha || '-'"></span>
                                        <span class="mx-1">/</span>
                                        <span x-text="factura.source_label"></span>
                                    </div>
                                    <div x-show="modoAnticipo" class="text-xs text-slate-500"
                                         x-text="factura.emisor_nombre || factura.emisor_rfc || ''"></div>
                                </td>

                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900" x-text="factura.receptor_nombre || '-'"></div>
                                    <div class="text-xs text-slate-500" x-text="factura.receptor_rfc || '-'"></div>
                                </td>

                                <td class="px-4 py-3">
                                    <div class="font-mono text-xs text-slate-600 break-all" x-text="factura.uuid"></div>
                                </td>

                                <td class="px-4 py-3 text-right">
                                    <div class="font-semibold text-slate-900" x-text="money(factura.total || 0)"></div>
                                    <div class="text-xs text-slate-500" x-text="factura.moneda || 'MXN'"></div>
                                </td>

                                <td class="px-4 py-3 text-right">
                                    <button type="button"
                                            @click="toggleRelacionada(factura)"
                                            class="rounded-lg px-3 py-1.5 text-xs font-semibold"
                                            :class="isRelacionada(factura.uuid) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-indigo-600 text-white hover:bg-indigo-700'">
                                        <span x-text="isRelacionada(factura.uuid) ? 'Seleccionada' : 'Seleccionar'"></span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            @unless($soloAnticipo ?? false)
            <div x-show="!modoAnticipo" class="flex items-center justify-between gap-4">
                <div class="text-sm text-slate-500">
                    <span x-text="selectedRelacionadas.length"></span>
                    factura(s) seleccionada(s)
                </div>

                <div class="flex items-center gap-3">
                    <button type="button"
                            @click="clearRelacionadas()"
                            class="rounded-xl border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                        Limpiar
                    </button>
                    <button type="button"
                            @click="closeRelacionModal()"
                            class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Usar seleccionadas
                    </button>
                </div>
            </div>
            @endunless
        </div>
    </div>
</div>
<script>
function selectorFacturasRelacionadas(url, filtros) {
    return {
        openRelacion: false,
        modoAnticipo: false,
        relacionSearch: '',
        relacionLoading: false,
        relacionResults: [],
        relacionError: '',
        relacionSolicitud: null,
        relacionDisparador: null,

        abrirSelectorRelacion(anticipo = false) {
            this.relacionDisparador = document.activeElement;
            this.modoAnticipo = anticipo;
            this.relacionSearch = '';
            this.openRelacion = true;
            this.fetchRelacionables();
            this.$nextTick(() => this.$refs.buscarFacturaRelacionada?.focus());
        },

        closeRelacionModal() {
            this.relacionSolicitud?.abort();
            this.openRelacion = false;
            this.$nextTick(() => this.relacionDisparador?.focus());
        },

        async fetchRelacionables() {
            this.relacionSolicitud?.abort();
            this.relacionResults = [];
            this.relacionError = '';
            const params = new URLSearchParams(filtros.call(this));
            const busqueda = this.relacionSearch.trim();
            if (busqueda) params.set('q', busqueda);

            const solicitud = new AbortController();
            this.relacionSolicitud = solicitud;
            this.relacionLoading = true;
            try {
                const response = await fetch(url + '?' + params.toString(), {
                    headers: { Accept: 'application/json' },
                    signal: solicitud.signal,
                });
                if (!response.ok) throw new Error();
                const payload = await response.json();
                if (!solicitud.signal.aborted) this.relacionResults = payload.data || [];
            } catch {
                if (!solicitud.signal.aborted) this.relacionError = 'No se pudieron cargar las facturas. Intenta de nuevo.';
            } finally {
                if (!solicitud.signal.aborted) this.relacionLoading = false;
            }
        },
    };
}
</script>
