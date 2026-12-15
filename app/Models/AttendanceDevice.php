<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttendanceDevice extends Model
{
    use HasFactory;

    private const CONNECT_INITIAL_DAYS = 30;
    private const CONNECT_WINDOW_SECONDS = 86400;
    private const CONNECT_OVERLAP_SECONDS = 300;

    protected $fillable = ['name', 'ip', 'port', 'serial', 'is_active', 'driver'];

    protected $hidden = ['connect_token_hash'];

    protected $casts = ['connect_sync' => 'array'];

    public const DRIVERS = [
        'zk' => 'ZKTeco',
        'dahua_sdk' => 'Dahua por NetSDK',
        'dahua' => 'Dahua por CGI',
    ];

    public function checkpoint(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AttendanceDeviceCheckpoint::class);
    }

    public function usesConnect(): bool
    {
        return $this->driver === 'dahua_sdk' && filled($this->serial) && filled($this->connect_token_hash);
    }

    /** True if queued, false if already pending, null if no longer eligible. */
    public function requestConnectSync(bool $automatic = false): ?bool
    {
        return DB::transaction(function () use ($automatic) {
            $current = self::query()->lockForUpdate()->find($this->getKey());
            if (! $current?->is_active || ! $current->usesConnect()) {
                return null;
            }

            $now = CarbonImmutable::now();
            $sync = $current->connect_sync;
            // Only a manual retry may replace an old request. Connect finishes by UUID.
            if (($sync['status'] ?? null) === 'pending'
                && ($automatic || ($sync['requested_at'] ?? $sync['to']) > $now->timestamp - 900)) {
                return false;
            }

            $from = $current->connectWindowStart($now);
            $current->connect_sync = [
                'id' => (string) Str::uuid(),
                'status' => 'pending',
                'requested_at' => $now->timestamp,
                'inserted' => 0,
                'last_success' => $sync['last_success'] ?? null,
                'from' => $from,
                'to' => min($now->timestamp, $from + self::CONNECT_WINDOW_SECONDS),
            ];
            $current->save();

            return true;
        });
    }

    private function connectWindowStart(CarbonImmutable $now): int
    {
        $sync = $this->connect_sync;
        if (isset($sync['requested_at'])) {
            // A failed or interrupted upload may already have inserted some rows.
            return $sync['status'] === 'completed'
                ? $sync['to'] - self::CONNECT_OVERLAP_SECONDS
                : $sync['from'];
        }

        // Legacy requests only covered the latest day. A recent mark can hide a gap.
        $last = AttendanceLog::query()->where('attendance_device_id', $this->getKey())->max('checked_at');
        $start = $now->subDays(self::CONNECT_INITIAL_DAYS)->timestamp;

        return $last === null ? $start
            : min($start, CarbonImmutable::parse($last)->timestamp - self::CONNECT_OVERLAP_SECONDS);
    }
}
