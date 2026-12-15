<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AttendanceDevice;
use App\Models\AttendanceLog;
use App\Models\AttendanceUser;
use App\Services\Attendance\ConnectStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceIngestController extends Controller
{
    public function pending(string $serial, Request $request): JsonResponse
    {
        $sync = $this->device($serial, $request)->connect_sync;

        return response()->json(['sync' => ($sync['status'] ?? null) === 'pending' ? [
            'id' => $sync['id'],
            'from' => $sync['from'],
            'to' => $sync['to'],
        ] : null])->header('Cache-Control', 'no-store');
    }

    public function finish(string $serial, string $syncId, Request $request): JsonResponse
    {
        return DB::transaction(function () use ($serial, $syncId, $request) {
            $device = $this->device($serial, $request, lock: true);
            $data = $request->validate([
                'status' => ['required', 'in:completed,failed'],
                'records' => ['required_if:status,completed', 'nullable', 'integer', 'min:0'],
            ]);
            $sync = $device->connect_sync;
            abort_unless(($sync['id'] ?? null) === $syncId, 409);

            if ($sync['status'] === 'pending') {
                if ($data['status'] === 'completed') {
                    $sync['last_success'] = [
                        'at' => now()->timestamp,
                        'inserted' => $sync['inserted'] ?? null,
                        'records' => (int) $data['records'],
                        'to' => $sync['to'],
                    ];
                }
                $device->connect_sync = array_merge($sync, [
                    'status' => $data['status'],
                    'records' => $data['records'] ?? null,
                ]);
                $device->save();
            }

            return response()->json(['ok' => true]);
        });
    }

    public function ingest(string $serial, Request $request): JsonResponse
    {
        return DB::transaction(function () use ($serial, $request) {
            $device = $this->device($serial, $request, lock: true);
            $data = $request->validate([
                'logs' => ['present', 'array', 'max:250'],
                'logs.*.device_uid' => ['required', 'integer', 'between:0,4294967295'],
                'logs.*.enroll_id' => ['required', 'integer', 'between:1,4294967295'],
                'logs.*.checked_at' => ['required', 'date_format:Y-m-d H:i:s'],
                'users' => ['sometimes', 'array', 'max:250'],
                'users.*.device_uid' => ['required', 'integer', 'between:0,4294967295'],
                'users.*.enroll_id' => ['required', 'integer', 'between:1,4294967295'],
                'users.*.name' => ['nullable', 'string', 'max:150'],
            ]);
            $logs = collect($data['logs']);
            $existing = $logs->isEmpty() ? collect() : AttendanceLog::query()
                ->where('attendance_device_id', $device->id)
                ->whereIn('device_uid', $logs->pluck('device_uid')->unique()->values())
                ->whereBetween('checked_at', [$logs->min('checked_at'), $logs->max('checked_at')])
                ->get(['device_uid', 'checked_at'])
                ->keyBy(fn (AttendanceLog $log) => $log->device_uid.':'.$log->checked_at->toDateTimeString());

            $now = now();
            $rows = $logs
                ->unique(fn (array $log) => $log['device_uid'].':'.$log['checked_at'])
                ->reject(fn (array $log) => $existing->has($log['device_uid'].':'.$log['checked_at']))
                ->map(fn (array $log) => [
                    'attendance_device_id' => $device->id,
                    'device_uid' => $log['device_uid'],
                    'enroll_id' => $log['enroll_id'],
                    'checked_at' => $log['checked_at'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();
            AttendanceLog::query()->insert($rows);
            // Count actual inserts, including multiple batches but excluding retries.
            $sync = $device->connect_sync;
            if ($rows && ($sync['status'] ?? null) === 'pending' && isset($sync['inserted'])) {
                $sync['inserted'] += count($rows);
                $device->connect_sync = $sync;
                $device->save();
            }

            foreach ($data['users'] ?? [] as $entry) {
                $name = $entry['name'] ?? null;
                $user = AttendanceUser::firstOrCreate(
                    ['attendance_device_id' => $device->id, 'enroll_id' => $entry['enroll_id']],
                    ['device_uid' => $entry['device_uid'], 'name' => $name],
                );
                if ($user->name === null && $name !== null) {
                    $user->update(['name' => $name]);
                }
            }

            return response()->json([
                'ok' => true,
                'device_id' => $device->id,
                'received_logs' => $logs->count(),
                'inserted_logs' => count($rows),
            ]);
        });
    }

    private function device(string $serial, Request $request, bool $lock = false): AttendanceDevice
    {
        $token = $request->header('X-Device-Token');
        abort_unless(is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token), 401);

        $device = AttendanceDevice::query()->where('serial', $serial)->where('is_active', true)
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();
        abort_unless($device?->usesConnect()
            && hash_equals($device->connect_token_hash, hash('sha256', $token)), 401);

        ConnectStatus::recordContact($device);

        return $device;
    }
}
