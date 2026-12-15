<?php

namespace App\Console\Commands;

use App\Models\AttendanceDevice;
use Illuminate\Console\Command;

class RequestAttendanceConnectSync extends Command
{
    protected $signature = 'attendance:request-connect-sync';
    protected $description = 'Solicita checadas a los dispositivos activos vinculados con SIRICO Connect';

    public function handle(): int
    {
        $devices = AttendanceDevice::query()
            ->where('driver', 'dahua_sdk')
            ->where('is_active', true)
            ->whereNotNull('serial')
            ->whereNotNull('connect_token_hash')
            ->select('id')->lazyById();

        $queued = $pending = 0;
        foreach ($devices as $device) {
            $result = $device->requestConnectSync(automatic: true);
            if ($result === true) {
                $queued++;
            } elseif ($result === false) {
                $pending++;
            }
        }

        $this->info("Solicitudes nuevas: {$queued}. Ya pendientes: {$pending}.");

        return self::SUCCESS;
    }
}
