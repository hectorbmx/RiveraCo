<?php

namespace App\Services\Facturacion;

use App\Models\SatFacturaPago;
use App\Models\SatPagoCancelacionIntento;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CancelacionComplementoPagoService
{
    public function __construct(private readonly FacturapiCancelacionClient $facturapi) {}

    public function sincronizar(SatFacturaPago $pago): string
    {
        return $this->bloquear($pago, function () use ($pago) {
            $estado = $this->facturapi->actualizar((string) $pago->facturapi_invoice_id);
            $this->guardarEstado($pago, $estado);

            return $this->mensaje($pago, $estado);
        });
    }

    public function solicitar(SatFacturaPago $pago, string $motivo, ?string $sustitucion, ?int $usuario): string
    {
        return $this->bloquear($pago, function () use ($pago, $motivo, $sustitucion, $usuario) {
            if ($pago->estado !== 'timbrado') {
                throw new DomainException('Actualiza el estatus SAT antes de intentar otra cancelación.');
            }

            $id = (string) $pago->facturapi_invoice_id;
            $remoto = $this->facturapi->consultar($id);
            $this->guardarEstado($pago, $remoto);
            if ($remoto['status'] !== 'valid' || ! in_array($remoto['cancellation_status'], ['none', 'rejected', 'expired'], true)) {
                throw new DomainException('Facturapi no permite otra solicitud. '.$this->mensaje($pago, $remoto));
            }

            $uuidSustitucion = $motivo === '01' ? $sustitucion : null;
            $intento = DB::transaction(function () use ($pago, $usuario, $motivo, $uuidSustitucion) {
                $pago->update([
                    'estado' => 'cancelacion_pendiente',
                    'cancelado_por' => $usuario,
                    'motivo_cancelacion' => $motivo,
                    'sustitucion_uuid' => $uuidSustitucion,
                    'error_message' => null,
                ]);

                return $pago->intentosCancelacion()->create([
                    'solicitado_por' => $usuario,
                    'motivo' => $motivo,
                    'sustitucion_uuid' => $uuidSustitucion,
                    'fecha_envio' => now(),
                    'estado' => 'sin_confirmar',
                ]);
            });

            $respuesta = $this->facturapi->solicitar($id, $motivo, $sustitucion);
            if ($respuesta->clientError() && ! in_array($respuesta->status(), [408, 409, 429], true)) {
                DB::transaction(function () use ($pago, $intento) {
                    $pago->update(['estado' => 'timbrado']);
                    $intento->update(['estado' => 'error_envio', 'estado_detectado_en' => now()]);
                });
            }

            $estado = $this->facturapi->leer($respuesta, 'No se pudo confirmar la cancelación del complemento');
            if ($estado['status'] !== 'canceled' && ($estado['status'] !== 'valid' || $estado['cancellation_status'] === 'none')) {
                throw new DomainException('Facturapi aún no confirma la solicitud. Actualiza el estatus antes de repetirla.');
            }
            $this->guardarEstado($pago, $estado, $intento);

            return $this->mensaje($pago, $estado);
        });
    }

    private function guardarEstado(SatFacturaPago $pago, array $respuesta, ?SatPagoCancelacionIntento $intento = null): void
    {
        $cancelacion = $respuesta['cancellation_status'];
        $nuevo = match (true) {
            $respuesta['status'] === 'canceled' => 'cancelado',
            $respuesta['status'] !== 'valid' => throw new DomainException('Facturapi no confirmó un estado fiscal válido para este complemento.'),
            in_array($cancelacion, ['pending', 'verifying', 'accepted'], true) => 'cancelacion_pendiente',
            default => 'timbrado',
        };
        if ($pago->estado === 'cancelado' && $nuevo !== 'cancelado'
            && ! in_array($cancelacion, ['rejected', 'expired', 'pending', 'verifying'], true)) {
            throw new DomainException('El estado de Facturapi no permite corregir la cancelación registrada. Revisa el CFDI ante el SAT.');
        }

        DB::transaction(function () use ($pago, $respuesta, $nuevo, $intento) {
            $seConfirmo = $nuevo === 'cancelado' && $pago->estado !== 'cancelado';
            $estadoIntento = $nuevo === 'cancelado' ? 'cancelado' : $respuesta['cancellation_status'];
            $this->guardarEstadoIntento($pago, $estadoIntento, $intento);

            $pago->update([
                'estado' => $nuevo,
                'fecha_cancelacion' => $nuevo === 'cancelado' ? ($pago->fecha_cancelacion ?? now()) : null,
                'facturapi_response' => array_replace($pago->facturapi_response ?? [], $respuesta),
                'error_message' => null,
            ]);

            if ($seConfirmo) {
                $pago->pagosInternosObra()->update(['sat_factura_pago_id' => null]);
            }
        });
    }

    private function guardarEstadoIntento(SatFacturaPago $pago, string $estado, ?SatPagoCancelacionIntento $intento): void
    {
        if ($intento === null) {
            $intento = $pago->intentosCancelacion()->latest('id')->first();
            if ($intento?->estado === $estado) {
                return;
            }

            // Una consulta puede seguir devolviendo el rechazo anterior tras un envío incierto.
            if (in_array($intento?->estado, ['sin_confirmar', 'error_envio'], true)
                && in_array($estado, ['rejected', 'expired'], true)
                && data_get($pago->facturapi_response, 'cancellation_status') === $estado) {
                return;
            }

            if ($intento === null || in_array($intento->estado, ['rejected', 'expired', 'cancelado', 'error_envio', 'none'], true)) {
                if ($estado !== 'none') {
                    $pago->intentosCancelacion()->create(['estado' => $estado, 'estado_detectado_en' => now()]);
                }

                return;
            }
        }

        $intento->update(['estado' => $estado, 'estado_detectado_en' => now()]);
    }

    private function mensaje(SatFacturaPago $pago, array $estado): string
    {
        return match (true) {
            $pago->estado === 'cancelado' => 'Facturapi confirma que el complemento está cancelado.',
            $estado['cancellation_status'] === 'rejected' => 'El receptor rechazó la solicitud. El complemento sigue vigente.',
            $estado['cancellation_status'] === 'expired' => 'La solicitud venció. El complemento sigue vigente.',
            $pago->estado === 'cancelacion_pendiente' => 'La cancelación sigue en curso. Los saldos continúan aplicados.',
            default => 'El complemento está vigente.',
        };
    }

    private function bloquear(SatFacturaPago $pago, callable $operacion): string
    {
        $lock = Cache::lock('sat-cancelacion-complemento:'.$pago->getKey(), 45);
        if (! $lock->get()) {
            throw new DomainException('Ya hay una operación de cancelación en curso para este complemento.');
        }

        try {
            $pago->refresh();
            if (! in_array($pago->estado, ['timbrado', 'cancelacion_pendiente', 'cancelado'], true)) {
                throw new DomainException('Solo se puede consultar la cancelación de un complemento timbrado.');
            }

            return $operacion();
        } finally {
            $lock->release();
        }
    }
}
