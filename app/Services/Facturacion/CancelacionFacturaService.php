<?php

namespace App\Services\Facturacion;

use App\Models\SatFactura;
use Illuminate\Support\Facades\Cache;
use DomainException;
use Throwable;

class CancelacionFacturaService
{
    public function __construct(private readonly FacturapiCancelacionClient $facturapi) {}

    public function actualizarPendiente(SatFactura $factura): void
    {
        if ($factura->estado !== 'cancelacion_solicitada' || ! $factura->facturapi_invoice_id) {
            return;
        }

        try {
            $this->bloquear($factura, function () use ($factura) {
                $factura->refresh();
                if ($factura->estado === 'cancelacion_solicitada') {
                    $this->consultar($factura);
                }
            });
        } catch (Throwable $error) {
            report($error);
        }
    }

    public function sincronizar(SatFactura $factura): string
    {
        return $this->bloquear($factura, function () use ($factura) {
            $factura->refresh();
            $estado = $this->facturapi->actualizar((string) $factura->facturapi_invoice_id);
            $this->guardarEstado($factura, $estado);

            return match (true) {
                $factura->estado === 'cancelada' => 'Estatus actualizado: la factura está cancelada.',
                $estado['cancellation_status'] === 'rejected' => 'El receptor rechazó la solicitud. El CFDI sigue vigente.',
                $estado['cancellation_status'] === 'expired' => 'La solicitud venció. El CFDI sigue vigente.',
                $factura->estado === 'cancelacion_solicitada' => 'La solicitud de cancelación sigue en curso.',
                default => 'Estatus actualizado desde Facturapi.',
            };
        });
    }

    public function solicitar(SatFactura $factura, string $motivo, ?string $sustitucion): string
    {
        return $this->bloquear($factura, function () use ($factura, $motivo, $sustitucion) {
            $factura->refresh();
            if (! in_array($factura->estado, ['timbrada', 'cancelacion_solicitada'], true)) {
                throw new DomainException('Solo se pueden cancelar facturas timbradas y vigentes.');
            }

            $remoto = $this->consultar($factura);
            if ($factura->estado === 'cancelada') {
                throw new DomainException('La factura ya está cancelada.');
            }
            if ($remoto['status'] !== 'valid' || ! in_array($remoto['cancellation_status'], ['none', 'rejected', 'expired'], true)) {
                throw new DomainException('Facturapi aún no permite otra solicitud de cancelación. Consulta el estatus.');
            }

            $factura->update(['estado' => 'cancelacion_solicitada', 'error_message' => null]);
            $respuesta = $this->facturapi->solicitar((string) $factura->facturapi_invoice_id, $motivo, $sustitucion);

            if ($respuesta->clientError() && ! in_array($respuesta->status(), [408, 409, 429], true)) {
                $factura->update(['estado' => 'timbrada']);
            }

            $estado = $this->facturapi->leer($respuesta, 'No se pudo confirmar la solicitud de cancelación');
            if ($estado['status'] !== 'canceled' && ($estado['status'] !== 'valid' || $estado['cancellation_status'] === 'none')) {
                throw new DomainException('Facturapi aún no confirma la solicitud. Actualiza el estatus antes de volver a enviarla.');
            }
            $this->guardarEstado($factura, $estado);

            return match (true) {
                $factura->estado === 'cancelada' => 'CFDI cancelado correctamente.',
                $estado['cancellation_status'] === 'rejected' => throw new DomainException('La solicitud fue rechazada. El CFDI sigue vigente.'),
                $estado['cancellation_status'] === 'expired' => throw new DomainException('La solicitud venció. El CFDI sigue vigente.'),
                default => 'Solicitud de cancelación enviada. Consulta su estatus para conocer el resultado.',
            };
        });
    }

    private function consultar(SatFactura $factura): array
    {
        $estado = $this->facturapi->consultar((string) $factura->facturapi_invoice_id);
        $this->guardarEstado($factura, $estado);

        return $estado;
    }

    private function guardarEstado(SatFactura $factura, array $respuesta): void
    {
        $estado = match (true) {
            $respuesta['status'] === 'canceled' => 'cancelada',
            $factura->estado === 'cancelada' => 'cancelada',
            in_array($respuesta['cancellation_status'], ['pending', 'verifying', 'accepted'], true) => 'cancelacion_solicitada',
            $respuesta['status'] === 'valid' => 'timbrada',
            default => $factura->estado,
        };

        $respuesta['_local'] = $factura->facturapi_response['_local'] ?? null;
        $factura->update([
            'estado' => $estado,
            'fecha_cancelacion' => $estado === 'cancelada' ? ($factura->fecha_cancelacion ?? now()) : null,
            'facturapi_response' => array_filter($respuesta, fn ($valor) => $valor !== null),
            'error_message' => null,
        ]);
    }

    private function bloquear(SatFactura $factura, callable $operacion): mixed
    {
        $lock = Cache::lock('sat-cancelacion-factura:'.$factura->getKey(), 45);
        if (! $lock->get()) {
            throw new DomainException('Hay una consulta o solicitud en proceso para esta factura. Inténtalo de nuevo en un momento.');
        }

        try {
            return $operacion();
        } finally {
            $lock->release();
        }
    }

}
