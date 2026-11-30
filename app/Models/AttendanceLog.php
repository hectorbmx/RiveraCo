<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AttendanceLog extends Model
{
    protected $fillable = [
        'attendance_device_id',
        'device_uid',
        'enroll_id',
        'state',
        'type',
        'checked_at'
    ];

    protected $casts = [
        'checked_at' => 'datetime'
    ];

    public function device()
    {
        return $this->belongsTo(AttendanceDevice::class, 'attendance_device_id');
    }

    public function scopeWithDeviceUser(Builder $query): Builder
    {
        return $query->addSelect([
            'device_user_id' => AttendanceUser::query()->select('id')
                ->whereColumn('attendance_users.attendance_device_id', 'attendance_logs.attendance_device_id')
                ->whereColumn('attendance_users.enroll_id', 'attendance_logs.enroll_id'),
        ])->with(['device', 'user']);
    }

    public function user()
    {
        return $this->belongsTo(AttendanceUser::class, 'device_user_id');
    }
}
