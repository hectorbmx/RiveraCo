@php
    $connectStatus = \App\Services\Attendance\ConnectStatus::forDevices($syncDevices);
    $statusUrl = route('attendance.logs.sync-status', ['device_id' => $deviceId]);
@endphp
@if ($connectStatus)
    <section aria-label="Estado de SIRICO Connect" class="mb-4 space-y-3 print:hidden"
             x-data="{
                devices: @js($connectStatus), busy: false, stale: false, timer: null,
                init() { this.timer = setInterval(() => { if (!document.hidden) this.refresh() }, 30000) },
                destroy() { clearInterval(this.timer) },
                async refresh() {
                    if (this.busy) return
                    this.busy = true
                    try {
                        const result = await fetch(@js($statusUrl), {
                            headers: { Accept: 'application/json' }, cache: 'no-store', signal: AbortSignal.timeout(15000)
                        })
                        if (!result.ok) throw new Error()
                        this.devices = await result.json()
                        this.stale = false
                    } catch { this.stale = true }
                    finally { this.busy = false }
                }
             }" @focus.window="refresh()">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
            <span>Estado de SIRICO Connect · Se actualiza cada 30 segundos</span>
            <button type="button" class="font-semibold underline" :disabled="busy" @click="refresh()"
                    x-text="busy ? 'Actualizando…' : 'Actualizar estado'">Actualizar estado</button>
        </div>
        <p role="alert" x-cloak x-show="stale" class="rounded-lg bg-amber-100 p-3 text-sm text-amber-900">
            No se pudo actualizar el estado. Los datos mostrados pueden estar desactualizados.
        </p>
        <template x-for="device in devices" :key="device.id">
            <article class="rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-900">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-semibold" x-text="device.name"></h2>
                    <span class="rounded-full px-2 py-1 text-xs font-semibold"
                          :class="stale || !device.contact ? 'bg-slate-100 text-slate-700' : device.online ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-900'"
                          x-text="stale ? 'Estado sin actualizar' : !device.contact ? 'Sin contacto registrado' : device.online ? 'Connect en línea' : 'Sin contacto desde hace más de 5 min'"></span>
                    <span class="text-xs text-slate-600" x-show="device.contact" x-text="'Último contacto · ' + device.contact"></span>
                </div>
                <p class="mt-2 font-medium" :class="device.status === 'failed' ? 'text-red-700' : 'text-slate-700'"
                   x-text="device.status === 'failed' ? 'Falló la sincronización. Revisa Connect en la PC.' : device.status === 'pending' ? 'Solicitud pendiente de confirmación' : device.status === 'completed' ? 'Periodo completado' : 'Sin solicitudes'"></p>
                <p class="text-xs text-slate-600" x-show="device.from" x-text="device.from + ' – ' + device.to"></p>
                <dl class="mt-3 grid grid-cols-1 gap-3 border-t border-slate-200 pt-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <dt class="text-xs text-slate-500">Última sincronización correcta</dt>
                        <dd class="font-medium" x-text="device.success ?? 'Sin fecha registrada'"></dd>
                        <dd class="text-xs text-slate-600" x-show="device.through" x-text="'Revisado hasta ' + device.through"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Última checada guardada</dt>
                        <dd class="font-medium" x-text="device.latest ?? 'Sin checadas'"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Último periodo completado</dt>
                        <dd class="font-medium" x-text="device.confirmed === null ? 'Sin datos' : (device.inserted ?? '—') + ' nuevas · ' + device.confirmed + ' confirmadas'"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Próxima solicitud estimada</dt>
                        <dd class="font-medium" x-text="device.next ?? 'Al terminar la pendiente'"></dd>
                    </div>
                </dl>
            </article>
        </template>
    </section>
@endif
