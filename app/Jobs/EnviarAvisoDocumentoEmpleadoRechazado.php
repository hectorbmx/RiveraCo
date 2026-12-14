<?php

namespace App\Jobs;

use App\Notifications\DocumentoEmpleadoRechazado;
use App\Services\Mail\MicrosoftGraphMailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class EnviarAvisoDocumentoEmpleadoRechazado implements ShouldQueue
{
    use Dispatchable, Queueable;

    public const COLA = 'documentos-empleados-mail';
    public const ASUNTO = 'Documento de empleado rechazado';

    public int $tries = 3;
    public array $backoff = [60, 300];

    public function __construct(
        public string $nombreEmpleado,
        public string $nombreDocumento,
        public string $motivo,
        public string $url,
    ) {
        $this->onConnection('database')->onQueue(self::COLA)->beforeCommit();
    }

    public function handle(MicrosoftGraphMailService $graphMail): void
    {
        $html = view('emails.empleados.documento-rechazado', [
            'nombreEmpleado' => $this->nombreEmpleado,
            'nombreDocumento' => $this->nombreDocumento,
            'motivo' => $this->motivo,
            'url' => $this->url,
        ])->render();

        if (strtolower((string) config('services.alertas_mail.provider')) === 'graph') {
            $graphMail->sendHtml(
                self::ASUNTO,
                $html,
                DocumentoEmpleadoRechazado::DESTINATARIOS,
                config('services.alertas_mail.microsoft_graph.user'),
            );

            return;
        }

        Mail::mailer(config('services.alertas_mail.mailer'))->html($html, function (Message $mensaje) {
            $mensaje->from(config('services.alertas_mail.from_address'), config('services.alertas_mail.from_name'))
                ->to(DocumentoEmpleadoRechazado::DESTINATARIOS)
                ->subject(self::ASUNTO);
        });
    }
}
