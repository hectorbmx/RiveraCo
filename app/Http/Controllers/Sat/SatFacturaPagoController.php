<?php

namespace App\Http\Controllers\Sat;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SatFactura;
use App\Models\SatFacturaPago;
use App\Mail\SatFacturaMail;
use App\Services\Mail\MicrosoftGraphMailService;
use App\Services\Facturacion\CancelacionComplementoPagoService;
use App\Services\Facturacion\FacturapiCancelacionClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SatFacturaPagoController extends Controller
{
    //
    public function show(SatFacturaPago $pago)
    {
        $pago->load([
            'factura.cliente',
            'factura.obra',
            'documentos.factura.cliente',
            'documentos.factura.obra',
            'pagosInternosObra.obra',
            'pagosInternosObra.cuentaBanco',
            'pagosInternosObra.metodoPago',
            'pagosInternosObra.registradoPor',
        ]);

        return view('sat.facturacion.pagos.show', compact('pago'));
    }

    public function store(Request $request, SatFactura $factura)
    {
        $request->merge(['factura_id' => $factura->id,
            'facturas' => [['factura_id' => $factura->id, 'monto' => $request->input('monto')]]]);

        return app(SatComplementoPagoController::class)->store($request, app(\App\Services\Facturacion\SatComplementoPagoService::class));
    }

    public function eliminarError(SatFactura $factura, SatFacturaPago $pago)
    {
        $eliminado = DB::transaction(function () use ($factura, $pago) {
            $actual = SatFacturaPago::query()->whereKey($pago->id)->lockForUpdate()->firstOrFail();
            abort_unless($actual->documentos()->where('sat_factura_id', $factura->id)->exists(), 404);

            if (!$actual->puedeEliminarError() || $actual->pagosInternosObra()->exists()) {
                return false;
            }

            return (bool) $actual->delete();
        });

        return redirect()->route('sat.facturacion.show', $factura)->with(
            $eliminado ? 'success' : 'error',
            $eliminado ? 'Se eliminó el registro del complemento en error.'
                : 'Este complemento ya no se puede eliminar. Revisa su estado y sus pagos vinculados.'
        );
    }

public function xml(SatFacturaPago $pago)
{
    if ($pago->estado === 'timbrado' && $pago->facturapi_invoice_id && (! $pago->xml_path || !Storage::disk('local')->exists($pago->xml_path))) {
        app(\App\Services\Facturacion\SatComplementoPagoService::class)->descargarArchivos($pago);
    }
    if (!$pago->xml_path || !Storage::disk('local')->exists($pago->xml_path)) {
        return back()->with('error', 'El XML del complemento de pago no existe.');
    }

    return Storage::disk('local')->download(
        $pago->xml_path,
        'pago-' . ($pago->uuid ?? $pago->id) . '.xml',
        [
            'Content-Type' => 'application/xml',
        ]
    );
}

public function pdf(SatFacturaPago $pago)
{
    if ($pago->estado === 'timbrado' && $pago->facturapi_invoice_id && (! $pago->pdf_path || !Storage::disk('local')->exists($pago->pdf_path))) {
        app(\App\Services\Facturacion\SatComplementoPagoService::class)->descargarArchivos($pago);
    }
    if (!$pago->pdf_path || !Storage::disk('local')->exists($pago->pdf_path)) {
        return back()->with('error', 'El PDF del complemento de pago no existe.');
    }

    $filename = 'pago-' . ($pago->uuid ?? $pago->id) . '.pdf';

    if (request()->boolean('download')) {
        return Storage::disk('local')->download($pago->pdf_path, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    return response(Storage::disk('local')->get($pago->pdf_path), 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'inline; filename="' . $filename . '"',
    ]);
}

public function acuseCancelacion(SatFacturaPago $pago, string $format, FacturapiCancelacionClient $facturapi)
{
    abort_unless(in_array($format, ['pdf', 'xml'], true), 404);

    $tipoAcuse = $pago->tipoAcuseCancelacion();
    if ($tipoAcuse === null) {
        return back()->with('error', 'El complemento no tiene una solicitud de cancelación confirmada para descargar el acuse.');
    }

    try {
        $response = $facturapi->descargarAcuse($pago->facturapi_invoice_id, $format);
    } catch (ConnectionException $error) {
        report($error);

        return back()->with('error', 'No se pudo conectar con Facturapi para descargar el acuse.');
    }

    if (! $response->successful()) {
        $codigo = $response->json('errors.0.code') ?? $response->json('code');
        $nombreAcuse = $tipoAcuse === 'solicitud' ? 'acuse de la solicitud' : 'acuse de cancelación';
        $mensaje = match (true) {
            $codigo === 'invoice_cancellation_receipt_external' => 'Facturapi solo dispone de acuses de solicitudes enviadas mediante su servicio.',
            $codigo === 'invoice_cancellation_receipt_unavailable' || $response->notFound() => "Facturapi aún no tiene disponible el {$nombreAcuse}.",
            default => "No se pudo descargar el {$nombreAcuse} desde Facturapi.",
        };

        return back()->with('error', $mensaje);
    }

    $prefijo = $tipoAcuse === 'solicitud' ? 'acuse-solicitud-cancelacion-pago-' : 'acuse-cancelacion-pago-';
    $filename = $prefijo . ($pago->uuid ?? $pago->id) . '.' . $format;

    return response($response->body(), 200, [
        'Content-Type' => $format === 'pdf' ? 'application/pdf' : 'application/xml',
        'Content-Disposition' => 'attachment; filename="' . $filename . '"',
    ]);
}

public function enviar(Request $request, SatFacturaPago $pago, MicrosoftGraphMailService $graphMail)
{
    $pago->loadMissing('factura.cliente');
    $factura = $pago->factura;

    $data = $request->validate([
        'email_destino' => ['nullable', 'email', 'max:255'],
        'email_adicional' => ['nullable', 'email', 'max:255'],
    ]);

    if (!$factura) {
        return back()->with('error', 'El complemento no tiene factura relacionada.');
    }

    if (!$pago->xml_path && !$pago->pdf_path) {
        return back()->with('error', 'El complemento no tiene XML o PDF para enviar.');
    }

    $email = $data['email_destino']
        ?? $factura->email_destino
        ?? $factura->cliente?->email;

    if (!$email) {
        return back()->with('error', 'La factura no tiene correo destino.');
    }

    $destinatarios = collect([
        $email,
        $data['email_adicional'] ?? null,
    ])
        ->filter()
        ->unique()
        ->values()
        ->all();

    try {
        if (strtolower((string) config('services.facturacion_mail.provider')) === 'graph') {
            $graphMail->sendSatFactura($factura, $destinatarios, $pago);
        } else {
            Mail::mailer(config('services.facturacion_mail.mailer', config('mail.default')))
                ->to($destinatarios)
                ->send(new SatFacturaMail($factura, $pago));
        }

        $factura->update([
            'email_destino' => $email,
        ]);

        return back()->with('success', 'Complemento de pago enviado correctamente.');
    } catch (\Throwable $e) {
        return back()->with('error', 'Error al enviar complemento de pago: ' . $e->getMessage());
    }
}
public function cancelar(Request $request, SatFacturaPago $pago, CancelacionComplementoPagoService $cancelaciones)
{
    $data = $request->validate([
        'motivo_cancelacion' => ['nullable', 'string', 'in:01,02,03,04'],
        'sustitucion_uuid' => ['required_if:motivo_cancelacion,01', 'nullable', 'string', 'max:80'],
    ], ['sustitucion_uuid.required_if' => 'El motivo 01 requiere indicar el UUID del CFDI sustituto.']);

    try {
        $mensaje = $cancelaciones->solicitar(
            $pago,
            $data['motivo_cancelacion'] ?? '02',
            $data['sustitucion_uuid'] ?? null,
            auth()->id(),
        );

        return redirect()->route('sat.facturacion.pagos.show', $pago)->with('success', $mensaje);
    } catch (\Illuminate\Http\Client\ConnectionException $error) {
        report($error);

        return back()->with('error', 'Facturapi no respondió. Actualiza el estatus antes de repetir la solicitud.');
    } catch (\DomainException $error) {
        return back()->with('error', $error->getMessage());
    }
}

public function sincronizarCancelacion(SatFacturaPago $pago, CancelacionComplementoPagoService $cancelaciones)
{
    try {
        return redirect()->route('sat.facturacion.pagos.show', $pago)
            ->with('success', $cancelaciones->sincronizar($pago));
    } catch (\Illuminate\Http\Client\ConnectionException $error) {
        report($error);

        return back()->with('error', 'Facturapi no respondió al consultar el complemento.');
    } catch (\DomainException $error) {
        return back()->with('error', $error->getMessage());
    }
}
}
