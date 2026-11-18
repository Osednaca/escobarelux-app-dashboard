# Cotizar y confirmar solicitudes móviles

Después de aplicar la migración de solicitudes manuales al Core compartido,
entra a `/admin/login` con una cuenta existente de rol exacto `admin`. Abre
**Trips / Reservas** y selecciona la referencia `MOB-…` de la solicitud.

1. **Pendiente de cotización:** revisa la ruta, la fecha y la preferencia de
   vehículo. El vehículo solicitado es una preferencia; todavía no está asignado.
   La tarifa se muestra como pendiente, sin inventar un importe cero.
2. Introduce el total final en USD, incluyendo todos los cargos. Por
   ejemplo, `165.00` representa **$165.00**. Guarda la cotización. El mismo Trip
   pasa a **Pendiente de confirmación**. Puedes reemplazar esta cotización antes
   de confirmar.
3. Revisa el importe guardado y pulsa **Confirmar reserva**. El Trip pasa a
   **Confirmada** y conserva el pago **Unpaid**. Este paso no cobra al cliente,
   no asigna conductor y no llama a Moovs, Stripe ni WhatsApp.
   Si Google Calendar está configurado, la reserva confirmada se agenda en el
   calendario del negocio; un fallo de Calendar no revierte la confirmación y
   se puede reintentar desde la ficha. Consulta [google-calendar.md](google-calendar.md).

La confirmación requiere una cotización positiva en USD y una fecha futura.
Un Trip histórico o una solicitud ya confirmada no admite otra cotización.
Core guarda el administrador y la fecha de cada transición en el registro
canónico. La app consulta ese mismo Trip para mostrar su estado actualizado.

Los formularios usan las rutas web `POST /admin/trips/{id}/quote` y
`POST /admin/trips/{id}/confirm`, protegidas por la sesión `dashboard`, la
autorización administrativa existente y CSRF. No son endpoints del cliente
móvil. La cookie CSRF propia del dashboard continúa aislada de Dispatch.

Las solicitudes pendientes siguen visibles en las listas administrativas. Sus
importes se excluyen de los totales financieros de Overview, Reports y la
ficha de cliente, incluso después de guardar una cotización. Los Trips
históricos con estado de reserva nulo conservan el comportamiento anterior.
Los lectores siguen admitiendo el esquema anterior antes del despliegue de
la migración; cotizar o confirmar necesita el nuevo esquema instalado.

Verificación aislada: `AdminManualTripTest` prueba las dos transiciones reales,
auditoría, ausencia de cobro y asignación, validación, rechazo de roles
cliente/conductor, CSRF real y exclusión de pendientes de los totales.
No usa MySQL ni proveedores. La prueba física del APK y el despliegue de la
migración tienen evidencias separadas en el documento de trabajo API07.

El formulario convierte la entrada USD a la unidad entera que valida Core
mediante cadenas decimales exactas, sin redondear. Rechaza más de dos decimales,
importes no positivos y valores fuera del límite del servidor. Sus pruebas
se ejecutan con Node 22:
`node --experimental-strip-types --test scripts/manual-money.test.mjs`.
