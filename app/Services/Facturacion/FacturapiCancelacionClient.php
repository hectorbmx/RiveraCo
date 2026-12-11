<?php

namespace App\Services\Facturacion;

use DomainException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class FacturapiCancelacionClient
{
    public function consultar(string $id): array
    {
        return $this->leer($this->api()->get($this->url($id)), 'No se pudo consultar el estatus en Facturapi');
    }

    public function actualizar(string $id): array
    {
        return $this->leer($this->api()->put($this->url($id).'/status'), 'No se pudo actualizar el estatus');
    }

    public function solicitar(string $id, string $motivo, ?string $sustitucion): Response
    {
        $query = ['motive' => $motivo];
        if ($motivo === '01') {
            $query['substitution'] = $sustitucion;
        }

        return $this->api()->delete($this->url($id).'?'.http_build_query($query));
    }

    public function leer(Response $respuesta, string $mensaje): array
    {
        if (! $respuesta->successful()) {
            $detalle = $respuesta->json('message');

            throw new DomainException($mensaje.(is_string($detalle) ? ': '.$detalle : ' (HTTP '.$respuesta->status().').'));
        }

        $datos = $respuesta->json();
        if (! is_array($datos) || ! in_array($datos['status'] ?? null, ['valid', 'canceled', 'cancelled', 'pending', 'draft', 'failed'], true)
            || ! in_array($datos['cancellation_status'] ?? null, ['none', 'pending', 'verifying', 'accepted', 'rejected', 'expired'], true)) {
            throw new DomainException($mensaje.': Facturapi devolvió un estatus incompleto.');
        }
        if ($datos['status'] === 'cancelled') {
            $datos['status'] = 'canceled';
        }

        return $datos;
    }

    public function descargarAcuse(string $id, string $formato): Response
    {
        return $this->api($formato === 'pdf' ? 'application/pdf' : 'application/xml')
            ->get($this->url($id).'/cancellation_receipt/'.$formato);
    }

    private function api(string $accept = 'application/json'): PendingRequest
    {
        return Http::withToken((string) config('services.facturapi.secret_key'))->accept($accept)->connectTimeout(4)->timeout(10);
    }

    private function url(string $id): string
    {
        if ($id === '') {
            throw new DomainException('El comprobante no tiene ID de Facturapi.');
        }

        return 'https://www.facturapi.io/v2/invoices/'.rawurlencode($id);
    }
}
