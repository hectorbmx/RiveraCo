<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceDevice extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'ip', 'port', 'serial', 'is_active', 'driver'];

    public const DRIVERS = [
        'zk' => 'ZKTeco',
        'dahua_sdk' => 'Dahua por NetSDK',
        'dahua' => 'Dahua por CGI',
    ];

    public function checkpoint(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AttendanceDeviceCheckpoint::class);
    }

}
