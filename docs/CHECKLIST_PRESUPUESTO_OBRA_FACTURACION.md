# Del presupuesto a la factura

Rivera Construcciones · Revisión local del 15 de diciembre de 2026

**CO-01 · Pilas** — [Resultado del recorrido y pendientes](CO-01-pilas.md). Se validó el avance, la asistencia, las horas máquina y el vínculo de una factura simulada. Las compras desde requisición se probaron en un entorno separado.

## Qué está disponible por área

**Probado** indica que una prueba automatizada cubre el paso. **Disponible** indica que se encontró el flujo en la aplicación y falta comprobarlo con el rol y la obra elegidos. **Condicionado** requiere revisar un dato o configuración. **Sin confirmar** indica que falta evidencia para darlo por listo.

| Paso | Pilas | Pozos | Obra Civil |
|---|---|---|---|
| Crear presupuesto comercial | Probado | Probado por partidas | Sin confirmar como tipo propio |
| Generar PDF del presupuesto | Probado | Probado | Sin confirmar para Civil |
| Aprobar versión y generar obra | Probado | Probado | Condicionado al tipo de obra activo y al presupuesto de origen |
| Importar explosión de insumos | Condicionado a insumos activos | Sin opción en el flujo revisado | Probado el lector de Excel. Carga desde la obra |
| Registrar avance | Probado con perforaciones de la versión | Condicionado a tener perforaciones programadas | Disponible por reportes de campo y estimaciones |
| Registrar asistencia y horas máquina | Disponible | Disponible | Disponible |
| Requisición, autorización, compra y recepción | Probado | Disponible por el flujo general, pendiente de prueba por área | Probado |
| Preparar y autorizar borrador de factura | Disponible | Disponible | Disponible |
| Timbrar y vincular CFDI con obra | Disponible | Disponible | Disponible |

### Decisiones antes de arrancar

- **Civil.** El editor comercial admite Pilas, Pozos, Muros y Anclas. Confirmar si Civil se cotiza como Muros o Anclas, o si necesita su propio tipo y PDF. El catálogo de conceptos que se importa en una obra civil sirve para operar la obra. Por sí solo no acredita la cotización comercial.
- **Insumos.** El sistema pide una obra para cargar la explosión. Civil permite la carga inicial. En Pilas se exige una explosión activa para abrir esa opción. Confirmar cómo se hará la primera carga en una obra nueva. En Pozos, validar si se necesita esta función o basta el catálogo de almacén.
- **Avance de Pozos.** Una cotización por partidas puede generar obra sin perforaciones. Definir las unidades de avance y comprobar la programación antes de reportar producción.

## Lista de control por obra

Usar una copia por proyecto. Marcar cada casilla cuando exista evidencia. Para un paso opcional que no aplique, anotar el motivo.

| Área | Cliente | Obra y clave | Responsable | Fecha |
|---|---|---|---|---|
| | | | | |

### 1. Cotización y PDF · Presupuestos

- [ ] Seleccionar el área, registrar cliente o prospecto, nombre de obra y ubicación.
- [ ] Capturar volumetría de Pilas o partidas de Pozos. En Civil, documentar el origen de la cotización.
- [ ] Revisar cantidades, unidades, precios, subtotal, impuestos, total y condiciones.
- [ ] Guardar la versión que se presentará al cliente.
- [ ] Abrir el PDF de esa versión y comprobar que coincide con la captura. Revisar la vista de impresión y conservar el archivo.
- [ ] Registrar la aceptación del cliente y confirmar sus datos oficiales antes de generar la obra.

**Evidencia** — Folio __________ Versión __________ Total __________ PDF __________

### 2. Alta de obra y materiales · Presupuestos / Obras

- [ ] Verificar que la obra aún no exista. Si existe, revisar el vínculo antes de crear otra.
- [ ] Aprobar la versión elegida con el tipo de obra correcto, responsable y fecha de inicio. Si Civil parte de una obra ya creada, verificar su clave y presupuesto de referencia.
- [ ] Abrir la ficha de obra y cotejar cliente, presupuesto vinculado, importe contratado con IVA y planeación semanal.
- [ ] En Civil, importar y comprobar el catálogo de conceptos por edificio y partida, cuando aplique.
- [ ] Si se necesita explosión, importar el archivo de insumos en la obra correcta y cotejar claves, unidades, cantidades, costos y saldos. Revisar la carga activa antes de sustituirla.
- [ ] Asignar personal, maquinaria y responsables de captura y autorización.

**Evidencia** — Clave de obra __________ Catálogo o archivo activo __________

### 3. Operación de campo · Obras

Repetir por jornada o periodo según corresponda.

- [ ] Pilas y Pozos — comprobar perforaciones programadas, registrar las ejecutadas y conciliar el avance contra el programa.
- [ ] Civil — capturar el reporte de campo por concepto, revisarlo y aprobarlo o devolverlo. Generar la estimación cuando corresponda.
- [ ] Asistencias — registrar personal por fecha, revisar incidencias y cotejar el reporte semanal.
- [ ] Horas máquina — comprobar máquina, obra y fecha. Registrar lecturas u horas y revisar diferencias o duplicados.
- [ ] Validar el avance acumulado que servirá de respaldo al importe a facturar.

**Evidencia** — Periodo __________ Reporte o estimación __________ Avance __________

### 4. Abastecimiento · Requisiciones / Órdenes de compra

Repetir por solicitud. Las compras pueden avanzar en paralelo con el trabajo de campo.

- [ ] Crear la requisición de la obra con material, unidad, cantidad y origen del insumo.
- [ ] Obtener autorización de una persona distinta del solicitante. Identificar cantidades parciales y pendientes.
- [ ] Generar la orden de compra vinculada a la obra y a la solicitud autorizada. Revisar proveedor, cantidades, precios, impuestos y total.
- [ ] Registrar recepción total o parcial y cotejar lo solicitado, autorizado, comprado, recibido y pendiente.

**Evidencia** — Requisición __________ Orden __________ Recepción __________ Saldo __________

### 5. Borrador y facturación · Obras → Facturación

- [ ] Determinar el concepto e importe del corte con el avance, la estimación o las condiciones del contrato. Descontar lo ya facturado cuando corresponda.
- [ ] Crear el borrador desde la obra y revisar emisor, receptor, datos fiscales, conceptos, anticipo, amortización, retenciones, impuestos y total aplicables.
- [ ] Imprimir o revisar el borrador. Obtener autorización administrativa. Si se rechaza, corregirlo y volver a presentar.
- [ ] Verificar que el borrador autorizado siga pendiente de facturar y que no exista un CFDI previo para el mismo corte.
- [ ] Timbrar desde el flujo autorizado y comprobar que el borrador quede **Facturado**.
- [ ] Localizar el CFDI en la misma obra y cotejar UUID, cliente, importe, XML y PDF.
- [ ] Conciliar el acumulado facturado contra el monto acordado y documentar el saldo por facturar.

**Evidencia** — Borrador __________ Autorizó __________ UUID __________ Importe __________ Saldo __________

**Criterio de cierre.** El ciclo de facturación del corte termina con el CFDI timbrado, vinculado y conciliado. Si hay saldo por facturar, repetir el corte. La cobranza y el cierre administrativo de la obra quedan fuera de esta lista.

## Alcance de la revisión

Se revisaron las rutas de Laravel y las reglas de [presupuestos](../app/Models/Presupuesto.php), [obras](../app/Models/Obra.php), [aprobación](../app/Http/Controllers/ObraController.php), [perforaciones](../app/Support/PerforacionesVersionObra.php), [insumos](../app/Http/Controllers/ObraCivilController.php) y [facturación](../app/Http/Controllers/Sat/SatFacturacionController.php).

Pasaron 27 pruebas con 708 verificaciones en siete suites de tests/Feature. Cubren cabecera y partidas, PDF, generación de obra, perforaciones, lectura de insumos, autorización de requisiciones, compras, recepciones y cálculo de amortización en borrador. Falta ejecutar un ciclo completo por área con sus permisos, revisar la impresión física y validar el timbrado en un entorno de pruebas. Durante esta revisión no se emitieron CFDI.
