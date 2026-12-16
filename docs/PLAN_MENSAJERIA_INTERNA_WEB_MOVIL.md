# Plan de trabajo · Mensajería interna web y móvil

Estado: planificación · 15 de diciembre de 2026

## Objetivo

Permitir conversaciones privadas de texto entre dos usuarios de Rivera. En la web habrá un sobre junto a la campana. La aplicación móvil consumirá una API que comparte conversaciones, mensajes y estado de lectura con la web. SIRICO Connect avisará en la computadora cuando el navegador esté cerrado y el agente esté activo.

La campana conserva los avisos existentes. El sobre presenta el contador de mensajes sin leer y acceso al buzón.

## Alcance inicial

- Conversación entre dos usuarios y búsqueda de destinatarios disponibles.
- Lista de conversaciones, historial, envío y lectura de mensajes.
- Contador propio y actualización periódica mientras la pantalla o aplicación esté activa.
- API móvil autenticada y controles de participación.
- Avisos de escritorio mediante SIRICO Connect, con acceso a la conversación.
- Presentación adaptable a móvil, Light y Dark.
- Pruebas de concurrencia, seguridad y sincronización entre clientes.

Quedan para una etapa posterior los grupos, adjuntos, edición o eliminación de mensajes y notificaciones push con la app cerrada. La frecuencia de consulta se elegirá durante las pruebas de carga.

## Hallazgos del barrido

| ID | Hallazgo | Implicación |
|---|---|---|
| H-01 | No se encontró un módulo ni tablas dedicadas a conversaciones entre usuarios. | Crear almacenamiento propio para mensajes y participantes. |
| H-02 | La web usa autenticación, roles y permisos. El modelo `User` tiene relación con `UsuarioApp`. | Usar la identidad `users.id` en ambos clientes. |
| H-03 | La API móvil v1 usa Sanctum. `AppMobileAccessService` valida la existencia y estado activo de `usuarios_app`. | Mantener autenticación y restricciones móviles existentes. |
| H-04 | La campana muestra avisos de Laravel almacenados en `notifications` y permite marcarlos como leídos. | Separar el estado de mensajes del estado de avisos. |
| H-05 | El endpoint web de avisos limita los resultados a diez y cuenta esa colección. La campana se construye al cargar la página. | Crear un contador exacto para mensajes y su actualización. |
| H-06 | Broadcasting está configurado por entorno. No se localizaron las dependencias cliente de Echo o Pusher en el proyecto web. | Empezar con consultas periódicas, sin suponer WebSockets operativos. |
| H-07 | Una cuenta web y una cuenta habilitada para la app móvil no son necesariamente equivalentes. | Definir directorio y elegibilidad por canal antes de implementar. |
| H-08 | SIRICO Connect dispone de una API de notificaciones con Sanctum y validación del dispositivo. Consulta hasta diez avisos no leídos. | Revisar paginación y conteo para evitar omitir mensajes cuando haya varios pendientes. |
| H-09 | Existe un flujo documentado de aviso de escritorio y apertura en navegador mediante enlace temporal de un solo uso. El comportamiento depende de la configuración del dispositivo. | Evaluar su reutilización para abrir conversaciones sin alterar los avisos existentes ni marcar mensajes como leídos antes de abrirlos. |

Referencias: [rutas móviles](../routes/api.php), [acceso móvil](../app/Services/Mobile/AppMobileAccessService.php), [notificaciones web](../app/Http/Controllers/NotificationController.php), [notificaciones móviles](../app/Http/Controllers/Api/V1/AppNotificationController.php) y [barra superior](../resources/views/layouts/admin.blade.php).

Para Connect consultar [API del agente](../app/Http/Controllers/Api/Agent/AgentNotificationController.php) y [plan de apertura de notificaciones](ROADMAP_AGENT_NOTIFICATION_OPEN_LINKS.md). El estado real del código instalado y su repositorio se comprobarán durante la ejecución.

## Reglas propuestas

- Una conversación directa por pareja de usuarios, incluso si ambos intentan iniciarla al mismo tiempo.
- Solo los participantes pueden consultar o enviar mensajes en ella. El servidor determina el remitente a partir de la sesión o token.
- Cada mensaje conserva autor, contenido y fecha. Cada participante tiene su propio punto de lectura.
- Leer en un cliente actualiza el estado compartido para el mismo usuario. La próxima consulta del otro cliente refleja el cambio.
- El contador suma mensajes entrantes no leídos, excluye los enviados por el propio usuario y no depende del tamaño de la lista visible.
- Mostrar un aviso de escritorio no marca el mensaje como leído. La lectura se confirma desde la conversación y se comparte entre web, móvil y Connect.
- El aviso en la computadora requiere Connect instalado, ejecutándose, autenticado y con conexión. Debe respetar las preferencias del dispositivo.
- Limitar longitud y frecuencia de envío. Tratar el texto como texto y escapar su contenido al mostrarlo.
- Definir qué ocurre al desactivar una cuenta, qué usuarios aparecen en el directorio y cuánto tiempo se conservan mensajes antes de liberar.
- Un aviso en el sobre no sustituye al mensaje. Abrir la conversación marca los mensajes recibidos hasta el punto efectivamente leído.

## Tareas y checkpoints

### MS-01 · Reglas y diseño

- [x] Inventariar cuentas web y móviles y proponer el criterio de destinatario.
- [x] Proponer permisos, desactivación, límites, retención y manejo de reintentos.
- [x] Diseñar tablas, índices, claves, conteo y lectura.
- [ ] Confirmar las decisiones de negocio señaladas en el diseño.

[Consultar diseño y checkpoint MS-01](MS-01_DISENO_MENSAJERIA.md).

**Checkpoint 1** — Reglas y esquema revisados, con ejemplos de dos usuarios y de una cuenta desactivada. Las decisiones abiertas quedan registradas.

### MS-02 · Persistencia y servicios

Avance: migración y servicio implementados. La regla de acceso se actualizó a petición de asignar el permiso por roles. El servicio exige `mensajeria.access` y respeta las denegaciones individuales. En la base local el permiso existe con guard `web` y está asignado a super-admin y admin-rivera. La pantalla de usuarios ya ofrece opciones para heredar, otorgar y negar permisos del catálogo.

- [x] Crear migraciones para conversaciones, participantes y mensajes con índices para historial y no leídos.
- [x] Impedir conversaciones duplicadas por pareja y probar creación simultánea en MySQL con dos procesos.
- [ ] Implementar servicio compartido para iniciar conversación, enviar, listar y marcar lectura.
- [ ] Definir orden estable, paginación y manejo de mensajes coincidentes en tiempo.
- [x] Implementar control de frecuencia y validación de contenido. Las pruebas cubren 30 envíos, reintento y rechazo del siguiente.
- [x] Probar creación simultánea en MySQL. Reintentos, límites, cursores ajenos y acceso de participantes cuentan con pruebas SQLite.
- [ ] Ampliar la cobertura concurrente de envío, lectura y reintentos en MySQL.

**Checkpoint 2** — Dos usuarios pueden conversar mediante pruebas del servidor. Un tercero recibe acceso denegado y los conteos son correctos.

### MS-03 · Contrato API móvil

Implementación inicial y ejemplos en [API de mensajería](API_MENSAJERIA_MS03.md). Las rutas y pruebas HTTP usan Sanctum, cuenta móvil activa y permiso efectivo. Queda por acordar la representación de zona horaria y validar simultaneidad adicional en MySQL.

Rutas propuestas bajo `/api/v1`, sujetas a revisión de nombres y convenciones existentes.

| Operación | Ruta propuesta |
|---|---|
| Buscar destinatarios | `GET /mensajeria/usuarios` |
| Listar y abrir conversaciones | `GET /mensajeria/conversaciones` y `POST /mensajeria/conversaciones` |
| Consultar historial | `GET /mensajeria/conversaciones/{id}/mensajes` |
| Enviar mensaje | `POST /mensajeria/conversaciones/{id}/mensajes` |
| Confirmar lectura | `POST /mensajeria/conversaciones/{id}/lectura` |
| Consultar contador | `GET /mensajeria/no-leidos` |

- [ ] Acordar JSON, paginación, fechas con zona horaria, errores, límites y versión del contrato.
- [ ] Integrar Sanctum, usuario móvil activo y permiso de mensajería acordado.
- [ ] Validar participación en cada conversación y no exponer destinatarios no elegibles.
- [ ] Definir respuesta para sesión vencida, cuenta desactivada y mensajes repetidos por reintento.
- [ ] Probar acceso válido, no autenticado, desactivado y de un tercero.
- [ ] Documentar ejemplos de solicitud y respuesta sin datos reales.

**Checkpoint 3** — Contrato documentado y probado con dos identidades móviles y un tercero sin acceso.

### MS-04 · Buzón web

Implementación inicial preparada. Incluye sobre, contador, búsqueda de usuarios, conversación y consulta periódica. La migración se aplicó en la base local y las conversaciones se ordenan por última actividad. La lectura espera a que el final del historial esté visible en la ventana. El 16 de diciembre de 2026 la sesión del navegador interno estaba cerrada, por lo que la revisión visual con dos sesiones sigue pendiente.

- [ ] Agregar el sobre junto a la campana, conservando sus iconos y comportamiento.
- [ ] Mostrar contador exacto y conversaciones recientes con acceso al buzón.
- [ ] Crear listado, búsqueda de destinatario, historial y formulario para responder.
- [ ] Implementar estados vacío, cargando, error y reintento sin duplicar mensajes.
- [ ] Añadir consulta periódica con pausa cuando la página no esté visible y limpieza al salir.
- [ ] Comprobar teclado, etiquetas accesibles, anchos móviles y ambos temas.

**Checkpoint 4** — Dos usuarios intercambian mensajes en web y solo ellos ven la conversación. El contador coincide con lo no leído.

### MS-05 · Integración móvil

- [ ] Localizar el repositorio y confirmar alcance de cambios del cliente móvil.
- [ ] Implementar listado de conversaciones y acceso al historial.
- [ ] Implementar envío, errores, reintento y control de duplicados.
- [ ] Sincronizar lectura y contador con la API.
- [ ] Consultar novedades mientras la app está activa y detener consultas al salir o pasar a segundo plano.
- [ ] Validar sesión vencida, conexión intermitente y retorno a la app.

**Checkpoint 5** — Un mensaje enviado desde web aparece en móvil y viceversa. Leer en un cliente actualiza el contador del otro en la siguiente consulta.

### MS-06 · SIRICO Connect

- [ ] Localizar el código fuente, la versión instalada y el mecanismo actual de consulta y aviso de escritorio.
- [ ] Definir si el agente usará una notificación existente o un recurso específico de mensajes. Mantener el sobre independiente de la campana.
- [ ] Diseñar el contrato del aviso con identificador estable, conversación y contador, sin incluir contenido sensible innecesario en la notificación del sistema.
- [ ] Autenticar el dispositivo con el mecanismo vigente y comprobar que pertenece al destinatario.
- [ ] Resolver paginación, múltiples mensajes pendientes y deduplicación por dispositivo, incluyendo reinicios y reconexiones.
- [ ] Respetar preferencias del equipo y evitar avisos repetidos de mensajes ya leídos en web o móvil.
- [ ] Al pulsar el aviso, abrir la conversación mediante el flujo seguro de enlace temporal cuando esté habilitado. Si no lo está, respetar la preferencia configurada.
- [ ] No marcar mensajes como leídos por mostrar o descartar un aviso. Sincronizar la lectura solo al confirmar la apertura de la conversación.
- [ ] Probar navegador cerrado, agente activo, desconexión y reconexión, múltiples equipos, sesión revocada y usuario sin acceso.
- [ ] Documentar instalación, actualización, configuración y comportamiento cuando Connect esté cerrado o sin conexión.

**Checkpoint 6** — Con el navegador cerrado y Connect activo, llega un aviso de escritorio. Al abrirlo se accede únicamente a la conversación autorizada y el estado se sincroniza con web y móvil.

### MS-07 · Validación final

- [ ] Probar simultaneidad, orden, historial paginado y más de diez mensajes sin leer.
- [ ] Probar usuarios sin permiso, desactivados, terceros y cambios de sesión.
- [ ] Revisar rendimiento de consultas y frecuencia con una cantidad representativa de usuarios.
- [ ] Validar ausencia de scripts ejecutables en texto y datos sensibles en registros técnicos.
- [ ] Comprobar que Connect no repita avisos y que no marque mensajes como leídos antes de abrir la conversación.
- [ ] Ejecutar pruebas automatizadas y verificar Light, Dark, escritorio y móvil.
- [ ] Preparar migraciones, respaldos y procedimiento de despliegue. Excluir pruebas y artefactos de prueba del paquete productivo.
- [ ] Registrar resultados, limitaciones y responsables de aceptación.

**Checkpoint 7** — Web, API, app móvil y Connect aceptados con dos cuentas reales de prueba. Migraciones y procedimiento de liberación revisados.

## Registro de hallazgos durante ejecución

| ID | Fecha | Hallazgo | Impacto | Estado |
|---|---|---|---|---|
| | | | | |

## Control de avance

| Punto | Estado |
|---|---|
| MS-01 · Reglas y diseño | Propuesta lista, decisiones pendientes |
| MS-02 · Persistencia y servicios | Implementación inicial, validación concurrente pendiente |
| MS-03 · Contrato API móvil | Implementación inicial, validaciones pendientes |
| MS-04 · Buzón web | Implementación inicial, validación visual pendiente |
| MS-05 · Integración móvil | Pendiente |
| MS-06 · SIRICO Connect | Pendiente |
| MS-07 · Validación final | Pendiente |
