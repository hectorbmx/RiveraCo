<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiraldaBote extends Model
{
    protected $table = 'giralda_botes';

    protected $fillable = [
        'tipo', 'apertura_m', 'diametro_m', 'altura_m', 'numero_dientes', 'tipo_diente',
        'rima', 'acople', 'procedencia', 'ubicacion_inicial', 'notas_iniciales', 'verificado_at',
    ];

    protected $casts = ['verificado_at' => 'datetime'];

    public const TIPOS = [
        'perforacion' => 'Bote de perforación',
        'campana' => 'Bote de campana',
        'auger' => 'Auger',
        'corel_grab' => 'Corel Grab',
        'corel_barrel' => 'Corel Barrel',
    ];

    public function herramienta()
    {
        return $this->belongsTo(Herramienta::class);
    }

    public function maquinas()
    {
        return $this->belongsToMany(Maquina::class, 'giralda_bote_maquina', 'bote_id', 'maquina_id');
    }

    public function asignaciones()
    {
        return $this->hasMany(GiraldaBoteAsignacion::class, 'bote_id');
    }

    public function asignacionActiva()
    {
        return $this->hasOne(GiraldaBoteAsignacion::class, 'bote_id')->whereNull('cierre_at');
    }

    public function mantenimientos()
    {
        return $this->hasMany(GiraldaBoteMantenimiento::class, 'bote_id');
    }

    public function scopeDisponibles($query)
    {
        return $query->whereNotNull('verificado_at')->whereDoesntHave('asignacionActiva')
            ->whereHas('herramienta', fn ($herramienta) => $herramienta->where('activo', true)->where('estado', 'activa'));
    }

    public function getSituacionAttribute(): string
    {
        return match (true) {
            $this->asignacionActiva?->salida_at !== null => 'En obra',
            $this->asignacionActiva !== null => 'Reservado',
            $this->herramienta->estado === 'en_mantenimiento' => 'En taller',
            $this->herramienta->estado === 'baja' || ! $this->herramienta->activo => 'Baja',
            $this->verificado_at === null => 'Por verificar',
            default => 'Disponible',
        };
    }
}
