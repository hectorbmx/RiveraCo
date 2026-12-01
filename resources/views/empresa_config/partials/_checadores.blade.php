<section x-show="tab === 'checadores'" x-cloak class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold text-gray-900">Checadores</h2>
        <a href="{{ route('attendance.logs.index') }}" class="text-sm font-medium text-[#0B265A] hover:underline">Ver checadas</a>
    </div>

    @if ($credentials = session('attendance_connect_token'))
        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-gray-900">
            <label for="attendance-connect-token" class="font-semibold">Token de SIRICO Connect para {{ $credentials['device'] }}</label>
            <p class="my-1">Cópialo al campo Token de checadas de SIRICO Connect. Se muestra una sola vez.</p>
            <input id="attendance-connect-token" readonly value="{{ $credentials['token'] }}" class="w-full rounded-lg border-gray-300 font-mono">
        </div>
    @endif

    <div class="overflow-x-auto rounded-xl border border-gray-200">
        <table class="w-full text-left text-sm">
            <thead class="bg-[#0B265A] text-white">
                <tr>
                    <th scope="col" class="px-4 py-3">Equipo</th>
                    <th scope="col" class="px-4 py-3">Conexión</th>
                    <th scope="col" class="px-4 py-3">IP y puerto</th>
                    <th scope="col" class="px-4 py-3">Número de serie</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3">Última sincronización</th>
                    <th scope="col" class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($attendanceDevices as $device)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $device->name }}</div>
                            <div class="text-xs text-gray-500">ID {{ $device->id }}</div>
                        </td>
                        <td class="px-4 py-3">{{ \App\Models\AttendanceDevice::DRIVERS[$device->driver ?? 'zk'] ?? $device->driver }}</td>
                        <td class="whitespace-nowrap px-4 py-3 font-mono">
                            {{ str_contains($device->ip, ':') ? '[' . $device->ip . ']' : $device->ip }}:{{ $device->port }}
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('empresa_config.checadores.serial', $device) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input name="registered_serial" value="{{ $device->serial }}" maxlength="64" placeholder="Sin serie"
                                    aria-label="Número de serie de {{ $device->name }}" class="w-44 rounded-lg border-gray-300 font-mono text-sm">
                                <button type="submit" class="font-medium text-[#0B265A] hover:underline">Guardar</button>
                            </form>
                            @if ($device->driver === 'dahua_sdk' && filled($device->serial))
                                <form method="POST" action="{{ route('empresa_config.checadores.connect-token', $device) }}" class="mt-2">
                                    @csrf
                                    <button type="submit" class="text-sm font-medium text-[#0B265A] hover:underline">
                                        {{ $device->usesConnect() ? 'Renovar token de Connect' : 'Generar token de Connect' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span @class(['rounded-full px-2 py-1 text-xs font-medium', 'bg-green-100 text-green-800' => $device->is_active, 'bg-gray-100 text-gray-700' => !$device->is_active])>
                                {{ $device->is_active ? 'Activo' : 'Inactivo' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $device->checkpoint?->last_timestamp ?? 'Sin sincronizar' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <a class="font-medium text-[#0B265A] hover:underline" href="{{ route('attendance.logs.index', ['device_id' => $device->id]) }}">Ver checadas</a>
                            <form method="POST" action="{{ route('empresa_config.checadores.status', $device) }}" class="ml-3 inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" name="is_active" value="{{ $device->is_active ? 0 : 1 }}" class="font-medium text-[#0B265A] hover:underline">
                                    {{ $device->is_active ? 'Desactivar' : 'Activar' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Todavía no hay checadores registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <form method="POST" action="{{ route('empresa_config.checadores.store') }}" class="space-y-4 rounded-xl border border-gray-200 p-4">
        @csrf
        <h3 class="font-semibold text-gray-900">Registrar checador</h3>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <label class="block text-sm font-medium text-gray-700">
                Nombre
                <input name="name" value="{{ old('name') }}" maxlength="100" required class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label class="block text-sm font-medium text-gray-700">
                Conexión
                <select name="driver" required class="mt-1 w-full rounded-lg border-gray-300">
                    <option value="">Selecciona una conexión</option>
                    @foreach (\App\Models\AttendanceDevice::DRIVERS as $driver => $label)
                        <option value="{{ $driver }}" @selected(old('driver') === $driver)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-gray-700">
                Dirección IP
                <input name="ip" value="{{ old('ip') }}" maxlength="45" required class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label class="block text-sm font-medium text-gray-700">
                Puerto
                <input type="number" name="port" value="{{ old('port') }}" min="1" max="65535" required class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label class="block text-sm font-medium text-gray-700">
                Número de serie
                <input name="serial" value="{{ old('serial') }}" maxlength="64" class="mt-1 w-full rounded-lg border-gray-300 font-mono">
            </label>
        </div>
        <button type="submit" class="rounded-lg bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white hover:bg-[#17396B]">Registrar checador</button>
    </form>
</section>
