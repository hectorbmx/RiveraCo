# CO-01 · Pilas, del presupuesto a la factura

15 de diciembre de 2026 · Prueba local con datos ficticios · **Aprobación parcial**

La misma obra pasó de presupuesto a factura simulada con saldo por facturar de **$0.00 MXN**. La cadena de requisición y recepción se verificó por separado. Queda pendiente comprobar toda la operación en una sola obra con usuarios de negocio y un proveedor fiscal de pruebas.

## Recorrido en MySQL

La [prueba de integración](../tests/Feature/CicloPilasTest.php) pasó con 62 verificaciones. Usa la base local `rivera_v2_testing`, una transacción con reversión y un disco de archivos de prueba.

- [x] Crear cliente y presupuesto de Pilas. Registrar una pila de 1 m de diámetro y 10 m de longitud, guardar la propuesta y generar la revisión 0.
- [x] Descargar el PDF de la versión y comprobar tipo de contenido y cabecera PDF.
- [x] Aprobar la versión y verificar cliente, monto contratado de $11,600.00 y una pila programada.
- [x] Crear una orden de compra de la obra ligada al concepto de flete con $1,500.00 programados. Ese monto es presupuesto de gasto, no un pago ni un costo realizado.
- [x] Capturar asistencia manual de 08:00 a 16:00 y verificar ambos registros.
- [x] Capturar horómetro de 100 a 108 y verificar ocho horas.
- [x] Guardar la comisión de perforación y comprobar que la vista de obra mostró una pila ejecutada de una programada, 100 %.
- [x] Crear borrador, abrir su vista imprimible y autorizar con otro usuario.
- [x] Verificar el envío al proveedor simulado de un concepto de $10,000.00 con tasa de 16 %. Comprobar subtotal, $1,600.00 de IVA y total de $11,600.00.
- [x] Verificar el identificador ficticio, el vínculo factura–obra–borrador, el estado Facturado, el almacenamiento de archivos simulados y el rechazo de un segundo intento sobre el mismo borrador.

El cambio a ejecución, el alta y la asignación del empleado y la máquina se prepararon directamente como datos de prueba. Se utilizaron usuarios distintos con privilegios de administrador. No se probaron los permisos mínimos ni la aceptación comercial del cliente. Se comprobó que no quedaron registros CO-01 de cliente, presupuesto, obra o emisor tras la reversión.

## Abastecimiento en SQLite

- [x] Probar el catálogo de almacén para Pilas y el flujo con insumos activos de una carga preexistente.
- [x] Registrar una requisición, autorizar con otro usuario, cargar las líneas en una orden, autorizarla y registrar recepciones. Verificar saldos parciales y control de duplicados en las pruebas de compras.
- [ ] Repetir en la obra principal. En MySQL de pruebas faltan las tablas `obra_requisicion_autorizaciones` y `solicitudes_compra_requisicion`, y las columnas `obra_requisiciones.planeacion_gasto_id`, `ordenes_compra.solicitud_compra_requisicion_id` y `orden_compra_detalles.obra_requisicion_detalle_id`. Revisar las migraciones de ese entorno antes de repetir. No se modificó el esquema.
- [ ] Si se requiere explosión de insumos, resolver la primera carga de Pilas. El método [admiteExplosionInsumos](../app/Models/Obra.php) exige insumos activos para habilitarla.

## Pendientes para aceptación operativa

- [ ] Probar con perfiles reales de captura, autorización y facturación en una obra de prueba. Revisar visualmente el PDF, su impresión y el borrador.
- [ ] Revisar el campo `conceptos.*.unidad`. Al omitirlo, el controlador de facturación produjo un error por clave ausente aunque la validación lo permite. La prueba final incluye el campo como lo hace la pantalla.
- [ ] Validar el timbrado con un proveedor configurado para pruebas y cotejar XML y PDF. Facturapi fue sustituido por un doble local. No hubo emisión fiscal, envío de correos ni solicitud al proveedor. El PDF de presupuesto sí fue generado por la aplicación.

## Repetición

Desde la raíz del proyecto, con MySQL de pruebas y la extensión PDO SQLite disponible para PHP. El conjunto de ocho suites pasó con **32 pruebas y 636 verificaciones** e incluye el recorrido principal.

```powershell
php -d extension=pdo_sqlite vendor/bin/phpunit --do-not-cache-result --filter 'CicloPilasTest|ObraPerforacionesPresupuestoTest|ObraCivilRequisicionTest|ObraCivilInsumoExcelParserTest|ObraRequisicionAutorizacionTest|ObraFacturaAmortizacionTest|PresupuestoCabeceraTest|CompraRecepcionDirectaRequisicionTest' tests/Feature
```
