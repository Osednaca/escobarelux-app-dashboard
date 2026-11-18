# Asistente de IA (concierge) con n8n

El chat del asistente en la app móvil no habla directamente con n8n ni con ningún
proveedor de IA. La URL del webhook y el secreto viven solo en el servidor Laravel.

```
App móvil ──(token Sanctum)──> Laravel POST /api/v1/assistant/messages
                                 │  valida, limita (20/min por cliente)
                                 └──(header secreto)──> Webhook n8n ──> AI Agent ──> Respond to Webhook
```

Mientras `N8N_ASSISTANT_WEBHOOK_URL` esté vacío, `capabilities.ai_assistant` es `false`
en `GET /api/v1/configuration` y el endpoint responde `503 integration_unavailable`
con `retryable=false`: la app muestra un estado "no disponible" honesto.

## Variables de entorno (`.env` de Laravel)

| Variable | Uso |
| --- | --- |
| `N8N_ASSISTANT_WEBHOOK_URL` | URL de **producción** del Webhook de n8n. Debe ser HTTPS (se permite `http://` solo con `APP_ENV=local` o `testing`, p. ej. `http://localhost:5678/webhook/escobarelux-assistant`). |
| `N8N_ASSISTANT_AUTH_HEADER` | Nombre del header de autenticación. Por defecto `X-Escobarelux-Assistant-Key`. |
| `N8N_ASSISTANT_SECRET` | Valor secreto del header. Si está vacío no se envía header (no recomendado). |
| `N8N_ASSISTANT_TIMEOUT` | Segundos de espera de la respuesta de n8n. Por defecto `25`. |

Tras editar `.env` en un servidor con caché de configuración, ejecute
`php artisan config:clear` (o `config:cache`).

## Crear el workflow en n8n paso a paso

1. **Credencial Header Auth.** En n8n: *Credentials → New → Header Auth*.
   - *Name*: `X-Escobarelux-Assistant-Key` (igual a `N8N_ASSISTANT_AUTH_HEADER`).
   - *Value*: el valor de `N8N_ASSISTANT_SECRET` del `.env` de Laravel.
2. **Nodo Webhook** (disparador).
   - *HTTP Method*: `POST`.
   - *Path*: `escobarelux-assistant`.
   - *Authentication*: `Header Auth`, seleccionando la credencial del paso 1.
   - *Respond*: `Using 'Respond to Webhook' Node`.
3. **Nodo AI Agent** conectado al Webhook.
   - *Source for Prompt*: `Define below`; *Prompt (User Message)*: `{{ $json.body.message }}`.
   - *Chat Model*: por ejemplo *OpenAI Chat Model* o *Google Gemini Chat Model* con su credencial.
   - *Memory*: *Simple Memory* con *Session ID* `Define below` y clave
     `{{ $('Webhook').item.json.body.session_id }}` (equivale a `{{ $json.body.session_id }}`
     cuando el nodo lee directamente del Webhook). Así la memoria queda aislada por
     cliente y por conversación.
   - *System Message* sugerido:

     ```
     Eres el concierge virtual de ESCOBARE LUX, un servicio de chófer privado de lujo en
     Los Ángeles. Responde con cortesía, de forma breve y profesional, en el idioma
     {{ $('Webhook').item.json.body.locale === 'es' ? 'español' : 'inglés' }}.
     Puedes dirigirte al cliente como {{ $('Webhook').item.json.body.customer.first_name || 'cliente' }}.
     Ayuda con información general del servicio, preparación de viajes, aeropuertos y
     equipaje. No confirmes reservas, precios ni disponibilidad: indica que la reserva se
     solicita desde la app y que el equipo la confirma. No pidas datos de pago.
     ```
4. **Nodo Respond to Webhook** conectado al AI Agent.
   - *Respond With*: `JSON`.
   - *Response Body*: `{ "reply": {{ JSON.stringify($json.output) }} }`
     (equivale a `{"reply": "{{ $json.output }}"}` pero escapa comillas y saltos de línea).
5. Guarde y **active** el workflow. Copie la **Production URL** del nodo Webhook
   (`https://<su-n8n>/webhook/escobarelux-assistant`, no la *Test URL* `/webhook-test/...`)
   en `N8N_ASSISTANT_WEBHOOK_URL`.

## Contrato con n8n

Laravel envía (`Content-Type: application/json`, header de autenticación configurado):

```json
{
  "session_id": "customer-123:6f1c2a8e-3b4d-4e5f-8a9b-0c1d2e3f4a5b",
  "conversation_id": "6f1c2a8e-3b4d-4e5f-8a9b-0c1d2e3f4a5b",
  "message": "Necesito un traslado al aeropuerto",
  "locale": "es",
  "customer": {"id": "123", "first_name": "Valentina"},
  "source": "escobarelux-mobile",
  "sent_at": "2026-11-18T18:30:00Z"
}
```

En n8n estos campos llegan bajo `$json.body`. Respuestas aceptadas (HTTP 2xx, JSON):
`{"reply": "..."}`, `{"output": "..."}`, `{"text": "..."}` o un arreglo cuyo primer
elemento tenga una de esas claves (por ejemplo `[{"output": "..."}]` al responder con
todos los ítems). Se recorta el texto y se limita a 4000 caracteres.

La app recibe `{"data": {"reply": "...", "conversation_id": "..."}, "meta": {...}}`.

## Errores y límites

- `401 unauthenticated`: sesión de la app inválida.
- `422 validation_failed`: `message` vacío o de más de 1000 caracteres, `conversation_id`
  que no es UUID, `locale` distinto de `en`/`es`, o campos no aceptados.
- `429 rate_limited`: más de 20 mensajes por cliente por minuto (header `Retry-After`).
- `503 integration_unavailable`: sin configuración (`retryable=false`), o n8n respondió
  no-2xx, vacío, sin `reply`/`output`/`text`, o superó el tiempo de espera
  (`retryable=true`, `Retry-After: 30`).

La URL, el secreto y el cuerpo de la respuesta de n8n nunca se devuelven a la app ni se
registran en logs. Laravel no guarda el historial; la memoria de la conversación es la
del nodo *Simple Memory* de n8n.

## Privacidad

Solo se envían el identificador interno del cliente, su primer nombre, el mensaje, el
idioma y el identificador de conversación. No se envían correo, teléfono, direcciones,
viajes ni datos de pago. Tenga en cuenta que el proveedor del modelo de IA procesa el
texto del mensaje según sus propias políticas.

## Probar con curl

Directamente contra n8n (valores de ejemplo):

```bash
curl -X POST "https://SU-N8N/webhook/escobarelux-assistant" \
  -H "Content-Type: application/json" \
  -H "X-Escobarelux-Assistant-Key: SU_SECRETO" \
  -d '{"session_id":"customer-1:00000000-0000-4000-8000-000000000001","conversation_id":"00000000-0000-4000-8000-000000000001","message":"Hola","locale":"es","customer":{"id":"1","first_name":"Prueba"},"source":"escobarelux-mobile","sent_at":"2026-01-01T00:00:00Z"}'
```

A través de Laravel, con un token de cliente de la app:

```bash
curl -X POST "https://SU-API/api/v1/assistant/messages" \
  -H "Authorization: Bearer TOKEN_DEL_CLIENTE" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"message":"Hola","conversation_id":"00000000-0000-4000-8000-000000000001","locale":"es"}'
```
