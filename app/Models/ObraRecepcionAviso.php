<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ObraRecepcionAviso extends Model
{
    protected $table = 'obra_recepcion_avisos';
    protected $guarded = [];
    protected $casts = ['partidas' => 'array', 'archivos' => 'array', 'fecha_recepcion' => 'date', 'revisado_at' => 'datetime'];
    public function orden() { return $this->belongsTo(OrdenCompra::class, 'orden_compra_id'); }
    public function registradoPor() { return $this->belongsTo(User::class, 'registrado_por'); }
}
