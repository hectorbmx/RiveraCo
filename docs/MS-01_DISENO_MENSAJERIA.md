# MS-01 · Reglas y diseño de mensajería

Fecha de revisión: 15 de diciembre de 2026

## Resultado

El diseño base está preparado para conversaciones directas compartidas entre web, app móvil y SIRICO Connect. Las decisiones marcadas como **propuesta** deben confirmarse antes de construir las migraciones de MS-02.

Actualización posterior: el permiso `mensajeria.access` se asignó a dos roles en la base local. El servicio ahora exige ese permiso y respeta las denegaciones individuales. Esto reemplaza la propuesta de habilitación general por defecto.

## Inventario del entorno local

| Componente | Hallazgo |
|---|---|
| Cuentas web | 22 registros en `users`. La tabla no tiene una columna de estado activo ni borrado lógico. El acceso web consultado autentica correo y contraseña. La cantidad no acredita que todas las cuentas deban aparecer en el directorio. |
| Cuentas móviles | 22 registros activos y ninguno inactivo, sin contar registros eliminados lógicamente. `usuarios_app` tiene `user_id`, `is_active` y `deleted_at`. |
| Connect | Dos dispositivos no revocados. La autorización del agente relaciona usuario, token y dispositivo y rechaza dispositivos revocados. No se verificó que estén conectados actualmente. |
| Notificaciones | Los avisos existentes tienen lectura propia. No existe todavía un buzón de mensajes. |

Las cantidades son una fotografía de la base local y pueden cambiar. No se registran nombres ni datos personales en este documento.

## Decisiones propuestas

| ID | Tema | Propuesta para revisión |
|---|---|---|
| D-01 | Identidad | Usar `users.id` para autor y participantes en los tres clientes. No usar un dispositivo ni `usuarios_app.id` como identidad del mensaje. |
| D-02 | Acceso | Crear el permiso `mensajeria.access` y respetar roles y excepciones individuales existentes. API móvil requiere además Sanctum y la validación de cuenta móvil activa. Connect requiere token y dispositivo vigentes. La asignación del permiso a roles se define antes de liberar. |
| D-03 | Directorio | Mostrar cuentas web existentes con permiso de mensajería, sin incluir a quien consulta. La disponibilidad móvil no determina si alguien puede recibir desde web. Como la web no dispone de estado activo explícito, no afirmar que el permiso equivale a cuenta activa. |
| D-04 | Desactivación | Si se revoca el permiso, impedir nuevos envíos y recepción y retirar la cuenta del directorio. Mantener el historial. Desactivar solo el acceso móvil bloquea ese canal y no altera automáticamente el acceso web. Revocar Connect bloquea ese dispositivo. |
| D-05 | Conservación | Conservar mensajes mientras exista la funcionalidad hasta acordar una política institucional. Sin borrado automático en el MVP. La eliminación definitiva de un usuario requiere una decisión de conservación y anonimización previa. |
| D-06 | Contenido | Texto plano obligatorio, sin adjuntos ni HTML, de 1 a 4,000 caracteres después de retirar espacios externos. Permitir saltos de línea. |
| D-07 | Frecuencia | Límite inicial propuesto de 30 envíos por minuto por usuario, evaluado en pruebas. Mostrar un error recuperable sin descartar el texto. |
| D-08 | Reintentos | El cliente genera un UUID por intención de envío y conserva el mismo UUID al reintentar. El servidor devuelve el mensaje existente para un reintento idéntico y rechaza la misma clave con contenido distinto. Una intención nueva usa otro UUID. |
| D-09 | Privacidad | Solo participantes con acceso vigente consultan o envían. No mostrar el texto en logs. Los avisos de Connect serán genéricos hasta acordar si pueden mostrar remitente o contenido. |
| D-10 | Lectura | Actualizar el punto de lectura al abrir y cargar mensajes hasta el último ID visible confirmado por el cliente. Un aviso de Connect por sí solo no marca lectura. |

Los límites de D-06 y D-07 son valores iniciales de diseño, no políticas vigentes. Los roles autorizados, el directorio y la retención requieren validación de negocio.

## Esquema propuesto

### `message_conversations`

| Campo | Uso |
|---|---|
| `id` | Identificador interno. |
| `user_low_id`, `user_high_id` | Identificadores ordenados de los dos usuarios, con restricción `user_low_id < user_high_id`. |
| `created_at`, `updated_at` | Creación y última actualización de la conversación. |

Clave única sobre `(user_low_id, user_high_id)`. Las claves foráneas deben impedir borrado en cascada accidental mientras no exista una política de anonimización. El orden de IDs hace que iniciar A→B y B→A identifique la misma conversación.

### `message_participants`

| Campo | Uso |
|---|---|
| `conversation_id`, `user_id` | Participación y clave única compuesta. |
| `last_read_message_id` | Último mensaje confirmado como leído en esa conversación. Inicialmente nulo. |
| `last_read_at`, `created_at`, `updated_at` | Seguimiento de lectura y alta. |

Índice `(user_id, conversation_id)`. Verificar en servidor que el cursor pertenece a la misma conversación y que no retrocede. Crear exactamente dos participantes en la misma transacción que la conversación. La implementación debe garantizar que coincidan con los usuarios ordenados de la conversación.

### `messages`

| Campo | Uso |
|---|---|
| `id` | Identificador incremental usado para ordenar dentro de cada conversación. |
| `conversation_id`, `sender_id` | Conversación y autor autenticado. |
| `client_message_id` | UUID de idempotencia generado por el cliente. |
| `body` | Texto validado. |
| `created_at` | Fecha de envío del servidor en UTC. |

Índice `(conversation_id, id)` para historial y lecturas. Restricción única `(sender_id, client_message_id)`. Comprobar pertenencia del autor en el servicio y, cuando el motor lo permita, mediante una clave compuesta a participantes. Probar la compatibilidad de claves e índices con MySQL y SQLite antes de fijar la migración.

### Avisos de Connect

Los mensajes y su lectura siguen siendo la fuente de verdad. La integración del agente puede utilizar avisos existentes o un recurso específico, decisión pendiente de MS-06. Cualquier registro de entrega por dispositivo debe identificar mensaje y dispositivo de manera única, conservar el reintento y no equivaler a lectura. No se propone guardar datos secretos del agente en estas tablas.

## Lectura y concurrencia

1. A y B reciben una conversación única. Su punto de lectura inicia vacío.
2. A envía M1 y M2. El contador de B aumenta en dos. El contador de A no aumenta por sus propios mensajes.
3. B abre la conversación, carga hasta M2 y confirma M2. Su contador baja a cero. Al consultar desde otro dispositivo, verá el mismo cursor.
4. Si M3 llega mientras B confirma M2, M3 sigue sin leer. Una confirmación posterior y explícita de M3 actualiza el cursor.
5. Una confirmación antigua de M1 no puede mover hacia atrás el cursor ya situado en M2. Un ID de otra conversación se rechaza.
6. Dos peticiones simultáneas para crear A–B deben converger en la misma conversación mediante la clave única y recuperación del conflicto.
7. Si se revoca el permiso de B, se aplican las reglas de D-04 en la siguiente petición. La historia permanece y Connect debe dejar de mostrar contenido. La política para mensajes pendientes de lectura requiere confirmación antes de liberar.

Los contadores se calculan sobre mensajes de conversaciones en las que participa el usuario, con autor distinto y ID posterior a su cursor. No dependerán de los diez avisos que devuelve actualmente el agente.

## Checkpoint MS-01

- [x] Inventario agregado del entorno local y canales existentes.
- [x] Propuesta de elegibilidad, permisos, límites, reintentos y desactivación.
- [x] Esquema con restricciones e índices propuestos.
- [x] Ejemplos de lectura, sincronización y concurrencia.
- [ ] Confirmar las decisiones de negocio D-02 a D-07 y la política de lectura pendiente al retirar acceso.
- [ ] Validar el esquema contra el motor y los patrones de migración en MS-02.

MS-01 deja una propuesta revisable. Ninguna cuenta, permiso, tabla o configuración fue modificada.
