<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ObraRequisicionDetalle extends Model
{
    use HasFactory;

    public const TIPO_INSUMO_CIVIL = 'insumo_civil';
    public const TIPOS_COMPRABLES = ['producto', self::TIPO_INSUMO_CIVIL];

    protected $table = 'obra_requisicion_detalles';

    protected $fillable = [
        'obra_requisicion_id',
        'item_type',
        'item_id',
        'obra_civil_insumo_id',
        'presentacion_comercial',
        'descripcion',
        'descripcion_snapshot',
        'unidad',
        'cantidad_solicitada',
        'cantidad_autorizada',
        'cantidad_surtida',
        'estado',
        'observaciones',
        'equipo_tipo',
        'vehiculo_id',
        'maquina_id',
        'equipo_nombre_snapshot',
        'equipo_identificador_snapshot',
        'surtido_origen_type',
        'surtido_origen_id',
        'inventario_documento_id',
    ];

    protected $casts = [
        'cantidad_solicitada' => 'decimal:3',
        'cantidad_autorizada' => 'decimal:3',
        'cantidad_surtida' => 'decimal:3',
        'presentacion_comercial' => 'array',
    ];

    public function pesoPorPieza(): float
    {
        return (float) ($this->presentacion_comercial['peso_por_pieza'] ?? 0);
    }

    public function piezasEquivalentes(float $kg): float
    {
        return $this->pesoPorPieza() > 0 ? $kg / $this->pesoPorPieza() : 0.0;
    }

    public function requisicion()
    {
        return $this->belongsTo(ObraRequisicion::class, 'obra_requisicion_id');
    }

    public function insumoCivil()
    {
        return $this->belongsTo(ObraCivilInsumo::class, 'obra_civil_insumo_id');
    }

    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    public function maquina()
    {
        return $this->belongsTo(Maquina::class, 'maquina_id');
    }
}
