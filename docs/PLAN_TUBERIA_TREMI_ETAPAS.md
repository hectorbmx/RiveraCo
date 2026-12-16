# Plan de trabajo: etapa de tubería tremi

## Objetivo y acuerdos

- Agregar **Tubería tremi** como cuarta etapa obligatoria para las comisiones nuevas, después de colocación de acero y antes del colado. Bentonita y ademe siguen siendo opcionales.
- La fotografía de tubería tremi será opcional. No se asignará una unidad o cantidad de producción a esta etapa sin una definición funcional.
- Cada etapa debe terminar a la misma hora o después de su inicio. El inicio de una etapa aplicable debe ser igual o posterior al final de la etapa aplicable anterior. Las correcciones también deben respetar la etapa posterior.
- Se admitirán trabajos que crucen de un día a otro mediante fechas explícitas. Una hora anterior no implica automáticamente que corresponde al día siguiente.
- Las comisiones existentes conservarán sus etapas y no se bloquearán por carecer de tubería tremi o fechas históricas. Los nuevos campos de fecha serán nullable para preservar los datos anteriores.

## Hallazgos del paso 1

- El servicio compartido `app/Services/Comisiones/ComisionEtapasService.php` define cinco etapas y crea sus registros al generar una comisión. Agregar una etapa a la definición sin distinguir las comisiones existentes no resuelve por sí solo la compatibilidad histórica.
- Las horas existentes se guardan como campos `TIME`; no contienen fecha suficiente para distinguir un cruce de medianoche. La fecha general de la comisión no sustituye las fechas de inicio y fin de cada etapa.
- La validación actual contempla el orden y el estado de las etapas aplicables, pero necesita validaciones cronológicas adicionales. Hay flujos separados para actualizar, completar y corregir etapas que deben aplicar las mismas reglas.
- La creación y seguimiento web, sus rutas, permisos, vistas y notificaciones reconocen nombres o listas de etapas. Se deberán revisar junto con la configuración de producción y las reglas de fotografías, sin convertir la foto opcional de tremi en un requisito.
- La API de residente comparte servicios con Laravel. En la revisión inicial, la aplicación móvil localizada en `C:/xampp/htdocs/rivera/app` enviaba horas sin fechas y definía nombres de etapas en el cliente. En el paso 4 se actualizó esa interfaz con acceso autorizado a su carpeta.
- Una versión móvil anterior no puede comunicar explícitamente un cambio de día. Además, es necesario comprobar el comportamiento de todos los clientes existentes antes de activar el nuevo requisito en producción; agregar campos opcionales a la respuesta no garantiza compatibilidad funcional por sí solo.
- La aplicación usa la zona horaria `America/Mexico_City`; la comparación debe tratar fecha y hora bajo la misma configuración del servidor y presentar valores coherentes en web y móvil.

## Diseño propuesto

1. Agregar fechas de inicio y fin nullable a cada etapa, conservando los campos de hora y los contratos existentes. Para comisiones nuevas exigir la información necesaria al guardar cada etapa; en la interfaz se pueden proponer fechas iniciales, pero el usuario debe poder seleccionar otro día.
2. Determinar el esquema de etapas por comisión: las nuevas incluyen tremi; las históricas conservan sus cinco etapas, incluso si todavía están abiertas. No hacer un relleno masivo de etapas ni inventar fechas históricas.
3. Centralizar la validación de intervalos en el servidor y reutilizarla desde la web y la API. Considerar solo etapas aplicables; al corregir, comprobar tanto la etapa anterior como la siguiente. Serializar las modificaciones de una misma comisión para evitar que dos capturas simultáneas eludan la validación.
4. Mantener el historial sin alterar ni inventar fechas. En capturas o correcciones históricas, si faltan fechas se comparan las horas; para registrar un cruce de día se deben indicar las fechas reales en las etapas involucradas.
5. Ampliar la API sin eliminar campos existentes y acordar una transición verificable para clientes móviles anteriores. Para comisiones nuevas no debe aceptarse una captura que omita datos necesarios para validar correctamente un cruce de día. Evaluar identificación de capacidad o versión de cliente antes de decidir el mecanismo concreto.
6. Actualizar las pantallas web y móvil, sus nombres, fechas y mensajes. Revisar las rutas y permisos existentes para decidir el acceso a la nueva etapa conforme al modelo actual.

## Pasos y checkpoints

- [x] **Paso 1. Análisis y diseño:** identificar componentes, compatibilidad histórica, fechas, API y aplicación móvil. Resultado: este documento; no se modificaron datos ni comportamiento.
- [x] **Paso 2. Datos y reglas compartidas:** migración compatible, creación diferenciada para comisiones nuevas y validación cronológica centralizada, incluidas correcciones. La configuración `COMISIONES_TREMI_HABILITADA` permanece desactivada hasta completar web y móvil; la migración no se ejecutó automáticamente.
- [x] **Paso 3. Laravel web:** captura, seguimiento, edición, fotografías opcionales y presentación de fechas. Tubería tremi utiliza los permisos existentes de acero para edición, borrado y fotografías, por decisión del usuario. La etapa permanece desactivada hasta integrar el cliente móvil.
- [x] **Paso 4. API y aplicación móvil:** contrato de fechas, captura móvil, identificación de capacidad y protección de versiones anteriores. La app actualizada envía `X-Comisiones-Cronologia: 1`; los clientes anteriores conservan las comisiones históricas, pero deben actualizarse para crear o modificar las nuevas. Con el esquema activo, el endpoint móvil anterior de alta rechaza nuevos registros e indica actualizar la app.
- [ ] **Paso 5. Pruebas integrales:** etapas obligatorias y opcionales, cruces de día, correcciones, concurrencia, fotos, registros históricos y web/API/móvil.
- [ ] **Paso 6. Preparación de despliegue:** documentar migración, orden de publicación web/móvil y verificaciones posteriores; no alterar comisiones históricas.

## Puntos a resolver durante la implementación

- Antes de activar el esquema, distribuir la app actualizada y verificar si existen otros consumidores del endpoint anterior. La cabecera identifica soporte de contrato, no autentica al cliente; la validación de fechas sigue siendo obligatoria en el servidor.
- El esquema se habilitó en el entorno local para probarlo; la comisión local 90 se ajustó individualmente antes de iniciar colado. La activación en producción requiere completar las pruebas y coordinar la distribución móvil.
- Definir el tratamiento de una corrección histórica sin fechas suficientes, preservando la operación sin inventar datos.
- Si en el futuro se requiere separar los permisos finos de tubería tremi de los de acero, definirlos y configurarlos antes de cambiar la autorización.
- Confirmar en pruebas la captura opcional de fotografías y que tremi no exige un dato de producción ajeno a su operación.
