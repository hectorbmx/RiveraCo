# API de mensajería · MS-03

Las rutas usan el prefijo `/api/v1/mensajeria`, token Sanctum, cuenta `usuarios_app` activa y permiso efectivo `mensajeria.access`. La identidad del remitente procede del token. Los recursos de una conversación exigen participación.

| Método y ruta | Parámetros | Respuesta |
|---|---|---|
| GET `/usuarios` | `q` opcional, `page` desde 1 | `ok` y `data` paginado con ID y nombre de usuarios con permiso. No incluye al solicitante. |
| POST `/conversaciones` | `user_id` | `ok` y `conversation_id`. Reutiliza una conversación existente. |
| GET `/conversaciones` | `before` ID opcional, `limit` de 1 a 100 | `data` por última actividad descendente y luego ID, con ID y nombre de la otra persona y cursor propio. |
| GET `/conversaciones/{id}/mensajes` | `before` ID opcional, `limit` de 1 a 100 | `data` en orden descendente de ID. |
| POST `/conversaciones/{id}/mensajes` | `body` y `client_message_id` UUID | `data` con el mensaje guardado. Un reintento idéntico devuelve el mismo registro. |
| POST `/conversaciones/{id}/lectura` | `message_id` | `unread_count` actualizado. El ID debe pertenecer a la conversación. |
| GET `/no-leidos` | Ninguno | `count` exacto de mensajes entrantes posteriores al cursor. |

Para obtener la siguiente página, enviar como `before` el ID del último elemento recibido. Las conversaciones se ordenan por última actividad e ID. Si cambia la actividad entre páginas, una conversación puede moverse y el cliente debe deduplicar por ID y actualizar desde la primera página. Las listas devuelven como máximo 50 registros por defecto.

Un token ausente o inválido devuelve 401. La cuenta móvil inactiva, el permiso ausente o una conversación ajena devuelven 403. Datos inválidos, un cursor ajeno y el reuso de un UUID con otro contenido devuelven 422. La lectura no se actualiza al consultar el historial.

Ejemplo de envío, con UUID de muestra.

```json
{"body":"Ya quedó revisado","client_message_id":"a27c6d4f-908d-4a8a-9bd0-7a87f0d4d093"}
```

El cliente debe conservar el mismo UUID cuando reintente la misma intención de envío y usar uno nuevo para un mensaje distinto. Las fechas se devuelven según la representación de la base de datos. Antes de integrar el cliente se debe acordar una representación explícita de zona horaria.

La API del agente Connect y la app móvil aún no están implementadas. La migración de mensajería debe aplicarse mediante el proceso habitual antes de usar estas rutas.
