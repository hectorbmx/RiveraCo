<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatPagoCancelacionIntento extends Model
{
    protected $table = 'sat_pago_cancelacion_intentos';

    protected $fillable = [
        'solicitado_por', 'motivo', 'sustitucion_uuid', 'fecha_envio', 'estado', 'estado_detectado_en',
    ];

    protected $casts = [
        'fecha_envio' => 'datetime',
        'estado_detectado_en' => 'datetime',
    ];

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitado_por');
    }

    public function etiquetaEstado(): string
    {
        return match ($this->estado) {
            'pending' => 'En espera del receptor',
            'verifying' => 'En verificación',
            'accepted' => 'Aceptada, en espera de cancelación',
            'rejected' => 'Rechazada',
            'expired' => 'Vencida',
            'none' => 'Sin solicitud registrada en el SAT',
            'cancelado' => 'Cancelación confirmada',
            'error_envio' => 'Envío no aceptado',
            default => 'Envío sin confirmar',
        };
    }
}
