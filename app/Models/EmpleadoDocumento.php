<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\User;
use App\Models\EmpresaDocumentoTipo;

class EmpleadoDocumento extends Model
{
    use SoftDeletes;

    protected $table = 'empleado_documentos';

    protected $fillable = [
        'empleado_id',
        'documento_tipo_id',
        'tipo_documento',
        'nombre_documento',
        'archivo_path',
        'archivo_nombre_original',
        'mime_type',
        'extension',
        'tamano_bytes',
        'fecha_documento',
        'fecha_vencimiento',
        'vigente',
        'estatus_validacion',
        'validado_por',
        'validado_en',
        'motivo_rechazo',
        'observaciones',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'fecha_documento'     => 'date',
        'fecha_vencimiento'   => 'date',
        'vigente'             => 'boolean',
        'validado_en'         => 'datetime',
        'tamano_bytes'        => 'integer',
    ];

    public const TIPOS = [
        'INE',
        'LICENCIA_CONDUCIR',
        'COMPROBANTE_DOMICILIO',
        'ACTA_NACIMIENTO',
        'CURP',
        'RFC',
        'NSS',
        'CONSTANCIA_FISCAL',
        'CONTRATO',
        'OTRO',
    ];

    public const ESTATUS_VALIDACION = [
        'pendiente',
        'validado',
        'rechazado',
    ];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class, 'empleado_id', 'id_Empleado');
    }

    public function validador()
    {
        return $this->belongsTo(User::class, 'validado_por');
    }

    public function creador()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function actualizador()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeVigentes($query)
    {
        return $query->where('vigente', true);
    }

    public function getNombreMostrarAttribute()
    {
        return $this->nombre_documento ?: str_replace('_', ' ', $this->tipo_documento);
    }
    public function documentoTipo()
    {
        return $this->belongsTo(EmpresaDocumentoTipo::class, 'documento_tipo_id');
    }
}
