<?php

return [
    'factura_borrador_creado' => ['label' => 'Facturación · Borrador creado', 'current' => 'Usuarios con permiso para autorizar borradores', 'abilities' => ['obra_factura_borradores.authorize.access']],
    'factura_borrador_autorizado' => ['label' => 'Facturación · Borrador autorizado', 'current' => 'Creador del borrador', 'personal' => true],
    'factura_borrador_listo' => ['label' => 'Facturación · Borrador listo para facturar', 'current' => 'Usuarios con permiso para facturar, salvo el creador', 'abilities' => ['obra_factura_borradores.invoice.access']],
    'factura_borrador_rechazado' => ['label' => 'Facturación · Borrador rechazado', 'current' => 'Creador del borrador', 'personal' => true],
    'orden_compra_creada' => ['label' => 'Compras · Orden por autorizar', 'current' => 'Usuarios con permiso para autorizar órdenes', 'abilities' => ['ordenes_compra.authorize.access', 'ordenes_compra.autorizar']],
    'orden_compra_autorizada' => ['label' => 'Compras · Orden autorizada', 'current' => 'Quien registró la orden', 'personal' => true],
    'orden_compra_lista_pago' => ['label' => 'Compras · Orden lista para programar pago', 'current' => 'Usuarios con permiso para programar pagos', 'abilities' => ['pagos_proveedores.schedule.access']],
    'pago_programado' => ['label' => 'Compras · Pago programado', 'current' => 'Quienes registraron la orden, la autorizaron o programaron el pago', 'personal' => true],
    'obra_requisicion_creada' => ['label' => 'Obras · Requisición creada', 'current' => 'Usuarios con permiso para autorizar requisiciones, salvo el solicitante', 'abilities' => ['requisiciones.autorizar.access']],
    'empleado_documento_rechazado' => ['label' => 'Empleados · Documento rechazado', 'current' => 'Cuentas de Ricosa y Administración con acceso a Empleados', 'abilities' => ['empleados.access']],
    'solicitud_gasto_creada' => ['label' => 'Obras · Solicitud de gasto creada', 'current' => 'Rol administrador'],
    'obra_operacion' => ['label' => 'Obras · Etapa completada', 'current' => 'Roles super-admin y admin-rivera, salvo quien registró la etapa'],
    'vencimiento_seguro' => ['label' => 'Seguros · Vencimiento próximo', 'current' => 'Administradores y destinatarios de Seguros para máquinas y vehículos'],
    'vehiculo_servicio_preventivo' => ['label' => 'Vehículos · Preventivo próximo o vencido', 'current' => 'Destinatarios configurados en Vehículos'],
    'maquina_servicio_preventivo' => ['label' => 'Maquinaria · Preventivo próximo o vencido', 'current' => 'Destinatarios configurados en Maquinaria'],
    'solicitud_material_movil' => ['label' => 'Obra Civil · Solicitud de material del residente', 'pending' => true],
    'solicitud_compra_requisicion' => ['label' => 'Compras · Solicitud creada desde una requisición', 'pending' => true],
];
