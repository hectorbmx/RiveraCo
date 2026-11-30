<?php

namespace App\Console\Commands;

use App\Models\AttendanceDevice;
use App\Models\AttendanceDeviceCheckpoint;
use App\Models\AttendanceLog;
use App\Models\AttendanceUser;
use App\Services\Attendance\DahuaDeviceClient;
use App\Services\Attendance\DahuaSdkClient;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AttendanceDahuaSync extends Command
{
    protected $signature = 'attendance:dahua-sync {deviceId}
        {--dry-run : Consulta sin guardar checadas ni mover el punto de sincronización}
        {--days=1 : Días de historial para la primera sincronización}';

    protected $description = 'Sincroniza checadas de un reloj Dahua por CGI o NetSDK';

    public function handle(DahuaDeviceClient $cgi, DahuaSdkClient $sdk): int
    {
        $device = AttendanceDevice::query()
            ->whereIn('driver', ['dahua', 'dahua_sdk'])->where('is_active', true)->find($this->argument('deviceId'));

        if (! $device) {
            $this->error('El dispositivo indicado no es un Dahua activo.');

            return self::FAILURE;
        }

        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 90]]);
        if ($days === false) {
            $this->error('Indica entre 1 y 90 días para la primera sincronización.');

            return self::FAILURE;
        }

        $checkpoint = AttendanceDeviceCheckpoint::query()
            ->where('attendance_device_id', $device->id)->value('last_timestamp');
        $end = CarbonImmutable::now()->startOfSecond();
        $start = $checkpoint ? CarbonImmutable::parse($checkpoint)->subMinutes(5) : $end->subDays($days);

        try {
            $client = $device->driver === 'dahua_sdk' ? $sdk : $cgi;
            $records = $client->fetchAttendance($device->ip, (int) $device->port, $start->timestamp, $end->timestamp);
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Checadas recibidas entre %s y %s: %d.', $start, $end, count($records)));
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $inserted = DB::transaction(function () use ($device, $end, $records) {
            $lockedDevice = AttendanceDevice::query()->lockForUpdate()->findOrFail($device->id);
            if (! $lockedDevice->is_active) {
                return 0;
            }
            $checkpoint = AttendanceDeviceCheckpoint::firstOrCreate(['attendance_device_id' => $device->id]);
            $inserted = 0;
            $now = now();
            $users = [];
            foreach (array_chunk($records, 500) as $chunk) {
                $existing = AttendanceLog::query()
                    ->where('attendance_device_id', $device->id)
                    ->whereIn('device_uid', array_unique(array_column($chunk, 'uid')))
                    ->get(['device_uid', 'checked_at'])
                    ->keyBy(fn (AttendanceLog $log) => $log->device_uid.':'.$log->checked_at->toDateTimeString());

                $rows = [];
                foreach ($chunk as $record) {
                    $users[$record['id']] ??= $record['name'];
                    if ($existing->has($record['uid'].':'.$record['timestamp'])) {
                        continue;
                    }

                    $rows[] = [
                        'attendance_device_id' => $device->id,
                        'device_uid' => $record['uid'],
                        'enroll_id' => $record['id'],
                        'state' => null,
                        'type' => $record['type'],
                        'checked_at' => $record['timestamp'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows !== []) {
                    AttendanceLog::query()->insert($rows);
                    $inserted += count($rows);
                }
            }

            foreach ($users as $id => $name) {
                $user = AttendanceUser::firstOrCreate(
                    ['attendance_device_id' => $device->id, 'enroll_id' => $id],
                    ['device_uid' => $id, 'name' => $name],
                );
                if ($name !== null && $user->name === null) {
                    $user->update(['name' => $name]);
                }
            }

            if (! $checkpoint->last_timestamp || $end->gt(CarbonImmutable::parse($checkpoint->last_timestamp))) {
                $checkpoint->update(['last_timestamp' => $end->toDateTimeString()]);
            }

            return $inserted;
        });

        $this->info("Checadas nuevas guardadas: {$inserted}.");

        return self::SUCCESS;
    }
}
