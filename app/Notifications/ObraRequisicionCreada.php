<?php

namespace App\Notifications;

use App\Models\Obra;
use App\Models\ObraRequisicion;
use Illuminate\Notifications\Notification;

class ObraRequisicionCreada extends Notification
{
    public function __construct(private Obra $obra, private ObraRequisicion $requisicion) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'tipo' => 'obra_requisicion_creada',
            'mensaje' => "Nueva requisición {$this->requisicion->folio} para {$this->obra->nombre}",
            'url' => route('obras.requisiciones.show', [$this->obra, $this->requisicion]),
        ];
    }
}
