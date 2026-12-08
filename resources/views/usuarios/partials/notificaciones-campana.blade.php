@inject('notificationRecipients', 'App\Services\NotificationRecipients')

<section class="mt-6 space-y-3 rounded-lg border border-slate-200 bg-white p-4" aria-labelledby="campana-usuario">
    <h3 id="campana-usuario" class="font-semibold text-slate-900">Notificaciones de la campana</h3>
    @if ($notificationRecipients->available())
        @php
            $rules = $notificationRecipients->rules();
            $preferences = $notificationRecipients->preferences($usuario);
            $userRoles = $usuario->roles->pluck('name', 'id');
        @endphp
        <form method="POST" action="{{ route('usuarios.notifications.update', $usuario) }}" @submit="saving = true">
            @csrf
            @method('PUT')
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#0B265A] text-white">
                        <tr><th class="p-3">Aviso</th><th class="p-3">Recepción actual</th><th class="p-3">Ajuste individual</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach (config('notification_recipients') as $event => $notice)
                            @continue(!empty($notice['pending']))
                            @php
                                $pref = $preferences->get($event, 'inherit');
                                $selected = $rules->get($event);
                                $matchedRoles = $userRoles->only($selected ?? []);
                            @endphp
                            <tr>
                                <td class="p-3"><label for="campana-{{ $event }}">{{ $notice['label'] }}</label></td>
                                <td class="p-3 text-slate-600">
                                    @if ($pref === 'mute')
                                        Excluido por ajuste individual
                                    @elseif (!$notificationRecipients->eligible($usuario, $notice))
                                        Falta el permiso del trámite
                                    @elseif ($pref === 'receive')
                                        Incluido por ajuste individual
                                    @elseif (is_array($selected))
                                        {{ $matchedRoles->isEmpty() ? 'Sin rol asignado al aviso' : 'Recibe por: '.$matchedRoles->implode(', ') }}
                                    @else
                                        {{ $notice['current'] }}
                                    @endif
                                </td>
                                <td class="p-3">
                                    <select id="campana-{{ $event }}" name="overrides[{{ $event }}]" class="w-full rounded-md border-slate-300 text-sm">
                                        <option value="inherit" @selected($pref === 'inherit')>Heredar regla</option>
                                        @if (empty($notice['personal']))
                                            <option value="receive" @selected($pref === 'receive')>Recibir</option>
                                        @endif
                                        <option value="mute" @selected($pref === 'mute')>No recibir</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button class="mt-3 rounded-md bg-[#0B265A] px-3 py-2 text-sm font-semibold text-white">Guardar notificaciones</button>
        </form>
    @else
        <p class="text-sm text-slate-600">La configuración de destinatarios estará disponible al aplicar la migración.</p>
    @endif
</section>
