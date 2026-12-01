@if($syncDevices->isNotEmpty())
    <form method="POST" action="{{ route('attendance.logs.sync') }}" class="flex flex-wrap items-center gap-2"
          x-data="{ syncing: false }" @submit="syncing = true">
        @csrf
        <input type="hidden" name="device_id" value="{{ $deviceId }}">
        <input type="hidden" name="employee_id" value="{{ $employeeId }}">
        <input type="hidden" name="from" value="{{ $from }}">
        <input type="hidden" name="to" value="{{ $to }}">
        @if($syncDevices->count() > 1)
            <select name="sync_device_id" aria-label="Checador a sincronizar" class="rounded-lg border-slate-300 text-sm" required>
                @foreach($syncDevices as $syncDevice)
                    <option value="{{ $syncDevice->id }}" @disabled(!$localSyncAvailable && !$syncDevice->usesConnect())>
                        {{ $syncDevice->name }}
                    </option>
                @endforeach
            </select>
        @else
            <input type="hidden" name="sync_device_id" value="{{ $syncDevices->first()->id }}">
        @endif
        <button type="submit" @disabled(!$manualSyncAvailable) :disabled="syncing || {{ $manualSyncAvailable ? 'false' : 'true' }}"
                class="rounded-lg bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white hover:bg-[#17396B] disabled:opacity-50"
                x-text="syncing ? 'Bajando registros…' : 'Bajar registros recientes'">
            Bajar registros recientes
        </button>
        @unless($manualSyncAvailable)
            <p class="text-sm text-slate-500">Registra la serie y genera un token de SIRICO Connect para el checador.</p>
        @endunless
    </form>
    @foreach ($syncDevices as $syncDevice)
        @if ($syncDevice->usesConnect() && ($sync = $syncDevice->connect_sync))
            <p class="mt-2 text-sm text-slate-600">
                {{ $syncDevice->name }} ·
                @switch($sync['status'])
                    @case('pending')
                        Pendiente de SIRICO Connect.
                        <a class="font-medium underline" href="{{ request()->fullUrl() }}">Actualizar estado</a>
                        @break
                    @case('completed')
                        Sincronización completada. {{ $sync['records'] }} checadas confirmadas.
                        @break
                    @case('failed')
                        SIRICO Connect no pudo leer el reloj. Revisa el estado en la PC.
                        @break
                @endswitch
            </p>
        @endif
    @endforeach
@endif
