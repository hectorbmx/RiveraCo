<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiraldaBoteConsumo extends Model
{
    protected $table = 'giralda_bote_consumos';

    protected $fillable = ['documento_detalle_id', 'usuario_id', 'piezas', 'fecha', 'notas'];

    protected $casts = ['fecha' => 'date'];

    public function detalle()
    {
        return $this->belongsTo(InventarioDocumentoDetalle::class, 'documento_detalle_id');
    }
}
