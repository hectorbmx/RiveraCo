<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiraldaBoteMantenimiento extends Model
{
    protected $table = 'giralda_bote_mantenimientos';

    protected $fillable = [
        'usuario_id', 'tipo', 'trabajo', 'condicion_antes', 'condicion_despues', 'costo', 'finalizado_at',
    ];

    protected $casts = ['finalizado_at' => 'datetime', 'costo' => 'decimal:2'];

    public function usuario()
    {
        return $this->belongsTo(User::class);
    }
}
