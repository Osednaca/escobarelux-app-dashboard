# Campañas push con Firebase Cloud Messaging

En **Campañas → Push** (`/admin/campaigns-push`) un administrador redacta una
notificación, elige la audiencia, revisa cuántos dispositivos la recibirán y la
envía a la app móvil mediante **FCM HTTP v1**. Cada envío queda registrado en
`mobile_push_campaigns` con sus resultados.

## Configuración de Firebase

1. En la [consola de Firebase](https://console.firebase.google.com/) crea un
   proyecto o agrega Firebase al proyecto de Google Cloud que ya usa Google
   Calendar (así se puede reutilizar la misma cuenta de servicio).
2. **Android:** *Configuración del proyecto → Tus apps → Agregar app → Android*
   con el paquete `com.escobarelux`. Descarga `google-services.json` y colócalo
   en el repositorio **móvil** en `android/app/google-services.json` (el build
   aplica el plugin de Google Services solo si el archivo existe).
3. **iOS:** agrega una app iOS con el bundle ID definitivo. El proyecto móvil
   todavía usa el identificador de plantilla
   (`org.reactjs.native.example…`); define el bundle real en Xcode antes de
   registrarla. Descarga `GoogleService-Info.plist`, agrégalo al target
   `EscobareLux` en Xcode y habilita la capability *Push Notifications*.
   En *Configuración del proyecto → Cloud Messaging → Configuración de apps de
   Apple* sube la **clave de autenticación de APNs** (`.p8`, creada en Apple
   Developer → *Keys* con *Apple Push Notifications service*), su Key ID y el
   Team ID.
4. **Cuenta de servicio del servidor:** en Google Cloud → *IAM* concede a la
   cuenta de servicio el rol **Firebase Cloud Messaging API Admin**
   (`roles/firebasecloudmessaging.admin`) y verifica que la API *Firebase Cloud
   Messaging API (V1)* esté habilitada. Si es la misma cuenta de Google
   Calendar, no hace falta otro JSON. Si usas una cuenta distinta, guarda su
   JSON fuera de Git, por ejemplo `storage/app/private/firebase-service-account.json`.
5. Completa el `.env` del servidor y limpia la caché de configuración si está
   activa (`php artisan config:clear`):

| Variable | Uso |
| --- | --- |
| `FIREBASE_PROJECT_ID` | ID del proyecto de Firebase (no el número). Vacío desactiva el envío. |
| `FIREBASE_CREDENTIALS` | Opcional: ruta del JSON de la cuenta de servicio para FCM. Vacía reutiliza `GOOGLE_APPLICATION_CREDENTIALS`. |
| `MOBILE_PUSH_ENABLED` | `false` por defecto. Con `true` (y FCM configurado) `GET /api/v1/configuration` devuelve `capabilities.push_notifications=true` y la app empieza a pedir permiso y registrar su token. |

6. En el repositorio móvil cambia `nativeConfig.firebaseEnabled` a `true` en
   `src/config/native.ts` y genera nuevas builds. La app solo registra
   dispositivos cuando ese valor y la capacidad del servidor están activos.

La sección **Integraciones** muestra *Firebase Cloud Messaging* como conectado
cuando hay ID de proyecto y un archivo de credenciales legible, sin mostrar sus
valores. Activa `MOBILE_PUSH_ENABLED` solo cuando las builds con Firebase estén
publicadas.

## Base de datos

La tabla `mobile_push_campaigns` llega con la migración aditiva de Core
`2026_11_18_000006_create_mobile_push_campaigns.php`. Aplícala con el
ejecutor de migraciones revisado de Core, como el resto de tablas móviles. Su
`down()` se niega a borrar el historial. Mientras la tabla no exista, la página
indica que el esquema está pendiente y no permite enviar.

La instalación local en Core se completó el 23 de noviembre de 2026 mediante el
ejecutor de Dispatch, aplicando solo ese archivo después de un respaldo privado.
Se agregó `mobile_push_campaigns` (batch 27); las 46 tablas existentes conservaron
filas, columnas, índices y claves foráneas. Push y App Inbox pasan la comprobación
de esquema. El detalle de respaldo y verificación está en
`odd/tasks/calendar-push-assistant.md`, tarea CPA07.

En esa verificación había **0 dispositivos registrados**. Tener las tablas y un
archivo de credenciales legible no prueba la entrega FCM: hace falta una build
móvil configurada con Firebase, permiso de notificaciones y registro de token.
No se realizó ningún envío real durante la instalación.

## Audiencias

Se elige una audiencia y, encima, filtros opcionales:

| Audiencia | Dispositivos incluidos |
| --- | --- |
| Todos | Todos los dispositivos registrados con sesión activa. |
| Con viaje próximo | Clientes con un viaje en curso, o no terminado/cancelado con `scheduled_at` futuro (misma regla que “próximos” en la API móvil). |
| Inactivos (N días, 1–730) | Clientes sin viajes no cancelados desde hace N días (incluye viajes futuros y, en viajes antiguos sin `scheduled_at`, su fecha de servicio) y con `last_trip_at` vacío o anterior. Incluye a quien nunca viajó. |
| Clientes específicos | Hasta 500 clientes elegidos con el buscador (nombre, email o teléfono). |

- **Idioma:** idioma del dispositivo (`preferred_language`) y, si falta, el del
  cliente.
- **Plataforma:** iOS o Android.
- **Sesión activa:** solo dispositivos cuya sesión móvil (`mobile_access_tokens`)
  sigue existiendo (cerrar sesión la elimina) y no ha vencido. Cada token FCM
  pertenece a un único dispositivo, así que nadie recibe la misma campaña dos
  veces por el mismo token.

**Calcular audiencia** (y el cálculo automático al cambiar filtros) muestra
dispositivos y clientes únicos antes de enviar.

## Contenido y destino

- Título hasta 65 caracteres y mensaje hasta 240. Sin imágenes: la app no las
  muestra.
- Destino: `home`, `booking`, `loyalty`, `referrals`, `promotions`, `inbox` o
  `support`; o una pantalla de detalle (`trip_details`, `membership_details`,
  `package_details`, `inbox_message`) que exige el identificador del recurso.
- Mensaje FCM que se envía a cada token (contrato `PushNotification`):

```json
{
  "notification": { "title": "…", "body": "…" },
  "data": {
    "contract_version": "1",
    "deep_link": "{\"version\":1,\"screen\":\"trip_details\",\"resource_id\":\"42\"}",
    "message_id": "push_17"
  },
  "android": { "priority": "high" },
  "apns": { "headers": { "apns-priority": "10" }, "payload": { "aps": { "sound": "default" } } }
}
```

Todos los valores de `data` son texto; `deep_link` es el `PushDeepLink`
serializado y `message_id` es `push_<id de campaña>`.

## Envío, resultados y limpieza

- El envío es inmediato y síncrono (la cola es `sync`), con hasta 50 peticiones
  concurrentes. Máximo **5000 dispositivos por campaña**: una audiencia mayor
  se rechaza y hay que añadir filtros.
- Antes de enviar se pide confirmación. Sin FCM configurado, o con una audiencia
  vacía, el envío se rechaza sin llamar a Google.
- Estados: `sending`, `sent` (sin fallos), `partial` (algunos fallos), `failed`
  (ningún envío aceptado). Se guardan dispositivos objetivo, enviados, fallidos
  y eliminados.
- Tokens inválidos (`404`/`UNREGISTERED`, o `INVALID_ARGUMENT` referido al
  token) se eliminan de `mobile_devices`; la app los vuelve a registrar al
  abrirse. Otros errores (cuotas, 5xx, credenciales) cuentan como fallidos y
  no se reintentan automáticamente.
- Nunca se registran tokens de dispositivos, tokens de acceso ni respuestas de
  Google en la base de datos, los logs o las respuestas del dashboard.

## Limitaciones

- No hay programación ni reintentos automáticos; campañas muy grandes
  requieren la futura cola `campaigns`.
- No se crea un mensaje en el App inbox junto con la notificación.
- Las pruebas automáticas simulan Google y FCM; el envío real requiere
  completar la configuración y probar con un dispositivo registrado.
