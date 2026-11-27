import { useState } from "react";
import { useForm, usePage } from "@inertiajs/react";
import { ArrowRight, ArrowUpRight, CalendarCheck } from "lucide-react";
import { Button, Dialog, Empty, PageHeader, Pill } from "../primitives";
import { ReadControls, ServerPagination } from "./ReadControls";
import { money, serviceDate, sourceLabel } from "./format";
import { minorToUsdInput, usdInputToMinor } from "./manual-money";
import type { TripPage, TripRecord } from "./types";

export default function LiveTrips({
  data,
  embedded = false,
  endpoint,
  extraQuery,
}: {
  data: TripPage;
  embedded?: boolean;
  endpoint?: string;
  extraQuery?: Record<string, string>;
}) {
  const [selected, setSelected] = useState<TripRecord | null>(null);
  const { flash } = usePage<{
    flash?: { success?: string | null; warning?: string | null };
  }>().props;
  return (
    <>
      {!embedded && (
        <PageHeader
          eyebrow="TRIPS / RESERVAS"
          title="El viaje completo."
          description="Reservas y datos históricos compartidos con Dispatch."
          actions={
            <Pill>
              {data.pagination.total.toLocaleString("es-US")} resultados
            </Pill>
          }
        />
      )}
      {flash?.success && (
        <p className="draft-notice" role="status">
          {flash.success}
        </p>
      )}
      {flash?.warning && (
        <p className="draft-notice draft-notice-warning" role="alert">
          {flash.warning}
        </p>
      )}
      <section className="panel">
        <ReadControls
          section="trips"
          filters={data.filters}
          pagination={data.pagination}
          endpoint={endpoint}
          extraQuery={extraQuery}
        />
        <div className="table-scroll">
          <table>
            <caption className="sr-only">Viajes registrados</caption>
            <thead>
              <tr>
                <th>Reserva / Cliente</th>
                <th>Ruta</th>
                <th>Servicio · Los Angeles</th>
                <th>Estado operativo</th>
                <th>Importe registrado</th>
                <th>
                  <span className="sr-only">Detalle</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {data.items.map((trip) => (
                <tr key={trip.id}>
                  <td>
                    <button
                      className="table-name"
                      onClick={() => setSelected(trip)}
                    >
                      <strong>{trip.tripNumber ?? "Sin referencia"}</strong>
                      <small>
                        {trip.clientName || "Sin nombre registrado"}
                      </small>
                    </button>
                  </td>
                  <td>
                    <span className="table-stack">
                      <strong>
                        {trip.pickupAddress ?? "Sin origen registrado"}
                      </strong>
                      <small>
                        <ArrowRight size={11} />{" "}
                        {trip.dropoffAddress ?? "Sin destino registrado"}
                      </small>
                    </span>
                  </td>
                  <td>
                    <span className="table-stack">
                      <strong>{serviceDate(trip.serviceDate)}</strong>
                      <small>
                        {trip.pickupTime?.slice(0, 5) ?? "Sin hora registrada"}
                      </small>
                    </span>
                  </td>
                  <td>
                    <Pill
                      tone={
                        trip.currentStatus === "scheduled" ? "gold" : "neutral"
                      }
                    >
                      {trip.statusLabel}
                    </Pill>
                  </td>
                  <td className="numeric">{money(trip.totalMinor)}</td>
                  <td>
                    <Button
                      variant="ghost"
                      aria-label={`Ver reserva ${trip.tripNumber ?? `ID ${trip.id}`}`}
                      onClick={() => setSelected(trip)}
                    >
                      <ArrowUpRight size={16} />
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {data.items.length === 0 && (
          <Empty
            title="No hay viajes en esta consulta"
            description="Cambia la búsqueda, el período o los filtros para consultar otras reservas."
          />
        )}
        <ServerPagination
          section="trips"
          filters={data.filters}
          pagination={data.pagination}
          endpoint={endpoint}
          extraQuery={extraQuery}
        />
      </section>
      <p className="live-data-note">
        El estado operativo describe el avance del viaje. Los importes y estados
        de pago corresponden al registro de la reserva.
      </p>
      {selected && (
        <TripDetails trip={selected} onClose={() => setSelected(null)} />
      )}
    </>
  );
}

function TripDetails({
  trip,
  onClose,
}: {
  trip: TripRecord;
  onClose: () => void;
}) {
  const [totalUsd, setTotalUsd] = useState(minorToUsdInput(trip.totalMinor));
  const quote = useForm({
    amount_minor: trip.totalMinor ?? 0,
    currency: "USD",
  });
  const confirmation = useForm({});
  const pending =
    trip.reservationState === "pending_quote" ||
    trip.reservationState === "pending_confirmation";
  return (
    <Dialog
      title={
        trip.tripNumber
          ? `Reserva ${trip.tripNumber}`
          : "Reserva sin referencia"
      }
      eyebrow="DETALLE DE RESERVA"
      onClose={onClose}
      wide
    >
      <div className="dialog-status">
        <Pill>{trip.statusLabel}</Pill>
        {trip.acceptedQuote && (
          <Pill tone="gold">
            Precio aceptado · {money(trip.acceptedQuote.totalMinor)}
          </Pill>
        )}
        <span>{sourceLabel(trip.source)}</span>
      </div>
      <h3 className="customer-title">
        {trip.clientName || "Sin nombre registrado"}
      </h3>
      <div className="live-trip-route">
        <span>{trip.pickupAddress ?? "Sin origen registrado"}</span>
        <ArrowRight size={18} />
        <strong>{trip.dropoffAddress ?? "Sin destino registrado"}</strong>
      </div>
      <div className="trip-meta">
        <span>ID del viaje: {trip.id}</span>
        <span>
          {serviceDate(trip.serviceDate)} ·{" "}
          {trip.pickupTime?.slice(0, 5) ?? "Sin hora registrada"} · Los Angeles
        </span>
        <span>{trip.service ?? "Sin tipo de servicio"}</span>
      </div>
      {trip.acceptedQuote?.returnLeg && (
        <section
          aria-label="Trayecto de regreso"
          className="panel p-5 space-y-4"
        >
          <h3 className="detail-subtitle">Trayecto de regreso</h3>
          <div className="live-trip-route">
            <span>{trip.acceptedQuote.returnLeg.pickupAddress}</span>
            <ArrowRight size={18} />
            <strong>{trip.acceptedQuote.returnLeg.dropoffAddress}</strong>
          </div>
          <p>
            {new Date(trip.acceptedQuote.returnLeg.scheduledAt).toLocaleString(
              "es-US",
              {
                timeZone: "America/Los_Angeles",
                dateStyle: "medium",
                timeStyle: "short",
              },
            )}{" "}
            · Los Ángeles
          </p>
          <p className="live-data-note">
            La misma reserva incluye ambos trayectos. Revisa la disponibilidad
            de ida y regreso antes de confirmar.
          </p>
        </section>
      )}
      <div className="live-detail-grid">
        <section>
          <h3 className="detail-subtitle">Cliente de esta reserva</h3>
          <dl className="payment-breakdown">
            <dt>Email</dt>
            <dd>{trip.clientEmail ?? "Sin registrar"}</dd>
            <dt>Teléfono</dt>
            <dd>{trip.clientPhone ?? "Sin registrar"}</dd>
            <dt>Perfil de cliente</dt>
            <dd>{trip.customerId ? "Vinculado" : "Sin perfil vinculado"}</dd>
            <dt>Estado operativo original</dt>
            <dd>{trip.currentStatus}</dd>
            <dt>Asignación</dt>
            <dd>{trip.assignmentStatus || "Sin registrar"}</dd>
          </dl>
        </section>
        <section>
          <h3 className="detail-subtitle">Importes & pago</h3>
          <dl className="payment-breakdown">
            <dt>Tarifa base</dt>
            <dd>{money(trip.baseFareMinor)}</dd>
            <dt>Propina registrada</dt>
            <dd>{money(trip.tipMinor)}</dd>
            <dt>Total registrado · {trip.currency}</dt>
            <dd>
              <strong>{money(trip.totalMinor)}</strong>
            </dd>
            <dt>Estado de pago</dt>
            <dd>{trip.paymentStatus || "Sin registrar"}</dd>
            <dt>Método</dt>
            <dd>{trip.paymentMethod || "Sin registrar"}</dd>
            <dt>Destinatario de pago</dt>
            <dd>{trip.paymentRecipient ?? "Sin registrar"}</dd>
            <dt>Referencia Moovs</dt>
            <dd>{trip.moovsReservationId ?? "Sin referencia vinculada"}</dd>
          </dl>
        </section>
      </div>
      {pending && (
        <section className="panel p-5 space-y-4" aria-label="Cotización manual">
          <h3 className="detail-subtitle">
            Solicitud pendiente de administración
          </h3>
          <p>
            Preferencia de vehículo:{" "}
            {trip.requestedVehicleOptionId ?? "Sin preferencia"}. La asignación
            se realiza después de confirmar.
          </p>
          <p>
            El importe incluye todos los cargos del viaje. Confirmar no realiza
            ningún cobro.
          </p>
          {trip.acceptedQuote ? (
            <p role="status">
              El cliente aceptó un precio total de{" "}
              {money(trip.acceptedQuote.totalMinor)} USD. Este importe se
              conserva; un cambio requiere una nueva cotización y aceptación del
              cliente.
            </p>
          ) : (
            <form
              onSubmit={(event) => {
                event.preventDefault();
                const minor = usdInputToMinor(totalUsd);
                if (minor === null) {
                  quote.setError(
                    "amount_minor",
                    "Ingresa un total positivo en USD con hasta dos decimales.",
                  );
                  return;
                }
                quote.transform((data) => ({ ...data, amount_minor: minor }));
                quote.post(`/admin/trips/${trip.id}/quote`, {
                  onSuccess: onClose,
                });
              }}
              className="flex flex-wrap items-end gap-4"
            >
              <label htmlFor={`quote-${trip.id}`}>
                Total USD
                <input
                  id={`quote-${trip.id}`}
                  type="text"
                  inputMode="decimal"
                  required
                  maxLength={11}
                  aria-describedby={`quote-help-${trip.id}`}
                  aria-invalid={Boolean(quote.errors.amount_minor)}
                  value={totalUsd}
                  onChange={(event) => {
                    setTotalUsd(event.target.value);
                    quote.clearErrors("amount_minor");
                  }}
                  className="block border p-3"
                />
                <small id={`quote-help-${trip.id}`}>Por ejemplo: 165.00</small>
              </label>
              <Button type="submit" disabled={quote.processing}>
                Guardar cotización
              </Button>
              {Object.values(quote.errors).map((error) => (
                <p role="alert" key={String(error)}>
                  {String(error)}
                </p>
              ))}
            </form>
          )}
          {trip.reservationState === "pending_confirmation" && (
            <form
              onSubmit={(event) => {
                event.preventDefault();
                confirmation.post(`/admin/trips/${trip.id}/confirm`, {
                  onSuccess: onClose,
                });
              }}
            >
              <Button type="submit" disabled={confirmation.processing}>
                Confirmar reserva por {money(trip.totalMinor)}
              </Button>
              {Object.values(confirmation.errors).map((error) => (
                <p role="alert" key={String(error)}>
                  {String(error)}
                </p>
              ))}
            </form>
          )}
        </section>
      )}
      {trip.reservationState === "confirmed" && (
        <CalendarStatus trip={trip} onClose={onClose} />
      )}
      <p className="live-data-note">
        Los datos de contacto corresponden a esta reserva. El pago registrado no
        implica conciliación bancaria.
      </p>
    </Dialog>
  );
}

const calendarLabels = {
  scheduled: ["Agendado", "green"],
  failed: ["Error al agendar", "amber"],
  not_configured: ["Calendario no configurado", "neutral"],
} as const;

function CalendarStatus({
  trip,
  onClose,
}: {
  trip: TripRecord;
  onClose: () => void;
}) {
  const sync = useForm({});
  const calendar = trip.calendar;
  const [label, tone] = calendar
    ? calendarLabels[calendar.status]
    : (["Sin agendar", "neutral"] as const);
  return (
    <section className="panel p-5 space-y-4" aria-label="Google Calendar">
      <h3 className="detail-subtitle">
        <CalendarCheck size={14} /> Google Calendar
      </h3>
      <div className="dialog-status">
        <Pill tone={tone}>{label}</Pill>
        {calendar?.syncedAt && (
          <span>
            Última sincronización:{" "}
            {new Date(calendar.syncedAt).toLocaleString("es-US", {
              timeZone: "America/Los_Angeles",
            })}
          </span>
        )}
      </div>
      {calendar?.status === "failed" && calendar.errorCode && (
        <p className="live-data-note">Código: {calendar.errorCode}</p>
      )}
      <div className="flex flex-wrap items-center gap-4">
        {calendar?.htmlLink && (
          <a
            className="button button-secondary"
            href={calendar.htmlLink}
            target="_blank"
            rel="noopener noreferrer"
          >
            Ver en Google Calendar <ArrowUpRight size={14} />
          </a>
        )}
        <form
          onSubmit={(event) => {
            event.preventDefault();
            sync.post(`/admin/trips/${trip.id}/calendar-sync`, {
              preserveScroll: true,
              onSuccess: onClose,
            });
          }}
        >
          <Button type="submit" variant="secondary" disabled={sync.processing}>
            {calendar?.status === "scheduled"
              ? "Actualizar agenda"
              : "Reintentar agenda"}
          </Button>
        </form>
      </div>
      {Object.values(sync.errors).map((error) => (
        <p role="alert" key={String(error)}>
          {String(error)}
        </p>
      ))}
    </section>
  );
}
