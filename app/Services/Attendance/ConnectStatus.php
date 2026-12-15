<?php

namespace App\Services\Attendance;

use App\Models\AttendanceDevice;
use App\Models\AttendanceLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ConnectStatus
{
    private static function key(AttendanceDevice $device): string
    {
        return 'attendance:contact:'.$device->id.':'.hash('sha256', $device->connect_token_hash);
    }

    public static function recordContact(AttendanceDevice $device): void
    {
        // A cache outage must not interrupt the clock's uploads.
        rescue(fn () => Cache::put(self::key($device), now()->timestamp, now()->addDays(7)));
    }

    public static function forDevices(Collection $devices): array
    {
        $linked = $devices->filter(fn ($device) => $device->is_active && $device->usesConnect());
        if ($linked->isEmpty()) {
            return [];
        }

        $latest = AttendanceLog::query()->whereIn('attendance_device_id', $linked->pluck('id'))
            ->groupBy('attendance_device_id')
            ->selectRaw('attendance_device_id, MAX(checked_at) AS latest')
            ->pluck('latest', 'attendance_device_id');
        $now = CarbonImmutable::now();
        $next = $now->startOfMinute()->addMinutes(5 - $now->minute % 5);
        $format = fn ($ts) => $ts ? $now->setTimestamp($ts)->format('d/m/Y H:i:s') : null;

        return $linked->map(function ($device) use ($latest, $now, $next, $format) {
            $sync = $device->connect_sync;
            $success = $sync['last_success'] ?? null;
            $seen = rescue(fn () => Cache::get(self::key($device)));
            $pending = ($sync['status'] ?? null) === 'pending';

            return [
                'id' => $device->id,
                'name' => $device->name,
                'contact' => $format($seen),
                'online' => $seen && $seen >= $now->timestamp - 300,
                'status' => $sync['status'] ?? null,
                'from' => $format($sync['from'] ?? null),
                'to' => $format($sync['to'] ?? null),
                'success' => $format($success['at'] ?? null),
                'through' => $format($success['to'] ?? null),
                'confirmed' => $success['records'] ?? (($sync['status'] ?? null) === 'completed' ? $sync['records'] : null),
                'inserted' => $success['inserted'] ?? null,
                'latest' => isset($latest[$device->id])
                    ? CarbonImmutable::parse($latest[$device->id])->format('d/m/Y H:i:s') : null,
                'next' => $pending ? null : $next->format('H:i'),
            ];
        })->values()->all();
    }
}
