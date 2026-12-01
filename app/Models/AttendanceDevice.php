<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceDevice extends Model
{
    use HasFactory;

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
}
