<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolicitudCompraRequisicion extends Model
{
    protected $table = 'solicitudes_compra_requisicion';

    public function requisicion()
    {
        return $this->belongsTo(ObraRequisicion::class, 'obra_requisicion_id');
    }

    public function getFolioAttribute(): string
    {
        return 'SC-' . $this->id;
    }
}
