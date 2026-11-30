<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceUser extends Model
{
    use HasFactory;

        protected $fillable = ['attendance_device_id','device_uid','enroll_id','name','cardno'];

        public function empleado(): BelongsTo
        {
            return $this->belongsTo(Empleado::class, 'empleado_id', 'id_Empleado');
        }

        public function getDisplayNameAttribute(): ?string
        {
            return $this->empleado?->nombre_completo ?: $this->name;
        }

        public function device()
        {
            return $this->belongsTo(AttendanceDevice::class, 'attendance_device_id');
        }

}
