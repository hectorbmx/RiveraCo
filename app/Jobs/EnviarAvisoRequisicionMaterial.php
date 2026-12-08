<?php

namespace App\Jobs;

use App\Models\ObraRequisicion;
use App\Services\Mail\MicrosoftGraphMailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class EnviarAvisoRequisicionMaterial implements ShouldQueue
{
    use Dispatchable, Queueable;

    public const COLA = 'requisiciones-mail';
    private const ENCABEZADO = 'X-Rivera-Notification';
    private const TIPO_AVISO = 'requisicion-material';

    public int $tries = 3;
    public array $backoff = [60, 300];

    public function __construct(public int $requisicionId)
    {
        $this->onConnection('database')->onQueue(self::COLA)->beforeCommit();
    }

    public function handle(MicrosoftGraphMailService $graphMail): void
    {
        $requisicion = ObraRequisicion::with('obra')->find($this->requisicionId);
        if (! $requisicion?->obra) {
            return;
        }

        $obra = $requisicion->obra;
        $nombreObra = $obra->clave_obra ? $obra->clave_obra.' · '.$obra->nombre : $obra->nombre;
        $asunto = 'Nueva requisición de material — '.$requisicion->folio.' · '.$nombreObra;
        $url = route('obras.requisiciones.show', [$obra, $requisicion]);
        $html = view('emails.requisiciones.nueva-material', compact('requisicion', 'nombreObra', 'url'))->render();
        $destinatario = 'pilas@riveraco.com.mx';

        if (strtolower((string) config('services.alertas_mail.provider')) === 'graph') {
            $graphMail->sendHtml(
                $asunto,
                $html,
                [$destinatario],
                config('services.alertas_mail.microsoft_graph.user'),
                headers: [self::ENCABEZADO => self::TIPO_AVISO],
            );

            return;
        }

        Mail::mailer(config('services.alertas_mail.mailer'))->html($html, function (Message $mensaje) use ($destinatario, $asunto) {
            $mensaje->from(config('services.alertas_mail.from_address'), config('services.alertas_mail.from_name'))
                ->to($destinatario)
                ->subject($asunto);
            $mensaje->getSymfonyMessage()->getHeaders()->addTextHeader(self::ENCABEZADO, self::TIPO_AVISO);
        });
    }
}
