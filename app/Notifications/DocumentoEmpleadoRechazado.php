<?php

namespace App\Notifications;

use App\Models\Empleado;
use App\Models\EmpleadoDocumento;
use Illuminate\Notifications\Notification;

class DocumentoEmpleadoRechazado extends Notification
{
    public const TIPO = 'empleado_documento_rechazado';
    public const DESTINATARIOS = ['ricosa@riveraco.com.mx', 'administracion@riveraco.com.mx'];

    public readonly string $nombreEmpleado;
    public readonly string $nombreDocumento;
    public readonly string $url;

    public function __construct(Empleado $empleado, EmpleadoDocumento $documento)
    {
        $this->nombreEmpleado = $empleado->nombre_completo ?: 'Empleado #'.$empleado->getKey();
        $this->nombreDocumento = $documento->nombre_mostrar;
        $this->url = route('empleados.edit', ['empleado' => $empleado, 'tab' => 'documentos']).'#documento-'.$documento->id;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'tipo' => self::TIPO,
            'mensaje' => "Documento rechazado de {$this->nombreEmpleado} · {$this->nombreDocumento}",
            'url' => $this->url,
        ];
    }
}
