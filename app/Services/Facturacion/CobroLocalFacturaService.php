<?php

namespace App\Services\Facturacion;

use App\Models\ObraFacturaPago;
use App\Models\SatCfdi;
use App\Models\SatFactura;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class CobroLocalFacturaService
{
    public static function reglas(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'max:80'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'fecha_pago' => ['required', 'date'],
            'cuenta_banco_empresa_id' => ['nullable', 'exists:cuentas_banco_empresa,id'],
            'metodo_pago_empresa_id' => ['nullable', 'exists:metodos_pago_empresa,id'],
            'referencia' => ['nullable', 'string', 'max:120'],
            'observaciones' => ['nullable', 'string'],
            'comprobante' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    public function registrar(SatFactura|SatCfdi $factura, array $datos, int $usuario, bool $soloPue = false): ObraFacturaPago
    {
        $comprobante = $datos['comprobante'] ?? null;
        $ruta = null;

        try {
            return DB::transaction(function () use ($factura, $datos, $usuario, $soloPue, $comprobante, &$ruta) {
                $actual = $factura->newQuery()->lockForUpdate()->findOrFail($factura->getKey());
                if ($actual->tipo_comprobante !== 'I' || blank($actual->uuid)
                    || (!$soloPue && (int) $actual->obra_id !== (int) $factura->obra_id)
                    || ($soloPue && (!($actual instanceof SatFactura) || !$actual->admiteCobroLocal()))) {
                    throw ValidationException::withMessages(['monto' => 'La factura ya no admite este cobro.']);
                }

                if ($previo = $this->pagoExistente($actual->uuid, $datos['idempotency_key'])) {
                    return $previo;
                }

                $esPue = strtoupper((string) $actual->metodo_pago) === 'PUE';
                if ($esPue && $actual instanceof SatFactura) {
                    $saldo = SatFactura::whereKey($actual->id)->conSaldoPendiente()->firstOrFail()->saldo_pendiente;
                } else {
                    $pagado = ObraFacturaPago::where('factura_uuid', $actual->uuid)
                        ->where('obra_id', $actual->obra_id)->sum('monto');
                    $saldo = max(0, round((float) $actual->total - (float) $pagado, 2));
                }

                $monto = round((float) $datos['monto'], 2);
                if ($monto > $saldo || $monto <= 0) {
                    throw ValidationException::withMessages(['monto' => 'El monto debe ser mayor a cero y no superar el saldo pendiente.']);
                }

                if ($comprobante) {
                    $carpeta = $actual->obra_id ? "obras/{$actual->obra_id}/pagos-facturas" : "sat/facturas/{$actual->id}/cobros-locales";
                    $ruta = $comprobante->store($carpeta, 'public');
                    if (!$ruta) {
                        throw ValidationException::withMessages(['comprobante' => 'No se pudo guardar el comprobante.']);
                    }
                }

                return ObraFacturaPago::create([
                    'obra_id' => $actual->obra_id,
                    'factura_uuid' => $actual->uuid,
                    'factura_source' => $actual instanceof SatFactura ? 'sat_facturas' : 'sat_cfdis',
                    'idempotency_key' => $datos['idempotency_key'],
                    'monto' => $monto,
                    'fecha_pago' => $datos['fecha_pago'],
                    'cuenta_banco_empresa_id' => $datos['cuenta_banco_empresa_id'] ?? null,
                    'metodo_pago_empresa_id' => $datos['metodo_pago_empresa_id'] ?? null,
                    'referencia' => $datos['referencia'] ?? null,
                    'observaciones' => $datos['observaciones'] ?? null,
                    'comprobante_path' => $ruta,
                    'comprobante_nombre_original' => $comprobante?->getClientOriginalName(),
                    'comprobante_mime' => $comprobante?->getClientMimeType(),
                    'requiere_complemento_pago' => strtoupper((string) $actual->metodo_pago) === 'PPD',
                    'registrado_por' => $usuario,
                    'registrado_at' => now(),
                ]);
            });
        } catch (Throwable $error) {
            if ($ruta) {
                Storage::disk('public')->delete($ruta);
            }
            if ($error instanceof QueryException && $error->getCode() === '23000'
                && ($previo = $this->pagoExistente($factura->uuid, $datos['idempotency_key']))) {
                return $previo;
            }

            throw $error;
        }
    }

    private function pagoExistente(string $uuid, string $clave): ?ObraFacturaPago
    {
        $pago = ObraFacturaPago::where('idempotency_key', $clave)->first();
        if ($pago && strcasecmp($pago->factura_uuid, $uuid) !== 0) {
            throw ValidationException::withMessages(['monto' => 'La solicitud de cobro corresponde a otra factura.']);
        }

        return $pago;
    }
}
