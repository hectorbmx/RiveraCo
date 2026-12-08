<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiraldaBoteAsignacion extends Model
{
    protected $table = 'giralda_bote_asignaciones';

    protected $fillable = [
        'obra_maquina_id', 'reservado_por', 'entregado_por', 'cerrado_por', 'responsable',
        'condicion_salida', 'condicion_regreso', 'cierre', 'salida_at', 'cierre_at',
    ];

    protected $casts = ['salida_at' => 'datetime', 'cierre_at' => 'datetime'];

    public function bote()
    {
        return $this->belongsTo(GiraldaBote::class, 'bote_id');
    }

    public function asignacionMaquina()
    {
        return $this->belongsTo(ObraMaquina::class, 'obra_maquina_id');
    }

    public function consumos()
    {
        return $this->hasMany(GiraldaBoteConsumo::class, 'bote_asignacion_id');
    }
}
