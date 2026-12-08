<?php

namespace App\Services;

use App\Models\OrdenCompra;
use App\Models\PagoProveedor;
use App\Models\User;
use App\Notifications\OrdenCompraFlujoNotification;

class OrdenCompraNotificationService
{
    public function creada(OrdenCompra $orden): void
    {
        $orden->loadMissing(['proveedor', 'obra']);

        $avisos = app(NotificationRecipients::class);
        $destinatarios = $avisos->usersWithPermission('ordenes_compra.authorize.access');

        if ($destinatarios->isEmpty()) {
            $destinatarios = $avisos->usersWithPermission('ordenes_compra.autorizar');
        }

        $avisos->send('orden_compra_creada', $destinatarios,
            new OrdenCompraFlujoNotification($orden, 'creada'));
    }

    public function autorizada(OrdenCompra $orden): void
    {
        $orden->loadMissing(['proveedor', 'obra', 'registradoPor']);

        $creador = $this->creatorFor($orden);
        $avisos = app(NotificationRecipients::class);
        $avisos->send('orden_compra_autorizada', [$creador], new OrdenCompraFlujoNotification($orden, 'autorizada'));

        $programadores = $avisos->usersWithPermission('pagos_proveedores.schedule.access');
        $avisos->send('orden_compra_lista_pago', $programadores, new OrdenCompraFlujoNotification($orden, 'lista_pago'));
    }

    public function pagoProgramado(PagoProveedor $pago): void
    {
        $pago->loadMissing([
            'ordenCompra.proveedor',
            'ordenCompra.obra',
            'ordenCompra.registradoPor',
            'ordenCompra.autorizadoPor',
            'programadoPor',
        ]);

        $orden = $pago->ordenCompra;
        if (!$orden) {
            return;
        }

        $destinatarios = collect([
            $this->creatorFor($orden),
            $orden->autorizadoPor,
            $pago->programadoPor,
        ])->filter();

        app(NotificationRecipients::class)->send('pago_programado', $destinatarios,
            new OrdenCompraFlujoNotification($orden, 'pago_programado', $pago));
    }

    private function creatorFor(OrdenCompra $orden): ?User
    {
        if ($orden->registradoPor) {
            return $orden->registradoPor;
        }

        $usuarioRegistro = trim((string) $orden->usuario_registro);
        if ($usuarioRegistro === '') {
            return null;
        }

        return User::query()
            ->where('name', $usuarioRegistro)
            ->orWhere('email', $usuarioRegistro)
            ->first();
    }
}
