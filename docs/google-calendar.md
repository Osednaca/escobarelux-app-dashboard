# Agendar reservas confirmadas en Google Calendar

Al confirmar una reserva manual en **Trips / Reservas**, el dashboard crea o
actualiza un evento en el calendario del negocio mediante una **cuenta de
servicio** de Google. No se invita a clientes ni conductores: el evento solo
vive en el calendario compartido con esa cuenta.

## Configuración

1. En [Google Cloud Console](https://console.cloud.google.com/) crea (o elige)
   un proyecto y habilita **Google Calendar API** en *APIs y servicios →
   Biblioteca*.
2. En *IAM y administración → Cuentas de servicio* crea una cuenta de
   servicio. No necesita roles del proyecto.
3. En la cuenta de servicio abre *Claves → Agregar clave → Crear clave nueva →
   JSON*. Guarda el archivo descargado en el servidor como
   `storage/app/private/google-service-account.json` (carpeta ignorada por Git).
   Nunca lo subas al repositorio ni lo compartas por chat.
4. En [Google Calendar](https://calendar.google.com/) abre la configuración del
   calendario del negocio → *Compartir con determinadas personas* → agrega el
   email de la cuenta de servicio (`client_email` del JSON, termina en
   `iam.gserviceaccount.com`) con permiso **Hacer cambios en eventos**.
5. En la misma configuración, sección *Integrar el calendario*, copia el
   **ID del calendario** (por ejemplo `…@group.calendar.google.com`, o el email
   de la cuenta si usas el calendario principal).
6. Completa el `.env` del servidor y limpia la caché de configuración si está
   activa (`php artisan config:clear`):

| Variable | Uso |
| --- | --- |
| `GOOGLE_APPLICATION_CREDENTIALS` | Ruta del JSON. Vacía usa `storage/app/private/google-service-account.json`; las rutas relativas se resuelven desde la raíz del proyecto. |
| `GOOGLE_CALENDAR_ID` | ID del calendario del negocio. Vacío desactiva el agendado. |
| `GOOGLE_CALENDAR_TIMEZONE` | Zona del evento, por defecto `America/Los_Angeles`. |
| `GOOGLE_CALENDAR_DEFAULT_DURATION_MINUTES` | Duración de servicios que no son por horas, por defecto `90`. |
| `GOOGLE_CALENDAR_CREDENTIALS` | Opcional: JSON distinto solo para Calendar. |

La sección **Integraciones** muestra *Google Calendar* como conectado cuando
existe el ID y el archivo es legible, sin mostrar sus valores.

## Comportamiento

- Se agenda **solo al confirmar**. La confirmación se guarda primero; luego se
  llama a Google. Un error de Google nunca revierte la confirmación: el
  dashboard muestra un aviso y la ficha indica *Error al agendar*.
- Cada Trip usa un ID de evento fijo (`trip` + ID con ceros, p. ej.
  `trip00000042`). Repetir o reintentar actualiza el mismo evento, sin duplicar.
- El evento incluye referencia, cliente, origen (ubicación), paradas, destino,
  tipo de servicio, pasajeros/equipaje, vehículo solicitado, vuelo, contacto,
  notas, total confirmado en USD y un enlace a la reserva en el dashboard.
  Los servicios por horas duran las horas solicitadas.
- En la ficha de una reserva confirmada aparecen el estado (*Agendado*,
  *Error al agendar*, *Calendario no configurado*), el enlace **Ver en Google
  Calendar** y el botón **Reintentar agenda**
  (`POST /admin/trips/{id}/calendar-sync`, solo reservas confirmadas).
- El resultado se guarda en `trips.metadata.calendar` (`status`, `event_id`,
  `html_link`, `synced_at`, `error_code`). Nunca se guardan tokens, claves ni
  respuestas del proveedor. Códigos: `calendar_not_configured`,
  `calendar_auth_failed` (credenciales o calendario sin compartir),
  `calendar_not_found` (ID incorrecto), `calendar_request_failed`.

## Limitaciones

- Sin invitaciones a clientes (las cuentas de servicio no pueden invitar sin
  delegación de dominio de Google Workspace) ni recordatorios personalizados.
- Cambios posteriores en el Trip no se sincronizan solos: usa *Reintentar
  agenda*. Cancelar o eliminar la reserva no elimina el evento.
- Las pruebas automáticas usan respuestas simuladas; la conexión real requiere
  configurar la cuenta y confirmar una reserva de prueba.
