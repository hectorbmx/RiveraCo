@inject('notificationRecipients', 'App\Services\NotificationRecipients')

<section class="space-y-3 rounded-lg border border-slate-200 bg-white p-4" aria-labelledby="campana-empresa">
    <h3 id="campana-empresa" class="font-semibold text-slate-900">Notificaciones de la campana</h3>
    @if ($notificationRecipients->available())
        @php
            $rules = $notificationRecipients->rules();
            $webRoles = \Spatie\Permission\Models\Role::where('guard_name', 'web')->orderBy('name')->pluck('name', 'id');
        @endphp
        <p class="text-sm text-slate-600">Los cambios aplican a los avisos nuevos. Las excepciones se administran en Permisos del usuario.</p>
        @foreach (config('notification_recipients') as $event => $notice)
            @php($selected = $rules->get($event))
            <details class="rounded-md border border-slate-200 px-3 py-2">
                <summary class="cursor-pointer text-sm font-semibold text-slate-900">
                    {{ $notice['label'] }}
                    <span class="ml-2 font-normal text-slate-600">
                        @if (!empty($notice['pending']))
                            Pendiente de integrar
                        @elseif (is_array($selected))
                            {{ $webRoles->only($selected)->implode(', ') ?: 'Sin roles asignados' }}
                            · {{ $notificationRecipients->resolve($event, [])->count() }} destinatarios potenciales
                        @else
                            {{ $notice['current'] }}
                        @endif
                    </span>
                </summary>
                @if (empty($notice['pending']) && empty($notice['personal']))
                    <form method="POST" action="{{ route('empresa_config.notifications.update', $event) }}"
                          class="mt-3 space-y-3" x-data="{ mode: @js(is_array($selected) ? 'roles' : 'default') }">
                        @csrf
                        @method('PUT')
                        <label class="block text-sm">
                            Regla
                            <select name="mode" x-model="mode" class="ml-2 rounded-md border-slate-300 text-sm">
                                <option value="default" @selected(!is_array($selected))>Usar regla actual</option>
                                <option value="roles" @selected(is_array($selected))>Elegir roles</option>
                            </select>
                        </label>
                        <fieldset x-show="mode === 'roles'" :disabled="mode !== 'roles'" class="flex flex-wrap gap-x-4 gap-y-2">
                            <legend class="mb-1 text-sm text-slate-600">Roles que reciben este aviso</legend>
                            @foreach ($webRoles as $roleId => $roleName)
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="roles[]" value="{{ $roleId }}" @checked(in_array($roleId, $selected ?? []))>
                                    {{ $roleName }}
                                </label>
                            @endforeach
                        </fieldset>
                        <button class="rounded-md bg-[#0B265A] px-3 py-2 text-sm font-semibold text-white">Guardar regla</button>
                    </form>
                @elseif (!empty($notice['personal']))
                    <p class="mt-2 text-sm text-slate-600">El destinatario se determina en cada trámite. Puede excluirse desde Permisos del usuario.</p>
                @endif
            </details>
        @endforeach
    @else
        <p class="text-sm text-slate-600">La configuración de destinatarios estará disponible al aplicar la migración.</p>
    @endif
</section>
