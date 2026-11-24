# App Inbox

En **Campañas → App inbox** (`/admin/campaigns-inbox`), un administrador puede
publicar un mensaje en la bandeja personal de los clientes de Core. El compositor
permite título, contenido, imagen HTTPS opcional, botón con destino permitido en
la app y caducidad opcional. La fecha y hora de caducidad se introducen en hora de
Los Ángeles y se envían al backend como un instante UTC; las horas ambiguas durante
un cambio de horario se rechazan antes de publicar.

Selecciona todos los clientes, clientes concretos, quienes tengan un viaje próximo
o quienes no hayan viajado durante los días indicados. Puedes filtrar por el
idioma del cliente. **Calcular audiencia** consulta el número real de destinatarios
y cuántos todavía no tienen una cuenta vinculada. La publicación requiere una
confirmación y vuelve a validar la audiencia en el servidor. La entrega no depende
de dispositivos, permisos push ni sesiones activas. Los clientes sin cuenta podrán
leer el mensaje una vez que tengan una identidad autenticada vinculada de forma
segura a su Customer existente.

Cada publicación crea una entrega independiente por Customer en la tabla existente
`app_inbox_messages`. Los mensajes empiezan sin leer; la caducidad vacía significa
que no caducan. La escritura es transaccional y conserva la misma clave de intención
en reintentos. Un reintento idéntico no duplica entregas; reutilizar la clave con
contenido distinto se rechaza. La interfaz conserva la clave si falla la validación
y genera otra solo después de una publicación completada. Ante un resultado de red
incierto, vuelve a intentar la publicación original antes de cambiar su contenido.

El historial muestra entregas reales por cliente, con publicación, primera lectura
y caducidad. Son mensajes individuales, no campañas agrupadas ni confirmaciones de
que el cliente haya abierto la app. No hay programación de publicaciones ni envío
push asociado. La migración de campañas push es independiente; este módulo reutiliza
el esquema de engagement existente y no crea una segunda tabla de mensajes.

La app continúa usando el contrato publicado sin cambios:

- `GET /api/v1/messages`: bandeja paginada; admite `unread_only=true`.
- `GET /api/v1/messages/{id}`: detalle de un mensaje propio no caducado.
- `POST /api/v1/messages/{id}/read`: registra la primera lectura; los reintentos
  conservan ese mismo `read_at`.

Los campos `AppInboxMessage` y los destinos `PushDeepLink` siguen siendo los
publicados en `openapi.yaml`. El estado de lectura proviene de Core. Este inbox es
contenido de la aplicación y no implementa ni modifica conversaciones de WhatsApp.
