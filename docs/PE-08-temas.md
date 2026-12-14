# PE-08 · Revisión de temas de Rivera

14 de diciembre de 2026 · Entorno local · Navegador interno de Codex

## Alcance

Se alternó el selector de tema en 134 URL autenticadas. Al agrupar identificadores numéricos y redirecciones se obtuvieron 128 patrones de ruta de destino. El ancho principal fue de 908 px, con comprobaciones adicionales a 1366 px. Se restauró el Dashboard en modo claro.

| Grupo | Vistas revisadas |
| --- | --- |
| 08.1 | Clientes y proveedores, listados, altas, edición y detalle de proveedor |
| 08.2 | Productos, existencias, kárdex, documentos, devoluciones y cortes |
| 08.3 | Máquinas, ajuste de servicio y vehículos |
| 08.4 | Mantenimiento, alta, edición y detalle de materiales preventivos |
| 08.5 | Obra Civil, insumos, estimaciones, reportes, revisión de campo, solicitudes y costos |
| 08.6 | Órdenes de compra, requisiciones, facturas por orden, captura y detalle de recepción directa |
| 08.7 | Listados de pagos a proveedores y programación de pagos |
| 08.8 | Cajas chicas, reposiciones, alta, detalle, revisión y relaciones |
| 08.9 | Facturas, empresas SAT, descargas, visor y estadísticas CFDI, borradores, facturación, conceptos, notas de crédito y complementos |
| 08.10 | Empleados, asistencia, generador de nómina, corrida y promedios |
| 08.11 | Agenda, calendario operacional y seguimientos |
| 08.12 | Giralda y Huentitán, personal, herramientas, inventario, órdenes, entradas y salidas |
| 08.13 | Reportes de maquinaria, diario, historial y cortes guardados |
| 08.14 | Usuarios, configuración, catálogo de roles y máquinas |
| 08.15 | Telefonía, extensiones, notificaciones, Dashboard, Obras y Presupuestos |

## Resultados y límites

Se revisaron textos renderizados, fondo opaco más cercano, anchos, recortes y capturas seleccionadas. Se corrigieron las alertas detectadas en oscuro y se repitieron las comprobaciones afectadas. El desplazamiento horizontal de tablas anchas queda dentro de sus contenedores. Se verificaron también los ejes SVG y leyendas de las gráficas fiscales.

En 105 URL el muestreo de Light encontró al menos un texto con relación de contraste estimada inferior a 4.48 a 1. Se conservaron los colores de Light. El muestreo es orientativo, no certifica accesibilidad ni cubre todas las combinaciones de transparencias, estados dinámicos, permisos, registros o pestañas internas. No se enviaron formularios. La vista previa de una nota de crédito se abrió dos veces y se excluyó del recuento por ser un PDF. Esa ruta solicita la previsualización a Facturapi.

## Pendientes funcionales fuera del cambio de estilos

- El catálogo de pilas solicita la vista ausente `catalogo_pilas.index`.
- En el alta de pagos a proveedores, la plantilla lee `fecha` sobre un identificador numérico. El controlador también requiere una factura al guardar.
- El detalle de un pago SAT requiere la tabla local `sat_pago_cancelacion_intentos`, que no existe en esta instalación.
- Las altas de tarifario y detalle de tarifario responden con texto provisional en `routes/web.php`.
- Un enlace de edición de obra respondió 404. Se comprobó la vista con otra obra.

## Pruebas repetibles

Con Vite en desarrollo, abrir los archivos de `tests/Frontend/` llamados `dark-forms.html`, `dark-tables.html`, `dark-interactions.html` y `dark-modules.html`. Cada vista debe terminar en `PASS`. Ejecutar también `node --test tests/js/theme.test.js`. Los archivos de prueba se conservan en el repositorio y se excluyen de las transferencias a producción.
